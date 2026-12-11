<?php

namespace App\Infrastructure\Database;

use Illuminate\Database\Connectors\PostgresConnector;
use PDO;

final class FpmPostgresConnector extends PostgresConnector
{
    public function createConnection($dsn, array $config, array $options): PDO
    {
        if (($config['name'] ?? null) !== 'pgsql' || empty($config['fpm_reuse'])) {
            return parent::createConnection($dsn, $config, $options);
        }

        $options[PDO::ATTR_PERSISTENT] = 'kolabriva-fpm-runtime';
        $pdo = parent::createConnection($dsn, $config, $options);
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // Clear previous request settings, role, temporary objects and advisory locks before Laravel configures the session.
        $pdo->exec('DISCARD ALL');

        return $pdo;
    }
}
