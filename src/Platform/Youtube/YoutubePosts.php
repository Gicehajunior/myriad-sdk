<?php

namespace Xfix\Myriad\Platform\Youtube;

use Xfix\Myriad\Models\Post;
use Xfix\Myriad\Models\PostResult;
use Xfix\Myriad\Platform\PostsInterface;

class YoutubePosts implements PostsInterface
{
	protected YoutubePlatform $platform;

	public function __construct(YoutubePlatform $platform)
	{
		$this->platform = $platform;
	}

	public function publish(Post $post): PostResult
	{
		$this->platform->requireAuthentication();
		$media = array_values(array_filter($post->getMedia()));

		if (count($media) !== 1 || filter_var($media[0], FILTER_VALIDATE_URL)) {
			return new PostResult(false, null, 'YouTube requires exactly one local video file.');
		}

		$videoPath = (string) $media[0];

		if (! is_file($videoPath) || ! is_readable($videoPath)) {
			return new PostResult(false, null, 'YouTube video file is missing or unreadable.');
		}

		$contents = file_get_contents($videoPath);
		$contentType = mime_content_type($videoPath) ?: '';

		if ($contents === false || ! str_starts_with($contentType, 'video/')) {
			return new PostResult(false, null, 'YouTube requires a valid video file.');
		}

		$metadata = $post->getMetadata();
		$privacyStatus = $metadata['privacy_status'] ?? 'private';

		if (! in_array($privacyStatus, ['private', 'unlisted', 'public'], true)) {
			return new PostResult(false, null, 'Invalid YouTube privacy status.');
		}

		$initialization = $this->platform->initializeVideoUpload([
			'snippet' => [
				'title' => $metadata['title'] ?? substr($post->getContent(), 0, 100),
				'description' => $post->getContent(),
				'tags' => $metadata['tags'] ?? [],
				'categoryId' => (string) ($metadata['category_id'] ?? '22'),
			],
			'status' => [
				'privacyStatus' => $privacyStatus,
				'selfDeclaredMadeForKids' => (bool) ($metadata['made_for_kids'] ?? false),
			],
		], strlen($contents), $contentType);

		$uploadUrl = $initialization['headers']['Location'][0] ?? null;

		if (! $uploadUrl) {
			return $this->platform->publishResponse($initialization['error'] ?? $initialization['data'] ?? $initialization);
		}

		return $this->platform->publishResponse(
			$this->platform->uploadVideo($uploadUrl, $contents, $contentType)
		);
	}

	public function schedule(Post $post): PostResult
	{
		return new PostResult(false, null, 'Scheduling not yet implemented for YouTube');
	}
}
