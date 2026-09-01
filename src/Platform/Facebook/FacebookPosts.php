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

    public function __construct(
        AuthManager $auth,
        Config $config,
        HttpClient $http
    ) {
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
        $pageId = $this->auth
            ->getAdditional('facebook')['page_id']
            ?? null;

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
        $pageId = $this->auth
            ->getAdditional('facebook')['page_id']
            ?? null;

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
    protected function publishToPage(
        Post $post,
        string $pageId,
        string $pageToken
    ): PostResult {

        $url = "https://graph.facebook.com/{$this->apiVersion}/{$pageId}/feed";

        $params = [
            'message' => $post->getContent(),
            'access_token' => $pageToken,
        ];

        /*
         * Add media/link when available.
         */
        if ($post->hasMedia()) {

            $media = $post->getMedia();

            $firstMedia = $media[0] ?? null;

            if (
                $firstMedia &&
                filter_var($firstMedia, FILTER_VALIDATE_URL)
            ) {
                $params['link'] = $firstMedia;
            }
        }

        $response = $this->http->post(
            $url,
            $params
        );

        return $this->parseResponse($response);
    }

    /**
     * Schedule a post on a single Facebook Page.
     */
    protected function scheduleToPage(
        Post $post,
        string $pageId,
        string $pageToken
    ): PostResult {

        $scheduledAt = $post->getScheduledAt();

        if (!$scheduledAt) {
            return new PostResult(
                false,
                null,
                'Scheduled time not set.'
            );
        }

        $url = "https://graph.facebook.com/{$this->apiVersion}/{$pageId}/feed";

        $params = [
            'message' => $post->getContent(),
            'scheduled_publish_time' => $scheduledAt->getTimestamp(),
            'published' => false,
            'access_token' => $pageToken,
        ];

        $response = $this->http->post(
            $url,
            $params
        );

        return $this->parseResponse($response);
    }

    /**
     * Convert a Facebook API response into a PostResult.
     */
    protected function parseResponse(
        array $response
    ): PostResult {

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