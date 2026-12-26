<?php

namespace App\Providers;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Shows mistakes early while you are developing.
        Model::shouldBeStrict(! $this->app->isProduction());

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceHttps();
        }

        // In views: @money($paise)
        Blade::directive('money', fn (string $paise) => '<?php echo e('.Money::class."::format((int) ($paise))); ?>");
    }
}
