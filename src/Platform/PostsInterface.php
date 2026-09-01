<?php

namespace Xfix\Myriad\Platform;

use Xfix\Myriad\Models\Post;
use Xfix\Myriad\Models\PostResult;

interface PostsInterface
{
    public function publish(Post $post): PostResult;
    public function schedule(Post $post): PostResult;
}