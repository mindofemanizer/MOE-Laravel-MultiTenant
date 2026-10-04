# Changelog

All notable changes to this package are documented here.

## [Unreleased]

### Fixed

- **FATAL**: `TenantScope::extend()` menerima 2 argumen wajib, sedangkan Laravel
  memanggilnya dengan 1 argumen (`Builder::withGlobalScope()`). Setiap model yang
  memakai `BelongsToTenant` selalu gagal dengan `ArgumentCountError`. Signature
  dikembalikan ke `extend(Builder $builder)`.
- `BelongsToTenant` menyimpan `tenant_id = null` secara diam-diam saat tidak ada
  tenant aktif. Sekarang melempar `RuntimeException` dengan pesan yang jelas.
- `getTenantColumnName()` tidak konsisten — semula diakses sebagai properti
  (`$model->getTenantColumnName`) padahal berupa method. Kini konsisten sebagai
  method di seluruh paket.
- `TenantNotFoundException` & `TenantInactiveException` mengoper kode 404/403 ke
  `Exception` tetapi tidak mengimplementasi `HttpExceptionInterface`, sehingga
  Laravel mengembalikan **500** alih-alih 404/403. Kini keduanya
  mengimplementasi `HttpExceptionInterface` + `render()` untuk respons JSON.
- `TenantService` di-construct dengan `TenantContext` konkret, sehingga binding
  singleton `TenantContextInterface` tidak berlaku saat override. Kini
  bergantung pada interface.
- `TenantResolverInterface` dideklarasikan tetapi tidak pernah dipakai.
  `ResolveTenant` sekarang mengimplementasikannya (method `resolve()` jadi
  `public` dan melempar `TenantNotFoundException`).

### Added

- `TenantService` kini terdaftar sebagai singleton di container.
- Test regresi untuk `TenantScope` (`tests/Unit/TenantScopeTest.php`).
- Test untuk middleware & exception (`tests/Unit/ResolveTenantTest.php`).

### Changed

- `config('moe-multitenant.super_admin_flag')` default menjadi `null` dengan
  keterangan bahwa fitur bypass super admin belum diimplementasikan (sebelumnya
  `is_super_admin` menyesatkan karena tidak dibaca kode mana pun).

## [1.0.0]

- Rilis awal.
