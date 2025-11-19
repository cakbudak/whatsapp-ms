<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\HttpFoundation\JsonResponse;
use Psr\Log\LoggerInterface;

class ApiSecuritySubscriber implements EventSubscriberInterface
{
    private LoggerInterface $logger;
    private string $appEnv;

    // Facebook/Meta IP ranges for webhook validation
    private const FACEBOOK_IP_RANGES = [
        '173.252.88.0/21',
        '173.252.96.0/21',
        '69.63.176.0/20',
        '69.171.224.0/19',
        '74.119.76.0/22',
        '66.220.144.0/20',
        '31.13.24.0/21',
        '31.13.64.0/18',
        '157.240.0.0/17',
        '204.15.20.0/22',
    ];

    public function __construct(LoggerInterface $logger, string $appEnv)
    {
        $this->logger = $logger;
        $this->appEnv = $appEnv;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 10],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $path = $request->getPathInfo();
        $clientIp = $request->getClientIp();

        // Skip security checks in dev environment
        if ($this->appEnv === 'dev') {
            return;
        }

        // Check API endpoints (/v1/*)
        if (str_starts_with($path, '/v1/')) {
            // Check for API Token in Header
            $apiToken = $request->headers->get('X-API-Token');
            $validToken = 'your_receiver_token'; // TODO: Move to .env or database

            if ($apiToken === $validToken) {
                return; // Access granted via Token
            }

            if (!$this->isLocalRequest($clientIp)) {
                $this->logger->warning('Blocked API access from non-local IP', [
                    'ip' => $clientIp,
                    'path' => $path
                ]);

                $event->setResponse(new JsonResponse([
                    'error' => 'Forbidden: Invalid API Token or IP not allowed'
                ], 403));
            }
            return;
        }

        // Check webhook endpoint
        if (str_starts_with($path, '/webhook/whatsapp')) {
            // Log all webhook requests for debugging
            $this->logger->info('Webhook request received', [
                'ip' => $clientIp,
                'method' => $request->getMethod(),
                'path' => $path,
                'is_facebook_ip' => $this->isFacebookIp($clientIp)
            ]);

            // GET requests are for verification, allow them
            if ($request->getMethod() === 'GET') {
                return;
            }

            // POST requests - temporarily disabled IP check, signature verification in controller is sufficient
            // The HMAC signature verification in WebhookController is the primary security measure
            /* TEMPORARILY DISABLED FOR DEBUGGING
            if ($request->getMethod() === 'POST' && !$this->isFacebookIp($clientIp)) {
                $this->logger->warning('Blocked webhook access from non-Facebook IP', [
                    'ip' => $clientIp,
                    'path' => $path
                ]);

                $event->setResponse(new JsonResponse([
                    'error' => 'Forbidden: Invalid source'
                ], 403));
            }
            */
        }
    }

    private function isLocalRequest(string $ip): bool
    {
        // Allow localhost, private networks, and server's public IP
        $allowedPatterns = [
            '127.0.0.1',
            '::1',
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
            '149.102.155.227', // Server's public IP for app.example.com
            '203.0.113.50', // partner.at IP (Beispiel - bitte durch echte IP ersetzen)
        ];

        foreach ($allowedPatterns as $pattern) {
            if ($this->ipInRange($ip, $pattern)) {
                return true;
            }
        }

        return false;
    }

    private function isFacebookIp(string $ip): bool
    {
        foreach (self::FACEBOOK_IP_RANGES as $range) {
            if ($this->ipInRange($ip, $range)) {
                return true;
            }
        }

        return false;
    }

    private function ipInRange(string $ip, string $range): bool
    {
        // Handle single IP
        if (!str_contains($range, '/')) {
            return $ip === $range;
        }

        // Handle CIDR range
        [$subnet, $bits] = explode('/', $range);

        // Convert IPs to long
        $ip = ip2long($ip);
        $subnet = ip2long($subnet);

        if ($ip === false || $subnet === false) {
            return false;
        }

        $mask = -1 << (32 - (int)$bits);
        $subnet &= $mask;

        return ($ip & $mask) === $subnet;
    }
}
