<?php

namespace Xfix\Myriad\Models;

class PostResult
{
    protected bool $success;
    protected ?string $postId;
    protected ?string $errorMessage;
    protected array $rawResponse;

    public function __construct(bool $success, ?string $postId = null, ?string $errorMessage = null, array $rawResponse = [])
    {
        $this->success = $success;
        $this->postId = $postId;
        $this->errorMessage = $errorMessage;
        $this->rawResponse = $rawResponse;
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function getPostId(): ?string
    {
        return $this->postId;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function getRawResponse(): array
    {
        return $this->rawResponse;
    }
}