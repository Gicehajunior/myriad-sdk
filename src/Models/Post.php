<?php

namespace Xfix\Myriad\Models;

use DateTime;

class Post
{
    protected string $content = '';
    protected array $media = [];
    protected ?DateTime $scheduledAt = null;
    protected array $metadata = [];

    public function setContent(string $content): self
    {
        $this->content = $content;
        return $this;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function addMedia(string $path): self
    {
        $this->media[] = $path;
        return $this;
    }

    public function getMedia(): array
    {
        return $this->media;
    }

    public function hasMedia(): bool
    {
        return !empty($this->media);
    }

    public function setScheduledAt(DateTime $datetime): self
    {
        $this->scheduledAt = $datetime;
        return $this;
    }

    public function getScheduledAt(): ?DateTime
    {
        return $this->scheduledAt;
    }

    public function setMetadata(array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }
}