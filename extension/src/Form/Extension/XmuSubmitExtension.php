<?php declare(strict_types=1);

namespace App\Form\Extension;

use App\Form\Type\SubmitProblemType;
use App\Service\DOMJudgeService;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\OptionsResolver\{Options, OptionsResolver};

final class XmuSubmitExtension extends AbstractTypeExtension
{
    public function __construct(private readonly DOMJudgeService $dj) {}

    public static function getExtendedTypes(): iterable
    {
        yield SubmitProblemType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        // 防止旧标签页将代码提交到其他账号或比赛。
        $resolver->setDefault('csrf_token_id', function (Options $options): string {
            $user = $this->dj->getUser();
            $team = $user?->getTeamId();
            $cid = $team ? $this->dj->getCurrentContest($team)?->getCid() : null;
            return sprintf('xmu_submit_%d_%d_%d', $user?->getUserid(), $team, $cid);
        });
        $resolver->setDefault('csrf_message', '提交页面已过期，请确认当前身份和比赛后重新提交。');
    }
}
