<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class WebhookController extends AbstractController
{
    #[Route('/webhook/whatsapp', methods: ['GET', 'POST'])]
    public function handleWebhook(Request $request): JsonResponse
    {
        if ($request->isMethod('GET')) {
            // Webhook verification
            $verifyToken = $request->query->get('hub_verify_token');
            $challenge = $request->query->get('hub_challenge');
            $mode = $request->query->get('hub_mode');

            if ($mode === 'subscribe' && $verifyToken === $_ENV['WHATSAPP_WEBHOOK_VERIFY_TOKEN']) {
                return new JsonResponse($challenge, 200, [], true);
            }

            return new JsonResponse('Forbidden', 403);
        }

        // POST: Handle incoming messages
        // TODO: Verify signature
        $data = json_decode($request->getContent(), true);

        // Process webhook data
        // TODO: Implement webhook processing

        return new JsonResponse(['status' => 'ok']);
    }
}
