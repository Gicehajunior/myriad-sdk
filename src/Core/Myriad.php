<?php

namespace Xfix\Myriad\Core;

use Xfix\Myriad\Platform\Facebook\Adapter as FacebookAdapter;
use Xfix\Myriad\Platform\Instagram\Adapter as InstagramAdapter;
use Xfix\Myriad\Platform\LinkedIn\Adapter as LinkedInAdapter;
use Xfix\Myriad\Platform\TikTok\Adapter as TikTokAdapter;
use Xfix\Myriad\Platform\Youtube\Adapter as YoutubeAdapter;

class Myriad
{
    protected Config $config;
    protected AuthManager $auth;
    protected HttpClient $http;
    protected array $platforms = [];

    public function __construct(array $config = [])
    {
        $this->config = new Config($config);
        $this->auth = new AuthManager($this->config);
        $this->http = new HttpClient($this->config);
    }

    public function facebook(): FacebookAdapter
    {
        return $this->platform('facebook', FacebookAdapter::class);
    }

    public function instagram(): InstagramAdapter
    {
        return $this->platform('instagram', InstagramAdapter::class);
    }

    public function linkedin(): LinkedInAdapter
    {
        return $this->platform('linkedin', LinkedInAdapter::class);
    }

    public function tiktok(): TikTokAdapter
    {
        return $this->platform('tiktok', TikTokAdapter::class);
    }

    public function youtube(): YoutubeAdapter
    {
        return $this->platform('youtube', YoutubeAdapter::class);
    }

    protected function platform(string $key, string $class)
    {
        if (!isset($this->platforms[$key])) { 
            $this->platforms[$key] = new $class($this->auth, $this->config, $this->http);
        }
        return $this->platforms[$key];
    }

    public function auth(): AuthManager
    {
        return $this->auth;
    }

    public function config(): Config
    {
        return $this->config;
    }

    public function http(): HttpClient
    {
        return $this->http;
    }
}