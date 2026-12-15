<?php
/**
 * @author      Open Source Team
 * @copyright   2022 Pagar.me (https://pagar.me)
 * @license     https://pagar.me Copyright
 *
 * @link        https://pagar.me
 */

declare( strict_types=1 );

namespace Woocommerce\Pagarme\DB\Migration;

use ReflectionClass;
use Woocommerce\Pagarme\DB\Migration\Migrations\MigrationVersion207;

defined( 'ABSPATH' ) || exit;

/**
 * Class Migrator
 * @package Woocommerce\Pagarme\DB\Migration
 */
class Migrator
{
    private const LOCK_OPTION = 'wcmp_db_migration_lock';

    private const LOCK_TTL_IN_SECONDS = 60;

    /**
     * Runs the migrations once per plugin version: only when the stored
     * database version differs from the plugin version, and only in one
     * request at a time. The version is stored after a successful run, so a
     * failed migration is retried on the next request.
     *
     * @throws \ReflectionException
     */
    public function executeWhenOutdated()
    {
        if ($this->isDatabaseUpToDate()) {
            return;
        }
        $lockValue = $this->newLockValue();
        if (!$this->acquireLock($lockValue)) {
            return;
        }
        try {
            if ($this->isDatabaseUpToDate()) {
                return;
            }
            $this->execute();
            update_option(WCMP_OPTION_DB_VERSION, WCMP_VERSION, true);
        } finally {
            $this->deleteLockHeldBy($lockValue);
        }
    }

    /**
     * Checked again after the lock is acquired: another request may have
     * finished the migration between the first check and the acquisition.
     */
    private function isDatabaseUpToDate(): bool
    {
        return get_option(WCMP_OPTION_DB_VERSION, '') === WCMP_VERSION;
    }

    /**
     * The lock value is "<timestamp>:<owner token>", so only the request that
     * created it can release it.
     */
    private function newLockValue(): string
    {
        return time() . ':' . bin2hex(random_bytes(8));
    }

    private function acquireLock(string $lockValue): bool
    {
        if (add_option(self::LOCK_OPTION, $lockValue, '', false)) {
            return true;
        }
        $currentLock = (string) get_option(self::LOCK_OPTION, '');
        if (!$this->isExpired($currentLock)) {
            return false;
        }

        return $this->deleteLockHeldBy($currentLock)
            && add_option(self::LOCK_OPTION, $lockValue, '', false);
    }

    private function isExpired(string $lockValue): bool
    {
        return time() - (int) $lockValue > self::LOCK_TTL_IN_SECONDS;
    }

    /**
     * Compare-and-delete in a single query: a request whose lock was already
     * taken over never removes the lock of the request that replaced it, and
     * of two requests taking over the same expired lock only one deletes it.
     */
    private function deleteLockHeldBy(string $lockValue): bool
    {
        global $wpdb;
        $deletedRows = $wpdb->delete(
            $wpdb->options,
            ['option_name' => self::LOCK_OPTION, 'option_value' => $lockValue]
        );
        wp_cache_delete(self::LOCK_OPTION, 'options');

        return $deletedRows === 1;
    }

    /**
     * Runs the migrations only when the stored database version differs
     * from the plugin version, so regular requests skip the migration work.
     *
     * @throws \ReflectionException
     */
    public function executeWhenOutdated()
    {
        if (get_option(WCMP_OPTION_DB_VERSION, '') === WCMP_VERSION) {
            return;
        }
        $this->execute();
        update_option(WCMP_OPTION_DB_VERSION, WCMP_VERSION, false);
    }

    /**
     * @throws \ReflectionException
     */
    public function execute()
    {
        $this->autoLoad();
        $migrationsClasses = $this->getMigrations();
        $this->sort($migrationsClasses);
        if (count($migrationsClasses)) {
            foreach ($migrationsClasses as $class) {
                /** @var MigrationInterface $migration */
                $migration = new $class;
                if ($migration->validate()) {
                    $migration->unregisterMigration($migration);
                }
                if ($migration->canApply($migration)) {
                    $migration->apply();
                    $migration->registerMigration($migration);
                }
            }
        }
    }

    public function autoLoad()
    {
        foreach(glob( __DIR__ . '/Migrations/*.php') as $file) {
            include_once($file);
        }
    }

    /**
     * @return array
     * @throws \ReflectionException
     */
    private function getMigrations()
    {
        $classes = get_declared_classes();
        $implements = [];
        foreach($classes as $klass) {
            $reflect = new ReflectionClass($klass);
            if($reflect->implementsInterface(MigrationInterface::class)) {
                $explodedFileName = explode(DIRECTORY_SEPARATOR, $reflect->getFileName());
                $implements[end($explodedFileName)] = $klass;
            }
        }
        return $implements;
    }

    /**
     * @param $migrationsClasses
     * @return void
     */
    private function sort(&$migrationsClasses)
    {
        if (is_array($migrationsClasses)) {
            ksort($migrationsClasses);
        }
    }
}
