<?php declare(strict_types=1);

namespace App\Form\Extension;

use App\Entity\Contest;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;

final class XmuContestChoiceExtension extends AbstractTypeExtension
{
    public static function getExtendedTypes(): iterable
    {
        return [EntityType::class];
    }

    // 兼容旧训练赛的组别后缀，只改展示文字，保留原名称、表单值和其他名称中的标点。
    public static function label(string $name): string
    {
        return preg_replace('/ · (Individual|Solo|Team|个人场|团队场)\z/u', '（$1）', $name) ?? $name;
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        if ($options['class'] !== Contest::class) {
            return;
        }
        foreach ($view->vars['choices'] as $choice) {
            if ($choice instanceof ChoiceView && is_string($choice->label)) {
                $choice->label = self::label($choice->label);
            }
        }
    }
}
