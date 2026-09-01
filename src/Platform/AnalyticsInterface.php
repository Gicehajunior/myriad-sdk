<?php

namespace Xfix\Myriad\Platform;

use Xfix\Myriad\Models\Post;
use Xfix\Myriad\Models\PostResult;

interface AnalyticsInterface
{
    public function getPostInsights(string $postId): array;
}
