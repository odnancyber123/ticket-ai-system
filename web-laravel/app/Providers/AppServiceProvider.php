<?php

namespace App\Providers;

use App\Contracts\TicketClassifierInterface;
use App\Models\Ticket;
use App\Policies\TicketPolicy;
use App\Services\AI\FastApiTicketClassifier;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TicketClassifierInterface::class, FastApiTicketClassifier::class);
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Gate::policy(Ticket::class, TicketPolicy::class);

        $this->configureRateLimiters();
    }

    private function configureRateLimiters(): void
    {
        RateLimiter::for('ticket-create', function (Request $request): Limit {
            $maxPerMinute = max(1, (int) config('ai.rate_limits.ticket_create', 5));
            $key = $request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip();

            return Limit::perMinute($maxPerMinute)->by($key);
        });

        RateLimiter::for('ticket-reanalyze', function (Request $request): Limit {
            $maxPerMinute = max(1, (int) config('ai.rate_limits.reanalyze', 3));
            $key = $request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip();

            return Limit::perMinute($maxPerMinute)->by($key);
        });

        RateLimiter::for('ticket-status-poll', function (Request $request): Limit {
            $maxPerMinute = max(1, (int) config('ai.rate_limits.api_status', 30));
            $key = $request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip();

            return Limit::perMinute($maxPerMinute)->by($key);
        });

        RateLimiter::for('login', function (Request $request): Limit {
            $maxPerMinute = max(1, (int) config('ai.rate_limits.login', 10));
            $email = mb_strtolower((string) $request->input('email', ''));

            return Limit::perMinute($maxPerMinute)->by($email.'|'.$request->ip());
        });
    }
}
