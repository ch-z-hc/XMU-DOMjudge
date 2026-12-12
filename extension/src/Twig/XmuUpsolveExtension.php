<?php declare(strict_types=1);

namespace App\Twig;

use App\Entity\{Contest, ScoreboardType};
use App\Service\ConfigurationService;
use Doctrine\DBAL\Connection;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class XmuUpsolveExtension extends AbstractExtension
{
    public function __construct(
        private readonly Connection $db,
        private readonly ConfigurationService $config,
    ) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('xmu_upsolves', $this->upsolves(...)),
        ];
    }

    /** @return array<int, array<int, string>> 每队每题首次补题通过的提交时间。 */
    public function upsolves(Contest $contest): array
    {
        $freeze = $contest->getFreezeData();
        if ($contest->getScoreboardType() !== ScoreboardType::PASS_FAIL
            || !$freeze->started() || !$freeze->stopped() || !$freeze->showFinal()) {
            return [];
        }

        // 只读补题记录，赛时成绩与罚时仍取原生榜单。
        $verified = $this->config->get('verification_required') ? ' AND j.verified = 1' : '';
        $rows = $this->db->fetchAllAssociative(
            "SELECT s.teamid, s.probid, MIN(s.submittime) AS accepted_at
               FROM xmu_upsolve u
               JOIN submission s ON s.submitid = u.submitid
               JOIN contest c ON c.cid = s.cid
               JOIN judging j ON j.submitid = s.submitid
              WHERE s.cid = ? AND s.valid = 1 AND s.submittime >= c.endtime
                AND j.valid = 1 AND j.result = 'correct' $verified
              GROUP BY s.teamid, s.probid",
            [$contest->getCid()]
        );
        $accepted = [];
        foreach ($rows as $row) {
            $accepted[$row['teamid']][$row['probid']] = (string)$row['accepted_at'];
        }
        return $accepted;
    }
}
