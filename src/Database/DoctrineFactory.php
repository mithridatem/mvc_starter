<?php

declare(strict_types=1);

namespace App\Database;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMSetup;
use InvalidArgumentException;

final class DoctrineFactory
{
    public static function create(): EntityManagerInterface
    {
        $root = dirname(__DIR__, 2);
        $dev = ($_ENV['APP_ENV'] ?? 'dev') !== 'prod';
        $config = ORMSetup::createAttributeMetadataConfiguration(
            paths: [$root . '/src/Entity'],
            isDevMode: $dev,
            proxyDir: $root . '/var/doctrine/proxies'
        );

        return new EntityManager(DriverManager::getConnection(self::parameters()), $config);
    }

    private static function parameters(): array
    {
        $driver = strtolower(trim($_ENV['DATABASE_DRIVER'] ?? 'mysql'));
        if ($driver === 'sqlite') {
            return ['driver' => 'pdo_sqlite', 'path' => Sqlite::path()];
        }

        if (!in_array($driver, ['mysql', 'pgsql'], true) || empty($_ENV['DATABASE_NAME'])) {
            throw new InvalidArgumentException('Vérifier DATABASE_DRIVER et DATABASE_NAME.');
        }
        $host = $_ENV['DATABASE_HOST'] ?? 'localhost';
        $port = $_ENV['DATABASE_PORT'] ?? '';
        if ($port === '' && substr_count($host, ':') === 1) {
            [$host, $port] = explode(':', $host, 2);
        }

        return [
            'driver' => 'pdo_' . $driver,
            'host' => $host,
            'port' => $port !== '' ? (int) $port : ($driver === 'mysql' ? 3306 : 5432),
            'dbname' => $_ENV['DATABASE_NAME'],
            'user' => $_ENV['DATABASE_USERNAME'] ?? '',
            'password' => $_ENV['DATABASE_PASSWORD'] ?? '',
            'charset' => $driver === 'mysql' ? 'utf8mb4' : 'UTF8',
        ];
    }
}
