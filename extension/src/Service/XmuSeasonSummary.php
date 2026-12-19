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

    public static function recipients(array $medals, array $matches): array
    {
        $rows = [];
        foreach ($medals as $anchor => $medal) {
            foreach (array_unique($medal['members']) as $name) {
                $rows[$name] ??= [
                    'awards' => ['金牌' => 0, '银牌' => 0, '铜牌' => 0],
                    'total' => 0, 'linked' => 0, 'pending' => count($matches['pending'][$name] ?? []),
                ];
                ++$rows[$name]['total'];
                ++$rows[$name]['awards'][$medal['award']];
                if (isset($matches['assigned'][$anchor][$name])) {
                    ++$rows[$name]['linked'];
                }
            }
        }
        ksort($rows);
        return array_intersect_key($rows, $matches['pending']) + array_diff_key($rows, $matches['pending']);
    }
}
