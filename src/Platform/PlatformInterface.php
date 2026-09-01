<?php

namespace Xfix\Myriad\Platform;

use Xfix\Myriad\Models\Post;
use Xfix\Myriad\Models\PostResult;

interface PlatformInterface
{
    public function posts(): PostsInterface;
    public function analytics(): AnalyticsInterface;
    public function ads(): AdsInterface;
    public function inbox(): InboxInterface;
}

interface AdsInterface
{
    public function createCampaign(array $params): array;
}

interface InboxInterface
{
    public function getMessages(): array;
}