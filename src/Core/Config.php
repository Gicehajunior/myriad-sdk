<?php

namespace Xfix\Myriad\Core;

class Config
{
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    public function get(string $key, $default = null)
    {
        return $this->config[$key] ?? $default;
    }

    public function getPlatformConfig(string $platform): array
    {
        return $this->config[$platform] ?? [];
    }

    public function getAppId(string $platform): ?string
    {
        return $this->config[$platform]['app_id'] ?? null;
    }

    public function getAppSecret(string $platform): ?string
    {
        return $this->config[$platform]['app_secret'] ?? null;
    }

    public function set(string $key, $value): self
    {
        $this->config[$key] = $value;
        return $this;
    }

    public function all(): array
    {
        return $this->config;
    }
}