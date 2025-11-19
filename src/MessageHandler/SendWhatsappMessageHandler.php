<?php

namespace App\MessageHandler;

use App\Entity\WhatsappMessage;
use App\Message\SendWhatsappMessage;
use App\Repository\WhatsappAccountRepository;
use App\Repository\WhatsappPhoneNumberRepository;
use App\Service\WebhookNotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AsMessageHandler]
class SendWhatsappMessageHandler
{
    private WhatsappAccountRepository $accountRepository;
    private WhatsappPhoneNumberRepository $phoneNumberRepository;
    private WebhookNotificationService $webhookNotificationService;
    private EntityManagerInterface $entityManager;
    private HttpClientInterface $httpClient;
    private LoggerInterface $logger;
    private string $appEnv;

    public function __construct(
        WhatsappAccountRepository $accountRepository,
        WhatsappPhoneNumberRepository $phoneNumberRepository,
        WebhookNotificationService $webhookNotificationService,
        EntityManagerInterface $entityManager,
        HttpClientInterface $httpClient,
        LoggerInterface $logger,
        string $appEnv = 'prod'
    ) {
        $this->accountRepository = $accountRepository;
        $this->phoneNumberRepository = $phoneNumberRepository;
        $this->webhookNotificationService = $webhookNotificationService;
        $this->entityManager = $entityManager;
        $this->httpClient = $httpClient;
        $this->logger = $logger;
        $this->appEnv = $appEnv;
    }

    public function __invoke(SendWhatsappMessage $message)
    {
        $whatsappMessage = $this->entityManager->getRepository(WhatsappMessage::class)->find($message->getMessageId());

        if (!$whatsappMessage) {
            $this->logger->error('Message not found during handling', ['message_id' => $message->getMessageId()]);
            return;
        }

        if ($whatsappMessage->getStatus() === 'SENT') {
            $this->logger->info('Message already sent, skipping', ['message_id' => $message->getMessageId()]);
            return;
        }

        // Get recipient from conversation -> contact
        $conversation = $this->entityManager->getRepository(\App\Entity\WhatsappConversation::class)->find($whatsappMessage->getConversationId());
        if (!$conversation) {
            $this->logger->error('Conversation not found', ['conversation_id' => $whatsappMessage->getConversationId()]);
            // We might want to fail here, but for now let's just log
            return;
        }

        $contact = $this->entityManager->getRepository(\App\Entity\WhatsappContact::class)->find($conversation->getContactId());
        if (!$contact) {
            $this->logger->error('Contact not found', ['contact_id' => $conversation->getContactId()]);
            return;
        }
        $to = $contact->getWaId();
        $teamId = $whatsappMessage->getTeamId();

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

        $phoneNumberId = $phoneNumber->getMetaPhoneNumberId();
        $accessToken = $account->getAccessToken();
        $type = strtolower($whatsappMessage->getType());
        $body = $whatsappMessage->getBody();
        $payloadJson = $whatsappMessage->getPayloadJson();

        if ($this->appEnv === 'dev') {
            // Simulate sending in dev mode
            $whatsappMessage->setMetaMessageId('dev_' . time());
            $whatsappMessage->setStatus('SENT');
            $this->entityManager->flush();

            $this->logger->info('DEV: Simulated message send', [
                'message_id' => $whatsappMessage->getId(),
                'to' => $to,
                'phone_number_id' => $phoneNumberId
            ]);
            return;
        }

        try {
            $requestData = [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => $type,
            ];

            if ($type === 'text') {
                $requestData['text'] = ['body' => $body];
            } elseif ($payloadJson) {
                $requestData = array_merge($requestData, $payloadJson);
            }

            $response = $this->httpClient->request('POST', "https://graph.facebook.com/v18.0/{$phoneNumberId}/messages", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Content-Type' => 'application/json',
                ],
                'json' => $requestData,
            ]);

            $data = $response->toArray();
            if (isset($data['messages'][0]['id'])) {
                $whatsappMessage->setMetaMessageId($data['messages'][0]['id']);
                $whatsappMessage->setStatus('SENT');

                $this->entityManager->flush();

                $this->logger->info('Message sent successfully', [
                    'message_id' => $whatsappMessage->getId(),
                    'meta_message_id' => $data['messages'][0]['id'],
                    'phone_number_id' => $phoneNumberId
                ]);

                // Notify client webhook
                try {
                    $this->webhookNotificationService->notify($teamId, 'message.sent', [
                        'message_id' => $whatsappMessage->getId(),
                        'conversation_id' => $whatsappMessage->getConversationId(),
                        'to' => $to,
                        'type' => $whatsappMessage->getType(),
                        'body' => $whatsappMessage->getBody(),
                        'status' => $whatsappMessage->getStatus(),
                        'meta_message_id' => $whatsappMessage->getMetaMessageId(),
                        'timestamp' => $whatsappMessage->getSentAt()?->format('Y-m-d\TH:i:sP'),
                        'payload_json' => $whatsappMessage->getPayloadJson(),
                    ]);
                } catch (\Exception $e) {
                    $this->logger->error('Failed to send client webhook notification', [
                        'error' => $e->getMessage(),
                        'message_id' => $whatsappMessage->getId()
                    ]);
                }

            } else {
                throw new \RuntimeException('No message ID in response from WhatsApp API');
            }
        } catch (\Exception $e) {
            $this->logger->error('Failed to send message', [
                'message_id' => $whatsappMessage->getId(),
                'error' => $e->getMessage()
            ]);
            throw $e; // Throwing exception triggers Messenger retry
        }
    }
}
