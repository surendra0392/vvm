<?php

namespace App\Providers;

use App\Enums\AuditEvent;
use App\Models\Admin;
use App\Support\Admin\AdminFlow;
use App\Support\Admin\Audit;
use App\Support\ContentTargets;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Fortify::ignoreRoutes();
    }

    public function boot(): void
    {
        Relation::enforceMorphMap(ContentTargets::MAP);
        Date::use(CarbonImmutable::class);
        DB::prohibitDestructiveCommands($this->app->isProduction());
        Gate::define('admin.permission', fn (Authenticatable $user, string $permission): bool => $user instanceof Admin && $user->hasPermission($permission));

        $trustedProxies = trim((string) config('site.trusted_proxies', ''));
        if ($trustedProxies !== '') {
            TrustProxies::at($trustedProxies === '*'
                ? '*'
                : array_values(array_filter(array_map('trim', explode(',', $trustedProxies)))));
            TrustProxies::withHeaders(
                Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
            );
        }

        RateLimiter::for('admin-reset', function (Request $request): array {
            $email = Str::lower(trim($request->input('email') instanceof \Stringable || is_string($request->input('email'))
                ? (string) $request->input('email') : ''));

            return [
                $this->adminLimit(Limit::perMinutes(15, config()->integer('admin.limits.reset'))->by('email:'.hash('sha256', $email))),
                $this->adminLimit(Limit::perMinutes(15, config()->integer('admin.limits.reset_ip'))->by('ip:'.$request->ip())),
            ];
        });
        RateLimiter::for('admin-challenge', function (Request $request): Limit {
            $pending = $request->session()->get(AdminFlow::PENDING);
            $id = is_array($pending) && is_int($pending['id'] ?? null) ? $pending['id'] : 'guest';

            return $this->adminLimit(Limit::perMinute(config()->integer('admin.limits.challenge'))->by('pending:'.$id.':'.$request->ip()));
        });
        RateLimiter::for('admin-security', fn (Request $request): Limit => $this->adminLimit(
            Limit::perMinute(config()->integer('admin.limits.security'))->by('security:'.$request->user('admin')?->getAuthIdentifier().':'.$request->ip())
        ));

        RateLimiter::for('public-enquiry', function (Request $request): array {
            $perMinute = max(1, (int) config('site.enquiry_limits.per_minute', 5));
            $perHour = max($perMinute, (int) config('site.enquiry_limits.per_hour', 20));
            $sessionHash = hash('sha256', (string) $request->session()->getId());

            $responder = static function (Request $req, array $headers): never {
                abort(429, 'Too many enquiry attempts. Please wait a moment before trying again.', $headers);
            };

            return [
                Limit::perMinute($perMinute)->by('enquiry-ip:'.$request->ip().':'.$sessionHash)->response($responder),
                Limit::perHour($perHour)->by('enquiry-hour:'.$request->ip())->response($responder),
            ];
        });
    }

    private function adminLimit(Limit $limit): Limit
    {
        return $limit->response(function (Request $request, array $headers): never {
            Audit::limited(AuditEvent::AdminThrottled, $request->ip());
            abort(429, 'Too many attempts. Please wait before trying again.', $headers);
        });
    }
}
