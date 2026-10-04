<?php

declare(strict_types=1);

namespace Moe\MultiTenant\Middleware;

use Closure;
use Illuminate\Http\Request;
use Moe\MultiTenant\Contracts\TenantContextInterface;
use Moe\MultiTenant\Contracts\TenantResolverInterface;
use Moe\MultiTenant\Exceptions\TenantInactiveException;
use Moe\MultiTenant\Exceptions\TenantNotFoundException;

class ResolveTenant implements TenantResolverInterface
{
    public function __construct(
        protected TenantContextInterface $context
    ) {}

    public function handle(Request $request, Closure $next)
    {
        $tenant = $this->resolve($request);

        if (! $tenant->is_active) {
            throw new TenantInactiveException($tenant->name);
        }

        $this->context->set($tenant);

        return $next($request);
    }

    public function resolve(Request $request): mixed
    {
        $mode = config('moe-multitenant.detection_mode', 'header');
        $tenantModel = $this->getTenantModel();

        $tenant = match ($mode) {
            'subdomain' => $this->resolveFromSubdomain($request, $tenantModel),
            'path' => $this->resolveFromPath($request, $tenantModel),
            'session' => $this->resolveFromSession($request, $tenantModel),
            default => $this->resolveFromHeader($request, $tenantModel),
        };

        if ($tenant) {
            return $tenant;
        }

        throw new TenantNotFoundException($this->getIdentifier($request));
    }

    protected function resolveFromHeader(Request $request, $model)
    {
        $header = config('moe-multitenant.header_name', 'X-Tenant');
        $value = $request->header($header);

        if (! $value) {
            return null;
        }

        return $model->where('slug', $value)
            ->orWhere($model->getKeyName(), $value)
            ->first();
    }

    protected function resolveFromSubdomain(Request $request, $model)
    {
        $host = $request->getHost();
        $parts = explode('.', $host);

        if (count($parts) < 3) {
            return null;
        }

        $slug = $parts[0];
        $column = config('moe-multitenant.subdomain_column', 'slug');

        return $model->where($column, $slug)->first();
    }

    protected function resolveFromPath(Request $request, $model)
    {
        $segment = config('moe-multitenant.path_segment', 1);
        $slug = $request->segment($segment);

        if (! $slug) {
            return null;
        }

        return $model->where('slug', $slug)->first();
    }

    protected function resolveFromSession(Request $request, $model)
    {
        $user = $request->user();

        if (! $user || ! method_exists($user, 'tenant')) {
            return null;
        }

        return $user->tenant;
    }

    protected function getIdentifier(Request $request): string
    {
        $mode = config('moe-multitenant.detection_mode', 'header');

        return match ($mode) {
            'subdomain' => explode('.', $request->getHost())[0] ?? '',
            'path' => $request->segment(config('moe-multitenant.path_segment', 1)) ?? '',
            'session' => $request->user()?->email ?? '',
            default => $request->header(config('moe-multitenant.header_name', 'X-Tenant'), ''),
        };
    }

    protected function getTenantModel()
    {
        $modelClass = config('moe-multitenant.tenant_model', \Moe\MultiTenant\Models\Tenant::class);

        return new $modelClass;
    }
}
