<?php

declare(strict_types=1);

use App\DTO\LoginInput;
use App\DTO\RegisterUserInput;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\LoginService;
use App\Service\UserService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Mithridatem\Autowiring\Container;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

function checkOrm(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

// Le test local ignore .env. Seule la CI utilise ses bases MySQL dédiées.
$mysql = getenv('GITHUB_ACTIONS') === 'true' && in_array('--mysql', $argv, true);
$file = null;
$_ENV['APP_ENV'] = 'test';
if ($mysql) {
    $_ENV['DATABASE_DRIVER'] = 'mysql';
    $_ENV['DATABASE_HOST'] = '127.0.0.1';
    $_ENV['DATABASE_PORT'] = '3306';
    $_ENV['DATABASE_USERNAME'] = 'root';
    $_ENV['DATABASE_PASSWORD'] = getenv('MYSQL_PWD');
    $_ENV['DATABASE_NAME'] = in_array('--legacy', $argv, true) ? 'mvc_user_legacy' : 'mvc_user_orm';
} else {
    $file = tempnam(sys_get_temp_dir(), 'mvc_orm_');
    checkOrm($file !== false, 'Fichier temporaire indisponible.');
    $_ENV['DATABASE_DRIVER'] = 'sqlite';
    $_ENV['DATABASE_PATH'] = $file;
}

try {
    $container = (new Container())->load($root . '/config/service.php');
    $em = $container->get(EntityManagerInterface::class);
    checkOrm($em === $container->get(EntityManagerInterface::class), 'EntityManager non partagé.');
    $metadata = $em->getMetadataFactory()->getAllMetadata();
    checkOrm(count($metadata) === 1 && $metadata[0]->getName() === User::class, 'Mapping User attendu.');
    if (!$mysql) {
        (new SchemaTool($em))->createSchema($metadata);
    }

    $users = $container->get(UserRepository::class);
    $registration = $container->get(UserService::class);
    $login = $container->get(LoginService::class);
    $email = 'ada@example.test';
    $password = 'Exemple123!';
    $input = new RegisterUserInput('Ada', 'Lovelace', $email, $password, $password);
    checkOrm(isset($registration->register($input)['success']), 'Inscription impossible.');
    $em->clear();
    checkOrm(isset($registration->register($input)['errors']), 'Doublon accepté.');
    checkOrm(isset($login->login(new LoginInput($email, 'incorrect'))['errors']), 'Mot de passe invalide accepté.');
    $user = $login->login(new LoginInput($email, $password))['user'] ?? null;
    checkOrm($user instanceof User && $user->getId() !== null, 'Connexion impossible.');
    checkOrm($user->getGrant() === 'ROLE_USER' && $user->getHashPassword() !== $password, 'Compte incorrect.');
    checkOrm($user->getCreatedAt() instanceof DateTimeImmutable && $user->getUpdatedAt() === null, 'Dates incorrectes.');
    $id = $user->getId();
    $user->setLastname('Byron')->setImgProfil('ada.png')->setUpdatedAt(new DateTimeImmutable());
    $em->flush();
    $em->clear();
    $stored = $users->find($id);
    checkOrm($stored?->getLastname() === 'Byron' && $stored->getUpdatedAt() instanceof DateTimeImmutable, 'Modification perdue.');
    $rows = $users->findAll();
    checkOrm(count($rows) === 1 && $rows[0] == [
        'id_user' => $id, 'firstname' => 'Ada', 'lastname' => 'Byron',
        'email' => $email, 'img_profil' => 'ada.png',
    ], 'Projection publique incorrecte.');
    $em->remove($stored);
    $em->flush();
    $em->clear();
    checkOrm($users->find($id) === null, 'Échec de suppression.');
    echo "Doctrine User OK\n";
} finally {
    if (isset($em)) {
        $em->getConnection()->close();
    }
    if ($file !== null) {
        unlink($file);
    }
}
