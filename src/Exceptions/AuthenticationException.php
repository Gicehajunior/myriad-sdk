<?php

namespace Xfix\Myriad\Exceptions;

use Exception;

class AuthenticationException extends Exception
{
    /**
     * AuthenticationException constructor.
     *
     * @param string $message
     * @param int $code
     */
    public function __construct(string $message = "Authentication failed.", int $code = 401)
    {
        parent::__construct($message, $code);
    }

    /**
     * Create an AuthenticationException from a response.
     *
     * @param array $response
     * @return self
     */
    public static function fromResponse(array $response): self
    {
        $message = $response['error']['message'] ?? 'Authentication failed.';
        $code = $response['error']['code'] ?? 401;
        return new self($message, $code);
    }
}