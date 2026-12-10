<?php

declare(strict_types=1);

namespace App\Foundation;

/**
 * Exception carrying an HTTP status code.
 *
 * The exception handler reads getStatusCode(); throwing this from the router
 * or container keeps invalid requests as 404s rather than surfacing a 500.
 */
final class HttpException extends \RuntimeException
{
    public function __construct(private readonly int $status, string $message = '')
    {
        parent::__construct($message !== '' ? $message : 'HTTP ' . $status);
    }

    public function getStatusCode(): int
    {
        return $this->status;
    }
}
