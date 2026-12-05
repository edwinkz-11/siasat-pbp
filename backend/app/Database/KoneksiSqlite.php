<?php

namespace App\Database;

use Illuminate\Database\SQLiteConnection;
use Throwable;

/**
 * Laravel baru menghormati transaction_mode mulai PHP 8.4. Di bawahnya transaksi selalu DEFERRED,
 * sehingga dua permintaan yang membaca lalu menulis bisa saling mengunci dan langsung galat.
 */
class KoneksiSqlite extends SQLiteConnection
{
    protected function executeBeginTransactionStatement()
    {
        parent::executeBeginTransactionStatement();

        if (PHP_VERSION_ID >= 80400 || strtoupper((string) $this->getConfig('transaction_mode')) !== 'IMMEDIATE') {
            return;
        }

        // PDO tetap mencatat ada transaksi; isinya diganti dengan yang langsung memegang kunci tulis.
        $pdo = $this->getPdo();
        $pdo->exec('ROLLBACK');

        try {
            $pdo->exec('BEGIN IMMEDIATE');
        } catch (Throwable $galat) {
            $pdo->exec('BEGIN');
            $pdo->rollBack();

            throw $galat;
        }
    }
}
