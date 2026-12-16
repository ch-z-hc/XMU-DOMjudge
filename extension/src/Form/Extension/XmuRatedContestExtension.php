<?php declare(strict_types=1);

namespace App\Form\Extension;

use App\Entity\Contest;
use App\Form\Type\ContestType;
use App\Utils\Utils;
use Doctrine\DBAL\Connection;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class XmuRatedContestExtension extends AbstractTypeExtension implements EventSubscriberInterface
{
    private const PENDING = '_xmu_rated_contest';

    public function __construct(
        private readonly Connection $db,
        private readonly RequestStack $requests,
        private readonly UrlGeneratorInterface $urls,
    ) {}

    public static function getExtendedTypes(): iterable
    {
        return [ContestType::class];
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => 'saveRatingChoice'];
    }

    private function declaredAt(int $cid): ?float
    {
        $time = $this->db->fetchOne('SELECT declared_at FROM xmu_rated_contest WHERE cid = ?', [$cid]);
        return $time === false ? null : (float)$time;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Contest|null $contest */
        $contest = $options['data'] ?? null;
        // 绑定表单前保存原始排期。即使临时关闭自动开赛，也不能绕过截止时间。
        $originalStart = $contest?->getStarttime(false) ?? INF;
        $locked = $originalStart <= Utils::now();
        $declared = $contest?->getCid() === null ? null : $this->declaredAt($contest->getCid());
        $rated = $declared !== null;
        $builder->add('xmuRated', CheckboxType::class, [
            'label' => '计入赛季积分',
            'help' => $locked ? '已到开赛时间，不能更改。' : null,
            'mapped' => false,
            'required' => false,
            'priority' => 10,
            'data' => $rated,
            'disabled' => $locked,
        ]);

        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event) use ($originalStart, $rated, $declared) {
            $form = $event->getForm();
            if (!$form->has('xmuRated') || !$form->isValid()) {
                return;
            }
            $newStart = $form->getData()->getStarttime(false);
            $now = Utils::now();
            if ($originalStart <= $now && $newStart > $now) {
                $form->get('starttimeString')->addError(new FormError('已到开赛时间，不能将比赛改到未来。'));
                return;
            }
            $choice = $form->get('xmuRated');
            if ($rated && $choice->getData() && $newStart <= $declared) {
                $form->get('starttimeString')->addError(new FormError('开赛时间必须晚于指定为积分赛的时间。'));
                return;
            }
            if ($choice->getData() === $rated) {
                return;
            }
            if ($newStart === null || min($originalStart, $newStart) <= $now) {
                $choice->addError(new FormError('只能在开赛前更改赛季积分设置。'));
                return;
            }
            $this->requests->getCurrentRequest()?->attributes->set(self::PENDING, [$form, min($originalStart, $newStart)]);
        }, -100);
    }

    public function saveRatingChoice(ResponseEvent $event): void
    {
        // 原控制器在表单验证后还要检查时区，并在新增比赛时分两次保存。
        $request = $event->getRequest();
        $response = $event->getResponse();
        $pending = $request->attributes->get(self::PENDING);
        if (!$event->isMainRequest() || !$pending || $response->getStatusCode() !== 302) {
            return;
        }
        [$form, $deadline] = $pending;
        $cid = $form->getData()->getCid();
        if (!$cid || !$form->isValid() ||
            $response->headers->get('Location') !== $this->urls->generate('jury_contest', ['contestId' => $cid])) {
            return;
        }
        $rated = $form->get('xmuRated')->getData();
        $this->db->transactional(function (Connection $db) use ($cid, $deadline, $rated, $request) {
            $start = $db->fetchOne('SELECT starttime FROM contest WHERE cid = ? FOR UPDATE', [$cid]);
            $now = Utils::now();
            if ($now >= min($deadline, (float)$start)) {
                $request->getSession()->getFlashBag()->add('danger', '已到开赛时间，赛季积分设置未更改。');
                return;
            }
            if (!$rated) {
                $db->delete('xmu_rated_contest', ['cid' => $cid]);
            } elseif ($this->declaredAt($cid) === null) {
                $db->insert('xmu_rated_contest', ['cid' => $cid, 'declared_at' => $now]);
            }
        });
    }
}
