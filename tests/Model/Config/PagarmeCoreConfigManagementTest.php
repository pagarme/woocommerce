<?php

namespace Woocommerce\Pagarme\Tests\Model\Config;

use Brain;
use Mockery;
use Pagarme\Core\Kernel\Aggregates\Configuration;
use Pagarme\Core\Kernel\Repositories\ConfigurationRepository;
use PHPUnit\Framework\TestCase;
use Woocommerce\Pagarme\Concrete\WoocommerceCoreSetup;
use Woocommerce\Pagarme\Model\Config;
use Woocommerce\Pagarme\Model\Config\PagarmeCoreConfigManagement;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class PagarmeCoreConfigManagementTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();
        Brain\Monkey\setUp();
    }

    public function tearDown(): void
    {
        Mockery::close();
        Brain\Monkey\tearDown();
        parent::tearDown();
    }

    public function testUpdateShouldLoadTheModuleConfigurationWhenNothingLoadedItBefore()
    {
        $moduleConfig = null;
        $coreSetup = Mockery::mock('alias:' . WoocommerceCoreSetup::class);
        $coreSetup->shouldReceive('bootstrap')->andReturnUsing(function () use (&$moduleConfig) {
            $moduleConfig = $moduleConfig ?? new Configuration();
        });
        $coreSetup->shouldReceive('reloadModuleConfigurationData');
        $coreSetup->shouldReceive('getModuleConfiguration')->andReturnUsing(function () use (&$moduleConfig) {
            return $moduleConfig;
        });
        $repository = Mockery::mock('overload:' . ConfigurationRepository::class);
        $repository->shouldReceive('save')->once()->with(Mockery::type(Configuration::class));
        $config = Mockery::mock(Config::class);
        $config->shouldReceive('getData')->andReturn(['enabled' => true]);

        (new PagarmeCoreConfigManagement())->update($config);

        $this->assertTrue($moduleConfig->isEnabled());
    }
}
