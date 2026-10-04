<?php

declare(strict_types=1);

namespace Moe\MultiTenant\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class TenantNotFoundException extends Exception implements HttpExceptionInterface
{
    public function __construct(string $identifier = '')
    {
        $message = 'Tenant not found.';
        if ($identifier) {
            $message = "Tenant [{$identifier}] not found.";
        }

        parent::__construct($message, 404);
    }

    public function getStatusCode(): int
    {
        return 404;
    }

    public function getHeaders(): array
    {
        return [];
    }

    public function render(Request $request): ?JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], 404);
        }

        return null;
    }
}
