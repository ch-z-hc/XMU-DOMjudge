<?php declare(strict_types=1);

namespace App\Service;

final class XmuSeasonSummary
{
    public static function totals(array $events): array
    {
        $teams = array_merge(...array_column($events, 'teams'));
        return [
            'sites' => count($events),
            'teamCount' => count($teams),
            'awards' => array_count_values(array_filter(array_column($teams, 'award'))),
            'showMembers' => (bool)array_filter(array_column($teams, 'members')),
        ];
    }
}
