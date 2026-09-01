<?php

namespace Xfix\Myriad\Platform\LinkedIn;

use Xfix\Myriad\Models\Post;
use Xfix\Myriad\Models\PostResult;
use Xfix\Myriad\Platform\PostsInterface;

class LinkedInPosts implements PostsInterface
{
    protected LinkedInPlatform $platform;

    public function __construct(LinkedInPlatform $platform)
    {
        $this->platform = $platform;
    }

    public function publish(Post $post): PostResult
    {
        $this->platform->requireAuthentication();
        $organizationUrn = $this->platform->getOrganizationUrn();
        $personId = $this->platform->getPersonId();

        if (!$organizationUrn && !$personId) {
            return new PostResult(false, null, 'LinkedIn person ID is required.');
        }

        $url = $this->platform->getEndpoint('ugcPosts');
        $data = [
            'author' => $organizationUrn ?: 'urn:li:person:' . $personId,
            'lifecycleState' => 'PUBLISHED',
            'specificContent' => [
                'com.linkedin.ugc.ShareContent' => [
                    'shareCommentary' => [
                        'text' => $post->getContent(),
                    ],
                    'shareMediaCategory' => 'NONE',
                ],
            ],
            'visibility' => [
                'com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC',
            ],
        ];

        $response = $this->platform->post($url, $data);
        return $this->platform->publishResponse($response);
    }

    public function schedule(Post $post): PostResult
    {
        return new PostResult(false, null, 'Scheduling not yet implemented for LinkedIn');
    }
}