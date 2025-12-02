<?php

namespace App\Repository;

use App\Entity\ClientWebhook;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ClientWebhookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ClientWebhook::class);
    }

    /**
     * Find active webhooks for a team that subscribe to a specific event
     */
    public function findActiveByTeamAndEvent(int $teamId, string $event): array
    {
        $webhooks = $this->createQueryBuilder('w')
            ->where('w.team_id = :teamId')
            ->andWhere('w.is_active = true')
            ->setParameter('teamId', $teamId)
            ->getQuery()
            ->getResult();

        return array_filter($webhooks, function(ClientWebhook $webhook) use ($event) {
            $events = $webhook->getEvents();
            // Support "all" event to receive all notifications
            return in_array('all', $events, true) || in_array($event, $events, true);
        });
    }
}
