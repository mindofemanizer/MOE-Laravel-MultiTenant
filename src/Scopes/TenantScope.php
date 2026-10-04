<?php

declare(strict_types=1);

namespace Moe\MultiTenant\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Moe\MultiTenant\Facades\Tenant;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! Tenant::has()) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($this->getTenantColumn($model), Tenant::id());
    }

    /**
     * Daftarkan macro pada builder.
     *
     * Catatan: Laravel memanggil `$scope->extend($builder)` dengan SATU
     * argumen (lihat Illuminate\Database\Eloquent\Builder::withGlobalScope()).
     * Signature ini harus tetap `extend(Builder $builder)` — menambahkan
     * parameter wajib akan memicu ArgumentCountError di setiap model.
     */
    public function extend(Builder $builder): void
    {
        $scope = $this;

        $builder->macro('byTenant', function (Builder $builder) use ($scope) {
            if (! Tenant::has()) {
                return $builder->whereRaw('1 = 0');
            }

            return $builder->where(
                $scope->getTenantColumn($builder->getModel()),
                Tenant::id()
            );
        });

        $builder->macro('allTenants', function (Builder $builder) use ($scope) {
            return $builder->withoutGlobalScope($scope);
        });
    }

    public function getTenantColumn(Model $model): string
    {
        // Model yang memakai trait BelongsToTenant menyediakan method ini.
        if (method_exists($model, 'getTenantColumnName')) {
            return $model->getTenantColumnName();
        }

        return config('moe-multitenant.tenant_column', 'tenant_id');
    }
}
