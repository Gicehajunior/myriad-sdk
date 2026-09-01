<?php

namespace Xfix\Myriad\Platform;

use Xfix\Myriad\Core\AuthManager;
use Xfix\Myriad\Core\HttpClient;
use Xfix\Myriad\Core\Config;
use Xfix\Myriad\Models\PostResult;

abstract class BasePlatform
{
    protected AuthManager $auth;
    protected HttpClient $http;
    protected Config $config;
    protected string $platform;

    public function __construct(AuthManager $auth, HttpClient $http, Config $config, string $platform)
    {
        $this->auth = $auth;
        $this->http = $http;
        $this->config = $config;
        $this->platform = $platform;
    }

    protected function getToken(): string
    {
        return $this->auth->getToken($this->platform);
    }

    protected function getAdditional(): array
    {
        return $this->auth->getAdditional($this->platform);
    }

    protected function requireToken(): void
    {
        if (!$this->auth->hasToken($this->platform)) {
            throw new \RuntimeException("No token set for platform: {$this->platform}");
        }
    }

    protected function getEndpoint(string $path): string
    {
        // Override per platform
        return $path;
    }

    protected function parseResponse(array $response): PostResult
    {
        if (isset($response['id'])) {
            return new PostResult(true, $response['id'], null, $response);
        }
        $error = $response['error']['message'] ?? 'Unknown error';
        return new PostResult(false, null, $error, $response);
    }
}