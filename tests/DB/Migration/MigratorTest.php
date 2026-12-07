<?php

namespace Woocommerce\Pagarme\Tests\DB\Migration;

use Brain;
use Exception;
use Mockery;
use PHPUnit\Framework\TestCase;
use Woocommerce\Pagarme\DB\Migration\Migrator;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class MigratorTest extends TestCase
{
    private const LOCK_OPTION = 'wcmp_db_migration_lock';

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

    public function testExecuteWhenOutdatedShouldDoNothingWhenVersionIsCurrent()
    {
        Brain\Monkey\Functions\stubs(['get_option' => WCMP_VERSION]);
        Brain\Monkey\Functions\expect('add_option')->never();
        $migrator = $this->migratorExpectingExecutions(0);

        $migrator->executeWhenOutdated();

        $this->addToAssertionCount(1);
    }

    public function testExecuteWhenOutdatedShouldMigrateStoreVersionAndReleaseLock()
    {
        Brain\Monkey\Functions\stubs(['get_option' => '']);
        Brain\Monkey\Functions\expect('add_option')
            ->once()
            ->with(self::LOCK_OPTION, Mockery::type('int'), '', false)
            ->andReturn(true);
        Brain\Monkey\Functions\expect('update_option')
            ->once()
            ->with(WCMP_OPTION_DB_VERSION, WCMP_VERSION, true);
        Brain\Monkey\Functions\expect('delete_option')->once()->with(self::LOCK_OPTION);
        $migrator = $this->migratorExpectingExecutions(1);

        $migrator->executeWhenOutdated();

        $this->addToAssertionCount(1);
    }

    public function testExecuteWhenOutdatedShouldSkipWhenAnotherRequestHoldsTheLock()
    {
        Brain\Monkey\Functions\when('get_option')->alias(function ($name) {
            return $name === self::LOCK_OPTION ? time() : '';
        });
        Brain\Monkey\Functions\expect('add_option')->once()->andReturn(false);
        Brain\Monkey\Functions\expect('update_option')->never();
        Brain\Monkey\Functions\expect('delete_option')->never();
        $migrator = $this->migratorExpectingExecutions(0);

        $migrator->executeWhenOutdated();

        $this->addToAssertionCount(1);
    }

    public function testExecuteWhenOutdatedShouldTakeOverAnExpiredLock()
    {
        Brain\Monkey\Functions\when('get_option')->alias(function ($name) {
            return $name === self::LOCK_OPTION ? time() - 3600 : '';
        });
        Brain\Monkey\Functions\expect('add_option')->once()->andReturn(false);
        Brain\Monkey\Functions\expect('update_option')
            ->once()
            ->with(self::LOCK_OPTION, Mockery::type('int'), false);
        Brain\Monkey\Functions\expect('update_option')
            ->once()
            ->with(WCMP_OPTION_DB_VERSION, WCMP_VERSION, true);
        Brain\Monkey\Functions\expect('delete_option')->once()->with(self::LOCK_OPTION);
        $migrator = $this->migratorExpectingExecutions(1);

        $migrator->executeWhenOutdated();

        $this->addToAssertionCount(1);
    }

    public function testExecuteWhenOutdatedShouldReleaseLockAndKeepVersionWhenMigrationFails()
    {
        Brain\Monkey\Functions\stubs(['get_option' => '']);
        Brain\Monkey\Functions\expect('add_option')->once()->andReturn(true);
        Brain\Monkey\Functions\expect('update_option')->never();
        Brain\Monkey\Functions\expect('delete_option')->once()->with(self::LOCK_OPTION);
        $migrator = Mockery::mock(Migrator::class)->makePartial();
        $migrator->shouldReceive('execute')->once()->andThrow(new Exception('migration failed'));

        $this->expectException(Exception::class);

        $migrator->executeWhenOutdated();
    }

    private function migratorExpectingExecutions(int $times)
    {
        $migrator = Mockery::mock(Migrator::class)->makePartial();
        $migrator->shouldReceive('execute')->times($times);

        return $migrator;
    }
}
