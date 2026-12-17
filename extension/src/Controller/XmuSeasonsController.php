<?php declare(strict_types=1);

namespace App\Controller;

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
        $year = $request->query->getInt('year', array_key_first($seasons));
        if (!isset($seasons[$year])) {
            throw $this->createNotFoundException('找不到该赛季。');
        }

        $events = $seasons[$year];
        $teams = array_merge(...array_column($events, 'teams'));
        $awards = array_count_values(array_filter(array_column($teams, 'award')));
        return $this->render('public/xmu_seasons.html.twig', [
            'year' => $year, 'years' => array_keys($seasons), 'events' => $events,
            'teamCount' => count($teams), 'awards' => $awards,
            'showMembers' => (bool)array_filter(array_column($teams, 'members')),
        ]);
    }
}
