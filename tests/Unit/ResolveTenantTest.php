<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Moe\MultiTenant\Contracts\TenantResolverInterface;
use Moe\MultiTenant\Exceptions\TenantInactiveException;
use Moe\MultiTenant\Exceptions\TenantNotFoundException;
use Moe\MultiTenant\Facades\Tenant;
use Moe\MultiTenant\Middleware\ResolveTenant;
use Moe\MultiTenant\Models\Tenant as TenantModel;

beforeEach(function () {
    $this->active = TenantModel::create(['name' => 'Aktif', 'slug' => 'aktif']);
    $this->inactive = TenantModel::create([
        'name' => 'Nonaktif',
        'slug' => 'nonaktif',
        'is_active' => false,
    ]);
});

it('middleware mengimplementasikan TenantResolverInterface', function () {
    expect(new ResolveTenant(app(\Moe\MultiTenant\Contracts\TenantContextInterface::class)))
        ->toBeInstanceOf(TenantResolverInterface::class);
});

it('resolve via header menemukan tenant', function () {
    config()->set('moe-multitenant.detection_mode', 'header');

    $request = Request::create('/');
    $request->headers->set('X-Tenant', 'aktif');

    $middleware = new ResolveTenant(app(\Moe\MultiTenant\Contracts\TenantContextInterface::class));
    $resolved = $middleware->resolve($request);

    expect($resolved->id)->toBe($this->active->id);
});

it('resolve melempar TenantNotFoundException bila tidak ketemu', function () {
    config()->set('moe-multitenant.detection_mode', 'header');

    $request = Request::create('/');
    $request->headers->set('X-Tenant', 'tidak-ada');

    $middleware = new ResolveTenant(app(\Moe\MultiTenant\Contracts\TenantContextInterface::class));

    expect(fn () => $middleware->resolve($request))
        ->toThrow(TenantNotFoundException::class);
});

it('middleware menolak tenant nonaktif dengan status 403', function () {
    config()->set('moe-multitenant.detection_mode', 'header');

    $request = Request::create('/');
    $request->headers->set('X-Tenant', 'nonaktif');

    $middleware = new ResolveTenant(app(\Moe\MultiTenant\Contracts\TenantContextInterface::class));

    try {
        $middleware->handle($request, fn () => response('ok'));
        $this->fail('Seharusnya melempar TenantInactiveException');
    } catch (TenantInactiveException $e) {
        expect($e->getStatusCode())->toBe(403);
    }
});

it('TenantNotFoundException membawa status 404 untuk HTTP', function () {
    $e = new TenantNotFoundException('abc');

    expect($e)->toBeInstanceOf(\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface::class);
    expect($e->getStatusCode())->toBe(404);
    expect($e->getMessage())->toContain('abc');
});

it('TenantInactiveException membawa status 403 untuk HTTP', function () {
    $e = new TenantInactiveException('Kantor');

    expect($e)->toBeInstanceOf(\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface::class);
    expect($e->getStatusCode())->toBe(403);
    expect($e->getMessage())->toContain('Kantor');
});

it('middleware menetapkan context setelah resolve sukses', function () {
    config()->set('moe-multitenant.detection_mode', 'header');

    $request = Request::create('/');
    $request->headers->set('X-Tenant', 'aktif');

    $middleware = new ResolveTenant(app(\Moe\MultiTenant\Contracts\TenantContextInterface::class));
    $middleware->handle($request, fn () => response('ok'));

    expect(Tenant::has())->toBeTrue();
    expect(Tenant::id())->toBe($this->active->id);
});

it('mode session tanpa user mengembalikan error yang jelas', function () {
    config()->set('moe-multitenant.detection_mode', 'session');

    $request = Request::create('/');
    $middleware = new ResolveTenant(app(\Moe\MultiTenant\Contracts\TenantContextInterface::class));

    expect(fn () => $middleware->resolve($request))
        ->toThrow(TenantNotFoundException::class);
});

it('TenantService dapat di-resolve dari container', function () {
    $service = app(\Moe\MultiTenant\Services\TenantService::class);

    expect($service)->toBeInstanceOf(\Moe\MultiTenant\Services\TenantService::class);

    $tenant = $service->findBySlug('aktif');
    expect($tenant->id)->toBe($this->active->id);
});
