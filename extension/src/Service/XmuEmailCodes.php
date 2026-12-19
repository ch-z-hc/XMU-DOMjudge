<?php declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class XmuEmailCodes
{
    public const REGISTER = 'register';
    public const RESET = 'reset';

    public function __construct(
        private readonly Connection $db,
        private readonly EntityManagerInterface $em,
        private readonly XmuEmailAccounts $accounts,
        private readonly XmuMail $mail,
        #[Autowire('%kernel.secret%')] private readonly string $secret,
    ) {}

    private function mac(string ...$parts): string
    {
        return hash_hmac('sha256', implode("\0", $parts), $this->secret);
    }

    // 各窗口按同一顺序加锁。任何额度不足时一起回滚，避免刷新页面消耗其他额度。
    private function charge(string $name, int $maximum, int $interval, int $now): void
    {
        $bucket = $this->mac('limit', $name);
        $this->db->executeStatement(
            'INSERT INTO xmu_email_limit (bucket, started_at, last_sent, sent) VALUES (?, ?, 0, 0)
             ON DUPLICATE KEY UPDATE bucket = bucket', [$bucket, $now]
        );
        $row = $this->db->fetchAssociative('SELECT * FROM xmu_email_limit WHERE bucket = ? FOR UPDATE', [$bucket]);
        $expired = $now - $row['started_at'] >= 3600;
        if ($now - $row['last_sent'] < $interval || (!$expired && $row['sent'] >= $maximum)) {
            throw new DomainException('发送过于频繁，请稍后再试。');
        }
        $this->db->update('xmu_email_limit', [
            'started_at' => $expired ? $now : $row['started_at'], 'last_sent' => $now,
            'sent' => $expired ? 1 : $row['sent'] + 1,
        ], ['bucket' => $bucket]);
    }

    public function issue(string $purpose, string $email, string $ip): void
    {
        $reset = $purpose === self::RESET;
        $player = $reset ? $this->accounts->player($email) : null;
        $key = $this->mac($purpose, strtolower($email));
        $code = sprintf('%06d', random_int(0, 999999));
        $this->db->transactional(function () use ($ip, $key, $email, $player, $code): void {
            $now = time();
            $this->charge('site', 300, 0, $now);
            $this->charge('ip:' . $ip, 30, 0, $now);
            $this->charge('email:' . strtolower($email), 5, 60, $now);
            $this->db->executeStatement('DELETE FROM xmu_email_code WHERE expires_at <= ? LIMIT 100', [$now]);
            $this->db->executeStatement('DELETE FROM xmu_email_limit WHERE last_sent < ? LIMIT 100', [$now - 3600]);
            // 对未绑定的找回请求做相同的写入，但不发信。重发覆盖旧码。
            $this->db->executeStatement(
                'INSERT INTO xmu_email_code (lookup_key, digest, userid, expires_at) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE digest = VALUES(digest), userid = VALUES(userid),
                     expires_at = VALUES(expires_at), attempts = 0',
                [$key, $this->digest($key, $code, $player), $player?->getUserid(), $now + 600]
            );
        });
        if ($reset && !$player) {
            return;
        }
        $action = $reset ? '重置密码' : '注册个人账号';
        // 旧账号只投递到数据库中的地址，绝不采用请求传入的替代地址。
        $this->mail->queue($player ? trim($player->getEmail()) : $email, 'XMU Judge ' . $action . '验证码',
            "你正在 XMU Judge {$action}。\r\n\r\n验证码为 {$code}，10 分钟内有效，仅可使用一次。\r\n"
            . "请勿将验证码告诉他人。如果不是你本人操作，请忽略这封邮件。");
    }

    private function digest(string $key, string $code, ?User $user): string
    {
        return $this->mac('code', $key, $code, (string)$user?->getUserid(), (string)$user?->getPassword());
    }

    // 错码次数必须提交。正确时在同一事务里消费验证码并更新密码。
    public function consume(string $purpose, string $email, string $code, ?string $password = null): void
    {
        $key = $this->mac($purpose, strtolower($email));
        $recipient = $this->db->transactional(function () use ($purpose, $email, $key, $code, $password): ?string {
            $row = $this->db->fetchAssociative(
                'SELECT * FROM xmu_email_code WHERE lookup_key = ? FOR UPDATE', [$key]
            );
            if (!$row || $row['expires_at'] <= time() || $row['attempts'] >= 5) {
                return null;
            }
            $player = null;
            if ($purpose === self::RESET && $row['userid']) {
                // 绑定发码时的账号和密码。换绑、停用、改密或新增管理权限后必须重新申请。
                $this->db->fetchOne('SELECT userid FROM `user` WHERE userid = ? FOR UPDATE', [$row['userid']]);
                $this->db->fetchFirstColumn('SELECT roleid FROM userrole WHERE userid = ? FOR UPDATE', [$row['userid']]);
                $player = $this->accounts->player($email);
            }
            if (!preg_match('/^[0-9]{6}$/D', $code)
                || !hash_equals($row['digest'], $this->digest($key, $code, $player))
                || ($purpose === self::RESET && (!$player || $password === null))) {
                $this->db->executeStatement('UPDATE xmu_email_code SET attempts = attempts + 1 WHERE lookup_key = ?', [$key]);
                return null;
            }
            if ($player) {
                // 与后台改密共用 Doctrine 监听器，DOMjudge 会在下次请求时注销旧会话。
                $player->setPlainPassword($password);
                $this->em->flush();
                $player->eraseCredentials();
            }
            $this->db->delete('xmu_email_code', ['lookup_key' => $key]);
            return $player ? trim($player->getEmail()) : $email;
        });
        if ($recipient === null) {
            throw new DomainException('验证码错误或已失效，请核对邮箱和最新验证码。');
        }
        if ($purpose === self::RESET) {
            $this->mail->queue($recipient, 'XMU Judge 密码已重置',
                '你的 XMU Judge 登录密码已重置。如果不是你本人操作，请立即联系管理员。');
        }
    }
}
