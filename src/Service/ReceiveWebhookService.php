<?php

namespace App\Service;

use App\Entity\WhatsappMessage;
use App\Repository\WhatsappMessageRepository;
use Doctrine\ORM\EntityManagerInterface;

class ReceiveWebhookService
{
    private WhatsappMessageRepository $messageRepository;
    private EntityManagerInterface $entityManager;

    public function __construct(WhatsappMessageRepository $messageRepository, EntityManagerInterface $entityManager)
    {
        $this->messageRepository = $messageRepository;
        $this->entityManager = $entityManager;
    }

    public function processIncomingMessage(array $webhookData): void
    {
        // TODO: Parse webhook data and create/update entities
        // For example, create WhatsappMessage for inbound
        $message = new WhatsappMessage();
        // Set properties from webhookData
        $message->setDirection('INBOUND');
        // etc.

        $this->entityManager->persist($message);
        $this->entityManager->flush();
    }
}
