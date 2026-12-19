<?php declare(strict_types=1);

namespace App\Controller;

use App\Service\XmuSeasonSummary;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;

final class XmuSeasonsController extends AbstractController
{
    private const FIRST_SEASON = 2019;

    #[Route('/public/seasons', name: 'xmu_seasons', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $seasons = json_decode(file_get_contents(__DIR__ . '/../../resources/seasons.json'), true, flags: JSON_THROW_ON_ERROR);
        $seasons = array_filter($seasons, static fn(int $year): bool => $year >= self::FIRST_SEASON, ARRAY_FILTER_USE_KEY);
        krsort($seasons);
        if (!$request->query->has('year')) {
            return $this->render('public/xmu_season_index.html.twig', [
                'seasons' => array_map(XmuSeasonSummary::totals(...), $seasons),
            ]);
        }

        $year = $request->query->getInt('year', array_key_first($seasons));
        if (!isset($seasons[$year])) {
            throw $this->createNotFoundException('找不到该赛季。');
        }

        $events = $seasons[$year];
        // 只合并相邻正式队的校排。打星队各占一格，赛站和奖牌线仍由全站共用。
        foreach ($events as $i => $event) {
            $first = null;
            foreach ($event['teams'] as $j => $team) {
                if ($team['award'] === '打星') {
                    $first = null;
                    continue;
                }
                $first ??= $j;
                $events[$i]['teams'][$first]['schoolRankSpan'] = $j - $first + 1;
            }
        }

        return $this->render('public/xmu_seasons.html.twig', [
            'year' => $year, 'events' => $events,
            ...XmuSeasonSummary::totals($events),
        ]);
    }
}
