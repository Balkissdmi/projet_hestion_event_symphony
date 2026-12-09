<?php

namespace App\Repository;

use App\Entity\Participant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Participant>
 */
class ParticipantRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Participant::class);
    }

    public function recherche(?string $critere): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.event', 'e')
            ->where('p.nomParticipant LIKE :critere')
            ->orWhere('p.email LIKE :critere')
            ->orWhere('e.nomEvent LIKE :critere')
            ->setParameter('critere', '%' . ($critere ?? '') . '%')
            ->getQuery()
            ->getResult();
    }
}
