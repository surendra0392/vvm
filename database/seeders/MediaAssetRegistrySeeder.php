<?php

namespace Database\Seeders;

use App\Models\MediaAsset;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use UnexpectedValueException;

class MediaAssetRegistrySeeder extends Seeder
{
    public function run(): void
    {
        $manifest = json_decode(File::get(storage_path('app/design-assets/website/manifest.json')), true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($manifest)) {
            throw new UnexpectedValueException('Expected a website asset manifest.');
        }

        foreach ($manifest as $entry) {
            if (! is_array($entry) || ! is_string($entry['asset_key'] ?? null)) {
                throw new UnexpectedValueException('Each asset manifest entry needs a stable key.');
            }

            MediaAsset::withTrashed()->firstOrCreate(
                ['asset_key' => $entry['asset_key']],
                Arr::only($entry, ['title', 'original_filename', 'asset_category', 'mime_type', 'width', 'height', 'file_size', 'checksum'])
                    + ['source_type' => 'generated', 'asset_status' => 'pending_import', 'visibility' => 'private'],
            );
        }
    }
}
