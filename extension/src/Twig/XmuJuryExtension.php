<?php declare(strict_types=1);

namespace App\Twig;

use App\Form\Extension\XmuContestChoiceExtension;
use App\Form\Extension\XmuParticipationExtension;
use Doctrine\DBAL\Connection;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class XmuJuryExtension extends AbstractExtension
{
    public function __construct(
        private readonly Connection $db,
        private readonly AuthorizationCheckerInterface $auth,
    ) {}

    public function getFilters(): array
    {
        return [
            new TwigFilter('xmu_contest_label', XmuContestChoiceExtension::label(...)),
            new TwigFilter('xmu_category_label', XmuParticipationExtension::categoryLabel(...)),
            new TwigFilter('xmu_jury_notice', self::notice(...)),
        ];
    }

    // 仅翻译上游固定提示。未知消息和用户输入保留原文，由 Twig 转义。
    public static function notice(string $message): string
    {
        if (preg_match('/^Cannot (edit|delete) problem, it belongs to locked contest (c[0-9]+)$/D', $message, $m)) {
            $action = $m[1] === 'edit' ? '编辑' : '删除';
            return "比赛 $m[2] 已锁定，无法{$action}这道题。";
        }
        // DOMjudge 9.0.2 在查看测试点时直接拼接多个比赛编号。
        if (preg_match('/^Problem belongs to locked contest [(]((?:c[0-9]+)+), disallowing editing[.]$/D', $message, $m)
            || preg_match('/^Cannot edit problem \/ testcases, it belongs to locked contest\(s\) (c[0-9]+(?:, c[0-9]+)*)$/D', $message, $m)) {
            preg_match_all('/c[0-9]+/', $m[1], $ids);
            return '比赛 ' . implode('、', $ids[0]) . ' 已锁定，无法编辑题目和测试点。';
        }
        if (preg_match('/^Testcase #(\d+) has identical input to testcase #(\d+)[.]$/D', $message, $m)) {
            return "测试点 #$m[1] 和 #$m[2] 的输入相同。";
        }
        return match ($message) {
            'You cannot edit a locked contest.' => '比赛已锁定，无法编辑。',
            'You cannot delete a locked contest.' => '比赛已锁定，无法删除。',
            'You cannot delete a problem from a locked contest.' => '比赛已锁定，无法移出题目。',
            'No teams could be deleted (they might be in a locked contest).' => '未删除任何队伍，请检查关联比赛是否已锁定。',
            default => $message,
        };
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('xmu_jury_schedule', $this->schedule(...))];
    }

    // 与比赛列表使用同一评委权限。值班人员优先看到进行中的比赛和最近的排期。
    public function schedule(): array
    {
        if (!$this->auth->isGranted('ROLE_JURY')) {
            return [];
        }
        return $this->db->fetchAllAssociative(
            "SELECT c.cid, c.name, FLOOR(c.starttime) AS start_at, FLOOR(c.endtime) AS end_at,
                    (SELECT COUNT(*) FROM contestproblem cp WHERE cp.cid = c.cid) AS problems,
                    CASE WHEN c.starttime_enabled = 0 THEN 'paused'
                         WHEN c.starttime > UNIX_TIMESTAMP() THEN 'upcoming'
                         WHEN c.endtime <= UNIX_TIMESTAMP() THEN 'finished'
                         WHEN c.freezetime <= UNIX_TIMESTAMP() AND
                             (c.unfreezetime IS NULL OR c.unfreezetime > UNIX_TIMESTAMP()) THEN 'frozen'
                         ELSE 'live' END AS stage
               FROM contest c WHERE c.enabled = 1
              ORDER BY FIELD(stage, 'live', 'frozen', 'upcoming', 'paused', 'finished'),
                       IF(c.starttime > UNIX_TIMESTAMP(), c.starttime, -c.starttime), c.cid DESC
              LIMIT 5"
        );
    }
}
