<?php declare(strict_types=1);

use App\Service\XmuSeasonSummary;

require_once __DIR__ . '/../extension/src/Service/XmuSeasonSummary.php';

$medals = [
    'a' => ['members' => ['乙', '甲', '甲'], 'award' => '金牌'],
    'b' => ['members' => ['甲', '丙'], 'award' => '银牌'],
    'c' => ['members' => ['乙'], 'award' => '铜牌'],
];
$rows = XmuSeasonSummary::recipients($medals, [
    'assigned' => ['a' => ['甲' => 1, '乙' => 2], 'c' => ['乙' => 2]],
    'pending' => ['甲' => ['b' => true]],
]);

if (array_key_first($rows) !== '甲' || count($rows) !== 3 || $rows['甲']['pending'] !== 1) {
    throw new RuntimeException('按参赛姓名汇总，待确认的排在前面。');
}
if ($rows['甲']['awards'] !== ['金牌' => 1, '银牌' => 1, '铜牌' => 0] || $rows['甲']['total'] !== 2) {
    throw new RuntimeException('同队同名只列一条，奖牌总数应与逐站明细一致。');
}
if ($rows['甲']['linked'] !== 1 || $rows['乙']['linked'] !== 2 || $rows['丙']['linked'] !== 0) {
    throw new RuntimeException('已关联项数应按每条获奖记录的匹配结果计算。');
}
if (XmuSeasonSummary::recipients([], ['assigned' => [], 'pending' => []]) !== []) {
    throw new RuntimeException('没有获奖记录时名单应为空。');
}
echo "获奖名单汇总检查通过。\n";
