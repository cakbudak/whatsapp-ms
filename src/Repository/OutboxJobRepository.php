<?php

namespace App\Repository;

use App\Entity\OutboxJob;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OutboxJob>
 *
 * @method OutboxJob|null find($id, $lockMode = null, $lockVersion = null)
 * @method OutboxJob|null findOneBy(array $criteria, array $orderBy = null)
 * @method OutboxJob[]    findAll()
 * @method OutboxJob[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OutboxJobRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OutboxJob::class);
    }

//    /**
//     * @return OutboxJob[] Returns an array of OutboxJob objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('o')
//            ->andWhere('o.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('o.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?OutboxJob
//    {
//        return $this->createQueryBuilder('o')
//            ->andWhere('o.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
