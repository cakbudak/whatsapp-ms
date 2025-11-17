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
}
