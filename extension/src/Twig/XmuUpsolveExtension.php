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
            new TwigFunction('xmu_judge_notice', $this->judgeNotice(...)),
            new TwigFunction('xmu_source_limit', fn() => (int)$this->config->get('sourcesize_limit')),
        ];
    }

    public function judgeNotice(): ?string
    {
        if (!$this->db->fetchOne(
            'SELECT 1 FROM judgehost WHERE enabled = 1 AND polltime >= ? LIMIT 1',
            [time() - (int)$this->config->get('judgehost_critical')]
        )) {
            return '当前没有在线评测机。提交会进入队列，恢复后才能评测，请勿重复提交。';
        }
        // 使用 judgetask.specific_type 索引，只查未被领取的有效评测任务。
        if ($this->db->fetchOne(
            "SELECT 1 FROM judgetask t JOIN submission s ON s.submitid = t.submitid
              WHERE t.judgehostid IS NULL AND t.starttime IS NULL AND t.valid = 1 AND t.type = 'judging_run'
                AND s.valid = 1 AND s.submittime < ? LIMIT 1",
            [time() - 300]
        )) {
            return '评测队列中有超过 5 分钟的待判提交，请耐心等待。';
        }
        return null;
    }

    /** @return array<int, array<int, string>> 补题仅在题库展示，DOMjudge 榜单不混入补题标记。 */
    public function upsolves(Contest $contest): array
    {
        return [];
    }
}
