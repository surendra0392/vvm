<?php

namespace App\Http\Controllers\Admin\Seo;

use App\Services\Seo\SeoAuditService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class SeoInventoryController
{
    public function __construct(
        private readonly SeoAuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        $search = Str::lower(trim((string) $request->query('search', '')));
        $type = trim((string) $request->query('type', ''));
        $status = trim((string) $request->query('status', ''));
        $issue = trim((string) $request->query('issue', ''));
        $sort = trim((string) $request->query('sort', 'title'));
        $dir = strtolower((string) $request->query('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $rows = array_values(array_filter(
            $this->audit->buildInventory(),
            static function (array $row) use ($search, $type, $status, $issue): bool {
                if ($search !== '') {
                    $haystack = Str::lower($row['title'].' '.$row['canonical_path'].' '.$row['effective_title']);
                    if (! Str::contains($haystack, $search)) {
                        return false;
                    }
                }
                if ($type !== '' && $row['content_type'] !== $type) {
                    return false;
                }
                if ($status !== '' && $row['status'] !== $status) {
                    return false;
                }
                if ($issue === 'missing_title' && $row['has_explicit_title']) {
                    return false;
                }
                if ($issue === 'missing_description' && $row['has_explicit_description']) {
                    return false;
                }
                if ($issue === 'missing_image' && $row['has_social_image']) {
                    return false;
                }
                if ($issue === 'duplicate_title' && ! $row['duplicate_title']) {
                    return false;
                }

                return true;
            },
        ));

        usort($rows, static function (array $a, array $b) use ($sort, $dir): int {
            $valA = (string) ($a[$sort] ?? $a['title']);
            $valB = (string) ($b[$sort] ?? $b['title']);
            $cmp = strcasecmp($valA, $valB);

            return $dir === 'desc' ? -$cmp : $cmp;
        });

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 15;
        $total = count($rows);
        $slice = array_slice($rows, ($page - 1) * $perPage, $perPage);

        $paginator = (new LengthAwarePaginator($slice, $total, $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]))->withQueryString();

        return Inertia::render('admin/seo/inventory', [
            'inventory' => $paginator,
            'filters' => [
                'search' => $search,
                'type' => $type,
                'status' => $status,
                'issue' => $issue,
                'sort' => $sort,
                'dir' => $dir,
            ],
        ]);
    }
}
