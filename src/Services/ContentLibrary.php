<?php

namespace Xfix\Myriad\Services;

use Xfix\Myriad\Models\Post;

class ContentLibrary
{
    protected array $library = [];

    public function add(Post $post): void
    {
        $this->library[] = $post;
    }

    public function getAll(): array
    {
        return $this->library;
    }
}
