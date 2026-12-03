<?php

namespace Database\Seeders;

use App\Models\Cafe;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CoffeeCoSoulMenuSeeder extends Seeder
{
    private const MENU_ITEMS = [
        ['category' => 'Bakery & Pastry', 'name' => 'Choco Hazelnut Danish', 'price' => 38000],
        ['category' => 'Bakery & Pastry', 'name' => 'Twisted Choco', 'price' => 30000],
        ['category' => 'Bakery & Pastry', 'name' => 'Cheese Danish', 'price' => 35000],
        ['category' => 'Bakery & Pastry', 'name' => 'Raisin Swirl', 'price' => 34000],
        ['category' => 'Cheese Cake Series', 'name' => 'Matcha Burnt Cheesecake', 'price' => 38000],
        ['category' => 'Cheese Cake Series', 'name' => 'The OG Cheesecake', 'price' => 35000],
        ['category' => 'Ice Cream', 'name' => 'Cheese Brown Crunch', 'price' => 42000],
        ['category' => 'Ice Cream', 'name' => 'Honey Butter Toast', 'price' => 38000],
        ['category' => 'Ice Cream', 'name' => 'Blueberry and Cream Pancake', 'price' => 42000],
        ['category' => 'Add On', 'name' => 'Vanilla Ice Cream', 'price' => 8000],
        ['category' => 'A La Pâtisserie', 'name' => 'Tiramisu', 'price' => 38000],
        ['category' => 'A La Pâtisserie', 'name' => 'Tarte Au Praline Choco', 'price' => 40000],
        ['category' => 'A La Pâtisserie', 'name' => 'Tarte Au Citron', 'price' => 35000],
        ['category' => 'A La Pâtisserie', 'name' => 'Passionfruit Choux', 'price' => 34000],
        ['category' => 'A La Pâtisserie', 'name' => 'No Bake Strawberry Cheesecake', 'price' => 38000],
        [
            'category' => 'Bites to Share',
            'name' => 'Soul Meat Lover',
            'price' => 90000,
            'description' => 'Juicy Beef, Melty Mozzarella and Mushrooms on a Bold, Flavorful Tomato Base.',
        ],
        [
            'category' => 'Bites to Share',
            'name' => 'Choco Banana Pizza',
            'price' => 84000,
            'description' => 'A Soft, Buttery Crust topped with Sweet Bananas, Melted Dark Chocolate, and a Sprinkle of Cheddar Cheese.',
        ],
        [
            'category' => 'Bites to Share',
            'name' => 'Quattro Formaggi Pizza',
            'price' => 90000,
            'description' => 'Classic Four-Cheese Pizza with Creamy Mornay Sauce and Sautéed Mushrooms.',
        ],
        [
            'category' => 'Bites to Share',
            'name' => 'Strawberry Pineapple Pizza',
            'price' => 84000,
            'description' => 'A Soft, Buttery Crust topped with Sweet Strawberries, Juicy Pineapple, and Melty Cheddar Cheese.',
        ],
        [
            'category' => 'Burger',
            'name' => 'Soul Champion Burger',
            'price' => 55000,
            'description' => 'Juicy Beef, Melty Cheese, and a Golden Egg with Sweet Caramelized Onions, Mushrooms, Fresh Veggies, and a Touch of Japanese Flavor.',
        ],
        [
            'category' => 'Burger',
            'name' => 'Cheesy Chicken Burger',
            'price' => 55000,
            'description' => 'Crispy, Juicy Chicken topped with Creamy Cheese Sauce, Fresh Veggies with a Spicy Kick.',
        ],
        [
            'category' => 'Finger Touch',
            'name' => 'Truffle Fries',
            'price' => 38000,
            'description' => 'Golden Fries Drizzled with Fragrant Truffle Oil, topped with Parmesan and Fresh Parsley.',
        ],
        [
            'category' => 'Finger Touch',
            'name' => 'Ubee Fries',
            'price' => 36000,
            'description' => 'Crispy Purple and Golden Sweet Potato Fries, Lightly Seasoned with Salt and Pepper, and drizzled with a Touch of Honey.',
        ],
        [
            'category' => 'Finger Touch',
            'name' => 'Regular Fries',
            'price' => 35000,
            'description' => 'Crispy Golden Fries Seasoned with Salt, Pepper, Fresh Parsley, and a Sprinkle of Parmesan for Extra Flavor.',
        ],
        [
            'category' => 'Finger Touch',
            'name' => 'Furikake Chicken Skin',
            'price' => 36000,
            'description' => 'Crunchy Chicken Skin tossed with Savory Furikake, Toasted Sesame, and a Zesty Sesame Sauce.',
        ],
        [
            'category' => 'Finger Touch',
            'name' => 'Spicy Chicken Wings',
            'price' => 42000,
            'description' => 'Crispy Wings packed with Fiery Spices and Bold Flavor.',
        ],
        [
            'category' => 'Pasta',
            'name' => 'Soul Oriental',
            'price' => 48000,
            'description' => 'Pasta with Chicken Breast in Sweet and Tangy Oriental Style Sauce. Choice of Spaghetti or Fettuccine.',
        ],
        [
            'category' => 'Pasta',
            'name' => 'Carbonara',
            'price' => 48000,
            'description' => 'Rich and creamy pasta with mushrooms, garlic, and a silky sauce made from egg yolks, cream, and fresh milk.',
        ],
        [
            'category' => 'Pasta',
            'name' => 'Aglio Olio',
            'price' => 48000,
            'description' => 'Classic pasta tossed with garlic, chili, black olives, and tender chicken breast.',
        ],
        ['category' => 'Add On', 'name' => 'Grilled Chicken', 'price' => 15000],
        [
            'category' => 'Local Taste',
            'name' => 'Nasi Goreng Kampoeng',
            'price' => 52000,
            'description' => 'Traditional Fried Rice bursting with Spicy Sambal, Shredded Chicken, Fresh Veggies and Crispy Crackers.',
        ],
        [
            'category' => 'Local Taste',
            'name' => 'Nasi Goreng Ikan Asin',
            'price' => 52000,
            'description' => 'Fragrant Fried rice with Savory Salted Fish, Spicy Sambal, Fresh Veggies, and Crispy Toppings for a Perfect Indonesian Kick!',
        ],
        [
            'category' => 'Local Taste',
            'name' => 'Nasi Goreng Gila',
            'price' => 45000,
            'description' => 'Crazy Good Fried Rice loaded with Spicy Sausages, Beef Meatballs, Egg, and a Punch of Sweet and Savory Sauces.',
        ],
        [
            'category' => 'Local Taste',
            'name' => 'Iga Bakar',
            'price' => 98000,
            'description' => 'Beef ribs, Slow-Cooked for 7 hours to Perfection, served with Aromatic Steamed Rice, Soup, and Crackers.',
        ],
        [
            'category' => 'Local Taste',
            'name' => 'Sop Iga',
            'price' => 96000,
            'description' => 'A Comforting Beef Ribs Soup with Fragrant Herbs, Tender Meat, and Fresh Veggies. Served with Steamed Rice and Crackers, Perfect to Warm Your Soul.',
        ],
        ['category' => 'Add On', 'name' => 'Rice', 'price' => 8000],
        ['category' => 'Gourmet Selection', 'name' => 'Beef Butter Rice', 'price' => 82000],
        ['category' => 'Gourmet Selection', 'name' => 'Truffle Lyonnaise Potato', 'price' => 38000],
        ['category' => 'Gourmet Selection', 'name' => 'Silky Caramel Pudding', 'price' => 32000],
        ['category' => 'Gourmet Selection', 'name' => 'Gourmet Salad Wrap', 'price' => 48000],
        ['category' => 'Coffee Series', 'name' => 'Soul Signature', 'price' => 36000, 'description' => 'Iced.'],
        ['category' => 'Coffee Series', 'name' => 'Sea Salt Butterscotch', 'price' => 42000, 'description' => 'Iced.'],
        ['category' => 'Coffee Series', 'name' => 'Latte', 'price' => 34000, 'description' => 'Hot or iced.'],
        ['category' => 'Coffee Series', 'name' => 'Cappuccino', 'price' => 35000, 'description' => 'Hot.'],
        ['category' => 'Coffee Series', 'name' => 'Vanilla Latte', 'price' => 35000, 'description' => 'Hot or iced.'],
        ['category' => 'Coffee Series', 'name' => 'Banana Latte', 'price' => 36000, 'description' => 'Iced.'],
        ['category' => 'Coffee Series', 'name' => 'Caramel Latte', 'price' => 35000, 'description' => 'Hot or iced.'],
        ['category' => 'Add On', 'name' => 'Additional Espresso', 'price' => 7000, 'description' => 'Per shot.'],
        [
            'category' => 'Add On',
            'name' => 'Syrup',
            'price' => 7000,
            'description' => 'Brown Sugar, Butterscotch, Vanilla, Caramel, Rumbullion, Peach, Strawberry, Lychee, Passionfruit, Mix Berry, or Banana.',
        ],
        ['category' => 'Add On', 'name' => 'Topping', 'price' => 9000, 'description' => 'Chizzu Cloud, Matcha Cloud, or Seasalt Cloud.'],
        ['category' => 'Add On', 'name' => 'Ice Cubes', 'price' => 5000, 'description' => 'Served in a cup.'],
        ['category' => 'Matcha Cloud Series', 'name' => 'Banana Matcha Cloud', 'price' => 36000, 'description' => 'Iced.'],
        ['category' => 'Matcha Cloud Series', 'name' => 'Choco Matcha Cloud', 'price' => 36000, 'description' => 'Iced.'],
        ['category' => 'Matcha Cloud Series', 'name' => 'Strawberry Matcha Cloud', 'price' => 38000, 'description' => 'Iced.'],
        ['category' => 'Chizu Series', 'name' => 'Banana Chizu', 'price' => 36000, 'description' => 'Iced.'],
        ['category' => 'Chizu Series', 'name' => 'Caramel Latte Chizu', 'price' => 38000, 'description' => 'Iced.'],
        ['category' => 'Chizu Series', 'name' => 'Caramel Americano Chizu', 'price' => 38000, 'description' => 'Iced.'],
        ['category' => 'Chizu Series', 'name' => 'Choco Chizu', 'price' => 38000, 'description' => 'Iced.'],
        ['category' => 'Non-Coffee Series', 'name' => 'Matcha Latte', 'price' => 36000, 'description' => 'Hot or iced.'],
        ['category' => 'Non-Coffee Series', 'name' => 'Moody Chocolate', 'price' => 35000, 'description' => 'Hot or iced.'],
        ['category' => 'Non-Coffee Series', 'name' => 'Blackforest Chocolate', 'price' => 36000, 'description' => 'Iced.'],
        ['category' => 'Non-Coffee Series', 'name' => 'Banana Chocolate', 'price' => 36000, 'description' => 'Iced.'],
        ['category' => 'Non-Coffee Series', 'name' => 'Milo', 'price' => 35000, 'description' => 'Hot or iced.'],
        ['category' => 'Refreshing Series', 'name' => 'Lychee Tea', 'price' => 34000, 'description' => 'Iced.'],
        ['category' => 'Refreshing Series', 'name' => 'Peach Tea', 'price' => 34000, 'description' => 'Iced.'],
        ['category' => 'Refreshing Series', 'name' => 'Lemon Tea', 'price' => 34000, 'description' => 'Iced.'],
        ['category' => 'Refreshing Series', 'name' => 'Honey Lemon', 'price' => 34000, 'description' => 'Iced.'],
        ['category' => 'Refreshing Series', 'name' => 'Iced Mint Tea', 'price' => 34000, 'description' => 'Iced.'],
        ['category' => 'Refreshing Series', 'name' => 'Sparkling Mixberry', 'price' => 35000, 'description' => 'Iced.'],
        ['category' => 'Refreshing Series', 'name' => 'Sparkling Lemonade', 'price' => 35000, 'description' => 'Iced.'],
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Coffee & Co. - SOUL menu data may only be seeded in local or testing environments.');
        }

        DB::transaction(function (): void {
            $cafe = Cafe::query()
                ->where('slug', 'coffee-co-soul')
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
