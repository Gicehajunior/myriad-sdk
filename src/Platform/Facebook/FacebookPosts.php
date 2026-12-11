<?php

namespace Xfix\Myriad\Platform\Facebook;

use Xfix\Myriad\Core\AuthManager;
use Xfix\Myriad\Core\Config;
use Xfix\Myriad\Core\HttpClient;
use Xfix\Myriad\Models\Post;
use Xfix\Myriad\Models\PostResult;
use Xfix\Myriad\Platform\PostsInterface;

class FacebookPosts implements PostsInterface
{
    protected AuthManager $auth;
    protected Config $config;
    protected HttpClient $http;

    /**
     * Meta Graph API version.
     */
    protected string $apiVersion = 'v26.0';

    public function __construct(AuthManager $auth, Config $config, HttpClient $http) {
        $this->auth = $auth;
        $this->config = $config;
        $this->http = $http;
    }

    /**
     * Publish a post to a Facebook Page.
     *
     * The access token supplied to AuthManager must be
     * a PAGE access token.
     */
    public function publish(Post $post): PostResult
    {
        /*
         * This is now expected to be a PAGE access token.
         */
        $pageToken = $this->auth->getToken('facebook');

        if (!$pageToken) {
            return new PostResult(
                false,
                null,
                'Facebook Page access token not found.'
            );
        }

        /*
         * Page ID is supplied when the Facebook connection
         * is initialized.
         */
        $pageId = $this->auth->getAdditional('facebook')['page_id'] ?? null;

        if (!$pageId) {
            return new PostResult(
                false,
                null,
                'Facebook Page ID not found.'
            );
        }

        return $this->publishToPage(
            $post,
            $pageId,
            $pageToken
        );
    }

    /**
     * Schedule a post on a Facebook Page.
     *
     * The access token supplied to AuthManager must be
     * a PAGE access token.
     */
    public function schedule(Post $post): PostResult
    {
        /*
         * This is now expected to be a PAGE access token.
         */
        $pageToken = $this->auth->getToken('facebook');

        if (!$pageToken) {
            return new PostResult(
                false,
                null,
                'Facebook Page access token not found.'
            );
        }

        $scheduledAt = $post->getScheduledAt();

        if (!$scheduledAt) {
            return new PostResult(
                false,
                null,
                'Scheduled time not set.'
            );
        }

        /*
         * Page ID is supplied with the connection.
         */
        $pageId = $this->auth ->getAdditional('facebook')['page_id'] ?? null;

        if (!$pageId) {
            return new PostResult(
                false,
                null,
                'Facebook Page ID not found.'
            );
        }

        return $this->scheduleToPage(
            $post,
            $pageId,
            $pageToken
        );
    }

    /**
     * Publish to a single Facebook Page.
     */
    protected function publishToPage(Post $post, string $pageId, string $pageToken): PostResult
    {

        if ($post->hasMedia()) {
            return $this->publishMediaPost($post, $pageId, $pageToken);
        }

        $url = "https://graph.facebook.com/{$this->apiVersion}/{$pageId}/feed";

        $params = [
            'message' => $post->getContent(),
            'access_token' => $pageToken,
        ];

        $response = $this->http->post(
            $url,
            $params
        );

        return $this->parseResponse($response);
    }

    /**
     * Schedule a post on a single Facebook Page.
     */
    protected function scheduleToPage(Post $post, string $pageId, string $pageToken): PostResult
    {

        $scheduledAt = $post->getScheduledAt();

        if (!$scheduledAt) {
            return new PostResult(
                false,
                null,
                'Scheduled time not set.'
            );
        }

        return $post->hasMedia()
            ? $this->publishMediaPost($post, $pageId, $pageToken, $scheduledAt->getTimestamp())
            : $this->publishFeedPost($post->getContent(), $pageId, $pageToken, [], $scheduledAt->getTimestamp());
    }

    protected function publishMediaPost(Post $post, string $pageId, string $pageToken, ?int $scheduledAt = null): PostResult
    {
        $media = array_values(array_filter($post->getMedia(), fn ($item) => trim((string) $item) !== ''));

        if (count($media) === 1) {
            $ext = strtolower(pathinfo($media[0], PATHINFO_EXTENSION));
            if (in_array($ext, ['mp4', 'mov', 'avi', 'mkv', 'webm'], true)) {
                return $this->publishVideo($media[0], $post->getContent(), $pageId, $pageToken, $scheduledAt);
            }
            return $this->publishPhoto($media[0], $post->getContent(), $pageId, $pageToken, $scheduledAt);
        }

        $photoIds = [];

        foreach ($media as $item) {
            $response = $this->uploadUnpublishedPhoto($item, $pageId, $pageToken);

            if (! isset($response['id'])) {
                return $this->parseResponse($response);
            }

            $photoIds[] = $response['id'];
        }

        return $this->publishFeedPost($post->getContent(), $pageId, $pageToken, $photoIds, $scheduledAt);
    }

    protected function publishPhoto(string $media, string $caption, string $pageId, string $pageToken, ?int $scheduledAt): PostResult
    {
        $params = [
            'caption' => $caption,
            'access_token' => $pageToken,
        ];

        if ($scheduledAt) {
            $params['published'] = 'false';
            $params['scheduled_publish_time'] = $scheduledAt;
        }

        $response = $this->postPhoto($media, $pageId, $params);

        return $this->parseResponse($response);
    }

    protected function publishVideo(string $media, string $description, string $pageId, string $pageToken, ?int $scheduledAt): PostResult
    {
        $params = [
            'description' => $description,
            'access_token' => $pageToken,
        ];

        if ($scheduledAt) {
            $params['published'] = 'false';
            $params['scheduled_publish_time'] = $scheduledAt;
        }

        $url = "https://graph.facebook.com/{$this->apiVersion}/{$pageId}/videos";

        if (filter_var($media, FILTER_VALIDATE_URL)) {
            $params['file_url'] = $media;
            return $this->parseResponse($this->http->post($url, $params));
        }

        if (! is_file($media) || ! is_readable($media)) {
            return new PostResult(false, null, 'Facebook video file is missing or unreadable.');
        }

        $multipart = array_map(
            fn ($value, $name) => ['name' => $name, 'contents' => (string) $value],
            $params,
            array_keys($params)
        );
        $multipart[] = [
            'name' => 'source',
            'contents' => fopen($media, 'r'),
            'filename' => basename($media),
        ];

        return $this->parseResponse($this->http->post($url, $multipart, [], true));
    }

    protected function uploadUnpublishedPhoto(string $media, string $pageId, string $pageToken): array
    {
        return $this->postPhoto($media, $pageId, [
            'published' => 'false',
            'access_token' => $pageToken,
        ]);
    }

    protected function publishFeedPost(string $message, string $pageId, string $pageToken, array $photoIds, ?int $scheduledAt): PostResult
    {
        $params = [
            'message' => $message,
            'access_token' => $pageToken,
        ];

        if ($photoIds) {
            $params['attached_media'] = json_encode(array_map(
                fn ($photoId) => ['media_fbid' => $photoId],
                $photoIds
            ));
        }

        if ($scheduledAt) {
            $params['published'] = 'false';
            $params['scheduled_publish_time'] = $scheduledAt;
        }

        return $this->parseResponse($this->http->post(
            "https://graph.facebook.com/{$this->apiVersion}/{$pageId}/feed",
            $params
        ));
    }

    protected function postPhoto(string $media, string $pageId, array $params): array
    {
        $url = "https://graph.facebook.com/{$this->apiVersion}/{$pageId}/photos";

        if (filter_var($media, FILTER_VALIDATE_URL)) {
            $params['url'] = $media;

            return $this->http->post($url, $params);
        }

        if (! is_file($media) || ! is_readable($media)) {
            return ['error' => ['message' => 'Facebook image file is missing or unreadable.']];
        }

        $multipart = array_map(
            fn ($value, $name) => ['name' => $name, 'contents' => (string) $value],
            $params,
            array_keys($params)
        );
        $multipart[] = [
            'name' => 'source',
            'contents' => fopen($media, 'r'),
            'filename' => basename($media),
        ];

        return $this->http->post($url, $multipart, [], true);
    }

    /**
     * Convert a Facebook API response into a PostResult.
     */
    protected function parseResponse(array $response): PostResult
    {

        if (isset($response['id'])) {

            return new PostResult(
                true,
                $response['id'],
                null,
                $response
            );
        }

        $error = $response['error']['message']
            ?? 'Unknown Facebook error.';

        return new PostResult(
            false,
            null,
            $error,
            $response
        );
    }
}
