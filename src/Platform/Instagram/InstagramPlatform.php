<?php

namespace Xfix\Myriad\Platform\Instagram;

use Xfix\Myriad\Platform\BasePlatform;
use Xfix\Myriad\Platform\PlatformInterface;
use Xfix\Myriad\Platform\PostsInterface;
use Xfix\Myriad\Platform\AnalyticsInterface;
use Xfix\Myriad\Platform\AdsInterface;
use Xfix\Myriad\Platform\InboxInterface;
use Xfix\Myriad\Models\PostResult;

class InstagramPlatform extends BasePlatform implements PlatformInterface
{
    protected string $platform = 'instagram';
    protected string $apiVersion = 'v20.0';
    protected string $graphDomain = 'https://graph.facebook.com';

    public function __construct($auth, $http, $config)
    {
        parent::__construct($auth, $http, $config, $this->platform);
    }

    public function posts(): PostsInterface
    {
        return new InstagramPosts($this);
    }

    public function analytics(): AnalyticsInterface
    {
        throw new \RuntimeException('Analytics not yet implemented for Instagram');
    }

    public function ads(): AdsInterface
    {
        throw new \RuntimeException('Ads not yet implemented for Instagram');
    }

    public function inbox(): InboxInterface
    {
        throw new \RuntimeException('Inbox not yet implemented for Instagram');
    }

    public function getEndpoint(string $path): string
    {
        return "{$this->graphDomain}/{$this->apiVersion}/{$path}";
    }

    public function requireAuthentication(): void
    {
        $this->requireToken();
    }

    public function getAccountId(): ?string
    {
        $additional = $this->getAdditional();
        return $additional['instagram_account_id'] ?? null;
    }

    public function post(string $url, array $data): array
    {
        return $this->http->post($url, array_merge($data, [
            'access_token' => $this->getToken(),
        ]));
    }

    public function publishResponse(array $response): PostResult
    {
        return $this->parseResponse($response);
    }
}