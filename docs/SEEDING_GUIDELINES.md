# Seeding guidelines

Run `php artisan db:seed` after migrating the intended development database. DatabaseSeeder wraps the foundational sequence in a transaction.

| Seeder | Defaults |
| --- | --- |
| PermissionSeeder | Granular module/action keys |
| RoleSeeder and RolePermissionSeeder | Eight initial roles and their initial grants |
| CorePageSeeder | Seven core pages and two legal drafts |
| ServiceSeeder and IndustrySeeder | Nine exact service names and six industries |
| PortfolioCategorySeeder and FaqCategorySeeder | Configurable initial categories |
| NavigationSeeder | Four menu locations and starter items |
| SettingsSeeder | Typed defaults and nulls for unconfirmed details |
| MediaAssetRegistrySeeder | Pending private entries from the source manifest |

Seeders use stable slugs/keys and core page types. Preserve those keys or change them through an explicit data operation. Existing edits, published content and archived or soft-deleted seed records are preserved. Initial grants/items are created with a new role/menu so intentionally removed permissions and links stay removed.

Factories are separate development fixtures. Faker is a development dependency. Override keys and dates for deterministic tests. The foundational sequence does not create credentials, sample clients, reviews, campaigns, metrics or media files.
