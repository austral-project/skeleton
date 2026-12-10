<?php

/*
 * This file is part of the Austral Skeleton package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\SecurityBundle\Security\FirewallMap;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouterInterface;

/**
 * Smoke test of a project created from the skeleton (composer create-project): the Austral bundles are registered
 * by their recipes, the container compiles, and the routes of the back office exist. No database is needed.
 */
final class SkeletonTest extends KernelTestCase
{
  /**
   * testTheAustralBundlesAreRegistered
   *
   * @return void
   */
  public function testTheAustralBundlesAreRegistered(): void
  {
    $bundles = array_keys(self::bootKernel()->getBundles());
    foreach (['AustralAdminBundle', 'AustralSecurityBundle', 'AustralDesignBundle', 'AustralLogBundle', 'AustralEmailBundle', 'AustralCacheBundle', 'AustralDomainBundle'] as $bundle)
    {
      self::assertContains($bundle, $bundles, "{$bundle} is registered by its recipe.");
    }
  }

  /**
   * testTheRoutesOfTheBackOfficeExist
   *
   * @return void
   */
  public function testTheRoutesOfTheBackOfficeExist(): void
  {
    self::bootKernel();
    $router = self::getContainer()->get('router');
    self::assertInstanceOf(RouterInterface::class, $router);
    $routes = $router->getRouteCollection();
    foreach (['austral_admin_index', 'austral_admin_security_login', 'austral_admin_security_logout'] as $name)
    {
      self::assertNotNull($routes->get($name), "Route {$name}.");
    }
    self::assertStringStartsWith('/austral-admin', $router->generate('austral_admin_security_login'));
  }

  /**
   * testTheBackOfficeIsBehindItsFirewall
   *
   * @return void
   */
  public function testTheBackOfficeIsBehindItsFirewall(): void
  {
    self::bootKernel();
    $map = self::getContainer()->get('security.firewall.map');
    self::assertInstanceOf(FirewallMap::class, $map);
    foreach (['/austral-admin', '/austral-admin/login'] as $path)
    {
      self::assertSame('austral_admin', $map->getFirewallConfig(Request::create($path))?->getName(), "Firewall of {$path} (config/packages/security.yaml).");
    }
  }
}
