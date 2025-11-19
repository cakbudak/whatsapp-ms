<?php

namespace App\Repository;

use App\Entity\WhatsappAccount;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WhatsappAccount>
 *
 * @method WhatsappAccount|null find($id, $lockMode = null, $lockVersion = null)
 * @method WhatsappAccount|null findOneBy(array $criteria, array $orderBy = null)
 * @method WhatsappAccount[]    findAll()
 * @method WhatsappAccount[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class WhatsappAccountRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WhatsappAccount::class);
    }

    public function findByPhoneNumberId(string $phoneNumberId): ?WhatsappAccount
    {
        return $this->createQueryBuilder('a')
            ->where('a.phone_number_id = :phoneNumberId')
            ->setParameter('phoneNumberId', $phoneNumberId)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
