<?php

namespace Xfix\Myriad\Platform\TikTok;

use Xfix\Myriad\Models\Post;
use Xfix\Myriad\Models\PostResult;
use Xfix\Myriad\Platform\PostsInterface;

class TikTokPosts implements PostsInterface
{
    protected TikTokPlatform $platform;

    public function __construct(TikTokPlatform $platform)
    {
        $this->platform = $platform;
    }

    public function publish(Post $post): PostResult
    {
        $this->platform->requireAuthentication();

        $mediaPaths = array_values(array_filter($post->getMedia()));

        if (empty($mediaPaths)) {
            return new PostResult(false, null, 'TikTok requires at least one media file (video or image).');
        }

        // Detect media type: if any media is a video, use video publishing;
        // otherwise use image publishing (supports single image or carousel).
        $hasVideo = false;
        foreach ($mediaPaths as $mediaPath) {
            $media = $this->loadMedia($mediaPath);
            if ($media instanceof PostResult) {
                return $media;
            }
            if (str_starts_with($media['content_type'], 'video/')) {
                $hasVideo = true;
                break;
            }
        }

        if ($hasVideo) {
            return $this->publishVideo($post, $mediaPaths);
        }

        return $this->publishImage($post, $mediaPaths);
    }

    protected function publishFromUrl(array $postInfo, string $videoUrl): PostResult
    {
        if (strtolower((string) parse_url($videoUrl, PHP_URL_SCHEME)) !== 'https') {
            return new PostResult(false, null, 'TikTok video URLs must use HTTPS.');
        }

        return $this->platform->publishResponse($this->platform->initializeVideoPublish([
            'post_info' => $postInfo,
            'source_info' => [
                'source' => 'PULL_FROM_URL',
                'video_url' => $videoUrl,
            ],
        ]));
    }

    protected function getPostInfo(Post $post): array|PostResult
    {
        $metadata = $post->getMetadata();
        $privacyLevel = $metadata['privacy_level'] ?? 'SELF_ONLY';

        if (! in_array($privacyLevel, ['PUBLIC_TO_EVERYONE', 'MUTUAL_FOLLOW_FRIENDS', 'SELF_ONLY'], true)) {
            return new PostResult(false, null, 'Invalid TikTok privacy level.');
        }

        return [
            'title' => $post->getContent(),
            'privacy_level' => $privacyLevel,
            'disable_duet' => (bool) ($metadata['disable_duet'] ?? false),
            'disable_comment' => (bool) ($metadata['disable_comment'] ?? false),
            'disable_stitch' => (bool) ($metadata['disable_stitch'] ?? false),
        ];
    }

    protected function publishVideo(Post $post, array $mediaPaths): PostResult
    {
        $postInfo = $this->getPostInfo($post);

        if ($postInfo instanceof PostResult) {
            return $postInfo;
        }

        $videoPath = (string) $mediaPaths[0];

        if (filter_var($videoPath, FILTER_VALIDATE_URL)) {
            return $this->publishFromUrl($postInfo, $videoPath);
        }

        $video = $this->loadMedia($videoPath);

        if ($video instanceof PostResult) {
            return $video;
        }

        $videoSize = strlen($video['contents']);
        $minimumChunkSize = 5 * 1024 * 1024;
        $chunkSize = $videoSize <= $minimumChunkSize ? $videoSize : $minimumChunkSize;
        $chunkCount = (int) ceil($videoSize / $chunkSize);
        $response = $this->platform->initializeVideoPublish([
            'post_info' => $postInfo,
            'source_info' => [
                'source' => 'FILE_UPLOAD',
                'video_size' => $videoSize,
                'chunk_size' => $chunkSize,
                'total_chunk_count' => $chunkCount,
            ],
        ]);

        $uploadUrl = $response['data']['upload_url'] ?? null;

        if (! $uploadUrl) {
            return $this->platform->publishResponse($response);
        }

        for ($chunkIndex = 0; $chunkIndex < $chunkCount; $chunkIndex++) {
            $start = $chunkIndex * $chunkSize;
            $chunk = substr($video['contents'], $start, $chunkSize);
            $end = $start + strlen($chunk) - 1;
            $upload = $this->platform->uploadVideoChunk(
                $uploadUrl,
                $chunk,
                $video['content_type'],
                "bytes {$start}-{$end}/{$videoSize}"
            );

            if (isset($upload['error'])) {
                return new PostResult(false, null, 'TikTok video upload failed.', $upload);
            }
        }

        return $this->platform->publishResponse($response);
    }

    protected function publishImage(Post $post, array $mediaPaths): PostResult
    {
        $postInfo = $this->getPostInfo($post);

        if ($postInfo instanceof PostResult) {
            return $postInfo;
        }

        $imageSizes = [];
        $imageContents = [];

        foreach ($mediaPaths as $index => $mediaPath) {
            $media = $this->loadMedia($mediaPath);

            if ($media instanceof PostResult) {
                return $media;
            }

            if (str_starts_with($media['content_type'], 'video/')) {
                return new PostResult(false, null, 'TikTok image posts cannot contain video files. Use video publishing instead.');
            }

            $imageSizes[] = [
                'size' => 'ORIGINAL',
                'image_size_bytes' => strlen($media['contents']),
            ];

            $imageContents[] = $media;
        }

        $response = $this->platform->initializeImagePublish([
            'post_info' => $postInfo,
            'source_info' => [
                'source' => 'FILE_UPLOAD',
                'image_sizes' => $imageSizes,
            ],
        ]);

        $uploadUrl = $response['data']['upload_url'] ?? null;

        if (! $uploadUrl) {
            return $this->platform->publishResponse($response);
        }

        $uploadUrls = is_array($uploadUrl) ? $uploadUrl : [$uploadUrl];

        foreach ($uploadUrls as $index => $url) {
            if (! isset($imageContents[$index])) {
                break;
            }

            $media = $imageContents[$index];
            $upload = $this->platform->uploadImage(
                $url,
                $media['contents'],
                $media['content_type']
            );

            if (isset($upload['error'])) {
                return new PostResult(false, null, 'TikTok image upload failed.', $upload);
            }
        }

        return $this->platform->publishResponse($response);
    }

    protected function loadMedia(string $mediaPath): array|PostResult
    {
        if (filter_var($mediaPath, FILTER_VALIDATE_URL)) {
            $media = $this->platform->getMedia($mediaPath);

            if (isset($media['error'])) {
                return new PostResult(false, null, 'Unable to download TikTok media.', $media);
            }
        } elseif (is_file($mediaPath) && is_readable($mediaPath)) {
            $contents = file_get_contents($mediaPath);
            $media = [
                'contents' => $contents === false ? '' : $contents,
                'content_type' => mime_content_type($mediaPath) ?: '',
            ];
        } else {
            return new PostResult(false, null, 'TikTok media file is missing or unreadable.');
        }

        if ($media['contents'] === '' || empty($media['content_type'])) {
            return new PostResult(false, null, 'TikTok media file is invalid or empty.');
        }

        return $media;
    }

    public function schedule(Post $post): PostResult
    {
        return new PostResult(false, null, 'Scheduling not yet implemented for TikTok');
    }
}