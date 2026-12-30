<?php

declare(strict_types=1);

namespace Aansh\BikramSambat;

use Aansh\BikramSambat\Console\ConvertCommand;
use Aansh\BikramSambat\Console\MonthCommand;
use Aansh\BikramSambat\Console\RangeCommand;
use Aansh\BikramSambat\Console\TodayCommand;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

final class BikramSambatServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/bikram-sambat.php', 'bikram-sambat');

        $this->app->singleton(BikramSambat::class);
        $this->app->alias(BikramSambat::class, 'bikram-sambat');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/bikram-sambat.php' => $this->app->basePath('config/bikram-sambat.php'),
        ], 'bikram-sambat-config');

        $this->registerBladeDirectives();

        if ($this->app->runningInConsole()) {
            $this->commands([
                ConvertCommand::class,
                TodayCommand::class,
                RangeCommand::class,
                MonthCommand::class,
            ]);
        }
    }

    private function registerBladeDirectives(): void
    {
        // The raw directive expression is forwarded as the helper's argument
        // list, so commas inside quoted formats work without any splitting.
        Blade::directive(
            'bsDate',
            static fn (string $expression): string => "<?php echo e(bs_date({$expression})); ?>",
        );

        Blade::directive(
            'adDate',
            static fn (string $expression): string => "<?php echo e(ad_date({$expression})); ?>",
        );
    }
}
