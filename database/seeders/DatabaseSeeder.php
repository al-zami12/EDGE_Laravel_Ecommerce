<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo catalog: category => [name, price in taka, description].
     * Real-looking names make the storefront presentable in demos; the
     * factory's random names remain in use for tests.
     */
    private const CATALOG = [
        'Electronics' => [
            ['Wireless Bluetooth Earbuds', 2499, 'True wireless earbuds with 24-hour battery life, touch controls and a compact charging case.'],
            ['Smart Fitness Watch', 4999, 'Tracks steps, heart rate and sleep, with a 1.4" colour display and seven-day battery.'],
            ['20000mAh Power Bank', 1899, 'Fast-charging power bank with USB-C and two USB-A ports. Charges a phone four times over.'],
            ['Mechanical Gaming Keyboard', 3799, 'RGB backlit keyboard with tactile blue switches and a detachable USB-C cable.'],
            ['1080p HD Webcam', 2199, 'Full HD webcam with a built-in microphone and auto light correction for video calls.'],
            ['Portable Bluetooth Speaker', 2899, 'Water-resistant speaker with deep bass and 12 hours of playback.'],
        ],
        'Home & Kitchen' => [
            ['Non-Stick Frying Pan 28cm', 1450, 'Granite-coated pan that heats evenly and works on gas, electric and induction stoves.'],
            ['Electric Kettle 1.8L', 1690, 'Stainless steel kettle with auto shut-off and boil-dry protection.'],
            ['Cotton Bedsheet Set (King)', 2350, 'Soft, breathable cotton bedsheet with two matching pillow covers.'],
            ['Glass Food Storage Set', 1290, 'Set of five airtight, microwave-safe glass containers with locking lids.'],
            ['Rice Cooker 1.8L', 3200, 'Automatic rice cooker with keep-warm mode and a removable non-stick bowl.'],
            ['Ceramic Dinner Set (24 pcs)', 4500, 'Elegant 24-piece ceramic dinner set for six people. Dishwasher safe.'],
        ],
        'Fashion' => [
            ['Men\'s Cotton Panjabi', 1850, 'Comfortable cotton panjabi with fine embroidery, ideal for Eid and festive occasions.'],
            ['Women\'s Printed Three-Piece', 2450, 'Printed lawn three-piece with matching dupatta and salwar.'],
            ['Leather Wallet', 890, 'Genuine leather bi-fold wallet with card slots and a coin pocket.'],
            ['Casual Sneakers', 2290, 'Lightweight, breathable sneakers with a cushioned sole for all-day wear.'],
            ['Classic Analog Watch', 3150, 'Stainless steel analog watch with a leather strap and water resistance.'],
            ['Polo T-Shirt', 650, 'Breathable pique cotton polo shirt in a regular fit.'],
        ],
        'Books' => [
            ['Clean Code', 1250, 'Robert C. Martin\'s guide to writing readable, maintainable software.'],
            ['The Pragmatic Programmer', 1350, 'Timeless advice on becoming a better, more effective developer.'],
            ['Atomic Habits', 690, 'James Clear\'s practical guide to building good habits and breaking bad ones.'],
            ['Introduction to Algorithms', 2200, 'The classic textbook on algorithms and data structures.'],
            ['Laravel: Up & Running', 1550, 'A hands-on guide to building modern PHP applications with Laravel.'],
            ['Deep Work', 650, 'Cal Newport on focused success in a distracted world.'],
        ],
        'Sports & Outdoors' => [
            ['Cricket Bat (English Willow)', 5500, 'Full-size English willow bat with a cane handle, ready to play.'],
            ['Football (Size 5)', 950, 'Durable, match-quality football for grass and turf.'],
            ['Yoga Mat 6mm', 1100, 'Non-slip, cushioned yoga mat with a carrying strap.'],
            ['Adjustable Dumbbell Set 20kg', 4200, 'Pair of adjustable dumbbells with chrome handles and secure spin-lock collars.'],
            ['Badminton Racket Pair', 1650, 'Two lightweight aluminium rackets with a carrying bag.'],
            ['Insulated Water Bottle 1L', 790, 'Double-wall steel bottle that keeps drinks cold for 24 hours.'],
        ],
    ];

    /**
     * Both seeded accounts use the password "password".
     */
    public function run(): void
    {
        foreach (self::CATALOG as $categoryName => $products) {
            $category = Category::create([
                'name' => $categoryName,
                'slug' => Str::slug($categoryName),
            ]);

            foreach ($products as [$name, $priceTaka, $description]) {
                Product::factory()->for($category)->create([
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'description' => $description,
                    'price_cents' => $priceTaka * 100,
                ]);
            }
        }

        // A few deliberately unavailable products, so the storefront's filtering
        // has something real to exclude.
        $this->makeUnavailable();

        User::factory()->admin()->create([
            'name' => 'Store Admin',
            'email' => 'admin@example.com',
        ]);

        User::factory()->create([
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
        ]);
    }

    private function makeUnavailable(): void
    {
        $inactive = Product::query()->inRandomOrder()->limit(2)->pluck('id');
        Product::query()->whereIn('id', $inactive)->update(['is_active' => false]);

        $depleted = Product::query()
            ->whereNotIn('id', $inactive)
            ->inRandomOrder()
            ->limit(2)
            ->pluck('id');
        Product::query()->whereIn('id', $depleted)->update(['stock' => 0]);
    }
}
