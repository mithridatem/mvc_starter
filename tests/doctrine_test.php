<?php

declare(strict_types=1);

use App\Entity\Note;
use App\Repository\NoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Mithridatem\Autowiring\Container;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$file = tempnam(sys_get_temp_dir(), 'mvc_orm_');
if ($file === false) {
    throw new RuntimeException('Fichier temporaire indisponible.');
}

try {
    $_ENV['APP_ENV'] = 'test';
    $_ENV['DATABASE_DRIVER'] = 'sqlite';
    $_ENV['DATABASE_PATH'] = $file;
    $container = (new Container())->load($root . '/config/service.php');
    $em = $container->get(EntityManagerInterface::class);
    if ($em !== $container->get(EntityManagerInterface::class)) {
        throw new RuntimeException('EntityManager non partagé.');
    }
    (new SchemaTool($em))->createSchema([$em->getClassMetadata(Note::class)]);
    $notes = $container->get(NoteRepository::class);
    $note = new Note('Brouillon');
    $notes->save($note);
    $id = $note->getId();
    $em->clear(); // Oblige Doctrine à relire la base.
    $stored = $notes->find($id);
    if ($stored === $note || $stored?->getTitle() !== 'Brouillon') {
        throw new RuntimeException('Échec de la relecture.');
    }
    $stored->rename('Version finale');
    $notes->save($stored);
    $em->clear();
    $updated = $notes->find($id);
    if ($updated?->getTitle() !== 'Version finale') {
        throw new RuntimeException('Échec de la modification.');
    }
    $notes->delete($updated);
    $em->clear();
    if ($notes->find($id) !== null) {
        throw new RuntimeException('Échec de la suppression.');
    }
    echo "Doctrine SQLite OK\n";
} finally {
    if (isset($em)) {
        $em->getConnection()->close();
    }
    unlink($file);
}
