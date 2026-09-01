<?php

namespace Xfix\Myriad\Platform\TikTok;

use Xfix\Myriad\Models\Post;
use Xfix\Myriad\Models\PostResult;
use Xfix\Myriad\Platform\PostsManagerInterface;

class TikTokPosts implements PostsManagerInterface
{
    protected TikTokPlatform $platform;

    public function __construct(TikTokPlatform $platform)
    {
        $this->platform = $platform;
    }

    public function publish(Post $post): PostResult
    {
        $this->platform->requireToken();

        // TikTok requires video upload; we'll implement a simplified version.
        $media = $post->getMedia();
        if (empty($media)) {
            return new PostResult(false, null, 'TikTok requires a video.');
        }

        // In a real implementation, you'd upload the video to TikTok's endpoint.
        // This is a placeholder.
        $url = $this->platform->getEndpoint('video/upload/');
        $params = [
            'video' => curl_file_create($media[0]), // Path to video file
            'description' => $post->getContent(),
        ];

        $response = $this->platform->http->post($url, $params);
        return $this->platform->parseResponse($response);
    }

    public function schedule(Post $post): PostResult
    {
        return new PostResult(false, null, 'Scheduling not yet implemented for TikTok');
    }
}