<?php declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\TerminateEvent;

final class XmuMail
{
    private readonly string $path;
    private ?array $pending = null;

    public function __construct(#[Autowire('%domjudge.etcdir%')] string $etcDir)
    {
        $this->path = $etcDir . '/xmu-mail.json';
    }

    public function configured(): bool
    {
        return is_file($this->path);
    }

    public function queue(string $recipient, string $subject, string $body): void
    {
        $this->pending = [$recipient, $subject, $body];
    }

    // PHP-FPM 先结束 HTTP 响应，避免通过 SMTP 耗时判断邮箱是否已注册。
    #[AsEventListener]
    public function deliver(TerminateEvent $event): void
    {
        if (!$this->pending) {
            return;
        }
        [$to, $subject, $body] = $this->pending;
        $this->pending = null;
        if (!$event->getResponse()->isSuccessful() && !$event->getResponse()->isRedirection()) {
            return;
        }
        try {
            $this->send($to, $subject, $body);
        } catch (\Throwable) {
            // SMTP 响应和异常可能包含地址或认证信息。
            error_log('XMU Judge 邮件投递失败，请检查 SMTP 配置和发信额度。');
        }
    }

    private function send(string $to, string $subject, string $body): void
    {
        $config = json_decode(file_get_contents($this->path), true, 8, JSON_THROW_ON_ERROR);
        $from = $config['sender'] ?? '';
        if (!filter_var($from, FILTER_VALIDATE_EMAIL) || !filter_var($to, FILTER_VALIDATE_EMAIL)
            || !preg_match('/^[a-zA-Z0-9.-]+$/D', $config['host'] ?? '')
            || !in_array($config['mode'] ?? null, ['starttls', 'tls'], true)
            || empty($config['username']) || empty($config['password'])) {
            throw new \RuntimeException();
        }
        $scheme = $config['mode'] === 'tls' ? 'smtps' : 'smtp';
        $url = sprintf('%s://%s:%d', $scheme, $config['host'], $config['port']);
        $text = "From: XMU Judge <$from>\r\nTo: <$to>\r\nDate: " . date(DATE_RFC2822) . "\r\n"
            . 'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . substr(strrchr($from, '@'), 1) . ">\r\n"
            . 'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\n"
            . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($body));
        $stream = fopen('php://memory', 'w+');
        fwrite($stream, $text);
        rewind($stream);
        $curl = curl_init($url);
        try {
            curl_setopt_array($curl, [
                CURLOPT_USERNAME => $config['username'], CURLOPT_PASSWORD => $config['password'],
                CURLOPT_USE_SSL => CURLUSESSL_ALL, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15, CURLOPT_RETURNTRANSFER => true,
                CURLOPT_MAIL_FROM => "<$from>", CURLOPT_MAIL_RCPT => ["<$to>"],
                CURLOPT_UPLOAD => true, CURLOPT_INFILE => $stream, CURLOPT_INFILESIZE => strlen($text),
            ]);
            if (curl_exec($curl) === false) {
                throw new \RuntimeException();
            }
        } finally {
            fclose($stream);
        }
    }
}
