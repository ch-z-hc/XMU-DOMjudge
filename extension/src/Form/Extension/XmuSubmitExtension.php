<?php declare(strict_types=1);

namespace App\Form\Extension;

use App\Form\Type\SubmitProblemType;
use App\Service\{DOMJudgeService, XmuJudgeStatus};
use Symfony\Component\Form\{AbstractTypeExtension, FormInterface, FormView};
use Symfony\Component\OptionsResolver\{Options, OptionsResolver};

final class XmuSubmitExtension extends AbstractTypeExtension
{
    public function __construct(
        private readonly DOMJudgeService $dj,
        private readonly XmuJudgeStatus $judge,
    ) {}

    public static function getExtendedTypes(): iterable
    {
        yield SubmitProblemType::class;
    }

    // 比赛和补题共用提交表单。只改选项文字，保留语言 ID 和文件扩展名。
    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $labels = $this->judge->languageLabels();
        foreach ($view['language']->vars['choices'] as $choice) {
            if (isset($labels[$choice->value])) {
                $choice->label = $labels[$choice->value];
            }
        }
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
