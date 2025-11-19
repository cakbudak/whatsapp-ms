<?php

namespace App\Service;

use App\Entity\WhatsappMessage;
use App\Message\SendWhatsappMessage;
use App\Repository\WhatsappMessageRepository;
use App\Repository\WhatsappAccountRepository;
use App\Repository\WhatsappPhoneNumberRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Psr\Log\LoggerInterface;

class SendMessageService
{
    private WhatsappMessageRepository $messageRepository;
    private WhatsappAccountRepository $accountRepository;
    private WhatsappPhoneNumberRepository $phoneNumberRepository;
    private EntityManagerInterface $entityManager;
    private MessageBusInterface $bus;
    private LoggerInterface $logger;
    private string $appEnv;

    public function __construct(
        WhatsappMessageRepository $messageRepository,
        WhatsappAccountRepository $accountRepository,
        WhatsappPhoneNumberRepository $phoneNumberRepository,
        EntityManagerInterface $entityManager,
        MessageBusInterface $bus,
        LoggerInterface $logger,
        string $appEnv
    ) {
        $this->messageRepository = $messageRepository;
        $this->accountRepository = $accountRepository;
        $this->phoneNumberRepository = $phoneNumberRepository;
        $this->entityManager = $entityManager;
        $this->bus = $bus;
        $this->logger = $logger;
        $this->appEnv = $appEnv;
    }

    public function sendMessage(int $conversationId, string $body, int $teamId, string $to, string $type = 'text', ?array $payloadJson = null): WhatsappMessage
    {
        // Find account for this team
        $account = $this->accountRepository->findOneBy(['team_id' => $teamId, 'status' => 'active']);
        if (!$account) {
            $this->logger->error('No active WhatsApp account found for team: ' . $teamId);
            throw new \RuntimeException('No active WhatsApp account found for team: ' . $teamId);
        }

        // Find default phone number for this account
        $phoneNumber = $this->phoneNumberRepository->findOneBy([
            'whatsapp_account_id' => $account->getId(),
            'is_default' => true
        ]);

        if (!$phoneNumber) {
            // Fallback: Use any active phone number for this account
            $phoneNumber = $this->phoneNumberRepository->findOneBy([
                'whatsapp_account_id' => $account->getId(),
                'status' => 'active'
            ]);
        }

        if (!$phoneNumber) {
            $this->logger->error('No phone number found for account: ' . $account->getId());
            throw new \RuntimeException('No phone number found for account: ' . $account->getId());
        }

        $message = new WhatsappMessage();
        $message->setConversationId($conversationId);
        $message->setTeamId($teamId);
        $message->setDirection('OUTBOUND');
        $message->setType(strtoupper($type));
        $message->setMetaMessageId('temp_' . time() . '_' . rand(1000, 9999)); // Temporary ID
        $message->setBody($body);
        if ($payloadJson) {
            $message->setPayloadJson($payloadJson);
        }
        $message->setStatus('PENDING');
        $message->setSentAt(new \DateTime());

        $this->entityManager->persist($message);
        $this->entityManager->flush();

        // Dispatch message to the bus for async handling
        $this->bus->dispatch(new SendWhatsappMessage($message->getId()));

        $this->logger->info('Message dispatched to queue', ['message_id' => $message->getId()]);

        return $message;
    }
}
