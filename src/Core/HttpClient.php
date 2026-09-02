<?php

namespace Xfix\Myriad\Core;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use Psr\Http\Message\ResponseInterface;
use Xfix\Myriad\Exceptions\MyriadException;

class HttpClient
{
    protected Client $client;
    protected Config $config;

    public function __construct(Config $config, array $options = [])
    {
        $this->config = $config;
        $this->client = new Client(array_merge([
            'timeout' => 30,
            'verify' => true,
        ], $options));
    }

    public function get(string $url, array $query = [], array $headers = []): array
    {
        try {
            $response = $this->client->get($url, [
                'query' => $query,
                'headers' => $headers,
            ]);
            return $this->parseResponse($response);
        } catch (ClientException $e) {
            return $this->handleException($e);
        }
    }

    public function post(string $url, array $data = [], array $headers = [], bool $multipart = false): array
    {
        try {
            $options = ['headers' => $headers];
            if ($multipart) {
                $options['multipart'] = $data;
            } else {
                $options['form_params'] = $data;
            }
            $response = $this->client->post($url, $options);
            return $this->parseResponse($response);
        } catch (ClientException $e) {
            return $this->handleException($e);
        }
    }

    public function postJson(string $url, array $data = [], array $headers = []): array
    {
        try {
            $response = $this->client->post($url, [
                'headers' => $headers,
                'json' => $data,
            ]);
            $data = $this->parseResponse($response);
            $responseId = $response->getHeaderLine('X-RestLi-Id');

            return $responseId && ! isset($data['id'])
                ? array_merge($data, ['id' => $responseId])
                : $data;
        } catch (ClientException $e) {
            return $this->handleException($e);
        }
    }

    public function postJsonWithHeaders(string $url, array $data = [], array $headers = []): array
    {
        try {
            $response = $this->client->post($url, [
                'headers' => $headers,
                'json' => $data,
            ]);

            return [
                'data' => $this->parseResponse($response),
                'headers' => $response->getHeaders(),
            ];
        } catch (ClientException $e) {
            return $this->handleException($e);
        }
    }

    public function getBinary(string $url): array
    {
        try {
            $response = $this->client->get($url);

            return [
                'contents' => (string) $response->getBody(),
                'content_type' => $response->getHeaderLine('Content-Type'),
            ];
        } catch (ClientException $e) {
            return $this->handleException($e);
        }
    }

    public function putBinary(string $url, string $contents, array $headers = []): array
    {
        try {
            $response = $this->client->put($url, [
                'headers' => $headers,
                'body' => $contents,
            ]);

            return $this->parseResponse($response);
        } catch (ClientException $e) {
            return $this->handleException($e);
        }
    }

    public function put(string $url, array $data = [], array $headers = []): array
    {
        try {
            $options = [
                'headers' => $headers,
                'form_params' => $data,
            ];
            $response = $this->client->put($url, $options);
            return $this->parseResponse($response);
        } catch (ClientException $e) {
            return $this->handleException($e);
        }
    }

    public function delete(string $url, array $query = [], array $headers = []): array
    {
        try {
            $response = $this->client->delete($url, [
                'query' => $query,
                'headers' => $headers,
            ]);
            return $this->parseResponse($response);
        } catch (ClientException $e) {
            return $this->handleException($e);
        }
    }

    protected function parseResponse(ResponseInterface $response): array
    {
        $body = (string) $response->getBody();
        return json_decode($body, true) ?: [];
    }

    protected function handleException(ClientException $e): array
    {
        $response = $e->getResponse();
        if ($response) {
            $body = (string) $response->getBody();
            $data = json_decode($body, true);
            if ($data && isset($data['error'])) {
                return ['error' => $data['error']];
            }
            return ['error' => ['message' => $data['message'] ?? $e->getMessage()]];
        }
        return ['error' => ['message' => $e->getMessage()]];
    }
}