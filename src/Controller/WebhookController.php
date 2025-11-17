<?php

namespace App\Controller;

use App\Service\ReceiveWebhookService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class WebhookController extends AbstractController
{
    private ReceiveWebhookService $receiveWebhookService;
    private string $webhookVerifyToken;

    public function __construct(ReceiveWebhookService $receiveWebhookService, string $whatsappWebhookVerifyToken)
    {
        $this->receiveWebhookService = $receiveWebhookService;
        $this->webhookVerifyToken = $whatsappWebhookVerifyToken;
    }

    #[Route('/webhook/whatsapp', methods: ['GET', 'POST'])]
    public function handleWebhook(Request $request): JsonResponse
    {
        if ($request->isMethod('GET')) {
            // Webhook verification
            $verifyToken = $request->query->get('hub_verify_token');
            $challenge = $request->query->get('hub_challenge');
            $mode = $request->query->get('hub_mode');

            if ($mode === 'subscribe' && $verifyToken === $this->webhookVerifyToken) {
                return new JsonResponse($challenge, 200, [], true);
            }

            return new JsonResponse('Forbidden', 403);
        }

        // POST: Handle incoming messages
        // Verify signature
        $signature = $request->headers->get('X-Hub-Signature-256');
        $body = $request->getContent();
        // TODO: Implement signature verification with app secret

        $data = json_decode($body, true);
        if ($data) {
            $this->receiveWebhookService->processIncomingMessage($data);
        }

        return new JsonResponse(['status' => 'ok']);
    }
}
