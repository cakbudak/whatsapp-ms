<?php

namespace App\Controller;

use App\Service\ReceiveWebhookService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Psr\Log\LoggerInterface;

class WebhookController extends AbstractController
{
    private ReceiveWebhookService $receiveWebhookService;
    private string $webhookVerifyToken;
    private string $appSecret;
    private LoggerInterface $logger;

    public function __construct(
        ReceiveWebhookService $receiveWebhookService,
        string $whatsappWebhookVerifyToken,
        string $whatsappAppSecret,
        LoggerInterface $logger
    ) {
        $this->receiveWebhookService = $receiveWebhookService;
        $this->webhookVerifyToken = $whatsappWebhookVerifyToken;
        $this->appSecret = $whatsappAppSecret;
        $this->logger = $logger;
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
        $body = $request->getContent();
        $signature = $request->headers->get('X-Hub-Signature-256');

        $this->logger->info('Webhook POST received', [
            'has_signature' => !empty($signature),
            'body_length' => strlen($body),
            'content_preview' => substr($body, 0, 200)
        ]);

        // Verify signature
        if (!$this->verifySignature($body, $signature)) {
            $this->logger->error('Webhook signature verification failed', [
                'signature' => $signature,
                'body' => $body
            ]);
            return new JsonResponse(['error' => 'Invalid signature'], 403);
        }

        $this->logger->info('Webhook signature verified successfully');

        $data = json_decode($body, true);
        if ($data) {
            $this->logger->info('Processing webhook data', [
                'entry_count' => count($data['entry'] ?? [])
            ]);
            $this->receiveWebhookService->processIncomingMessage($data);
        } else {
            $this->logger->warning('Failed to decode webhook JSON');
        }

        return new JsonResponse(['status' => 'ok']);
    }

    private function verifySignature(string $body, ?string $signature): bool
    {
        if (!$signature) {
            return false;
        }

        // Calculate expected signature
        $expectedSignature = 'sha256=' . hash_hmac('sha256', $body, $this->appSecret);

        // Compare signatures using hash_equals to prevent timing attacks
        return hash_equals($expectedSignature, $signature);
    }
}
