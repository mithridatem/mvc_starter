<?php

declare(strict_types=1);

// Regression for S-01 and F-01 (no database service required).
// Run: php tests/security/reproduce_repository_leak.php
require dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Entity\User;
use App\Repository\UserRepository;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception as DatabaseException;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;

function verifyRepository(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

// Le schéma absent provoque une vraie erreur DBAL sur chaque lecture.
$em = new EntityManager(
    DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]),
    ORMSetup::createAttributeMetadataConfiguration([dirname(__DIR__, 2) . '/src/Entity'], true)
);
$repository = new UserRepository($em);
foreach (['find' => static fn () => $repository->find(1), 'findAll' => static fn () => $repository->findAll()] as $name => $call) {
    ob_start();
    $exception = null;
    try {
        $call();
    } catch (DatabaseException $caught) {
        $exception = $caught;
    } finally {
        $output = (string) ob_get_clean();
    }

    verifyRepository($exception instanceof DatabaseException, "$name must propagate DBAL errors.");
    verifyRepository($output === '', "$name exposed a DBAL exception in the HTTP output.");
}

$base = [
    'firstname' => 'Ada',
    'lastname' => 'Lovelace',
    'email' => 'ada@example.test',
    'hash_password' => 'hash',
    'created_at' => '2026-11-06 12:30:00',
];
$user = User::hydrate($base + ['updated_at' => '2026-11-07 12:00:00']);
verifyRepository($user->getCreatedAt() instanceof DateTimeImmutable, 'created_at must be a date object.');
verifyRepository($user->getCreatedAt()->format('Y-m-d H:i:s') === $base['created_at'], 'created_at changed.');
verifyRepository($user->getUpdatedAt() instanceof DateTimeImmutable, 'updated_at must be a date object.');
verifyRepository($user->getUpdatedAt()->format('Y-m-d H:i:s') === '2026-11-07 12:00:00', 'updated_at changed.');

$user = User::hydrate($base + ['updated_at' => null]);
verifyRepository($user->getUpdatedAt() === null, 'Nullable updated_at must remain null.');

try {
    User::hydrate($base + ['updated_at' => ['bad-data']]);
    throw new RuntimeException('Invalid updated_at type should have failed.');
} catch (UnexpectedValueException $expected) {
    // Malformed database records must not be silently accepted.
}

echo "Repository confidentiality and SQL date hydration: OK\n";
