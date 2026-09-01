<?php

namespace Xfix\Myriad\Platform\Facebook;

use Xfix\Myriad\Core\Config;
use Xfix\Myriad\Core\AuthManager;
use Xfix\Myriad\Core\HttpClient;
use Xfix\Myriad\Platform\PlatformInterface;
use Xfix\Myriad\Platform\PostsInterface;
use Xfix\Myriad\Platform\AnalyticsInterface;
use Xfix\Myriad\Platform\AdsInterface;
use Xfix\Myriad\Platform\InboxInterface;

class Adapter implements PlatformInterface
{
    protected AuthManager $auth;
    protected Config $config;
    protected HttpClient $http;

    public function __construct(AuthManager $auth, Config $config, HttpClient $http)
    {
        $this->auth = $auth;
        $this->config = $config;
        $this->http = $http;
    }

    public function auth(): AuthManager
    {
        return $this->auth;
    }

    public function posts(): PostsInterface
    { 
        return new FacebookPosts($this->auth, $this->config, $this->http);
    }

    public function analytics(): AnalyticsInterface
    {
        throw new \RuntimeException('Analytics not yet implemented for Facebook');
    }

    public function ads(): AdsInterface
    {
        throw new \RuntimeException('Ads not yet implemented for Facebook');
    }

    public function inbox(): InboxInterface
    {
        throw new \RuntimeException('Inbox not yet implemented for Facebook');
    }

    public function getPlatformName(): string
    {
        return 'facebook';
    }
}