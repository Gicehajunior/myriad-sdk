<?php

namespace Xfix\Myriad\Platform;

use Xfix\Myriad\Models\Post;
use Xfix\Myriad\Models\PostResult;

interface AdsInterface
{
    public function createCampaign(array $params): array;
}