<?php declare(strict_types=1);

namespace App\Service;

use Doctrine\DBAL\ArrayParameterType;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;

#[AsDecorator(decorates: EventLogService::class)]
final class XmuEventLogService extends EventLogService
{
    // 历史赛已从原生赛事 API 下线。赛后评测不应初始化、改写或发布正式比赛的事件流。
    public function log(string $type, mixed $dataIds, string $action, ?int $contestId = null,
                        ?string $json = null, mixed $ids = null, bool $checkEvents = true): void
    {
        $key = match ($type) {
            'submission', 'submissions' => ['s.submitid', ''],
            'judging', 'judgements' => ['j.judgingid', 'JOIN judging j ON j.submitid = s.submitid'],
            'judging_run', 'runs' => ['r.runid', 'JOIN judging j ON j.submitid = s.submitid JOIN judging_run r ON r.judgingid = j.judgingid'],
            default => null,
        };
        if ($key && $dataIds && $action !== self::ACTION_DELETE) {
            [$column, $join] = $key;
            $late = $this->em->getConnection()->fetchFirstColumn(
                "SELECT $column FROM submission s JOIN contest c ON c.cid = s.cid $join
                  WHERE $column IN (?) AND s.submittime >= c.endtime", [(array)$dataIds], [ArrayParameterType::INTEGER]
            );
            if ($late) {
                $dataIds = array_values(array_diff((array)$dataIds, $late));
                if (!$dataIds) {
                    return;
                }
            }
        }
        parent::log($type, $dataIds, $action, $contestId, $json, $ids, $checkEvents);
    }
}
