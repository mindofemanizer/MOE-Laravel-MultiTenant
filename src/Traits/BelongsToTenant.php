<?php

declare(strict_types=1);

namespace Moe\MultiTenant\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Moe\MultiTenant\Facades\Tenant;
use Moe\MultiTenant\Models\Tenant as TenantModel;
use Moe\MultiTenant\Scopes\TenantScope;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function (Model $model) {
            $column = $model->getTenantColumnName();

            if ($model->{$column}) {
                return;
            }

            $tenantId = Tenant::id();

            // Tanpa tenant aktif, jangan simpan null diam-diam — beri pesan
            // yang jelas alih-alih membiarkan error constraint database.
            if (! $tenantId) {
                throw new \RuntimeException(sprintf(
                    'Tidak dapat menyimpan [%s]: tidak ada tenant aktif di context. '
                    .'Set tenant terlebih dahulu via Tenant::set() atau isi kolom [%s] secara manual.',
                    $model::class,
                    $column
                ));
            }

            $model->forceFill([$column => $tenantId]);
        });
    }

    /**
     * Nama kolom yang menyimpan tenant id pada model ini.
     *
     * Dapat di-override di model dengan mendefinisikan properti
     * `protected $tenantColumn = 'nama_kolom';`
     */
    public function getTenantColumnName(): string
    {
        if (isset($this->tenantColumn)) {
            return $this->tenantColumn;
        }

        return config('moe-multitenant.tenant_column', 'tenant_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(
            config('moe-multitenant.tenant_model', TenantModel::class),
            $this->getTenantColumnName()
        );
    }

    public function scopeByTenant(Builder $query, string $tenantId): Builder
    {
        return $query->where(
            $this->getTenantColumnName(),
            $tenantId
        );
    }

    public function scopeAllTenants(Builder $query): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class);
    }

    public function getTenantId(): ?string
    {
        return $this->{$this->getTenantColumnName()};
    }
}
