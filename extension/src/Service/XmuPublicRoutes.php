<?php declare(strict_types=1);

namespace App\Service;

use Symfony\Bundle\FrameworkBundle\Routing\RouteLoaderInterface;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\Routing\RouteCollection;

final class XmuPublicRoutes implements RouteLoaderInterface
{
    public function __invoke(LoaderInterface $loader): RouteCollection
    {
        $routes = $loader->load('kernel::loadRoutes', 'service');
        // 保留原路由名、参数限制和 HTTP 方法，Twig、登录回跳和控制器共用新地址。
        foreach ($routes->all() as $name => $route) {
            $path = $route->getPath();
            if ($path !== '/public' && !str_starts_with($path, '/public/')) {
                continue;
            }

            // DOMjudge 将 /public 和 /public/scoreboard 指向同一个榜单。
            if ($name === 'app_public_scoreboard') {
                $routes->addAlias($name, 'public_index');
                continue;
            }
            $route->setPath($path === '/public' ? '/scoreboard' : substr($path, strlen('/public')));
            $route->setDefault('_xmu_public', true);
        }
        return $routes;
    }
}
