<?php

namespace App\Repository;

use App\Entity\WhatsappPhoneNumber;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WhatsappPhoneNumber>
 *
 * @method WhatsappPhoneNumber|null find($id, $lockMode = null, $lockVersion = null)
 * @method WhatsappPhoneNumber|null findOneBy(array $criteria, array $orderBy = null)
 * @method WhatsappPhoneNumber[]    findAll()
 * @method WhatsappPhoneNumber[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class WhatsappPhoneNumberRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WhatsappPhoneNumber::class);
    }

    public function findByMetaPhoneNumberId(string $metaPhoneNumberId): ?WhatsappPhoneNumber
    {
        return $this->createQueryBuilder('p')
            ->where('p.meta_phone_number_id = :metaPhoneNumberId')
            ->setParameter('metaPhoneNumberId', $metaPhoneNumberId)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
