<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Page;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NavigationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $menus = [
                'primary_header' => ['Primary header', ['home', 'about', 'services', 'industries', 'portfolio', 'film-promotions', 'contact']],
                'footer_services' => ['Footer services', []],
                'footer_company' => ['Footer company', ['home', 'about', 'portfolio', 'film-promotions', 'contact']],
                'footer_legal' => ['Footer legal', ['privacy-policy', 'terms-and-conditions']],
            ];

            foreach ($menus as $location => [$name, $pages]) {
                $menu = Menu::firstOrCreate(['location' => $location], ['name' => $name, 'menu_key' => $location]);

                if (! $menu->wasRecentlyCreated) {
                    continue;
                }

                foreach ($pages as $index => $slug) {
                    $page = Page::query()->where('slug', $slug)->first();

                    if ($page !== null) {
                        $this->addItem($menu, $page, 'internal_page', $slug === 'portfolio' ? 'Our Work' : $page->title, $index + 1);
                    }
                }

                if ($location === 'footer_services') {
                    $services = Service::query()->whereIn('slug', array_keys(ServiceSeeder::SERVICES))->ordered()->get();

                    foreach ($services as $index => $service) {
                        $this->addItem($menu, $service, 'service', $service->name, $index + 1);
                    }
                }
            }
        });
    }

    private function addItem(Menu $menu, Model $target, string $type, string $label, int $order): void
    {
        $menu->items()->create([
            'label' => $label,
            'link_type' => $type,
            'linkable_type' => $target->getMorphClass(),
            'linkable_id' => $target->getKey(),
            'sort_order' => $order,
        ]);
    }
}
