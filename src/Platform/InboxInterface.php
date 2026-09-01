<?php

namespace Xfix\Myriad\Platform;

use Xfix\Myriad\Models\Post;
use Xfix\Myriad\Models\PostResult;

interface InboxInterface
{
    public function getMessages(): array;
}