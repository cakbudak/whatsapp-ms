<?php

namespace App\Service;

use App\Repository\ClientWebhookRepository;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;

class WebhookNotificationService
{
    private ClientWebhookRepository $webhookRepository;
    private HttpClientInterface $httpClient;
    private LoggerInterface $logger;

    public function __construct(
        ClientWebhookRepository $webhookRepository,
        HttpClientInterface $httpClient,
        LoggerInterface $logger
    ) {
        $this->webhookRepository = $webhookRepository;
        $this->httpClient = $httpClient;
        $this->logger = $logger;
    }

    /**
     * Notify client webhooks about an event
     *
     * @param int $teamId The team ID
     * @param string $event Event type (message.received, message.sent, message.status_updated)
     * @param array $payload Event payload data
     */
    public function notify(int $teamId, string $event, array $payload): void
    {
        // Find all active webhooks for this team and event
        $webhooks = $this->webhookRepository->findActiveByTeamAndEvent($teamId, $event);

        if (empty($webhooks)) {
            $this->logger->debug('No active webhooks found for event', [
                'team_id' => $teamId,
                'event' => $event
            ]);
            return;
        }

        foreach ($webhooks as $webhook) {
            try {
                $body = json_encode([
                    'event' => $event,
                    'team_id' => $teamId,
                    'timestamp' => time(),
                    'data' => $payload
                ]);

                // Generate HMAC signature
                $signature = 'sha256=' . hash_hmac('sha256', $body, $webhook->getSecret());

                $this->logger->info('Sending webhook notification', [
                    'webhook_id' => $webhook->getId(),
                    'team_id' => $teamId,
                    'event' => $event,
                    'url' => $webhook->getUrl(),
                    'payload_preview' => substr($body, 0, 500)
                ]);

                // Send webhook with Bearer token authentication
                $response = $this->httpClient->request('POST', $webhook->getUrl(), [
                    'headers' => [
                        'Content-Type' => 'application/json',
                        'Authorization' => 'Bearer ' . $webhook->getSecret(),
                        'X-Webhook-Event' => $event,
                    ],
                    'body' => $body,
                    'timeout' => 5, // 5 second timeout
                ]);

                $statusCode = $response->getStatusCode();
                if ($statusCode >= 200 && $statusCode < 300) {
                    $this->logger->info('Webhook notification sent successfully', [
                        'webhook_id' => $webhook->getId(),
                        'team_id' => $teamId,
                        'event' => $event,
                        'status' => $statusCode
                    ]);
                } else {
                    $responseBody = '';
                    try {
                        $responseBody = $response->getContent(false);
                    } catch (\Exception $e) {
                        $responseBody = 'Could not read response body';
                    }
                    $this->logger->warning('Webhook notification returned non-2xx status', [
                        'webhook_id' => $webhook->getId(),
                        'team_id' => $teamId,
                        'event' => $event,
                        'status' => $statusCode,
                        'response_body' => substr($responseBody, 0, 1000)
                    ]);
                }
            } catch (\Exception $e) {
                $this->logger->error('Failed to send webhook notification', [
                    'webhook_id' => $webhook->getId(),
                    'team_id' => $teamId,
                    'event' => $event,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }
}
