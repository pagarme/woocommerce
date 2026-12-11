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
        Brain\Monkey\Functions\stubs(['wp_cache_delete' => true]);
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

    public function testExecuteWhenOutdatedShouldMigrateStoreVersionAndReleaseOwnLock()
    {
        Brain\Monkey\Functions\stubs(['get_option' => '']);
        $heldLock = null;
        Brain\Monkey\Functions\expect('add_option')
            ->once()
            ->with(self::LOCK_OPTION, Mockery::pattern('/^\d+:[0-9a-f]{16}$/'), '', false)
            ->andReturnUsing(function ($name, $value) use (&$heldLock) {
                $heldLock = $value;
                return true;
            });
        Brain\Monkey\Functions\expect('update_option')
            ->once()
            ->with(WCMP_OPTION_DB_VERSION, WCMP_VERSION, true);
        $deletedLocks = $this->wpdbDeletingLocksReturning(1);
        $migrator = $this->migratorExpectingExecutions(1);

        $migrator->executeWhenOutdated();

        $this->assertSame([$heldLock], $deletedLocks->values);
    }

    public function testExecuteWhenOutdatedShouldSkipWhenAnotherRequestHoldsTheLock()
    {
        Brain\Monkey\Functions\when('get_option')->alias(function ($name) {
            return $name === self::LOCK_OPTION ? time() . ':other' : '';
        });
        Brain\Monkey\Functions\expect('add_option')->once()->andReturn(false);
        Brain\Monkey\Functions\expect('update_option')->never();
        $deletedLocks = $this->wpdbDeletingLocksReturning(1);
        $migrator = $this->migratorExpectingExecutions(0);

        $migrator->executeWhenOutdated();

        $this->assertSame([], $deletedLocks->values);
    }

    public function testExecuteWhenOutdatedShouldTakeOverAnExpiredLock()
    {
        $expiredLock = (time() - 3600) . ':old';
        Brain\Monkey\Functions\when('get_option')->alias(function ($name) use ($expiredLock) {
            return $name === self::LOCK_OPTION ? $expiredLock : '';
        });
        $heldLock = null;
        $acquisitions = 0;
        Brain\Monkey\Functions\expect('add_option')
            ->twice()
            ->andReturnUsing(function ($name, $value) use (&$heldLock, &$acquisitions) {
                $heldLock = $value;
                return ++$acquisitions === 2;
            });
        Brain\Monkey\Functions\expect('update_option')
            ->once()
            ->with(WCMP_OPTION_DB_VERSION, WCMP_VERSION, true);
        $deletedLocks = $this->wpdbDeletingLocksReturning(1);
        $migrator = $this->migratorExpectingExecutions(1);

        $migrator->executeWhenOutdated();

        $this->assertSame([$expiredLock, $heldLock], $deletedLocks->values);
    }

    public function testExecuteWhenOutdatedShouldSkipWhenAnotherRequestTookOverTheExpiredLockFirst()
    {
        $expiredLock = (time() - 3600) . ':old';
        Brain\Monkey\Functions\when('get_option')->alias(function ($name) use ($expiredLock) {
            return $name === self::LOCK_OPTION ? $expiredLock : '';
        });
        Brain\Monkey\Functions\expect('add_option')->once()->andReturn(false);
        Brain\Monkey\Functions\expect('update_option')->never();
        $deletedLocks = $this->wpdbDeletingLocksReturning(0);
        $migrator = $this->migratorExpectingExecutions(0);

        $migrator->executeWhenOutdated();

        $this->assertSame([$expiredLock], $deletedLocks->values);
    }

    public function testExecuteWhenOutdatedShouldSkipMigrationWhenAnotherRequestMigratedWhileWaitingForTheLock()
    {
        $versionReads = 0;
        Brain\Monkey\Functions\when('get_option')->alias(function () use (&$versionReads) {
            return ++$versionReads === 1 ? '' : WCMP_VERSION;
        });
        $heldLock = null;
        Brain\Monkey\Functions\expect('add_option')
            ->once()
            ->andReturnUsing(function ($name, $value) use (&$heldLock) {
                $heldLock = $value;
                return true;
            });
        Brain\Monkey\Functions\expect('update_option')->never();
        $deletedLocks = $this->wpdbDeletingLocksReturning(1);
        $migrator = $this->migratorExpectingExecutions(0);

        $migrator->executeWhenOutdated();

        $this->assertSame([$heldLock], $deletedLocks->values);
    }

    public function testExecuteWhenOutdatedShouldReleaseLockAndKeepVersionWhenMigrationFails()
    {
        Brain\Monkey\Functions\stubs(['get_option' => '']);
        Brain\Monkey\Functions\expect('add_option')->once()->andReturn(true);
        Brain\Monkey\Functions\expect('update_option')->never();
        $deletedLocks = $this->wpdbDeletingLocksReturning(1);
        $migrator = Mockery::mock(Migrator::class)->makePartial();
        $migrator->shouldReceive('execute')->once()->andThrow(new Exception('migration failed'));

        try {
            $migrator->executeWhenOutdated();
            $this->fail('The migration failure should propagate.');
        } catch (Exception $exception) {
            $this->assertCount(1, $deletedLocks->values);
        }
    }

    /**
     * Fakes $wpdb->delete() and records the lock value of each delete.
     */
    private function wpdbDeletingLocksReturning(int $deletedRows): \stdClass
    {
        $deletedLocks = new \stdClass();
        $deletedLocks->values = [];
        $wpdb = Mockery::mock();
        $wpdb->options = 'wp_options';
        $wpdb->shouldReceive('delete')->andReturnUsing(
            function ($table, $where) use ($deletedLocks, $deletedRows) {
                $this->assertSame('wp_options', $table);
                $this->assertSame(self::LOCK_OPTION, $where['option_name']);
                $deletedLocks->values[] = $where['option_value'];
                return $deletedRows;
            }
        );
        $GLOBALS['wpdb'] = $wpdb;

        return $deletedLocks;
    }

    private function migratorExpectingExecutions(int $times)
    {
        $migrator = Mockery::mock(Migrator::class)->makePartial();
        $migrator->shouldReceive('execute')->times($times);

        return $migrator;
    }
}
