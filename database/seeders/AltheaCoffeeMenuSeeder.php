<?php

namespace Database\Seeders;

use App\Models\Cafe;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AltheaCoffeeMenuSeeder extends Seeder
{
    private const MENU_ITEMS = [
        ['category' => 'Signature', 'name' => 'Kopi Susu Althea', 'price' => 25000, 'description' => 'Iced.'],
        ['category' => 'Signature', 'name' => 'Coffe Cream', 'price' => 25000, 'description' => 'Iced.'],
        ['category' => 'Signature', 'name' => 'Chizukeeki', 'price' => 33000, 'description' => 'Iced.'],
        ['category' => 'Signature', 'name' => 'Butterscout Sea Salt', 'price' => 33000, 'description' => 'Iced.'],
        ['category' => 'Barista Breakfast', 'name' => 'Barista Breakfast', 'price' => 34000, 'description' => 'White and split espresso.'],
        ['category' => 'Barista Breakfast', 'name' => 'Cappucino', 'price' => 30000, 'description' => 'Hot.'],
        ['category' => 'Barista Breakfast', 'name' => 'Latte', 'price' => 30000, 'description' => 'Hot or iced.'],
        ['category' => 'Barista Breakfast', 'name' => 'Magic Latte', 'price' => 27000, 'description' => 'Hot.'],
        ['category' => 'Barista Breakfast', 'name' => 'Dirty Latte', 'price' => 34000, 'description' => 'Iced.'],
        ['category' => 'Black', 'name' => 'Espresso', 'price' => 19000, 'description' => 'Hot.'],
        ['category' => 'Black', 'name' => 'Americano', 'price' => 28000, 'description' => 'Hot or iced.'],
        ['category' => 'Black', 'name' => 'Filter Coffee (Local)', 'price' => 32000, 'description' => 'Hot or iced.'],
        ['category' => 'Black', 'name' => 'Filter Coffee (Import)', 'price' => 37000, 'description' => 'Hot or iced.'],
        ['category' => 'Non Coffee', 'name' => 'Black Charcoal', 'price' => 28000, 'description' => 'Hot or iced.'],
        ['category' => 'Non Coffee', 'name' => 'Cotton Candy', 'price' => 28000, 'description' => 'Hot or iced.'],
        ['category' => 'Non Coffee', 'name' => 'Dark Chocolate', 'price' => 28000, 'description' => 'Hot or iced.'],
        ['category' => 'Non Coffee', 'name' => 'Matcha', 'price' => 28000, 'description' => 'Hot or iced.'],
        ['category' => 'Non Coffee', 'name' => 'Redvelvet', 'price' => 28000, 'description' => 'Hot or iced.'],
        ['category' => 'Flavor Latte', 'name' => 'Caramel Latte', 'price' => 33000, 'description' => 'Hot or iced.'],
        ['category' => 'Flavor Latte', 'name' => 'Popcorn Latte', 'price' => 33000, 'description' => 'Iced.'],
        ['category' => 'Flavor Tea', 'name' => 'Lemon Tea', 'price' => 18000, 'description' => 'Hot or iced.'],
        ['category' => 'Flavor Tea', 'name' => 'Lychee Tea', 'price' => 18000, 'description' => 'Iced.'],
        ['category' => 'Flavor Tea', 'name' => 'Strawberry Tea', 'price' => 18000, 'description' => 'Iced.'],
        ['category' => 'Snack', 'name' => 'French Fries', 'price' => 22000],
        ['category' => 'Snack', 'name' => 'Mix Platter', 'price' => 26000],
        ['category' => 'Snack', 'name' => 'Tempe Mendoan', 'price' => 20000],
        ['category' => 'Snack', 'name' => 'Cireng', 'price' => 20000],
        ['category' => 'Dessert', 'name' => 'Burnt Cheesecake', 'price' => 38000],
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Althea Coffee & Co menu data may only be seeded in local or testing environments.');
        }

        DB::transaction(function (): void {
            $cafe = Cafe::query()
                ->where('slug', 'althea-coffee-co')
                ->firstOrFail();

            MenuItem::withoutEvents(function () use ($cafe): void {
                foreach (self::MENU_ITEMS as $item) {
                    $cafe->menuItems()->firstOrCreate(
                        ['name' => $item['name']],
                        [
                            'category' => $item['category'],
                            'description' => $item['description'] ?? null,
                            'image_path' => null,
                            'price' => $item['price'],
                            'stock' => MenuItem::DEFAULT_INITIAL_STOCK,
                            'reserved_stock' => 0,
                            'is_active' => true,
                        ],
                    );
                }
            });
        });
    }
}
