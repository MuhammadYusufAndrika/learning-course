<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Informasi tentang BPI yang dilihat pengunjung sebelum masuk. */
class InstitutePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_can_open_every_institute_page_without_an_account(): void
    {
        foreach (['home' => 'welcome', 'classes' => 'classes', 'germany' => 'germany', 'about' => 'about'] as $route => $page) {
            $this->get(route($route))->assertOk()->assertInertia(fn (Assert $inertia) => $inertia
                ->component($page)
                ->where('auth.user', null)
                ->where('institute.website', 'https://bpi-kurs.com')
                ->has('institute.phone')
                ->has('institute.email'));
        }
    }

    public function test_the_home_page_starts_from_the_cheapest_level_class(): void
    {
        $prices = collect(config()->array('institute.classes'))->whereNotNull('hours')->pluck('offers')->flatten(1)->pluck('price');

        $this->get(route('home'))->assertInertia(fn (Assert $inertia) => $inertia->where('lowestPrice', $prices->min()));
    }

    public function test_every_class_has_a_group_and_a_private_price(): void
    {
        $this->get(route('classes'))->assertInertia(fn (Assert $inertia) => $inertia
            ->where('checkedOn', config('institute.checked_on'))
            ->has('classes', 6)
            ->where('classes.0.code', 'A1')
            ->where('classes', fn ($classes) => collect($classes)->every(
                fn (array $class) => collect($class['offers'])->pluck('format')->unique()->sort()->values()->all() === ['group', 'private']
                    && collect($class['offers'])->every(fn (array $offer) => $offer['price'] > 0),
            )));
    }

    /** Lama level dan ritmenya harus cocok dengan jumlah jam yang dijanjikan, dengan empat minggu sebulan. */
    public function test_the_pace_of_a_level_class_adds_up_to_its_hours(): void
    {
        foreach (config()->array('institute.classes') as $class) {
            foreach ($class['hours'] ? $class['offers'] : [] as $offer) {
                $this->assertSame(
                    (float) $class['hours'],
                    $offer['sessions_per_week'] * $class['session_hours'] * $offer['months'] * 4,
                    "{$class['code']} {$offer['format']} {$offer['sessions_per_week']}x",
                );
            }
        }
    }

    public function test_the_nursing_page_shows_both_salaries(): void
    {
        $this->get(route('germany'))->assertInertia(fn (Assert $inertia) => $inertia
            ->where('nursing.assistant_salary', 2300)
            ->where('nursing.nurse_salary', 3200));
    }
}
