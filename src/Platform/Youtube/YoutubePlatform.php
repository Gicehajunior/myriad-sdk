<?php

namespace Xfix\Myriad\Platform\Youtube;

use Xfix\Myriad\Models\PostResult;
use Xfix\Myriad\Platform\AdsInterface;
use Xfix\Myriad\Platform\AnalyticsInterface;
use Xfix\Myriad\Platform\BasePlatform;
use Xfix\Myriad\Platform\InboxInterface;
use Xfix\Myriad\Platform\PlatformInterface;
use Xfix\Myriad\Platform\PostsInterface;

class YoutubePlatform extends BasePlatform implements PlatformInterface
{
	protected string $platform = 'youtube';
	protected string $domain = 'https://www.googleapis.com/youtube/v3';
	protected string $uploadDomain = 'https://www.googleapis.com/upload/youtube/v3';

	public function __construct($auth, $http, $config)
	{
		parent::__construct($auth, $http, $config, $this->platform);
	}

	public function posts(): PostsInterface
	{
		return new YoutubePosts($this);
	}

	public function analytics(): AnalyticsInterface
	{
		throw new \RuntimeException('Analytics not yet implemented for YouTube');
	}

	public function ads(): AdsInterface
	{
		throw new \RuntimeException('Ads not yet implemented for YouTube');
	}

	public function inbox(): InboxInterface
	{
		throw new \RuntimeException('Inbox not yet implemented for YouTube');
	}

	public function requireAuthentication(): void
	{
		$this->requireToken();
	}

	public function initializeVideoUpload(array $metadata, int $videoSize, string $contentType): array
	{
		return $this->http->postJsonWithHeaders(
			$this->uploadDomain . '/videos?uploadType=resumable&part=snippet,status',
			$metadata,
			[
				'Authorization' => 'Bearer ' . $this->getToken(),
				'X-Upload-Content-Length' => (string) $videoSize,
				'X-Upload-Content-Type' => $contentType,
			]
		);
	}

	public function uploadVideo(string $uploadUrl, string $contents, string $contentType): array
	{
		return $this->http->putBinary($uploadUrl, $contents, [
			'Content-Type' => $contentType,
			'Content-Length' => (string) strlen($contents),
		]);
	}

	public function publishResponse(array $response): PostResult
	{
		if (isset($response['id'])) {
			return new PostResult(true, $response['id'], null, $response);
		}

		return new PostResult(false, null, $response['error']['message'] ?? 'YouTube video publishing failed.', $response);
	}
}
