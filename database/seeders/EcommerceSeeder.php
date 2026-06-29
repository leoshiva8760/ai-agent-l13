<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class EcommerceSeeder extends Seeder
{
    /**
     * Seed sample e-commerce data for AI agent demos.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Electronics',
                'slug' => 'electronics',
                'description' => 'Phones, laptops, and gadgets.',
            ],
            [
                'name' => 'Clothing',
                'slug' => 'clothing',
                'description' => 'Apparel for men, women, and kids.',
            ],
            [
                'name' => 'Home & Garden',
                'slug' => 'home-garden',
                'description' => 'Furniture, decor, and outdoor essentials.',
            ],
            [
                'name' => 'Books',
                'slug' => 'books',
                'description' => 'Fiction, non-fiction, and technical books.',
            ],
            [
                'name' => 'Sports',
                'slug' => 'sports',
                'description' => 'Fitness gear and outdoor equipment.',
            ],
        ];

        foreach ($categories as $category) {
            Category::query()->create($category);
        }

        $products = [
            ['category' => 'electronics', 'name' => 'Wireless Earbuds Pro', 'slug' => 'wireless-earbuds-pro', 'description' => 'Noise-cancelling Bluetooth earbuds with 30h battery.', 'price' => 79.99, 'stock' => 120, 'sku' => 'ELEC-EAR-001'],
            ['category' => 'electronics', 'name' => 'Smart Watch Series 5', 'slug' => 'smart-watch-series-5', 'description' => 'Fitness tracking, GPS, and heart-rate monitor.', 'price' => 249.00, 'stock' => 45, 'sku' => 'ELEC-WAT-002'],
            ['category' => 'electronics', 'name' => 'USB-C Laptop Charger', 'slug' => 'usb-c-laptop-charger', 'description' => '65W fast charger compatible with most laptops.', 'price' => 34.50, 'stock' => 200, 'sku' => 'ELEC-CHG-003'],
            ['category' => 'clothing', 'name' => 'Classic Cotton T-Shirt', 'slug' => 'classic-cotton-t-shirt', 'description' => 'Soft unisex tee available in multiple colors.', 'price' => 19.99, 'stock' => 350, 'sku' => 'CLTH-TSH-001'],
            ['category' => 'clothing', 'name' => 'Denim Jacket', 'slug' => 'denim-jacket', 'description' => 'Medium-wash denim jacket with button closure.', 'price' => 59.00, 'stock' => 80, 'sku' => 'CLTH-JKT-002'],
            ['category' => 'clothing', 'name' => 'Running Sneakers', 'slug' => 'running-sneakers', 'description' => 'Lightweight sneakers with cushioned sole.', 'price' => 89.99, 'stock' => 65, 'sku' => 'CLTH-SNK-003'],
            ['category' => 'home-garden', 'name' => 'Ceramic Coffee Mug Set', 'slug' => 'ceramic-coffee-mug-set', 'description' => 'Set of 4 mugs, dishwasher safe.', 'price' => 24.99, 'stock' => 150, 'sku' => 'HOME-MUG-001'],
            ['category' => 'home-garden', 'name' => 'Desk Lamp LED', 'slug' => 'desk-lamp-led', 'description' => 'Adjustable brightness with USB charging port.', 'price' => 42.00, 'stock' => 90, 'sku' => 'HOME-LMP-002'],
            ['category' => 'books', 'name' => 'Clean Code', 'slug' => 'clean-code', 'description' => 'A handbook of agile software craftsmanship by Robert C. Martin.', 'price' => 38.00, 'stock' => 55, 'sku' => 'BOOK-CC-001'],
            ['category' => 'books', 'name' => 'The Pragmatic Programmer', 'slug' => 'the-pragmatic-programmer', 'description' => 'Your journey to mastery, 20th anniversary edition.', 'price' => 45.00, 'stock' => 40, 'sku' => 'BOOK-PP-002'],
            ['category' => 'sports', 'name' => 'Yoga Mat Premium', 'slug' => 'yoga-mat-premium', 'description' => 'Non-slip mat with carrying strap.', 'price' => 29.99, 'stock' => 110, 'sku' => 'SPRT-YGA-001'],
            ['category' => 'sports', 'name' => 'Adjustable Dumbbells 20kg', 'slug' => 'adjustable-dumbbells-20kg', 'description' => 'Quick-adjust weight set for home workouts.', 'price' => 149.99, 'stock' => 25, 'sku' => 'SPRT-DMB-002'],
        ];

        $categoryIds = Category::query()->pluck('id', 'slug');

        foreach ($products as $product) {
            Product::query()->create([
                'category_id' => $categoryIds[$product['category']],
                'name' => $product['name'],
                'slug' => $product['slug'],
                'description' => $product['description'],
                'price' => $product['price'],
                'stock' => $product['stock'],
                'sku' => $product['sku'],
                'is_active' => true,
            ]);
        }

        $productIds = Product::query()->pluck('id', 'sku');
        $user = User::query()->first();

        $orders = [
            [
                'order_number' => 'ORD-2026-0001',
                'status' => 'delivered',
                'customer_name' => 'Alice Johnson',
                'customer_email' => 'alice@example.com',
                'shipping_address' => '742 Evergreen Terrace, Springfield, IL 62704',
                'tax' => 12.40,
                'shipping' => 5.99,
                'notes' => 'Leave package at front door.',
                'placed_at' => now()->subDays(14),
                'items' => [
                    ['sku' => 'ELEC-EAR-001', 'quantity' => 1],
                    ['sku' => 'BOOK-CC-001', 'quantity' => 1],
                ],
            ],
            [
                'order_number' => 'ORD-2026-0002',
                'status' => 'shipped',
                'customer_name' => 'Bob Smith',
                'customer_email' => 'bob@example.com',
                'shipping_address' => '221B Baker Street, London, NW1 6XE',
                'tax' => 18.75,
                'shipping' => 7.50,
                'notes' => null,
                'placed_at' => now()->subDays(5),
                'items' => [
                    ['sku' => 'ELEC-WAT-002', 'quantity' => 1],
                    ['sku' => 'CLTH-SNK-003', 'quantity' => 1],
                ],
            ],
            [
                'order_number' => 'ORD-2026-0003',
                'status' => 'processing',
                'customer_name' => 'Test User',
                'customer_email' => 'test@example.com',
                'shipping_address' => '123 Main Street, Austin, TX 78701',
                'tax' => 8.20,
                'shipping' => 4.99,
                'notes' => 'Gift wrap requested.',
                'placed_at' => now()->subDays(2),
                'items' => [
                    ['sku' => 'HOME-MUG-001', 'quantity' => 2],
                    ['sku' => 'SPRT-YGA-001', 'quantity' => 1],
                ],
            ],
            [
                'order_number' => 'ORD-2026-0004',
                'status' => 'pending',
                'customer_name' => 'Carol Davis',
                'customer_email' => 'carol@example.com',
                'shipping_address' => '456 Oak Avenue, Seattle, WA 98101',
                'tax' => 22.50,
                'shipping' => 9.99,
                'notes' => null,
                'placed_at' => now()->subDay(),
                'items' => [
                    ['sku' => 'SPRT-DMB-002', 'quantity' => 1],
                    ['sku' => 'BOOK-PP-002', 'quantity' => 1],
                    ['sku' => 'HOME-LMP-002', 'quantity' => 1],
                ],
            ],
            [
                'order_number' => 'ORD-2026-0005',
                'status' => 'cancelled',
                'customer_name' => 'David Lee',
                'customer_email' => 'david@example.com',
                'shipping_address' => '88 Pine Road, Denver, CO 80202',
                'tax' => 3.60,
                'shipping' => 0.00,
                'notes' => 'Customer requested cancellation.',
                'placed_at' => now()->subDays(10),
                'items' => [
                    ['sku' => 'CLTH-TSH-001', 'quantity' => 2],
                ],
            ],
        ];

        foreach ($orders as $orderData) {
            $items = $orderData['items'];
            unset($orderData['items']);

            $subtotal = 0;

            foreach ($items as $item) {
                $product = Product::query()->where('sku', $item['sku'])->firstOrFail();
                $subtotal += $product->price * $item['quantity'];
            }

            $order = Order::query()->create([
                ...$orderData,
                'user_id' => $orderData['customer_email'] === 'test@example.com' ? $user?->id : null,
                'subtotal' => round($subtotal, 2),
                'total' => round($subtotal + $orderData['tax'] + $orderData['shipping'], 2),
            ]);

            foreach ($items as $item) {
                $product = Product::query()->where('sku', $item['sku'])->firstOrFail();
                $lineTotal = round($product->price * $item['quantity'], 2);

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $productIds[$item['sku']],
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->price,
                    'line_total' => $lineTotal,
                ]);
            }
        }
    }
}
