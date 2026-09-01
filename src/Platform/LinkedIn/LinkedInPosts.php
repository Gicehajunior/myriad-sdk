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
        $author = $organizationUrn ?: 'urn:li:person:' . $personId;

        if (!$organizationUrn && !$personId) {
            return new PostResult(false, null, 'LinkedIn person ID is required.');
        }

        $media = $this->uploadImages($post, $author);

        if ($media instanceof PostResult) {
            return $media;
        }

        $url = $this->platform->getEndpoint('ugcPosts');
        $data = [
            'author' => $author,
            'lifecycleState' => 'PUBLISHED',
            'specificContent' => [
                'com.linkedin.ugc.ShareContent' => [
                    'shareCommentary' => [
                        'text' => $post->getContent(),
                    ],
                    'shareMediaCategory' => $media ? 'IMAGE' : 'NONE',
                ],
            ],
            'visibility' => [
                'com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC',
            ],
        ];

        if ($media) {
            $data['specificContent']['com.linkedin.ugc.ShareContent']['media'] = $media;
        }

        $response = $this->platform->post($url, $data);
        return $this->platform->publishResponse($response);
    }

    protected function uploadImages(Post $post, string $author): array|PostResult
    {
        $mediaAssets = [];

        foreach ($post->getMedia() as $mediaPath) {
            $media = $this->loadImage((string) $mediaPath);

            if ($media instanceof PostResult) {
                return $media;
            }

            $registration = $this->platform->post(
                $this->platform->getEndpoint('assets?action=registerUpload'),
                [
                    'registerUploadRequest' => [
                        'recipes' => ['urn:li:digitalmediaRecipe:feedshare-image'],
                        'owner' => $author,
                        'serviceRelationships' => [[
                            'relationshipType' => 'OWNER',
                            'identifier' => 'urn:li:userGeneratedContent',
                        ]],
                    ],
                ]
            );

            $uploadUrl = $registration['value']['uploadMechanism']
                ['com.linkedin.digitalmedia.uploading.MediaUploadHttpRequest']['uploadUrl']
                ?? null;
            $asset = $registration['value']['asset'] ?? null;

            if (! $uploadUrl || ! $asset) {
                return new PostResult(false, null, 'LinkedIn image upload registration failed.', $registration);
            }

            $upload = $this->platform->uploadImage($uploadUrl, $media['contents'], $media['content_type']);

            if (isset($upload['error'])) {
                return new PostResult(false, null, 'LinkedIn image upload failed.', $upload);
            }

            $mediaAssets[] = [
                'status' => 'READY',
                'media' => $asset,
            ];
        }

        return $mediaAssets;
    }

    protected function loadImage(string $mediaPath): array|PostResult
    {
        if (filter_var($mediaPath, FILTER_VALIDATE_URL)) {
            $media = $this->platform->getMedia($mediaPath);

            if (isset($media['error'])) {
                return new PostResult(false, null, 'Unable to download LinkedIn image.', $media);
            }
        } elseif (is_file($mediaPath) && is_readable($mediaPath)) {
            $contents = file_get_contents($mediaPath);
            $media = [
                'contents' => $contents === false ? '' : $contents,
                'content_type' => mime_content_type($mediaPath) ?: '',
            ];
        } else {
            return new PostResult(false, null, 'LinkedIn image file is missing or unreadable.');
        }

        if ($media['contents'] === '' || ! str_starts_with($media['content_type'], 'image/')) {
            return new PostResult(false, null, 'LinkedIn supports image uploads only for this post.');
        }

        return $media;
    }

    public function schedule(Post $post): PostResult
    {
        return new PostResult(false, null, 'Scheduling not yet implemented for LinkedIn');
    }
}