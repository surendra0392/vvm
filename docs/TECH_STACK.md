# Technology stack

Verified against the local toolchain and the stable versions selected by Composer and npm. The [Composer lockfile](../composer.lock) and [npm lockfile](../package-lock.json) record every transitive package exactly.

| Runtime | Version used |
| --- | --- |
| PHP | 8.4.28 |
| Composer | 2.10.3 |
| Node.js | 26.12.0 |
| npm | 11.20.0 |
| MySQL Server | 8.4.13 LTS, isolated instance |

## Direct Composer packages

| Package | Version |
| --- | --- |
| laravel/framework | 13.46.0 |
| inertiajs/inertia-laravel | 3.8.0 |
| laravel/fortify | 1.45.0 |
| laravel/tinker | 3.2.0 |
| league/flysystem-aws-s3-v3 | 3.35.3 |
| spatie/laravel-medialibrary | 11.23.17 |
| larastan/larastan | 3.16.0 |
| laravel/pint | 1.32.3 |
| nunomaduro/collision | 8.9.6 |
| pestphp/pest | 5.4.0 |
| pestphp/pest-plugin-laravel | 5.0.1 |
| fakerphp/faker (development only) | 1.24.1 |

Laravel Mail comes from the framework with Symfony Mailer 8.2.1. Laravel filesystem uses Flysystem 3.36.0 and the local adapter 3.35.3. Pest resolves PHPUnit 13.4.7.

## Direct npm packages

| Package | Version |
| --- | --- |
| @eslint/js | 10.0.1 |
| @gsap/react | 2.1.2 |
| @inertiajs/react | 3.11.0 |
| @inertiajs/vite | 3.11.0 |
| @radix-ui/react-label | 2.1.20 |
| @radix-ui/react-slot | 1.5.3 |
| @tailwindcss/vite | 4.3.5 |
| @types/node | 24.19.5 |
| @types/react | 19.3.3 |
| @types/react-dom | 19.3.0 |
| @vitejs/plugin-react | 6.3.1 |
| class-variance-authority | 0.7.1 |
| clsx | 2.1.1 |
| eslint | 10.16.0 |
| eslint-plugin-react-hooks | 7.1.1 |
| gsap, including ScrollTrigger | 3.15.1 |
| laravel-vite-plugin | 3.2.1 |
| lucide-react | 1.90.0 |
| motion | 15.0.2 |
| prettier | 3.10.2 |
| react | 19.3.1 |
| react-dom | 19.3.1 |
| tailwind-merge | 3.7.3 |
| tailwindcss | 4.3.5 |
| typescript | 5.9.3 |
| typescript-eslint | 8.75.0 |
| vite | 8.4.2 |

shadcn/ui components are copied source from the official starter template. Retained primitives are Button, Card, Input and Label, with the shared `cn` utility.

## Compatibility decisions

- The older published project tag uses Laravel 12 and Inertia 2. This foundation uses the official React starter source at [commit 528c23b](https://github.com/laravel/react-starter-kit/tree/528c23be248f19a316048a1f8fbe3f74d6c73807) with stable Laravel 13 and Inertia 3 dependencies. [Laravel starter kit documentation](https://laravel.com/docs/13.x/starter-kits)
- The template's Vite Plus tooling was replaced with plain Vite, ESLint and Prettier to meet the brief. Inertia's Vite plugin supports Vite 8 and its React adapter declares compatible React 19 peers. The Vite plugin generates the SSR entry from the shared React source. [Inertia SSR documentation](https://laravel.com/inertia/docs/server-side-rendering)
- The Laravel Pest plugin supports Laravel 13 and Pest 5. Pest 5 requires PHP 8.4 and supplies its compatible PHPUnit release. Composer checked the Laravel and PHP constraints for Media Library 11. [Spatie requirements](https://spatie.be/docs/laravel-medialibrary/v11/requirements)
- Motion declares React 19 support with an optional Remix peer. The GSAP React hook accepts the installed GSAP and React versions. [Motion installation](https://motion.dev/docs/react-installation) [GSAP React guide](https://gsap.com/resources/React/)
- The pre-existing MySQL 8.0 service requires credentials. Verification uses a separate loopback-only MySQL 8.4 LTS server. [MySQL LTS release documentation](https://dev.mysql.com/doc/refman/8.4/en/mysql-releases.html)
