<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Client\Response;

class TodoistApiException extends Exception
{
    public function __construct(
        string $message = '',
        public ?int $statusCode = null,
        public ?array $responseData = null,
        public ?Response $response = null,
        int $code = 0,
        ?Exception $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    public static function fromResponse(Response $response): self
    {
        $statusCode = $response->status();
        $responseData = $response->json();

        $message = match ($statusCode) {
            400 => 'Bad Request: Invalid request parameters',
            401 => 'Unauthorized: Invalid or missing authentication token',
            403 => 'Forbidden: Insufficient permissions',
            404 => 'Not Found: Resource not found',
            429 => 'Too Many Requests: Rate limit exceeded',
            500 => 'Internal Server Error: Todoist server error',
            default => "HTTP Error {$statusCode}: {$response->body()}"
        };

        return new self(
            message: $message,
            statusCode: $statusCode,
            responseData: $responseData,
            response: $response,
            code: $statusCode
        );
    }

    public function getResponseData(): ?array
    {
        return $this->responseData;
    }

    public function getStatusCode(): ?int
    {
        return $this->statusCode;
    }

    public function getResponse(): ?Response
    {
        return $this->response;
    }
}
