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
}
