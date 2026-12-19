<?php declare(strict_types=1);

namespace App\EventListener;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\{ExceptionEvent, RequestEvent};
use Symfony\Component\HttpKernel\EventListener\RouterListener;
use Symfony\Component\HttpKernel\Exception\{HttpException, MethodNotAllowedHttpException, NotFoundHttpException};

#[AsDecorator('router_listener')]
final class XmuErrorRouting implements EventSubscriberInterface
{
    public function __construct(
        private readonly RouterListener $inner,
        private readonly Security $security,
        private readonly RequestStack $requests,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return RouterListener::getSubscribedEvents();
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        try {
            $this->inner->onKernelRequest($event);
        } catch (NotFoundHttpException|MethodNotAllowedHttpException $error) {
            if (!$event->isMainRequest() || !$request->hasPreviousSession()
                || !in_array($request->getMethod(), ['GET', 'HEAD'], true)
                || $request->getPreferredFormat() !== 'html'
                || $this->security->getFirewallConfig($request)?->getName() !== 'main') {
                throw $error;
            }

            // 路由匹配先于会话认证。延后抛错，让导航读取正常认证的用户，访客仍可查看错误页。
            $request->attributes->add([
                '_route' => 'xmu_route_error',
                '_xmu_public' => true,
                '_controller' => static fn() => throw new HttpException(
                    $error->getStatusCode(), '', $error, $error->getHeaders()
                ),
            ]);
        }

        // Symfony 渲染错误页时会重建请求属性，账号菜单仍需主请求的参赛身份。
        if (!$event->isMainRequest() && $request->attributes->has('exception')) {
            $request->attributes->set('xmu', $this->requests->getMainRequest()?->attributes->get('xmu'));
        }
    }

    public function onKernelFinishRequest(): void
    {
        $this->inner->onKernelFinishRequest();
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $this->inner->onKernelException($event);
    }
}
