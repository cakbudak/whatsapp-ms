<?php

namespace App\Service;

use App\Entity\WhatsappMessage;
use App\Entity\WhatsappContact;
use App\Entity\WhatsappConversation;
use App\Repository\WhatsappMessageRepository;
use App\Repository\WhatsappContactRepository;
use App\Repository\WhatsappConversationRepository;
use App\Repository\WhatsappPhoneNumberRepository;
use App\Repository\WhatsappAccountRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class ReceiveWebhookService
{
    private WhatsappMessageRepository $messageRepository;
    private WhatsappContactRepository $contactRepository;
    private WhatsappConversationRepository $conversationRepository;
    private WhatsappPhoneNumberRepository $phoneNumberRepository;
    private WhatsappAccountRepository $accountRepository;
    private ProfilePictureService $profilePictureService;
    private WebhookNotificationService $webhookNotificationService;
    private MediaService $mediaService;
    private EntityManagerInterface $entityManager;
    private LoggerInterface $logger;

    public function __construct(
        WhatsappMessageRepository $messageRepository,
        WhatsappContactRepository $contactRepository,
        WhatsappConversationRepository $conversationRepository,
        WhatsappPhoneNumberRepository $phoneNumberRepository,
        WhatsappAccountRepository $accountRepository,
        ProfilePictureService $profilePictureService,
        WebhookNotificationService $webhookNotificationService,
        MediaService $mediaService,
        EntityManagerInterface $entityManager,
        LoggerInterface $logger
    ) {
        $this->messageRepository = $messageRepository;
        $this->contactRepository = $contactRepository;
        $this->conversationRepository = $conversationRepository;
        $this->phoneNumberRepository = $phoneNumberRepository;
        $this->accountRepository = $accountRepository;
        $this->profilePictureService = $profilePictureService;
        $this->webhookNotificationService = $webhookNotificationService;
        $this->mediaService = $mediaService;
        $this->entityManager = $entityManager;
        $this->logger = $logger;
    }

    public function processIncomingMessage(array $webhookData): void
    {
        if (!isset($webhookData['entry'])) {
            return;
        }

        // Collect webhook notifications to send after flush
        $webhookNotifications = [];

        foreach ($webhookData['entry'] as $entry) {
            if (!isset($entry['changes'])) {
                continue;
            }

            foreach ($entry['changes'] as $change) {
                $value = $change['value'] ?? [];

                // Extract phone_number_id from metadata
                $phoneNumberId = $value['metadata']['phone_number_id'] ?? null;
                if (!$phoneNumberId) {
                    $this->logger->error('Webhook missing phone_number_id in metadata');
                    continue;
                }

                // Find phone number and account to get team_id
                $phoneNumber = $this->phoneNumberRepository->findByMetaPhoneNumberId($phoneNumberId);
                if (!$phoneNumber) {
                    $this->logger->error('Phone number not found: ' . $phoneNumberId);
                    continue;
                }

                $account = $this->accountRepository->find($phoneNumber->getWhatsappAccountId());
                if (!$account) {
                    $this->logger->error('Account not found for phone number: ' . $phoneNumberId);
                    continue;
                }

                $teamId = $account->getTeamId();
                $appId = $account->getAppId() ?? 1;

                // Process status updates (delivered, read, sent, failed)
                if (isset($value['statuses'])) {
                    $this->processStatusUpdates($value['statuses']);
                }

                if (!isset($value['messages'])) {
                    continue;
                }

                // Process contacts from webhook
                $contacts = $value['contacts'] ?? [];
                $contactMap = [];
                foreach ($contacts as $contactData) {
                    $waId = $contactData['wa_id'] ?? null;
                    if ($waId) {
                        $contactMap[$waId] = $contactData;
                    }
                }

                // Process messages
                foreach ($value['messages'] as $msg) {
                    $from = $msg['from'] ?? null;
                    if (!$from) {
                        continue;
                    }

                    // Check if message already exists (WhatsApp might send webhooks multiple times)
                    $metaMessageId = $msg['id'] ?? null;
                    if ($metaMessageId) {
                        $existingMessage = $this->messageRepository->findOneBy(['meta_message_id' => $metaMessageId]);
                        if ($existingMessage) {
                            $this->logger->info('Message already exists, skipping duplicate', [
                                'meta_message_id' => $metaMessageId,
                                'message_id' => $existingMessage->getId()
                            ]);
                            continue;
                        }
                    }

                    // Find or create contact
                    $contact = $this->contactRepository->findOneBy(['wa_id' => $from, 'team_id' => $teamId]);
                    $isNewContact = false;

                    if (!$contact) {
                        $contact = new WhatsappContact();
                        $contact->setTeamId($teamId);
                        $contact->setWaId($from);
                        $isNewContact = true;

                        // Use name from webhook if available, otherwise use phone number
                        $displayName = $contactMap[$from]['profile']['name'] ?? '+' . $from;
                        $contact->setDisplayName($displayName);

                        $contact->setOptInStatus('opted_in');
                        $contact->setLastInteractionAt(new \DateTime());
                    } else {
                        // Update last interaction
                        $contact->setLastInteractionAt(new \DateTime());

                        // Update display name if available in webhook
                        if (isset($contactMap[$from]['profile']['name'])) {
                            $contact->setDisplayName($contactMap[$from]['profile']['name']);
                        }
                    }

                    // Get or generate profile picture URL
                    $webhookPictureUrl = $contactMap[$from]['profile']['picture'] ?? null;
                    $profilePictureUrl = $this->profilePictureService->getProfilePictureUrl(
                        $from,
                        $contact->getDisplayName(),
                        $account->getAccessToken(),
                        $webhookPictureUrl
                    );

                    // Always update profile picture URL (even for existing contacts)
                    $contact->setProfilePhotoUrl($profilePictureUrl);

                    if ($isNewContact) {
                        $this->entityManager->persist($contact);
                        $this->entityManager->flush(); // Flush to get ID
                    }

                    // Find or create conversation
                    $conversation = $this->conversationRepository->findOneBy([
                        'contact_id' => $contact->getId(),
                        'team_id' => $teamId,
                        'state' => 'open'
                    ]);

                    if (!$conversation) {
                        $conversation = new WhatsappConversation();
                        $conversation->setTeamId($teamId);
                        $conversation->setAppId($appId);
                        $conversation->setContactId($contact->getId());
                        $conversation->setChannel('whatsapp');
                        $conversation->setState('open');
                        $conversation->setCreatedAt(new \DateTime());

                        $this->entityManager->persist($conversation);
                        $this->entityManager->flush(); // Flush to get ID
                    }

                    // Create message
                    $message = new WhatsappMessage();
                    $message->setConversationId($conversation->getId());
                    $message->setTeamId($teamId);
                    $message->setDirection('INBOUND');
                    $message->setType(strtoupper($msg['type']));
                    $message->setMetaMessageId($msg['id']);
                    $message->setStatus('RECEIVED');

                    if ($msg['type'] === 'text') {
                        $message->setBody($msg['text']['body'] ?? '');
                    } else {
                        // Handle media messages (image, video, audio, document, sticker, voice)
                        $mediaType = $msg['type'];
                        if (isset($msg[$mediaType]['id'])) {
                            $mediaId = $msg[$mediaType]['id'];

                            // Download media
                            $mediaUrl = $this->mediaService->downloadAndSaveMedia($mediaId, $account->getAccessToken());

                            if ($mediaUrl) {
                                $msg[$mediaType]['link'] = $mediaUrl; // Add link to payload
                            }
                        }

                        if ($mediaType === 'image') {
                            $message->setBody($msg['image']['caption'] ?? '');
                        } elseif ($mediaType === 'document') {
                            $message->setBody($msg['document']['caption'] ?? $msg['document']['filename'] ?? '');
                        } else {
                            $message->setBody('');
                        }

                        $message->setPayloadJson($msg);
                    }

                    // Set timestamp if available
                    if (isset($msg['timestamp'])) {
                        $timestamp = new \DateTime();
                        $timestamp->setTimestamp((int)$msg['timestamp']);
                        $message->setSentAt($timestamp);
                    }

                    $this->entityManager->persist($message);

                    // Collect webhook notification to send after flush
                    $webhookNotifications[] = [
                        'team_id' => $teamId,
                        'event' => 'message.received',
                        'data' => [
                            'message' => $message, // Will be replaced with data after flush
                            'conversation_id' => $conversation->getId(),
                            'contact_id' => $contact->getId(),
                            'from' => $from,
                        ]
                    ];
                }
            }
        }

        $this->entityManager->flush();

        // Send webhook notifications after flush (non-blocking)
        foreach ($webhookNotifications as $notification) {
            try {
                $message = $notification['data']['message'];
                $this->webhookNotificationService->notify($notification['team_id'], $notification['event'], [
                    'message_id' => $message->getId(),
                    'conversation_id' => $notification['data']['conversation_id'],
                    'contact_id' => $notification['data']['contact_id'],
                    'from' => $notification['data']['from'],
                    'type' => $message->getType(),
                    'body' => $message->getBody(),
                    'timestamp' => $message->getSentAt()?->format('Y-m-d\TH:i:sP'),
                    'payload' => $message->getPayloadJson(), // Include full payload for media/documents
                ]);
            } catch (\Exception $e) {
                // Log error but don't block webhook processing
                $this->logger->error('Failed to send client webhook notification', [
                    'error' => $e->getMessage(),
                    'event' => $notification['event'],
                    'team_id' => $notification['team_id']
                ]);
            }
        }
    }

    private function processStatusUpdates(array $statuses): void
    {
        foreach ($statuses as $status) {
            $metaMessageId = $status['id'] ?? null;
            $statusValue = $status['status'] ?? null;
            $timestamp = $status['timestamp'] ?? null;

            if (!$metaMessageId || !$statusValue) {
                continue;
            }

            // Find message by meta_message_id
            $message = $this->messageRepository->findOneBy(['meta_message_id' => $metaMessageId]);
            if (!$message) {
                $this->logger->warning('Message not found for status update: ' . $metaMessageId);
                continue;
            }

            // Update message status based on webhook status
            switch ($statusValue) {
                case 'sent':
                    $message->setStatus('SENT');
                    if ($timestamp && !$message->getSentAt()) {
                        $sentAt = new \DateTime();
                        $sentAt->setTimestamp((int)$timestamp);
                        $message->setSentAt($sentAt);
                    }
                    break;

                case 'delivered':
                    $message->setStatus('DELIVERED');
                    if ($timestamp) {
                        $deliveredAt = new \DateTime();
                        $deliveredAt->setTimestamp((int)$timestamp);
                        $message->setDeliveredAt($deliveredAt);
                    }
                    break;

                case 'read':
                    $message->setStatus('READ');
                    if ($timestamp) {
                        $readAt = new \DateTime();
                        $readAt->setTimestamp((int)$timestamp);
                        $message->setReadAt($readAt);
                    }
                    break;

                case 'failed':
                    $message->setStatus('FAILED');
                    if (isset($status['errors'][0])) {
                        $error = $status['errors'][0];
                        $message->setErrorCode($error['code'] ?? null);
                        $message->setErrorMessage($error['title'] ?? 'Unknown error');
                    }
                    break;
            }

            $this->logger->info('Status update processed', [
                'meta_message_id' => $metaMessageId,
                'status' => $statusValue,
                'message_id' => $message->getId()
            ]);

            // Notify client webhook about status update (non-blocking)
            try {
                $this->webhookNotificationService->notify($message->getTeamId(), 'message.status_updated', [
                    'message_id' => $message->getId(),
                    'conversation_id' => $message->getConversationId(),
                    'status' => $message->getStatus(),
                    'delivered_at' => $message->getDeliveredAt()?->format('Y-m-d\TH:i:sP'),
                    'read_at' => $message->getReadAt()?->format('Y-m-d\TH:i:sP'),
                ]);
            } catch (\Exception $e) {
                $this->logger->error('Failed to send client webhook notification for status update', [
                    'error' => $e->getMessage(),
                    'message_id' => $message->getId()
                ]);
            }
        }
    }
}
