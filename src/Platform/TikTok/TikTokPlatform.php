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

    public function initializeImagePublish(array $data): array
    {
        return $this->http->postJson(
            $this->getEndpoint('post/publish/image/init/'),
            $data,
            ['Authorization' => 'Bearer ' . $this->getToken()]
        );
    }

    public function uploadImage(string $uploadUrl, string $contents, string $contentType): array
    {
        return $this->http->putBinary($uploadUrl, $contents, [
            'Content-Type' => $contentType,
            'Content-Length' => (string) strlen($contents),
        ]);
    }

    public function getMedia(string $url): array
    {
        return $this->http->getBinary($url);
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