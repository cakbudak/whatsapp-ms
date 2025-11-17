<?php

namespace App\Controller;

use App\Service\SendMessageService;
use App\Repository\WhatsappMessageRepository;
use App\Repository\WhatsappConversationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/v1')]
class ApiController extends AbstractController
{
    private SendMessageService $sendMessageService;
    private WhatsappMessageRepository $messageRepository;
    private WhatsappConversationRepository $conversationRepository;

    public function __construct(
        SendMessageService $sendMessageService,
        WhatsappMessageRepository $messageRepository,
        WhatsappConversationRepository $conversationRepository
    ) {
        $this->sendMessageService = $sendMessageService;
        $this->messageRepository = $messageRepository;
        $this->conversationRepository = $conversationRepository;
    }

    #[Route('/messages/send', methods: ['POST'])]
    public function sendMessage(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $conversationId = $data['conversation_id'] ?? null;
        $body = $data['body'] ?? '';
        $teamId = $data['team_id'] ?? 1;
        $to = $data['to'] ?? '';

        if (!$conversationId || !$body || !$to) {
            return new JsonResponse(['error' => 'Missing required fields'], 400);
        }

        $message = $this->sendMessageService->sendMessage($conversationId, $body, $teamId, $to);

        return new JsonResponse([
            'id' => $message->getId(),
            'status' => $message->getStatus(),
        ]);
    }

    #[Route('/conversations/{id}/reply', methods: ['POST'])]
    public function replyToConversation(int $id, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $body = $data['body'] ?? '';
        $teamId = $data['team_id'] ?? 1;
        $to = $data['to'] ?? ''; // Need to get from conversation

        if (!$body || !$to) {
            return new JsonResponse(['error' => 'Missing required fields'], 400);
        }

        $message = $this->sendMessageService->sendMessage($id, $body, $teamId, $to);

        return new JsonResponse([
            'id' => $message->getId(),
            'status' => $message->getStatus(),
        ]);
    }

    #[Route('/conversations', methods: ['GET'])]
    public function getConversations(): JsonResponse
    {
        $conversations = $this->conversationRepository->findAll();
        $data = array_map(fn($conv) => [
            'id' => $conv->getId(),
            'contact_id' => $conv->getContactId(),
            'status' => $conv->getStatus(),
        ], $conversations);

        return new JsonResponse(['conversations' => $data]);
    }

    #[Route('/messages', methods: ['GET'])]
    public function getMessages(): JsonResponse
    {
        $messages = $this->messageRepository->findAll();
        $data = array_map(fn($msg) => [
            'id' => $msg->getId(),
            'conversation_id' => $msg->getConversationId(),
            'direction' => $msg->getDirection(),
            'body' => $msg->getBody(),
            'status' => $msg->getStatus(),
            'sent_at' => $msg->getSentAt()?->format('Y-m-d H:i:s'),
        ], $messages);

        return new JsonResponse(['messages' => $data]);
    }

    #[Route('/integrations/{teamId}/connect', methods: ['POST'])]
    public function connectIntegration(int $teamId, Request $request): JsonResponse
    {
        // TODO: Implement connection logic, e.g., store access token
        return new JsonResponse(['status' => 'Integration connected']);
    }
}
