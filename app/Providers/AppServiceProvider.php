<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // @money($cents) prints an amount in the signed-in user's currency.
        Blade::directive('money', fn ($exp) => "<?php echo e(\\App\\Support\\Money::format((int) ({$exp}), auth()->user()?->currency ?? 'EUR')); ?>");
    }
}
