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

    private const LOCK_TTL_IN_SECONDS = 300;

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
        if (get_option(WCMP_OPTION_DB_VERSION, '') === WCMP_VERSION) {
            return;
        }
        if (!$this->acquireLock()) {
            return;
        }
        try {
            $this->execute();
            update_option(WCMP_OPTION_DB_VERSION, WCMP_VERSION, true);
        } finally {
            delete_option(self::LOCK_OPTION);
        }
    }

    private function acquireLock(): bool
    {
        if (add_option(self::LOCK_OPTION, time(), '', false)) {
            return true;
        }
        $lockedAt = (int) get_option(self::LOCK_OPTION, 0);
        if (time() - $lockedAt <= self::LOCK_TTL_IN_SECONDS) {
            return false;
        }
        update_option(self::LOCK_OPTION, time(), false);

        return true;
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
