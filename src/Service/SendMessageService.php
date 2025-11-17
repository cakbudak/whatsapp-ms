<?php

namespace App\Service;

use App\Entity\WhatsappMessage;
use App\Repository\WhatsappMessageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class SendMessageService
{
    private WhatsappMessageRepository $messageRepository;
    private EntityManagerInterface $entityManager;
    private HttpClientInterface $httpClient;
    private string $accessToken;
    private string $phoneNumberId;
    private string $appEnv;

    public function __construct(
        WhatsappMessageRepository $messageRepository,
        EntityManagerInterface $entityManager,
        HttpClientInterface $httpClient,
        string $whatsappAccessToken,
        string $whatsappPhoneNumberId,
        string $appEnv
    ) {
        $this->messageRepository = $messageRepository;
        $this->entityManager = $entityManager;
        $this->httpClient = $httpClient;
        $this->accessToken = $whatsappAccessToken;
        $this->phoneNumberId = $whatsappPhoneNumberId;
        $this->appEnv = $appEnv;
    }

    public function sendMessage(int $conversationId, string $body, int $teamId, string $to): WhatsappMessage
    {
        $message = new WhatsappMessage();
        $message->setConversationId($conversationId);
        $message->setTeamId($teamId);
        $message->setDirection('OUTBOUND');
        $message->setType('TEXT');
        $message->setMetaMessageId('temp_' . time() . '_' . rand(1000, 9999)); // Temporary ID
        $message->setBody($body);
        $message->setStatus('PENDING');
        $message->setSentAt(new \DateTime());

        $this->entityManager->persist($message);
        $this->entityManager->flush();

        // Create OutboxJob for processing
        $outboxJob = new \App\Entity\OutboxJob();
        $outboxJob->setMessageId($message->getId());
        $outboxJob->setAttempts(0);
        $outboxJob->setNextRunAt(new \DateTime());
        $outboxJob->setStatus('pending');

        $this->entityManager->persist($outboxJob);
        $this->entityManager->flush();

        return $message;
    }
}
