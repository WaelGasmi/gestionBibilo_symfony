<?php

namespace App\Repository;

use App\Entity\Emprunt;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Emprunt>
 */
class EmpruntRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Emprunt::class);
    }

    /**
     * @return Emprunt[]
     */
    public function findNonRetournes(): array
    {
        return $this->createQueryBuilder('e')
            ->addSelect('u', 'l')
            ->join('e.utilisateur', 'u')
            ->join('e.livre', 'l')
            ->andWhere('e.dateRetour IS NULL')
            ->orderBy('e.dateEmprunt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Emprunt[]
     */
    public function findAllWithDetails(): array
    {
        return $this->createQueryBuilder('e')
            ->addSelect('u', 'l')
            ->join('e.utilisateur', 'u')
            ->join('e.livre', 'l')
            ->orderBy('e.dateEmprunt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
