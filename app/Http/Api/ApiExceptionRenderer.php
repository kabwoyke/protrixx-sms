<?php

declare(strict_types=1);

namespace App\Http\Api;

use App\Domain\Identity\Exceptions\TooManyAttempts;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * One error shape for every /api response:
 *
 *     { "error": { "code": "not_found", "message": "...", "request_id": "..." } }
 *
 * plus "errors" (field => messages) for validation failures. `code` is a stable machine-readable
 * string clients may switch on; `message` is human text and may change. Unexpected exceptions
 * never leak their message or trace.
 */
final class ApiExceptionRenderer
{
    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        return match (true) {
            $e instanceof ApiError => $this->respond($e->status, $e->errorCode),
            $e instanceof TooManyAttempts => $this->respond(429, 'too_many_requests')->withHeaders(['Retry-After' => (string) $e->retryAfterSeconds]),
            $e instanceof ValidationException => $this->respond(422, 'validation_failed', $e->errors()),
            $e instanceof AuthenticationException => $this->respond(401, 'unauthenticated'),
            $e instanceof AuthorizationException => $this->respond(403, 'forbidden'),
            $e instanceof ModelNotFoundException => $this->respond(404, 'not_found'),
            $e instanceof HttpExceptionInterface => $this->fromHttp($e),
            default => $this->respond(500, 'server_error'),
        };
    }

    private function fromHttp(HttpExceptionInterface $e): JsonResponse
    {
        $code = match ($e->getStatusCode()) {
            400 => 'bad_request',
            401 => 'unauthenticated',
            403 => 'forbidden',
            404 => 'not_found',
            405 => 'method_not_allowed',
            409 => 'conflict',
            419 => 'session_expired',
            422 => 'unprocessable',
            429 => 'too_many_requests',
            503 => 'service_unavailable',
            default => $e->getStatusCode() >= 500 ? 'server_error' : 'http_error',
        };

        $response = $this->respond($e->getStatusCode(), $code);

        foreach ($e->getHeaders() as $name => $value) {
            $response->headers->set($name, $value);
        }

        return $response;
    }

    /**
     * @param  array<string, list<string>>|null  $fieldErrors
     */
    private function respond(int $status, string $code, ?array $fieldErrors = null): JsonResponse
    {
        $body = ['error' => [
            'code' => $code,
            'message' => __("api.errors.{$code}"),
            'request_id' => Context::get('request_id'),
        ]];

        if ($fieldErrors !== null) {
            $body['errors'] = $fieldErrors;
        }

        return new JsonResponse($body, $status);
    }
}
