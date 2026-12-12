<?php

namespace App\Support\Marketplace;

use App\Models\MarketplaceAdminActivity;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductPackage;
use App\Models\MarketplaceProductVersion;
use App\Models\User;
use App\Support\Admin\PlatformSecurityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class MarketplacePackageManager
{
    private const DISK = 'marketplace_packages';

    public function __construct(private readonly PlatformSecurityLogger $securityLogger) {}

    public function upload(MarketplaceProductVersion $version, UploadedFile $file, User $actor): MarketplaceProductPackage
    {
        $version->loadMissing(['product.category', 'license']);
        $product = $version->product;

        abort_unless($product !== null && $product->status === 'published' && $product->category?->is_active === true && ! $product->is_demo, 404);
        abort_unless((int) $product->current_version === (int) $version->version, 404);

        if ($version->license === null) {
            throw ValidationException::withMessages(['package' => __('marketplace_admin.package_license_required')]);
        }

        if ($version->package()->exists()) {
            throw ValidationException::withMessages(['package' => __('marketplace_admin.package_already_uploaded')]);
        }

        $temporaryPath = $file->getRealPath();
        if (! is_string($temporaryPath) || ! is_file($temporaryPath)) {
            throw ValidationException::withMessages(['package' => __('marketplace_admin.package_upload_failed')]);
        }

        $checksum = hash_file('sha256', $temporaryPath);
        $size = $file->getSize();
        if (! is_string($checksum) || ! is_int($size) || $size < 1) {
            throw ValidationException::withMessages(['package' => __('marketplace_admin.package_upload_failed')]);
        }

        $path = $file->store('products/'.$product->getKey().'/versions/'.$version->getKey(), self::DISK);
        if (! is_string($path)) {
            throw ValidationException::withMessages(['package' => __('marketplace_admin.package_upload_failed')]);
        }

        try {
            return DB::transaction(function () use ($version, $actor, $product, $path, $checksum, $size): MarketplaceProductPackage {
                $lockedProduct = MarketplaceProduct::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
                $lockedProduct->loadMissing('category');
                $lockedVersion = MarketplaceProductVersion::query()->whereKey($version->getKey())->lockForUpdate()->firstOrFail();

                abort_unless($lockedProduct->status === 'published' && $lockedProduct->category?->is_active === true && ! $lockedProduct->is_demo, 404);
                abort_unless((int) $lockedProduct->current_version === (int) $lockedVersion->version, 404);
                if (! $lockedVersion->license()->exists()) {
                    throw ValidationException::withMessages(['package' => __('marketplace_admin.package_license_required')]);
                }
                if ($lockedVersion->package()->exists()) {
                    throw ValidationException::withMessages(['package' => __('marketplace_admin.package_already_uploaded')]);
                }

                $package = MarketplaceProductPackage::query()->create([
                    'product_id' => $lockedProduct->getKey(),
                    'product_version_id' => $lockedVersion->getKey(),
                    'disk' => self::DISK,
                    'path' => $path,
                    'size_bytes' => $size,
                    'sha256' => $checksum,
                    'uploaded_by_user_id' => $actor->getKey(),
                ]);

                MarketplaceAdminActivity::query()->create([
                    'actor_user_id' => $actor->getKey(),
                    'product_id' => $lockedProduct->getKey(),
                    'event' => 'package.uploaded',
                    'metadata' => [
                        'slug' => $lockedProduct->slug,
                        'version' => (int) $lockedVersion->version,
                        'size_bytes' => $size,
                        'sha256' => $checksum,
                    ],
                ]);
                $this->securityLogger->record(
                    $actor,
                    'admin.marketplace.package.uploaded',
                    MarketplaceProductPackage::class,
                    (int) $package->getKey(),
                    metadata: [
                        'product_id' => (int) $lockedProduct->getKey(),
                        'version' => (int) $lockedVersion->version,
                        'size_bytes' => $size,
                        'sha256' => $checksum,
                    ],
                );

                return $package;
            }, attempts: 3);
        } catch (Throwable $exception) {
            Storage::disk(self::DISK)->delete($path);
            throw $exception;
        }
    }
}
