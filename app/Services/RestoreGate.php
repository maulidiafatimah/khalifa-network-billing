<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

/**
 * Cross-process admission lock, separate from the business PDO transaction.
 * All web requests (including session handling) and WA worker ticks hold a
 * shared InnoDB row lock. An authenticated restore holds the exclusive lock.
 */
final class RestoreGate
{
    private const CONNECTION = 'khalifa_restore_guard';
    private ?PDO $pdo = null;
    private bool $exclusive = false;

    public function enabled(): bool
    {
        return (bool) config('khalifa_backup.allow_restore');
    }

    public function acquire(bool $exclusive = false): void
    {
        if (!$this->enabled()) {
            if ($exclusive) throw new RuntimeException('Restore belum diaktifkan.');
            return;
        }
        if ($this->pdo !== null) throw new RuntimeException('Restore gate already held.');
        $primary = DB::connection();
        // All participants must use the same primary MySQL server/database.
        if ($primary->getDriverName() !== 'mysql' || $primary->getConfig('read') || $primary->getConfig('write')) {
            throw new RuntimeException('Restore gate requires a single MySQL primary.');
        }
        $config = $primary->getConfig();
        $config['options'][PDO::ATTR_PERSISTENT] = false;
        config(['database.connections.'.self::CONNECTION => $config]);
        try {
            $this->pdo = DB::connection(self::CONNECTION)->getPdo();
            $this->pdo->exec('SET SESSION innodb_lock_wait_timeout=8');
            $this->pdo->beginTransaction();
            $sql = 'SELECT id FROM khalifa_restore_gate WHERE id=1 '.($exclusive ? 'FOR UPDATE' : 'FOR SHARE NOWAIT');
            // Read the row, not an aggregate, so InnoDB actually locks it.
            if ((int) $this->pdo->query($sql)->fetchColumn() !== 1) {
                throw new RuntimeException('Restore gate migration is missing.');
            }
            $this->exclusive = $exclusive;
        } catch (\Throwable $error) {
            $this->release();
            throw new RuntimeException('Restore gate unavailable.', 0, $error);
        }
    }

    public function assertExclusive(): void
    {
        if (!$this->enabled() || !$this->exclusive || !$this->pdo?->inTransaction()) {
            throw new RuntimeException('Exclusive restore gate is not held.');
        }
    }

    public function release(): void
    {
        $pdo = $this->pdo;
        $this->pdo = null;
        $this->exclusive = false;
        try {
            if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
        } catch (\Throwable) {
            // Closing the separate PDO also releases its server-side locks.
        } finally {
            DB::purge(self::CONNECTION);
        }
    }
}
