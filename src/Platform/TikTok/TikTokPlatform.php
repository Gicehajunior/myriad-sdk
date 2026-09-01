<?php

namespace Xfix\Myriad\Platform\TikTok;

use Xfix\Myriad\Platform\BasePlatform;
use Xfix\Myriad\Platform\PlatformInterface;


class TikTokPlatform extends BasePlatform implements PlatformInterface
{
    protected string $platform = 'tiktok';
    protected string $domain = 'https://open-api.tiktok.com/v2';

    public function __construct($auth, $http, $config)
    {
        parent::__construct($auth, $http, $config, $this->platform);
    }

    public function posts(): PostsManagerInterface
    {
        return new TikTokPosts($this);
    }

    public function analytics(): AnalyticsManagerInterface
    {
        throw new \RuntimeException('Analytics not yet implemented for TikTok');
    }

    public function ads(): AdManagerInterface
    {
        throw new \RuntimeException('Ads not yet implemented for TikTok');
    }

    public function inbox(): InboxManagerInterface
    {
        throw new \RuntimeException('Inbox not yet implemented for TikTok');
    }

    public function getEndpoint(string $path): string
    {
        return "{$this->domain}/{$path}";
    }
}