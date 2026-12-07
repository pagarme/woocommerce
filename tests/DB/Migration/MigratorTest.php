<?php

namespace Woocommerce\Pagarme\Tests\DB\Migration;

use Brain;
use Mockery;
use PHPUnit\Framework\TestCase;
use Woocommerce\Pagarme\DB\Migration\Migrator;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class MigratorTest extends TestCase
{
    private const DB_VERSION_OPTION = WCMP_OPTION_DB_VERSION;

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

    public function testExecuteWhenOutdatedShouldRunMigrationsAndStoreVersionWhenNeverMigrated()
    {
        Brain\Monkey\Functions\expect('get_option')
            ->once()
            ->with(self::DB_VERSION_OPTION, '')
            ->andReturn('');
        Brain\Monkey\Functions\expect('update_option')
            ->once()
            ->with(self::DB_VERSION_OPTION, WCMP_VERSION, false);
        $migrator = Mockery::mock(Migrator::class)->makePartial();
        $migrator->shouldReceive('execute')->once();

        $migrator->executeWhenOutdated();

        $this->addToAssertionCount(1);
    }

    public function testExecuteWhenOutdatedShouldRunMigrationsWhenStoredVersionIsOlder()
    {
        Brain\Monkey\Functions\stubs(['get_option' => '3.0.0']);
        Brain\Monkey\Functions\expect('update_option')
            ->once()
            ->with(self::DB_VERSION_OPTION, WCMP_VERSION, false);
        $migrator = Mockery::mock(Migrator::class)->makePartial();
        $migrator->shouldReceive('execute')->once();

        $migrator->executeWhenOutdated();

        $this->addToAssertionCount(1);
    }

    public function testExecuteWhenOutdatedShouldDoNothingWhenVersionIsCurrent()
    {
        Brain\Monkey\Functions\stubs(['get_option' => WCMP_VERSION]);
        Brain\Monkey\Functions\expect('update_option')->never();
        $migrator = Mockery::mock(Migrator::class)->makePartial();
        $migrator->shouldReceive('execute')->never();

        $migrator->executeWhenOutdated();

        $this->addToAssertionCount(1);
    }
}
