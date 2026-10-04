<?php

declare(strict_types=1);

namespace Moe\MultiTenant\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class TenantInactiveException extends Exception implements HttpExceptionInterface
{
    public function __construct(string $tenantName = '')
    {
        $message = 'Tenant is inactive.';
        if ($tenantName) {
            $message = "Tenant [{$tenantName}] is inactive. Access denied.";
        }

        parent::__construct($message, 403);
    }

    public function getStatusCode(): int
    {
        return 403;
    }

    public function getHeaders(): array
    {
        return [];
    }

    public function render(Request $request): ?JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], 403);
        }

        return null;
    }
}
