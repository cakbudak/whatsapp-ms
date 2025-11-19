<?php

namespace App\Repository;

use App\Entity\WhatsappMessage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WhatsappMessage>
 */
class WhatsappMessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WhatsappMessage::class);
    }

    // Add custom methods here
    public function findByConversation(int $conversationId): array
    {
        return $this->findBy(['conversation_id' => $conversationId]);
    }

    /**
     * Find messages with ID greater than the given ID
     * @return WhatsappMessage[]
     */
    public function findSinceId(int $sinceId, ?int $teamId = null, ?int $conversationId = null): array
    {
        $qb = $this->createQueryBuilder('m')
            ->where('m.id > :sinceId')
            ->setParameter('sinceId', $sinceId)
            ->orderBy('m.id', 'ASC');

        if ($teamId !== null) {
            $qb->andWhere('m.team_id = :teamId')
               ->setParameter('teamId', $teamId);
        }

        if ($conversationId !== null) {
            $qb->andWhere('m.conversation_id = :conversationId')
               ->setParameter('conversationId', $conversationId);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Get the last (highest) message ID
     */
    public function getLastId(?int $teamId = null): ?int
    {
        $qb = $this->createQueryBuilder('m')
            ->select('MAX(m.id)');

        if ($teamId !== null) {
            $qb->where('m.team_id = :teamId')
               ->setParameter('teamId', $teamId);
        }

        return $qb->getQuery()->getSingleScalarResult();
    }
}
