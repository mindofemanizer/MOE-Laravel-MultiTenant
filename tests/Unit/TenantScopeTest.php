<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Moe\MultiTenant\Facades\Tenant;
use Moe\MultiTenant\Models\Tenant as TenantModel;
use Moe\MultiTenant\Traits\BelongsToTenant;

/**
 * Model uji yang memakai BelongsToTenant.
 */
class ScopeTestPost extends Model
{
    use BelongsToTenant;

    protected $table = 'scope_test_posts';

    protected $fillable = ['tenant_id', 'judul'];

    public $timestamps = true;
}

beforeEach(function () {
    Schema::create('scope_test_posts', function (Blueprint $table) {
        $table->id();
        $table->uuid('tenant_id');
        $table->string('judul');
        $table->timestamps();
    });

    $this->tenantA = TenantModel::create(['name' => 'Tenant A', 'slug' => 'tenant-a']);
    $this->tenantB = TenantModel::create(['name' => 'Tenant B', 'slug' => 'tenant-b']);

    Tenant::set($this->tenantA);
    ScopeTestPost::create(['judul' => 'A1']);
    ScopeTestPost::create(['judul' => 'A2']);

    Tenant::set($this->tenantB);
    ScopeTestPost::create(['judul' => 'B1']);
});

afterEach(function () {
    Schema::dropIfExists('scope_test_posts');
    Tenant::clear();
});

it('tidak crash saat model dipakai (regresi ArgumentCountError)', function () {
    // Bug v1.0.0: TenantScope::extend() menerima 2 argumen wajib,
    // sementara Laravel memanggilnya dengan 1 argumen.
    Tenant::set($this->tenantA);

    expect(fn () => ScopeTestPost::count())->not->toThrow(Throwable::class);
    expect(ScopeTestPost::count())->toBe(2);
});

it('mengisolasi query per tenant', function () {
    Tenant::set($this->tenantA);
    expect(ScopeTestPost::count())->toBe(2);

    Tenant::set($this->tenantB);
    expect(ScopeTestPost::count())->toBe(1);

    Tenant::set($this->tenantA);
    expect(ScopeTestPost::count())->toBe(2);
});

it('bypass scope lewat allTenants()', function () {
    Tenant::set($this->tenantA);

    expect(ScopeTestPost::allTenants()->count())->toBe(3);
});

it('bypass scope lewat scopeAllTenants()', function () {
    Tenant::set($this->tenantA);

    expect(ScopeTestPost::query()->allTenants()->count())->toBe(3);
});

it('fail-closed: tanpa tenant aktif menghasilkan 0 baris', function () {
    Tenant::clear();

    expect(ScopeTestPost::count())->toBe(0);
});

it('otomatis mengisi tenant_id saat create', function () {
    Tenant::set($this->tenantB);

    $post = ScopeTestPost::create(['judul' => 'Otomatis']);

    expect($post->tenant_id)->toBe($this->tenantB->id);
});

it('menolak create tanpa tenant aktif (bukan silent null)', function () {
    Tenant::clear();

    expect(fn () => ScopeTestPost::create(['judul' => 'Tanpa Tenant']))
        ->toThrow(RuntimeException::class);
});

it('mendukung kolom tenant kustom via properti $tenantColumn', function () {
    Schema::create('scope_test_custom', function (Blueprint $table) {
        $table->id();
        $table->uuid('org_id')->nullable();
        $table->string('judul');
        $table->timestamps();
    });

    $model = new class extends Model {
        use BelongsToTenant;

        protected $table = 'scope_test_custom';

        protected $fillable = ['org_id', 'judul'];

        protected $tenantColumn = 'org_id';

        public $timestamps = true;
    };

    Tenant::set($this->tenantA);

    expect($model->getTenantColumnName())->toBe('org_id');

    $row = $model->create(['judul' => 'Kustom']);
    expect($row->org_id)->toBe($this->tenantA->id);

    Schema::dropIfExists('scope_test_custom');
});
