<?php

namespace Xfix\Myriad\Platform\LinkedIn;

use Xfix\Myriad\Platform\BasePlatform;
use Xfix\Myriad\Platform\PlatformInterface;
use Xfix\Myriad\Platform\PlatformInterface\PostsManagerInterface;
use Xfix\Myriad\Platform\PlatformInterface\AnalyticsManagerInterface;
use Xfix\Myriad\Platform\PlatformInterface\AdManagerInterface;
use Xfix\Myriad\Platform\PlatformInterface\InboxManagerInterface;

class LinkedInPlatform extends BasePlatform implements PlatformInterface
{
    protected string $platform = 'linkedin';
    protected string $apiVersion = 'v2';
    protected string $domain = 'https://api.linkedin.com';

    public function __construct($auth, $http, $config)
    {
        parent::__construct($auth, $http, $config, $this->platform);
    }

    public function posts(): PostsManagerInterface
    {
        return new LinkedInPosts($this);
    }

    public function analytics(): AnalyticsManagerInterface
    {
        throw new \RuntimeException('Analytics not yet implemented for LinkedIn');
    }

    public function ads(): AdManagerInterface
    {
        throw new \RuntimeException('Ads not yet implemented for LinkedIn');
    }

    public function inbox(): InboxManagerInterface
    {
        throw new \RuntimeException('Inbox not yet implemented for LinkedIn');
    }

    public function getEndpoint(string $path): string
    {
        return "{$this->domain}/{$this->apiVersion}/{$path}";
    }
}