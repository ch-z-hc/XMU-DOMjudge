<?php declare(strict_types=1);

namespace App\Service;

use App\Entity\Contest;
use App\Utils\Scoreboard\Filter;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\HttpFoundation\{Request, Response};

#[AsDecorator(decorates: ScoreboardService::class)]
final class XmuScoreboardService extends ScoreboardService
{
    // 每场比赛只有一个参赛类型。旧链接和浏览器中的筛选条件不应隐藏参赛者。
    public function initializeScoreboardFilter(Request $request, ?Response $response): Filter
    {
        if ($response && $request->cookies->has('domjudge_scorefilter')) {
            $this->dj->clearCookie('domjudge_scorefilter', response: $response);
        }
        return new Filter();
    }

    public function getFilterValues(Contest $contest, bool $jury): array
    {
        return ['affiliations' => [], 'countries' => [], 'categories' => []];
    }

    public function getGroupedAffiliations(Contest $contest): array
    {
        return [];
    }
}
