<?php

namespace App\Controller;

use App\Service\SendMessageService;
use App\Repository\WhatsappMessageRepository;
use App\Repository\WhatsappConversationRepository;
use App\Repository\WhatsappContactRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Psr\Log\LoggerInterface;

#[Route('/v1')]
class ApiController extends AbstractController
{
    private SendMessageService $sendMessageService;
    private WhatsappMessageRepository $messageRepository;
    private WhatsappConversationRepository $conversationRepository;
    private WhatsappContactRepository $contactRepository;
    private LoggerInterface $logger;

    public function __construct(
        SendMessageService $sendMessageService,
        WhatsappMessageRepository $messageRepository,
        WhatsappConversationRepository $conversationRepository,
        WhatsappContactRepository $contactRepository,
        LoggerInterface $logger
    ) {
        $this->sendMessageService = $sendMessageService;
        $this->messageRepository = $messageRepository;
        $this->conversationRepository = $conversationRepository;
        $this->contactRepository = $contactRepository;
        $this->logger = $logger;
    }

    #[Route('/messages/send', methods: ['POST'])]
    public function sendMessage(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $conversationId = $data['conversation_id'] ?? null;
        $body = $data['body'] ?? '';
        $teamId = $data['team_id'] ?? 1;
        $to = $data['to'] ?? '';
        $type = $data['type'] ?? 'text';
        $payloadJson = $data['payload_json'] ?? null;

        $this->logger->info('API sendMessage request received', [
            'conversation_id' => $conversationId,
            'team_id' => $teamId,
            'to' => $to,
            'type' => $type,
            'body_length' => strlen($body),
        ]);

        if (!$conversationId || !$to) {
            $this->logger->warning('API sendMessage validation failed', [
                'conversation_id' => $conversationId,
                'to' => $to,
                'error' => 'Missing required fields',
            ]);
            return new JsonResponse(['error' => 'Missing required fields'], 400);
        }

        try {
            $message = $this->sendMessageService->sendMessage($conversationId, $body, $teamId, $to, $type, $payloadJson);

            $this->logger->info('API sendMessage success', [
                'message_id' => $message->getId(),
                'status' => $message->getStatus(),
            ]);

            return new JsonResponse([
                'id' => $message->getId(),
                'status' => $message->getStatus(),
            ]);
        } catch (\Exception $e) {
            $this->logger->error('API sendMessage failed', [
                'error' => $e->getMessage(),
                'conversation_id' => $conversationId,
                'team_id' => $teamId,
                'to' => $to,
            ]);
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }
    }

    #[Route('/conversations/{id}/reply', methods: ['POST'])]
    public function replyToConversation(int $id, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $body = $data['body'] ?? '';
        $teamId = $data['team_id'] ?? 1;
        $to = $data['to'] ?? ''; // Need to get from conversation
        $type = $data['type'] ?? 'text';
        $payloadJson = $data['payload_json'] ?? null;

        $this->logger->info('API replyToConversation request received', [
            'conversation_id' => $id,
            'team_id' => $teamId,
            'to' => $to,
            'type' => $type,
            'body_length' => strlen($body),
        ]);

        if (!$to) {
            $this->logger->warning('API replyToConversation validation failed', [
                'conversation_id' => $id,
                'to' => $to,
                'error' => 'Missing required fields',
            ]);
            return new JsonResponse(['error' => 'Missing required fields'], 400);
        }

        try {
            $message = $this->sendMessageService->sendMessage($id, $body, $teamId, $to, $type, $payloadJson);

            $this->logger->info('API replyToConversation success', [
                'message_id' => $message->getId(),
                'status' => $message->getStatus(),
            ]);

            return new JsonResponse([
                'id' => $message->getId(),
                'status' => $message->getStatus(),
            ]);
        } catch (\Exception $e) {
            $this->logger->error('API replyToConversation failed', [
                'error' => $e->getMessage(),
                'conversation_id' => $id,
                'team_id' => $teamId,
                'to' => $to,
            ]);
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }
    }

    #[Route('/conversations', methods: ['GET'])]
    public function getConversations(Request $request): JsonResponse
    {
        $teamId = $request->query->get('team_id');
        $sinceId = $request->query->get('since_id');

        // If since_id is provided, use the delta query
        if ($sinceId !== null) {
            $conversations = $this->conversationRepository->findSinceId(
                (int)$sinceId,
                $teamId ? (int)$teamId : null
            );
        } else {
            if ($teamId) {
                $conversations = $this->conversationRepository->findBy(['team_id' => $teamId]);
            } else {
                $conversations = $this->conversationRepository->findAll();
            }
        }

        $data = array_map(function($conv) {
            $contact = $this->contactRepository->find($conv->getContactId());

            return [
                'id' => $conv->getId(),
                'team_id' => $conv->getTeamId(),
                'app_id' => $conv->getAppId(),
                'contact_id' => $conv->getContactId(),
                'channel' => $conv->getChannel(),
                'topic' => $conv->getTopic(),
                'state' => $conv->getState(),
                'created_at' => $conv->getCreatedAt()?->format('Y-m-d\TH:i:sP'),
                'closed_at' => $conv->getClosedAt()?->format('Y-m-d\TH:i:sP'),
                'contact' => $contact ? [
                    'id' => $contact->getId(),
                    'wa_id' => $contact->getWaId(),
                    'display_name' => $contact->getDisplayName(),
                    'profile_photo_url' => $contact->getProfilePhotoUrl(),
                    'opt_in_status' => $contact->getOptInStatus(),
                    'last_interaction_at' => $contact->getLastInteractionAt()?->format('Y-m-d\TH:i:sP'),
                ] : null,
            ];
        }, $conversations);

        $responseData = ['conversations' => $data];

        // Generate ETag based on data content
        $etag = md5(json_encode($responseData));
        $response = new JsonResponse($responseData);
        $response->setEtag($etag);
        $response->setPublic();

        // Check if client has cached version
        if ($response->isNotModified($request)) {
            return $response;
        }

        return $response;
    }

    #[Route('/messages', methods: ['GET'])]
    public function getMessages(Request $request): JsonResponse
    {
        $teamId = $request->query->get('team_id');
        $conversationId = $request->query->get('conversation_id');
        $sinceId = $request->query->get('since_id');

        // If since_id is provided, use the delta query
        if ($sinceId !== null) {
            $messages = $this->messageRepository->findSinceId(
                (int)$sinceId,
                $teamId ? (int)$teamId : null,
                $conversationId ? (int)$conversationId : null
            );
        } else {
            $criteria = [];
            if ($teamId) {
                $criteria['team_id'] = $teamId;
            }
            if ($conversationId) {
                $criteria['conversation_id'] = $conversationId;
            }

            if (!empty($criteria)) {
                $messages = $this->messageRepository->findBy($criteria, ['id' => 'DESC']);
            } else {
                $messages = $this->messageRepository->findBy([], ['id' => 'DESC']);
            }
        }

        $data = array_map(fn($msg) => [
            'id' => $msg->getId(),
            'conversation_id' => $msg->getConversationId(),
            'team_id' => $msg->getTeamId(),
            'direction' => $msg->getDirection(),
            'type' => $msg->getType(),
            'meta_message_id' => $msg->getMetaMessageId(),
            'body' => $msg->getBody(),
            'template_name' => $msg->getTemplateName(),
            'template_language' => $msg->getTemplateLanguage(),
            'payload_json' => $msg->getPayloadJson(),
            'status' => $msg->getStatus(),
            'error_code' => $msg->getErrorCode(),
            'error_message' => $msg->getErrorMessage(),
            'sent_at' => $msg->getSentAt()?->format('Y-m-d\TH:i:sP'),
            'delivered_at' => $msg->getDeliveredAt()?->format('Y-m-d\TH:i:sP'),
            'read_at' => $msg->getReadAt()?->format('Y-m-d\TH:i:sP'),
        ], $messages);

        $responseData = ['messages' => $data];

        // Generate ETag based on data content
        $etag = md5(json_encode($responseData));
        $response = new JsonResponse($responseData);
        $response->setEtag($etag);
        $response->setPublic();

        // Check if client has cached version
        if ($response->isNotModified($request)) {
            return $response;
        }

        return $response;
    }

    #[Route('/contacts', methods: ['GET'])]
    public function getContacts(Request $request): JsonResponse
    {
        $teamId = $request->query->get('team_id');
        $sinceId = $request->query->get('since_id');

        // If since_id is provided, use the delta query
        if ($sinceId !== null) {
            $contacts = $this->contactRepository->findSinceId(
                (int)$sinceId,
                $teamId ? (int)$teamId : null
            );
        } else {
            if ($teamId) {
                $contacts = $this->contactRepository->findBy(['team_id' => $teamId]);
            } else {
                $contacts = $this->contactRepository->findAll();
            }
        }

        $data = array_map(fn($contact) => [
            'id' => $contact->getId(),
            'team_id' => $contact->getTeamId(),
            'principal_id' => $contact->getPrincipalId(),
            'wa_id' => $contact->getWaId(),
            'display_name' => $contact->getDisplayName(),
            'profile_photo_url' => $contact->getProfilePhotoUrl(),
            'opt_in_status' => $contact->getOptInStatus(),
            'last_interaction_at' => $contact->getLastInteractionAt()?->format('Y-m-d\TH:i:sP'),
        ], $contacts);

        return new JsonResponse(['contacts' => $data]);
    }

    #[Route('/integrations/{teamId}/connect', methods: ['POST'])]
    public function connectIntegration(int $teamId, Request $request): JsonResponse
    {
        // TODO: Implement connection logic, e.g., store access token
        return new JsonResponse(['status' => 'Integration connected']);
    }

    #[Route('/sync/status', methods: ['GET'])]
    public function getSyncStatus(Request $request): JsonResponse
    {
        $teamId = $request->query->get('team_id');
        $teamIdInt = $teamId ? (int)$teamId : null;

        $lastMessageId = $this->messageRepository->getLastId($teamIdInt);
        $lastConversationId = $this->conversationRepository->getLastId($teamIdInt);
        $lastContactId = $this->contactRepository->getLastId($teamIdInt);

        return new JsonResponse([
            'last_message_id' => $lastMessageId ? (int)$lastMessageId : 0,
            'last_conversation_id' => $lastConversationId ? (int)$lastConversationId : 0,
            'last_contact_id' => $lastContactId ? (int)$lastContactId : 0,
            'timestamp' => (new \DateTime())->format('Y-m-d\TH:i:sP'),
        ]);
    }
}
