<?php

namespace Xfix\Myriad\Platform\Instagram;

use Xfix\Myriad\Platform\BasePlatform;
use Xfix\Myriad\Platform\PlatformInterface;
use Xfix\Myriad\Platform\PlatformInterface\PostsManagerInterface;
use Xfix\Myriad\Platform\PlatformInterface\AnalyticsManagerInterface;
use Xfix\Myriad\Platform\PlatformInterface\AdManagerInterface;
use Xfix\Myriad\Platform\PlatformInterface\InboxManagerInterface;

class InstagramPlatform extends BasePlatform implements PlatformInterface
{
    protected string $platform = 'instagram';
    protected string $apiVersion = 'v20.0';
    protected string $graphDomain = 'https://graph.facebook.com';

    public function __construct($auth, $http, $config)
    {
        parent::__construct($auth, $http, $config, $this->platform);
    }

    public function posts(): PostsManagerInterface
    {
        return new InstagramPosts($this);
    }

    public function analytics(): AnalyticsManagerInterface
    {
        throw new \RuntimeException('Analytics not yet implemented for Instagram');
    }

    public function ads(): AdManagerInterface
    {
        throw new \RuntimeException('Ads not yet implemented for Instagram');
    }

    public function inbox(): InboxManagerInterface
    {
        throw new \RuntimeException('Inbox not yet implemented for Instagram');
    }

    public function getEndpoint(string $path): string
    {
        return "{$this->graphDomain}/{$this->apiVersion}/{$path}";
    }
}