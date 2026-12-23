# Administrator authentication

The `admin` session guard uses the Eloquent `admins` provider and `App\Models\Admin`. The `admins` password broker resolves the same provider, with tokens in `admin_password_reset_tokens`. The default `web` guard remains independent. Public registration, sign-in and the starter dashboard have no routes.

Fortify's default routes remain disabled. Visual Vibe Media owns the prefixed route names and controllers, uses Laravel's timeboxed guard validation and password broker, and uses Fortify's bound TOTP provider and recovery-code generator. Eloquent's encrypted casts handle storage. The Fortify model trait would add a second encryption boundary.

The web middleware runs session handling and CSRF before the admin route middleware. Guests use a guard-aware redirect. Session and account eligibility are checked before mandatory enrollment, granular permissions, recent password confirmation and route-specific throttles. Admin requests and errors receive private no-store, noindex, frame denial, nosniff and a no-referrer policy. Public Inertia props exclude administrator data. Admin Inertia history is encrypted and its key cleared on logout. The private pages bypass SSR. Login, forgot-password, confirmation and challenge screens are eligible for SSR without security credentials in the payload.

- [Route inventory](AUTHENTICATION_ROUTE_REFERENCE.md)
- [Administrator security policy](ADMIN_SECURITY_POLICY.md)
- [Password recovery](PASSWORD_RECOVERY.md)
- [Two-factor authentication](TWO_FACTOR_AUTHENTICATION.md)

Framework references are [Fortify](https://laravel.com/docs/13.x/fortify), [password reset](https://laravel.com/docs/13.x/passwords) and [Inertia history encryption](https://inertiajs.com/docs/v3/security/history-encryption).
