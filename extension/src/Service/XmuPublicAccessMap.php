<?php declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter;
use Symfony\Component\Security\Http\AccessMapInterface;

#[AsDecorator('security.access_map')]
final class XmuPublicAccessMap implements AccessMapInterface
{
    public function __construct(private readonly AccessMapInterface $inner) {}

    public function getPatterns(Request $request): array
    {
        // 仅允许原本就在 /public 下的路由匿名访问，不能按 /team 等新前缀放行。
        if ($request->attributes->get('_xmu_public') === true) {
            return [[AuthenticatedVoter::PUBLIC_ACCESS], null];
        }
        return $this->inner->getPatterns($request);
    }
}
