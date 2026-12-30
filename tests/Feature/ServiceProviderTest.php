<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Tests\Feature;

use Aansh\BikramSambat\BikramSambat;
use Aansh\BikramSambat\BikramSambatServiceProvider;
use Aansh\BikramSambat\BsMonth;
use Aansh\BikramSambat\Facades\BikramSambat as BikramSambatFacade;
use Aansh\BikramSambat\Tests\TestCase;
use Illuminate\Support\ServiceProvider;

final class ServiceProviderTest extends TestCase
{
    public function test_configuration_is_merged_with_package_defaults(): void
    {
        $this->assertSame('Y-m-d', config('bikram-sambat.format'));
        $this->assertSame('en', config('bikram-sambat.locale'));
        $this->assertNull(config('bikram-sambat.timezone'));
        $this->assertSame(0, config('bikram-sambat.week_start'));
        $this->assertSame([6], config('bikram-sambat.weekend_days'));
    }

    public function test_configuration_file_is_publishable(): void
    {
        $paths = ServiceProvider::pathsToPublish(BikramSambatServiceProvider::class, 'bikram-sambat-config');

        $this->assertCount(1, $paths);

        $source = array_key_first($paths);

        $this->assertIsString($source);
        $this->assertStringEndsWith('config/bikram-sambat.php', $source);
        $this->assertIsString($paths[$source]);
        $this->assertStringEndsWith('config/bikram-sambat.php', $paths[$source]);
    }

    public function test_the_container_binds_the_manager_as_a_singleton(): void
    {
        $first = $this->app->make(BikramSambat::class);
        $second = $this->app->make(BikramSambat::class);

        $this->assertInstanceOf(BikramSambat::class, $first);
        $this->assertSame($first, $second);
        $this->assertSame($first, $this->app->make('bikram-sambat'));
    }

    public function test_facade_exposes_conversion_and_utility_methods(): void
    {
        $this->assertSame('2053-01-10', (string) BikramSambatFacade::fromAd('1996-04-22')->toBs());
        $this->assertSame('2023-04-14', (string) BikramSambatFacade::fromBs('2080-01-01')->toAd());
        $this->assertSame('Monday, 10 Baisakh 2053', BikramSambatFacade::fromAd('1996-04-22')->toBs()->format('l, j F Y', 'en'));
        $this->assertSame(32, BikramSambatFacade::daysInBsMonth(2081, 2));
        $this->assertSame(366, BikramSambatFacade::daysInBsYear(2081));
        $this->assertInstanceOf(BsMonth::class, BikramSambatFacade::month(2082, 1));
        $this->assertSame('2082-01-01', (string) BikramSambatFacade::monthGrid(2082, 1)[0][1]);
        $this->assertTrue(BikramSambatFacade::isValidBs(2081, 2, 32));
        $this->assertFalse(BikramSambatFacade::isValidAd(2023, 2, 29));
        $this->assertSame('२०८०', BikramSambatFacade::nepaliDigits(2080));
        $this->assertSame('२ दिन अघि', BikramSambatFacade::relativeToNepali('2 days ago'));
    }

    public function test_configured_application_alias_resolves_the_facade(): void
    {
        $this->assertSame('2053-01-10', (string) \BikramSambat::fromAd('1996-04-22')->toBs());
    }

    public function test_helpers_convert_in_both_directions(): void
    {
        $this->assertSame('2053-01-10', bs_date('1996-04-22'));
        $this->assertSame('Monday, 10 Baisakh 2053', bs_date('1996-04-22', 'l, j F Y', 'en'));
        $this->assertSame('सोमबार, १० बैशाख २०५३', bs_date('1996-04-22', 'l, j F Y', 'ne'));
        $this->assertSame('1996-04-22', ad_date('2053-01-10'));
        $this->assertSame('Monday, 22nd April 1996', ad_date('2053-01-10', 'l, jS F Y', 'en'));
        $this->assertSame('सोमबार, २२ अप्रिल १९९६', ad_date('2053-01-10', 'l, j F Y', 'ne'));
    }

    public function test_helpers_honor_configured_format_and_locale(): void
    {
        config()->set('bikram-sambat.format', 'd/m/Y');
        config()->set('bikram-sambat.locale', 'ne');

        $this->assertSame('१०/०१/२०५३', bs_date('1996-04-22'));
        $this->assertSame('२२/०४/१९९६', ad_date('2053-01-10'));
        $this->assertSame('10/01/2053', bs_date('1996-04-22', null, 'en'));
    }
}
