<?php declare(strict_types=1);

namespace App\Twig;

use App\Form\Extension\XmuContestChoiceExtension;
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
        return [new TwigFilter('xmu_contest_label', XmuContestChoiceExtension::label(...))];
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
