<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/v1')]
class ApiController extends AbstractController
{
    #[Route('/messages/send', methods: ['POST'])]
    public function sendMessage(Request $request): JsonResponse
    {
        // TODO: Implement send message logic
        return new JsonResponse(['status' => 'Message sent']);
    }

    #[Route('/conversations/{id}/reply', methods: ['POST'])]
    public function replyToConversation(int $id, Request $request): JsonResponse
    {
        // TODO: Implement reply logic
        return new JsonResponse(['status' => 'Reply sent']);
    }

    #[Route('/conversations', methods: ['GET'])]
    public function getConversations(): JsonResponse
    {
        // TODO: Implement get conversations
        return new JsonResponse(['conversations' => []]);
    }

    #[Route('/messages', methods: ['GET'])]
    public function getMessages(): JsonResponse
    {
        // TODO: Implement get messages
        return new JsonResponse(['messages' => []]);
    }

    #[Route('/integrations/{teamId}/connect', methods: ['POST'])]
    public function connectIntegration(int $teamId, Request $request): JsonResponse
    {
        // TODO: Implement connect integration
        return new JsonResponse(['status' => 'Integration connected']);
    }
}
