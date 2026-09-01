<?php

namespace Xfix\Myriad\Platform\LinkedIn;

use Xfix\Myriad\Platform\BasePlatform;
use Xfix\Myriad\Platform\PlatformInterface;
use Xfix\Myriad\Platform\PostsInterface;
use Xfix\Myriad\Platform\AnalyticsInterface;
use Xfix\Myriad\Platform\AdsInterface;
use Xfix\Myriad\Platform\InboxInterface;
use Xfix\Myriad\Models\PostResult;

class LinkedInPlatform extends BasePlatform implements PlatformInterface
{
    protected string $platform = 'linkedin';
    protected string $apiVersion = 'v2';
    protected string $domain = 'https://api.linkedin.com';
    protected ?string $xRestliProtocolVersion = '2.0.0';

    public function __construct($auth, $http, $config)
    {
        parent::__construct($auth, $http, $config, $this->platform);
    }

    public function posts(): PostsInterface
    {
        return new LinkedInPosts($this);
    }

    public function analytics(): AnalyticsInterface
    {
        throw new \RuntimeException('Analytics not yet implemented for LinkedIn');
    }

    public function ads(): AdsInterface
    {
        throw new \RuntimeException('Ads not yet implemented for LinkedIn');
    }

    public function inbox(): InboxInterface
    {
        throw new \RuntimeException('Inbox not yet implemented for LinkedIn');
    }

    public function getEndpoint(string $path): string
    {
        return "{$this->domain}/{$this->apiVersion}/{$path}";
    }

    public function post(string $url, array $data): array
    {
        return $this->http->postJson($url, $data, [
            'Authorization' => 'Bearer ' . $this->getToken(),
            'X-Restli-Protocol-Version' => $this->xRestliProtocolVersion,
        ]);
    }

    public function uploadImage(string $uploadUrl, string $contents, string $contentType): array
    {
        return $this->http->putBinary($uploadUrl, $contents, [
            'Content-Type' => $contentType,
        ]);
    }

    public function getMedia(string $url): array
    {
        return $this->http->getBinary($url);
    }

    public function requireAuthentication(): void
    {
        $this->requireToken();
    }

    public function getPersonId(): ?string
    {
        return $this->getAdditional()['person_id'] ?? null;
    }

    public function getOrganizationUrn(): ?string
    {
        return $this->getAdditional()['organization_urn'] ?? null;
    }

    public function publishResponse(array $response): PostResult
    {
        return $this->parseResponse($response);
    } 
}