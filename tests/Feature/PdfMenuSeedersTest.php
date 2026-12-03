<?php

namespace Tests\Feature;

use App\Models\Cafe;
use App\Models\MenuItem;
use Database\Seeders\AltheaCoffeeMenuSeeder;
use Database\Seeders\CoffeeCoSoulMenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PdfMenuSeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_soul_menu_prices_and_descriptions_idempotently(): void
    {
        $cafe = Cafe::factory()->create([
            'name' => 'Coffee & Co. - SOUL',
            'slug' => 'coffee-co-soul',
        ]);

        $seeder = new CoffeeCoSoulMenuSeeder;
        $seeder->run();
        $seeder->run();

        $items = MenuItem::query()->where('cafe_id', $cafe->id);

        $this->assertSame(70, (clone $items)->count());
        $this->assertSame(70, (clone $items)->where('stock', 100)->count());
        $this->assertSame(70, (clone $items)->where('is_active', true)->count());
        $this->assertEquals(90000, (float) (clone $items)->where('name', 'Soul Meat Lover')->firstOrFail()->price);
        $this->assertSame(
            'Juicy Beef, Melty Mozzarella and Mushrooms on a Bold, Flavorful Tomato Base.',
            (clone $items)->where('name', 'Soul Meat Lover')->firstOrFail()->description,
        );
        $this->assertEquals(35000, (float) (clone $items)->where('name', 'Sparkling Mixberry')->firstOrFail()->price);
    }

    public function test_it_imports_althea_menu_prices_and_available_descriptions_idempotently(): void
    {
        $cafe = Cafe::factory()->create([
            'name' => 'Althea Coffee & Co',
            'slug' => 'althea-coffee-co',
        ]);

        $seeder = new AltheaCoffeeMenuSeeder;
        $seeder->run();
        $seeder->run();

        $items = MenuItem::query()->where('cafe_id', $cafe->id);

        $this->assertSame(28, (clone $items)->count());
        $this->assertSame(28, (clone $items)->where('stock', 100)->count());
        $this->assertSame(28, (clone $items)->where('is_active', true)->count());
        $this->assertEquals(33000, (float) (clone $items)->where('name', 'Caramel Latte')->firstOrFail()->price);
        $this->assertSame(
            'White and split espresso.',
            (clone $items)->where('name', 'Barista Breakfast')->firstOrFail()->description,
        );
        $this->assertEquals(38000, (float) (clone $items)->where('name', 'Burnt Cheesecake')->firstOrFail()->price);
    }
}
