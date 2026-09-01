<?php

namespace Xfix\Myriad\Platform\LinkedIn;

use Xfix\Myriad\Models\Post;
use Xfix\Myriad\Models\PostResult;
use Xfix\Myriad\Platform\PostsManagerInterface;

class LinkedInPosts implements PostsManagerInterface
{
    protected LinkedInPlatform $platform;

    public function __construct(LinkedInPlatform $platform)
    {
        $this->platform = $platform;
    }

    public function publish(Post $post): PostResult
    {
        $this->platform->requireToken();
        $personId = $this->platform->getAdditional()['person_id'] ?? null;

        if (!$personId) {
            return new PostResult(false, null, 'LinkedIn person ID is required.');
        }

        $url = $this->platform->getEndpoint('ugcPosts');
        $data = [
            'author' => 'urn:li:person:' . $personId,
            'lifecycleState' => 'PUBLISHED',
            'specificContent' => [
                'com.linkedin.ugc.ShareContent' => [
                    'shareCommentary' => [
                        'text' => $post->getContent(),
                    ],
                    'shareMediaCategory' => 'NONE',
                ],
            ],
            'visibility' => 'PUBLIC',
        ];

        $response = $this->platform->http->post($url, $data);
        return $this->platform->parseResponse($response);
    }

    public function schedule(Post $post): PostResult
    {
        return new PostResult(false, null, 'Scheduling not yet implemented for LinkedIn');
    }
}