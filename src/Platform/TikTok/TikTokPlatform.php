<?php

namespace Xfix\Myriad\Platform\TikTok;

use Xfix\Myriad\Platform\BasePlatform;
use Xfix\Myriad\Platform\PlatformInterface;
use Xfix\Myriad\Platform\PostsInterface;
use Xfix\Myriad\Platform\AnalyticsInterface;
use Xfix\Myriad\Platform\AdsInterface;
use Xfix\Myriad\Platform\InboxInterface;
use Xfix\Myriad\Models\PostResult;

class TikTokPlatform extends BasePlatform implements PlatformInterface
{
    protected string $platform = 'tiktok';
    protected string $domain = 'https://open.tiktokapis.com/v2';

    public function __construct($auth, $http, $config)
    {
        parent::__construct($auth, $http, $config, $this->platform);
    }

    public function posts(): PostsInterface
    {
        return new TikTokPosts($this);
    }

    public function analytics(): AnalyticsInterface
    {
        throw new \RuntimeException('Analytics not yet implemented for TikTok');
    }

    public function ads(): AdsInterface
    {
        throw new \RuntimeException('Ads not yet implemented for TikTok');
    }

    public function inbox(): InboxInterface
    {
        throw new \RuntimeException('Inbox not yet implemented for TikTok');
    }

    public function getEndpoint(string $path): string
    {
        return "{$this->domain}/{$path}";
    }

    public function requireAuthentication(): void
    {
        $this->requireToken();
    }

    public function initializeVideoPublish(array $data): array
    {
        return $this->http->postJson(
            $this->getEndpoint('post/publish/video/init/'),
            $data,
            ['Authorization' => 'Bearer ' . $this->getToken()]
        );
    }

    public function uploadVideoChunk(string $uploadUrl, string $contents, string $contentType, string $contentRange): array
    {
        return $this->http->putBinary($uploadUrl, $contents, [
            'Content-Type' => $contentType,
            'Content-Length' => (string) strlen($contents),
            'Content-Range' => $contentRange,
        ]);
    }

    public function publishPhoto(array $data): array
    {
        return $this->http->postJson(
            $this->getEndpoint('post/publish/content/init/'),
            $data,
            ['Authorization' => 'Bearer ' . $this->getToken()]
        );
    }

    public function getMedia(string $url): array
    {
        return $this->http->getBinary($url);
    }

    public function toPublicUrl(string $localPath): string
    {
        // Already a URL — return as-is.
        if (filter_var($localPath, FILTER_VALIDATE_URL)) {
            return $localPath;
        }

        $baseUrl = rtrim((string) $this->config->get('media_base_url'), '/');

        // Convert local storage path to public URL.
        // e.g. /home/.../public_html/storage/app/public/social-posts/60/file.jpg
        //      -> https://api.conquerormentors.org/storage/social-posts/60/file.jpg
        $storageMarker = '/storage/app/public/';
        $pos = strpos($localPath, $storageMarker);
        if ($pos !== false) {
            $relative = substr($localPath, $pos + strlen($storageMarker));
            return $baseUrl . '/storage/' . ltrim($relative, '/');
        }

        // Fallback: use basename with base URL.
        return $baseUrl . '/' . ltrim(basename($localPath), '/');
    }

    public function publishResponse(array $response): PostResult
    {
        $data = $response['data'] ?? [];
        $error = $response['error'] ?? [];

        if (($error['code'] ?? 'ok') === 'ok' && isset($data['publish_id'])) {
            return new PostResult(true, $data['publish_id'], null, $response);
        }

        return new PostResult(false, null, $error['message'] ?? 'TikTok video publishing failed.', $response);
    }
}