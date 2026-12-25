<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Entity;
use App\Entity\User;
use Doctrine\DBAL\Exception as DatabaseException;
use Doctrine\ORM\EntityManagerInterface;

final readonly class UserRepository
{
    public function __construct(private EntityManagerInterface $em) {}

    public function find(int $id): ?User
    {
        return $this->em->find(User::class, $id);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    /** @return list<array{id_user: int, firstname: string, lastname: string, email: string, img_profil: ?string}> */
    public function findAll(): array
    {
        // Projeter uniquement les données publiques, sans charger les empreintes.
        return $this->em->createQueryBuilder()
            ->select('u.id AS id_user', 'u.firstname', 'u.lastname', 'u.email', 'u.imgProfil AS img_profil')
            ->from(User::class, 'u')
            ->orderBy('u.id', 'ASC')
            ->getQuery()
            ->getArrayResult();
    }

    public function create(Entity $entity): ?User
    {
        if (!$entity instanceof User) {
            throw new \InvalidArgumentException('UserRepository attend une entité User.');
        }

        try {
            $this->em->persist($entity);
            $this->em->flush();
        } catch (DatabaseException) {
            // Le service traduit l'échec en message générique pour le formulaire.
            return null;
        }

        return $entity;
    }
}
