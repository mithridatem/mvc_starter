<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Note;
use Doctrine\ORM\EntityManagerInterface;

final readonly class NoteRepository
{
    public function __construct(private EntityManagerInterface $em) {}

    public function find(int $id): ?Note
    {
        return $this->em->find(Note::class, $id);
    }

    public function save(Note $note): void
    {
        $this->em->persist($note);
        $this->em->flush();
    }

    public function delete(Note $note): void
    {
        $this->em->remove($note);
        $this->em->flush();
    }
}
