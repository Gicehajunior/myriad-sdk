<?php

namespace Xfix\Myriad\Exceptions;

use Exception;

class RateLimitException extends Exception
{
    /**
     * RateLimitException constructor.
     *
     * @param string $message
     * @param int $code
     */
    public function __construct(string $message = "Rate limit exceeded.", int $code = 429)
    {
        parent::__construct($message, $code);
    }

    /**
     * Create a RateLimitException from a response.
     *
     * @param array $response
     * @return self
     */
    public static function fromResponse(array $response): self
    {
        $message = $response['error']['message'] ?? 'Rate limit exceeded.';
        $code = $response['error']['code'] ?? 429;
        return new self($message, $code);
    }
}