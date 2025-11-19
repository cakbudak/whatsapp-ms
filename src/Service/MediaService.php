<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mime\MimeTypes;

class MediaService
{
    private HttpClientInterface $httpClient;
    private LoggerInterface $logger;
    private string $projectDir;
    private string $defaultUri;

    public function __construct(
        HttpClientInterface $httpClient,
        LoggerInterface $logger,
        #[Autowire('%kernel.project_dir%')] string $projectDir,
        #[Autowire('%env(DEFAULT_URI)%')] string $defaultUri
    ) {
        $this->httpClient = $httpClient;
        $this->logger = $logger;
        $this->projectDir = $projectDir;
        $this->defaultUri = $defaultUri;
    }

    public function downloadAndSaveMedia(string $mediaId, string $accessToken): ?string
    {
        try {
            // 1. Get Media URL
            $response = $this->httpClient->request('GET', "https://graph.facebook.com/v18.0/{$mediaId}", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                ],
            ]);

            $data = $response->toArray();
            $url = $data['url'] ?? null;
            $mimeType = $data['mime_type'] ?? null;

            if (!$url || !$mimeType) {
                $this->logger->error('Failed to get media URL or mime type', ['media_id' => $mediaId]);
                return null;
            }

            // 2. Download Media Content
            $mediaResponse = $this->httpClient->request('GET', $url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                ],
            ]);

            if ($mediaResponse->getStatusCode() !== 200) {
                $this->logger->error('Failed to download media content', ['status' => $mediaResponse->getStatusCode()]);
                return null;
            }

            $content = $mediaResponse->getContent();

            // 3. Determine Extension
            $mimeTypes = new MimeTypes();
            $extensions = $mimeTypes->getExtensions($mimeType);
            $extension = $extensions[0] ?? 'bin';

            // 4. Save File
            $fileName = "{$mediaId}.{$extension}";
            $relativePath = "media/{$fileName}";
            $absolutePath = "{$this->projectDir}/public/{$relativePath}";

            file_put_contents($absolutePath, $content);

            $this->logger->info('Media downloaded successfully', [
                'media_id' => $mediaId,
                'path' => $relativePath
            ]);

            // Return full public URL
            return rtrim($this->defaultUri, '/') . '/' . $relativePath;

        } catch (\Exception $e) {
            $this->logger->error('Exception downloading media', [
                'media_id' => $mediaId,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }
}
