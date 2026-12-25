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
use Symfony\Component\Yaml\Yaml;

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

  /**
   * testTheListsOfPictosShareTheSessionOfTheBackOffice
   * The lists of austral/graphic-items-bundle are outside of the path of the back office.
   *
   * @return void
   */
  public function testTheListsOfPictosShareTheSessionOfTheBackOffice(): void
  {
    self::bootKernel();
    $map = self::getContainer()->get('security.firewall.map');
    self::assertInstanceOf(FirewallMap::class, $map);
    $config = $map->getFirewallConfig(Request::create('/graphic-items/libraries/custom.json'));

    self::assertSame('austral_graphic_items', $config?->getName());
    self::assertTrue($config->isSecurityEnabled());
    self::assertSame($map->getFirewallConfig(Request::create('/austral-admin'))?->getContext(), $config->getContext());
    self::assertNull($map->getFirewallConfig(Request::create('/graphic-items/icons.svg')), 'The files of the pictos stay public.');
  }

  /**
   * testTheContainersGetTheVariablesOfAustral
   *
   * @return void
   */
  public function testTheContainersGetTheVariablesOfAustral(): void
  {
    $environment = $this->compose()['services']['php']['environment'];

    self::assertSame('${AUSTRAL_HTTP_ENV:-prod}', $environment['AUSTRAL_HTTP_ENV'] ?? null);
    self::assertSame('${AUSTRAL_TWO_FACTOR_KEY:-}', $environment['AUSTRAL_TWO_FACTOR_KEY'] ?? null);
  }

  /**
   * testThePrivateFilesSurviveANewContainer
   * They are in a volume of the php container only, and never in the image.
   *
   * @return void
   */
  public function testThePrivateFilesSurviveANewContainer(): void
  {
    $compose = $this->compose();

    self::assertContains('storage:/home/www-data/website/storage', $compose['services']['php']['volumes']);
    self::assertArrayHasKey('storage', $compose['volumes']);
    self::assertStringNotContainsString('storage', implode(' ', $compose['services']['nginx']['volumes']));
    self::assertContains('/storage/', $this->lines('.dockerignore'));
    self::assertStringContainsString('chown -R www-data:www-data var public/uploads public/thumbnail storage', implode("\n", $this->lines('Dockerfile')));
  }

  /**
   * testTheProjectHasTheConfigurationOfItsTools
   *
   * @return void
   */
  public function testTheProjectHasTheConfigurationOfItsTools(): void
  {
    self::assertFileExists($this->path('phpstan.dist.neon'));
    self::assertContains('indent_size = 2', $this->lines('.editorconfig'));
    self::assertStringContainsString("->setIndent('  ')", implode("\n", $this->lines('.php-cs-fixer.dist.php')));
    self::assertFileDoesNotExist($this->path('CHANGELOG.md'), 'The changelog of the skeleton is not the one of the project.');
  }

  /**
   * compose
   *
   * @return array<string, mixed>
   */
  private function compose(): array
  {
    return Yaml::parseFile($this->path('compose.yaml'));
  }

  /**
   * lines
   *
   * @param string $file
   *
   * @return list<string>
   */
  private function lines(string $file): array
  {
    $lines = file($this->path($file), \FILE_IGNORE_NEW_LINES);
    self::assertIsArray($lines, $file);

    return $lines;
  }

  /**
   * path
   *
   * @param string $file
   *
   * @return string
   */
  private function path(string $file): string
  {
    return \dirname(__DIR__)."/{$file}";
  }
}
