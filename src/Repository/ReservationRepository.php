<?php

namespace App\Repository;

use App\Entity\Livre;
use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    public function findActiveForLivre(Livre $livre): ?Reservation
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.livre = :livre')
            ->andWhere('r.dateAnnulation IS NULL')
            ->andWhere('r.dateEmprunt IS NULL')
            ->andWhere('r.expireAt > :now')
            ->setParameter('livre', $livre)
            ->setParameter('now', new \DateTime())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findActiveForLivreAndUser(Livre $livre, User $user): ?Reservation
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.livre = :livre')
            ->andWhere('r.utilisateur = :user')
            ->andWhere('r.dateAnnulation IS NULL')
            ->andWhere('r.dateEmprunt IS NULL')
            ->andWhere('r.expireAt > :now')
            ->setParameter('livre', $livre)
            ->setParameter('user', $user)
            ->setParameter('now', new \DateTime())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
