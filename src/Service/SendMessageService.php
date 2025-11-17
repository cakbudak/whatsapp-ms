<?php

namespace App\Service;

use App\Entity\WhatsappMessage;
use App\Repository\WhatsappMessageRepository;
use Doctrine\ORM\EntityManagerInterface;

class SendMessageService
{
    private WhatsappMessageRepository $messageRepository;
    private EntityManagerInterface $entityManager;

    public function __construct(WhatsappMessageRepository $messageRepository, EntityManagerInterface $entityManager)
    {
        $this->messageRepository = $messageRepository;
        $this->entityManager = $entityManager;
    }

    public function sendMessage(int $conversationId, string $body, int $teamId): WhatsappMessage
    {
        // TODO: Integrate with Meta WhatsApp API
        $message = new WhatsappMessage();
        $message->setConversationId($conversationId);
        $message->setTeamId($teamId);
        $message->setDirection('OUTBOUND');
        $message->setType('TEXT');
        $message->setBody($body);
        $message->setStatus('SENT');
        $message->setSentAt(new \DateTime());

        $this->entityManager->persist($message);
        $this->entityManager->flush();

        return $message;
    }
}
