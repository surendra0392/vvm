<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin;
use App\Models\Page;
use App\Services\Editorial\PublicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PagePublicationController
{
    public function __construct(
        private readonly PublicationService $publication,
    ) {}

    public function publish(Request $request, Page $page): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $this->publication->publish($page, $admin, null, allowDirectPublish: (bool) $request->boolean('direct_publish', true));

        return to_route('admin.pages.show', $page)->with('admin_status', 'Page revision published.');
    }

    public function unpublish(Request $request, Page $page): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $this->publication->unpublish($page, $admin);

        return to_route('admin.pages.show', $page)->with('admin_status', 'Page unpublished.');
    }
}
