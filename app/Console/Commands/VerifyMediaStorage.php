<?php

namespace App\Console\Commands;

use App\Enums\AssetStatus;
use App\Enums\Visibility;
use App\Models\MediaAsset;
use Illuminate\Console\Command;

class VerifyMediaStorage extends Command
{
    protected $signature = 'media:verify-storage';

    protected $description = 'Verify local storage integrity, checksums, derivatives, and S3/R2 configuration readiness';

    public function handle(): int
    {
        $assets = MediaAsset::query()->with('media')->get();
        $okOriginals = 0;
        $missingOriginals = 0;
        $checksumMismatches = 0;
        $readyDerivatives = 0;
        $publicLeakCount = 0;

        foreach ($assets as $asset) {
            $original = $asset->getFirstMedia('original');
            if ($original !== null && is_file($original->getPath())) {
                $okOriginals++;
                if ($asset->checksum !== null && ! hash_equals($asset->checksum, (string) hash_file('sha256', $original->getPath()))) {
                    $checksumMismatches++;
                }
                if ($original->hasGeneratedConversion('thumb') && $original->hasGeneratedConversion('card') && $original->hasGeneratedConversion('hero')) {
                    $readyDerivatives++;
                }
            } elseif ($asset->asset_status === AssetStatus::Active) {
                $missingOriginals++;
            }

            if ($asset->visibility === Visibility::Private && $asset->getFirstMedia('public_delivery') !== null) {
                $publicLeakCount++;
            }
        }

        $s3Config = config('filesystems.disks.s3');
        $r2Configured = is_array($s3Config)
            && ! empty($s3Config['key'])
            && ! empty($s3Config['secret'])
            && ! empty($s3Config['bucket'])
            && ! empty($s3Config['endpoint']);

        $this->table(
            ['Check', 'Result'],
            [
                ['Registered media assets', (string) $assets->count()],
                ['Verified physical originals on disk', (string) $okOriginals],
                ['Missing active originals', (string) $missingOriginals],
                ['Checksum mismatches', (string) $checksumMismatches],
                ['Assets with thumb/card/hero WebP derivatives', (string) $readyDerivatives],
                ['Private assets leaked onto public_delivery disk', (string) $publicLeakCount],
                ['public/storage link verified', (is_link(public_path('storage')) || is_dir(public_path('storage')) || realpath(public_path('storage')) !== false) ? 'YES' : 'NO'],
                ['Configured storage disks (private -> public)', config('site.private_media_disk', 'local').' -> '.config('site.public_media_disk', 'public')],
                ['Cloudflare R2 / S3 credentials configured', $r2Configured ? 'CONFIGURED (verify live before prod)' : 'NOT CONFIGURED (local development mode)'],
            ]
        );

        return ($missingOriginals > 0 || $checksumMismatches > 0 || $publicLeakCount > 0)
            ? self::FAILURE
            : self::SUCCESS;
    }
}
