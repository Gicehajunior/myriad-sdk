<?php

namespace Xfix\Myriad\Platform\Instagram;

use Xfix\Myriad\Models\Post;
use Xfix\Myriad\Models\PostResult;
use Xfix\Myriad\Platform\PostsInterface;

class InstagramPosts implements PostsInterface
{
	protected InstagramPlatform $platform;

	public function __construct(InstagramPlatform $platform)
	{
		$this->platform = $platform;
	}

	public function publish(Post $post): PostResult
	{
		$this->platform->requireAuthentication();
		$accountId = $this->platform->getAccountId();

		if (! $accountId) {
			return new PostResult(false, null, 'Instagram professional account ID is required.');
		}

		$media = array_values(array_filter($post->getMedia()));

		if (count($media) !== 1) {
			return new PostResult(false, null, 'Instagram requires exactly one image for this post.');
		}

		$imageUrl = (string) $media[0];

		if (strtolower((string) parse_url($imageUrl, PHP_URL_SCHEME)) !== 'https') {
			return new PostResult(false, null, 'Instagram image URLs must use HTTPS.');
		}

		$container = $this->platform->post(
			$this->platform->getEndpoint($accountId . '/media'),
			[
				'image_url' => $imageUrl,
				'caption' => $post->getContent(),
			]
		);
		$creationId = $container['id'] ?? null;

		if (! $creationId) {
			return $this->platform->publishResponse($container);
		}

		return $this->platform->publishResponse($this->platform->post(
			$this->platform->getEndpoint($accountId . '/media_publish'),
			['creation_id' => $creationId]
		));
	}

	public function schedule(Post $post): PostResult
	{
		return new PostResult(false, null, 'Scheduling not yet implemented for Instagram');
	}
}
