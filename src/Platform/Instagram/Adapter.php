<?php

namespace Xfix\Myriad\Platform\Instagram;

use Xfix\Myriad\Core\AuthManager;
use Xfix\Myriad\Core\Config;
use Xfix\Myriad\Core\HttpClient;
use Xfix\Myriad\Platform\AdsInterface;
use Xfix\Myriad\Platform\AnalyticsInterface;
use Xfix\Myriad\Platform\InboxInterface;
use Xfix\Myriad\Platform\PlatformInterface;
use Xfix\Myriad\Platform\PostsInterface;

class Adapter implements PlatformInterface
{
    protected InstagramPlatform $platform;

    public function __construct(AuthManager $auth, Config $config, HttpClient $http)
    {
        $this->platform = new InstagramPlatform($auth, $http, $config);
    }

    public function auth(): AuthManager
    {
        return $this->platform->auth();
    }

    public function posts(): PostsInterface
    {
        return $this->platform->posts();
    }

    public function analytics(): AnalyticsInterface
    {
        return $this->platform->analytics();
    }

    public function ads(): AdsInterface
    {
        return $this->platform->ads();
    }

    public function inbox(): InboxInterface
    {
        return $this->platform->inbox();
    }

    public function getPlatformName(): string
    {
        return 'instagram';
    }
}
