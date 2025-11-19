<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;

class ProfilePictureService
{
    private HttpClientInterface $httpClient;
    private LoggerInterface $logger;

    public function __construct(HttpClientInterface $httpClient, LoggerInterface $logger)
    {
        $this->httpClient = $httpClient;
        $this->logger = $logger;
    }

    /**
     * Fetch profile picture URL for a contact from WhatsApp Business API
     * Note: WhatsApp Business API does not provide direct access to user profile pictures
     * This method will try to fetch it, but will likely return null
     *
     * @param string $waId WhatsApp ID (phone number)
     * @param string $accessToken WhatsApp Business API access token
     * @return string|null Profile picture URL or null if not available
     */
    public function fetchProfilePicture(string $waId, string $accessToken): ?string
    {
        try {
            // WhatsApp Business API does NOT provide an endpoint to fetch user profile pictures
            // This is a limitation due to privacy reasons
            // The only way to get profile pictures is through webhook data when available

            // As a fallback, we return null and let the system use a generated avatar
            return null;
        } catch (\Exception $e) {
            $this->logger->error('Error fetching profile picture: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Generate a fallback avatar URL using UI Avatars service
     *
     * @param string $displayName Contact display name
     * @param string $waId WhatsApp ID for color consistency
     * @return string Avatar URL
     */
    public function generateAvatarUrl(string $displayName, string $waId): string
    {
        // Check if display name is a phone number
        $isPhoneNumber = str_starts_with($displayName, '+') || preg_match('/^\d+$/', $displayName);

        if ($isPhoneNumber) {
            // For phone numbers, use last 2 digits instead of country code
            $digits = preg_replace('/[^\d]/', '', $displayName);
            $initials = substr($digits, -2);
        } else {
            // Extract initials from display name
            $nameParts = explode(' ', trim($displayName));
            $initials = '';

            foreach ($nameParts as $part) {
                if (!empty($part)) {
                    $initials .= mb_substr($part, 0, 1);
                    if (mb_strlen($initials) >= 2) {
                        break;
                    }
                }
            }

            // If only one initial, pad with first letter again
            if (mb_strlen($initials) === 1) {
                $initials .= $initials;
            }
        }

        $initials = mb_strtoupper($initials);

        // Generate a consistent background color based on wa_id
        $colors = ['1abc9c', '2ecc71', '3498db', '9b59b6', 'e74c3c', 'f39c12', '16a085', '27ae60', '2980b9', '8e44ad'];
        $colorIndex = hexdec(substr(md5($waId), 0, 2)) % count($colors);
        $backgroundColor = $colors[$colorIndex];

        // Generate URL for UI Avatars
        return sprintf(
            'https://ui-avatars.com/api/?name=%s&background=%s&color=fff&size=200&bold=true',
            urlencode($initials),
            $backgroundColor
        );
    }

    /**
     * Get or generate profile picture URL for a contact
     *
     * @param string $waId WhatsApp ID
     * @param string $displayName Contact display name
     * @param string $accessToken WhatsApp Business API access token
     * @param string|null $webhookPictureUrl Picture URL from webhook (if available)
     * @return string Profile picture URL (from webhook, API, or generated avatar)
     */
    public function getProfilePictureUrl(
        string $waId,
        string $displayName,
        string $accessToken,
        ?string $webhookPictureUrl = null
    ): string {
        // First priority: Use picture URL from webhook if available
        if ($webhookPictureUrl) {
            return $webhookPictureUrl;
        }

        // Second priority: Try to fetch from WhatsApp API (will likely return null)
        $apiPictureUrl = $this->fetchProfilePicture($waId, $accessToken);
        if ($apiPictureUrl) {
            return $apiPictureUrl;
        }

        // Fallback: Generate avatar
        return $this->generateAvatarUrl($displayName, $waId);
    }
}
