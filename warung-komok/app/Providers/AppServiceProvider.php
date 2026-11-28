<?php



namespace App\Providers;



use App\AuthRateLimits;

use App\Models\AuditLog;

use App\Models\CartItem;

use App\Models\Order;

use App\Models\Product;

use App\Models\StoreSetting;

use App\Models\User;

use App\Models\UserSession;

use App\Policies\AuditLogPolicy;

use App\Policies\CartItemPolicy;

use App\Policies\OrderPolicy;

use App\Policies\ProductPolicy;

use App\Policies\StoreSettingPolicy;

use App\Policies\UserPolicy;

use App\Policies\UserSessionPolicy;

use Illuminate\Cache\RateLimiter;

use Illuminate\Cache\RateLimiting\Limit;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\Gate;

use Illuminate\Support\ServiceProvider;

use Symfony\Component\HttpFoundation\Response;



class AppServiceProvider extends ServiceProvider

{

    public function register(): void

    {

        $this->app->afterResolving(RateLimiter::class, function (RateLimiter $limiter): void {

            $limiter->for('login', fn (Request $request): Limit => Limit::perMinute(5)

                ->by(AuthRateLimits::loginKey($request))

                ->response(fn (Request $request, array $headers): Response => AuthRateLimits::response($request, $headers, login: true)));

            $limiter->for('registration', fn (Request $request): Limit => Limit::perMinute(5)

                ->by(hash('sha256', (string) $request->ip()))

                ->response(fn (Request $request, array $headers): Response => AuthRateLimits::response($request, $headers, login: false)));

            $limiter->for('recovery-issue', fn (Request $request): Limit => Limit::perMinute(5)->by((string) $request->user()?->id)

                ->response(fn (Request $request, array $headers): Response => AuthRateLimits::recoveryResponse($request, $headers)));

            $limiter->for('recovery-use', fn (Request $request): Limit => Limit::perMinute(5)->by(hash('sha256', (string) $request->ip()))

                ->response(fn (Request $request, array $headers): Response => AuthRateLimits::recoveryResponse($request, $headers)));

            $limiter->for('checkout', fn (Request $request): Limit => Limit::perMinute(5)->by((string) $request->user()?->id)

                ->response(fn (Request $request, array $headers): Response => AuthRateLimits::checkoutResponse($request, $headers)));

            $limiter->for('payment-proof', fn (Request $request): Limit => Limit::perMinute(5)->by((string) $request->user()?->id)

                ->response(fn (Request $request, array $headers): Response => AuthRateLimits::paymentProofResponse($request, $headers)));

        });

    }



    public function boot(): void

    {

        Gate::policy(AuditLog::class, AuditLogPolicy::class);

        Gate::policy(CartItem::class, CartItemPolicy::class);

        Gate::policy(Order::class, OrderPolicy::class);

        Gate::policy(Product::class, ProductPolicy::class);

        Gate::policy(User::class, UserPolicy::class);

        Gate::policy(StoreSetting::class, StoreSettingPolicy::class);

        Gate::policy(UserSession::class, UserSessionPolicy::class);

    }

}

