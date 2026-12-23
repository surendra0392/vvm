<?php

namespace App\Services\Seo;

use App\Enums\AuditEvent;
use App\Models\Admin;
use App\Models\Redirect;
use App\Support\Admin\Audit;
use App\Support\SafeDestination;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class RedirectService
{
    /** @var list<string> */
    public const array RESERVED_PREFIXES = [
        '/admin',
        '/enquiries',
        '/robots.txt',
        '/sitemap.xml',
        '/up',
        '/dev',
        '/storage',
        '/api',
        '/sanctum',
    ];

    public function __construct(
        private readonly PublicCacheInvalidator $cacheInvalidator,
    ) {}

    public function isReservedSource(string $path): bool
    {
        $normalized = SafeDestination::path($path);
        foreach (self::RESERVED_PREFIXES as $prefix) {
            if ($normalized === $prefix || str_starts_with($normalized, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, Admin $actor, bool $allowExternal = false): Redirect
    {
        [$source, $destination, $statusCode, $isExternal] = $this->validatePayload($data, null, $allowExternal);

        return $this->persist(new Redirect, $source, $destination, $statusCode, $data, $actor, $isExternal, true);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Redirect $redirect, array $data, Admin $actor, bool $allowExternal = false): Redirect
    {
        [$source, $destination, $statusCode, $isExternal] = $this->validatePayload($data, $redirect->id, $allowExternal);

        return $this->persist($redirect, $source, $destination, $statusCode, $data, $actor, $isExternal, false);
    }

    public function delete(Redirect $redirect, Admin $actor): void
    {
        DB::transaction(function () use ($redirect, $actor): void {
            $old = ['source_path' => $redirect->source_path, 'destination' => $redirect->destination, 'status_code' => $redirect->status_code];
            $id = $redirect->id;
            $source = $redirect->source_path;
            $redirect->delete();

            Audit::recordModel(
                AuditEvent::RecordDeleted,
                'redirects',
                $actor,
                null,
                "Deleted redirect {$source}",
                $old,
                ['deleted_redirect_id' => $id],
            );
        }, 3);

        $this->cacheInvalidator->forgetRedirects();
        $this->cacheInvalidator->forgetSitemap();
    }

    /**
     * Safely records a 301 redirect when an already-published slug changes on publication.
     * Never triggered on working-draft saves.
     */
    public function recordPublishedSlugChange(string $oldPath, string $newPath, Admin $actor): ?Redirect
    {
        $normalizedOld = SafeDestination::path($oldPath);
        $normalizedNew = SafeDestination::path($newPath);

        if ($normalizedOld === $normalizedNew || $this->isReservedSource($normalizedOld)) {
            return null;
        }

        if (! Schema::hasTable('redirects')) {
            return null;
        }

        return DB::transaction(function () use ($normalizedOld, $normalizedNew, $actor): Redirect {
            // Avoid circular loop if $normalizedNew itself currently redirects back to $normalizedOld
            $reverse = Redirect::query()->where('source_path', $normalizedNew)->first();
            if ($reverse !== null && SafeDestination::path($reverse->destination) === $normalizedOld) {
                $reverse->delete();
            }

            $existing = Redirect::query()->where('source_path', $normalizedOld)->first();
            if ($existing !== null) {
                $existing->fill([
                    'destination' => $normalizedNew,
                    'status_code' => 301,
                    'is_active' => true,
                    'description' => 'Updated automatically on published slug change',
                    'updated_by_admin_id' => $actor->id,
                ])->save();

                return $existing;
            }

            $redirect = new Redirect([
                'source_path' => $normalizedOld,
                'destination' => $normalizedNew,
                'status_code' => 301,
                'is_active' => true,
                'description' => 'Created automatically on published slug change',
                'created_by_admin_id' => $actor->id,
                'updated_by_admin_id' => $actor->id,
            ]);
            $redirect->save();

            Audit::recordModel(
                AuditEvent::RecordCreated,
                'redirects',
                $actor,
                $redirect,
                "Auto-created 301 redirect {$normalizedOld} -> {$normalizedNew} on slug change",
            );

            $this->cacheInvalidator->forgetRedirects();
            $this->cacheInvalidator->forgetSitemap();

            return $redirect;
        }, 3);
    }

    /**
     * Returns active source -> destination pairs normalized for O(1) lookup in middleware.
     *
     * @return array<string, array{id: int, destination: string, status_code: int}>
     */
    public function cachedActiveMap(): array
    {
        if (! Schema::hasTable('redirects')) {
            return [];
        }

        return Cache::remember(PublicCacheInvalidator::KEY_REDIRECTS_MAP, now()->addMinutes(30), function (): array {
            $map = [];
            foreach (Redirect::query()->where('is_active', true)->get(['id', 'source_path', 'destination', 'status_code']) as $row) {
                $map[SafeDestination::path($row->source_path)] = [
                    'id' => $row->id,
                    'destination' => $row->destination,
                    'status_code' => $row->status_code,
                ];
            }

            return $map;
        });
    }

    /**
     * Detects redirect chains (A -> B -> C) across existing redirects without modifying records.
     *
     * @return list<array{source_path: string, intermediate: string, final_destination: string}>
     */
    public function detectChains(): array
    {
        $rows = Redirect::query()->where('is_active', true)->pluck('destination', 'source_path')->all();
        $chains = [];
        foreach ($rows as $src => $dest) {
            $normDest = SafeDestination::internal($dest) ? SafeDestination::path($dest) : null;
            if ($normDest !== null && isset($rows[$normDest])) {
                $chains[] = [
                    'source_path' => (string) $src,
                    'intermediate' => $normDest,
                    'final_destination' => (string) $rows[$normDest],
                ];
            }
        }

        return $chains;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: string, 1: string, 2: int, 3: bool}
     */
    private function validatePayload(array $data, ?int $ignoreId, bool $allowExternal): array
    {
        $rawSource = trim((string) ($data['source_path'] ?? ''));
        $rawDest = trim((string) ($data['destination'] ?? ''));
        $statusCode = (int) ($data['status_code'] ?? 301);

        if ($rawSource === '' || ! str_starts_with($rawSource, '/')) {
            throw ValidationException::withMessages(['source_path' => 'Source path must begin with /.']);
        }
        if (! SafeDestination::internal($rawSource)) {
            throw ValidationException::withMessages(['source_path' => 'Source path contains unsafe characters or relative traversal.']);
        }

        $normalizedSource = SafeDestination::path($rawSource);
        if ($this->isReservedSource($normalizedSource)) {
            throw ValidationException::withMessages(['source_path' => 'Protected application, admin, media, or SEO system paths cannot be overridden by redirects.']);
        }

        if (Redirect::query()->where('source_path', $normalizedSource)->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            throw ValidationException::withMessages(['source_path' => 'A redirect for this source path already exists.']);
        }

        if (! in_array($statusCode, [301, 302], true)) {
            throw ValidationException::withMessages(['status_code' => 'Only 301 (Permanent) and 302 (Temporary) redirects are supported.']);
        }

        $isExternal = SafeDestination::external($rawDest);
        if ($isExternal) {
            if (! $allowExternal) {
                throw ValidationException::withMessages(['destination' => 'External HTTPS redirects require explicit indexing authority.']);
            }
            $normalizedDest = $rawDest;
        } elseif (SafeDestination::internal($rawDest)) {
            $normalizedDest = SafeDestination::path($rawDest) === $rawDest ? $rawDest : $rawDest;
            if (SafeDestination::path($rawDest) === $normalizedSource) {
                throw ValidationException::withMessages(['destination' => 'Source path and destination cannot resolve to the same URL.']);
            }
        } else {
            throw ValidationException::withMessages(['destination' => 'Destination must be a clean internal path or an authorized HTTPS URL.']);
        }

        return [$normalizedSource, $normalizedDest, $statusCode, $isExternal];
    }

    /** @param array<string, mixed> $data */
    private function persist(Redirect $redirect, string $source, string $destination, int $statusCode, array $data, Admin $actor, bool $isExternal, bool $creating): Redirect
    {
        try {
            if ($isExternal) {
                Redirect::$allowExternalDestination = true;
            }

            $old = $creating ? null : [
                'source_path' => $redirect->source_path,
                'destination' => $redirect->destination,
                'status_code' => $redirect->status_code,
                'is_active' => $redirect->is_active,
            ];

            DB::transaction(function () use ($redirect, $source, $destination, $statusCode, $data, $actor, $creating, $old): void {
                $redirect->fill([
                    'source_path' => $source,
                    'destination' => $destination,
                    'status_code' => $statusCode,
                    'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
                    'description' => isset($data['description']) && is_string($data['description']) ? mb_substr(trim(strip_tags($data['description'])), 0, 500) : null,
                    'created_by_admin_id' => $creating ? $actor->id : ($redirect->created_by_admin_id ?? $actor->id),
                    'updated_by_admin_id' => $actor->id,
                ]);
                $redirect->save();

                Audit::recordModel(
                    $creating ? AuditEvent::RecordCreated : AuditEvent::RecordUpdated,
                    'redirects',
                    $actor,
                    $redirect,
                    ($creating ? 'Created' : 'Updated')." {$statusCode} redirect {$source} -> {$destination}",
                    $old,
                    ['source_path' => $source, 'destination' => $destination, 'status_code' => $statusCode, 'is_active' => $redirect->is_active],
                );
            }, 3);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['destination' => $e->getMessage()]);
        } finally {
            Redirect::$allowExternalDestination = false;
        }

        $this->cacheInvalidator->forgetRedirects();
        $this->cacheInvalidator->forgetSitemap();

        return $redirect->fresh() ?? $redirect;
    }
}
