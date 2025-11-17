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
        if (!isset($webhookData['entry'])) {
            return;
        }

        foreach ($webhookData['entry'] as $entry) {
            if (!isset($entry['changes'])) {
                continue;
            }

            foreach ($entry['changes'] as $change) {
                if (!isset($change['value']['messages'])) {
                    continue;
                }

                foreach ($change['value']['messages'] as $msg) {
                    $message = new WhatsappMessage();
                    $message->setDirection('INBOUND');
                    $message->setType(strtoupper($msg['type']));
                    $message->setMetaMessageId($msg['id']);
                    $message->setStatus('RECEIVED');

                    // Assuming conversation_id and team_id are derived or set elsewhere
                    // For now, set defaults or handle accordingly
                    $message->setConversationId(1); // TODO: Map to actual conversation
                    $message->setTeamId(1); // TODO: Map to actual team

                    if ($msg['type'] === 'text') {
                        $message->setBody($msg['text']['body']);
                    } elseif ($msg['type'] === 'image') {
                        $message->setBody($msg['image']['caption'] ?? '');
                        $message->setPayloadJson($msg);
                    } else {
                        $message->setPayloadJson($msg);
                    }

                    $this->entityManager->persist($message);
                }
            }
        }

        $this->entityManager->flush();
    }
}
