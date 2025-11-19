<?php

namespace App\Repository;

use App\Entity\WhatsappConversation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WhatsappConversation>
 *
 * @method WhatsappConversation|null find($id, $lockMode = null, $lockVersion = null)
 * @method WhatsappConversation|null findOneBy(array $criteria, array $orderBy = null)
 * @method WhatsappConversation[]    findAll()
 * @method WhatsappConversation[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class WhatsappConversationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WhatsappConversation::class);
    }

//    /**
//     * @return WhatsappConversation[] Returns an array of WhatsappConversation objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('w')
//            ->andWhere('w.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('w.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?WhatsappConversation
//    {
//        return $this->createQueryBuilder('w')
//            ->andWhere('w.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }

    /**
     * Find conversations with ID greater than the given ID
     * @return WhatsappConversation[]
     */
    public function findSinceId(int $sinceId, ?int $teamId = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->where('c.id > :sinceId')
            ->setParameter('sinceId', $sinceId)
            ->orderBy('c.id', 'ASC');

        if ($teamId !== null) {
            $qb->andWhere('c.team_id = :teamId')
               ->setParameter('teamId', $teamId);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Get the last (highest) conversation ID
     */
    public function getLastId(?int $teamId = null): ?int
    {
        $qb = $this->createQueryBuilder('c')
            ->select('MAX(c.id)');

        if ($teamId !== null) {
            $qb->where('c.team_id = :teamId')
               ->setParameter('teamId', $teamId);
        }

        return $qb->getQuery()->getSingleScalarResult();
    }
}
