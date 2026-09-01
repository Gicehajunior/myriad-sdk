<?php

namespace Xfix\Myriad\Core;

use Xfix\Myriad\Exceptions\MyriadException;

class AuthManager
{
    protected Config $config;
    protected array $tokens = [];

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    public function setToken(string $platform, string $accessToken, array $additional = []): self
    {
        $this->tokens[$platform] = [
            'access_token' => $accessToken,
            'additional' => $additional,
        ];
        return $this;
    }

    public function getToken(string $platform): ?string
    {
        return $this->tokens[$platform]['access_token'] ?? null;
    }

    public function getAdditional(string $platform): array
    {
        return $this->tokens[$platform]['additional'] ?? [];
    }

    public function hasToken(string $platform): bool
    {
        return isset($this->tokens[$platform]['access_token']);
    }

    public function refreshToken(string $platform): array
    {
        // Placeholder for token refresh logic
        throw new MyriadException('Token refresh not yet implemented for ' . $platform);
    }
}