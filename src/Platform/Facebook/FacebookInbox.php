<?php

namespace Xfix\Myriad\Platform\Facebook;

interface InboxInterface
{
    public function getMessages(array $filters = []): array;
    public function reply(string $messageId, string $text): bool;
    public function getComments(string $postId): array;
    public function deleteComment(string $commentId): bool;
}