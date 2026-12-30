<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Tests\Feature;

use Aansh\BikramSambat\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

final class BladeDirectiveTest extends TestCase
{
    public function test_bs_date_directive_renders_a_default_conversion(): void
    {
        $this->assertSame('2053-01-10', trim(Blade::render("@bsDate('1996-04-22')")));
    }

    public function test_bs_date_directive_accepts_a_format_containing_commas(): void
    {
        $this->assertSame(
            'Monday, 10 Baisakh 2053',
            trim(Blade::render("@bsDate('1996-04-22', 'l, j F Y', 'en')")),
        );
        $this->assertSame(
            'सोमबार, १० बैशाख २०५३',
            trim(Blade::render("@bsDate('1996-04-22', 'l, j F Y', 'ne')")),
        );
    }

    public function test_ad_date_directive_renders_both_directions_and_locales(): void
    {
        $this->assertSame(
            '2080-01-01',
            trim(Blade::render("@bsDate('2023-04-14')")),
        );
        $this->assertSame(
            'Friday, 14 April 2023',
            trim(Blade::render("@adDate('2080-01-01', 'l, j F Y', 'en')")),
        );
        $this->assertSame(
            'शुक्रबार, १४ अप्रिल २०२३',
            trim(Blade::render("@adDate('2080-01-01', 'l, j F Y', 'ne')")),
        );
    }

    public function test_directives_accept_variables_and_expressions(): void
    {
        $rendered = Blade::render(
            "@bsDate(\$date, 'Y/m/d', 'en')|@adDate(\$bsDate, 'Y-m-d', 'en')",
            ['date' => '2024-05-12', 'bsDate' => '2080-01-01'],
        );

        $this->assertSame('2081/01/30|2023-04-14', trim($rendered));
    }

    public function test_directives_use_configured_defaults(): void
    {
        config()->set('bikram-sambat.format', 'd/m/Y');
        config()->set('bikram-sambat.locale', 'ne');

        $this->assertSame('१०/०१/२०५३', trim(Blade::render("@bsDate('1996-04-22')")));
    }

    public function test_directive_output_is_html_escaped(): void
    {
        $this->assertSame(
            '2053 &amp; 01',
            trim(Blade::render("@bsDate('1996-04-22', 'Y & m')")),
        );
    }

    public function test_directives_compile_to_calls_with_the_original_argument_list(): void
    {
        $compiled = Blade::compileString("@bsDate(\$date, 'l, j F Y', 'ne')");

        $this->assertStringContainsString('bs_date($date, \'l, j F Y\', \'ne\')', $compiled);
        $this->assertStringContainsString('echo e(', $compiled);
    }
}
