<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Notifications\StatusNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Made-up shop activity for demos and screenshots: customers, a year of
 * orders, product reviews, blog comments, contact messages and admin
 * notifications. Run it after DemoDataSeeder, on a demo shop only:
 *
 *   php artisan db:seed --class=DemoActivitySeeder
 *
 * Every person here is fictional. Their emails use example.com and their
 * passwords are random, so nobody can sign in as them.
 */
class DemoActivitySeeder extends Seeder
{
    private const CUSTOMERS = [
        ['Aarav Shrestha', 'Kathmandu', 'NP'], ['Maya Gurung', 'Pokhara', 'NP'], ['Liam Carter', 'Leeds', 'GB'],
        ['Sofia Rossi', 'Milan', 'IT'], ['Noah Becker', 'Hamburg', 'DE'], ['Priya Nair', 'Kochi', 'IN'],
        ['Emma Dubois', 'Lyon', 'FR'], ['Lucas Silva', 'Porto', 'PT'], ['Hannah Kim', 'Seattle', 'US'],
        ['Oliver Hughes', 'Bristol', 'GB'], ['Anika Thapa', 'Lalitpur', 'NP'], ['Mateo García', 'Valencia', 'ES'],
        ['Zara Ahmed', 'Toronto', 'CA'], ['Ethan Brooks', 'Austin', 'US'],
    ];

    private const REVIEWS = [
        5 => ['Fits perfectly and the fabric feels great. Already ordered a second one.', 'Exactly like the photos. Fast delivery too.', 'Lovely quality for the price. Washed it a few times and it still looks new.', 'My new favourite. The colour is even nicer in person.'],
        4 => ['Good quality, runs slightly large so I would size down.', 'Really nice, only wish it came in more colours.', 'Comfortable and well made. Delivery took a couple of days longer than expected.'],
        3 => ['Nice design but the fit is a bit boxy on me.', 'Okay for the price. The colour is a little darker than in the photo.'],
    ];

    private const COMMENTS = [
        'This is so helpful, thank you! Saving it for my next shopping trip.',
        'Great tips. I started washing at 30°C and my clothes look much better.',
        'Could you do a post about what to wear to a summer wedding?',
        'Love the idea of a ten-piece wardrobe. Going to try it this month.',
        'The size guide helped me pick the right jeans the first time.',
    ];

    private const MESSAGES = [
        ['Question about sizing', 'Hi! I usually wear a medium in most shops. Does the navy blazer run true to size, or should I go up one?'],
        ['Delivery to Pokhara', 'Hello, do you deliver to Pokhara, and how long does standard delivery usually take? Thanks!'],
        ['Exchange for a different size', 'I received my order yesterday and the shirt is a bit tight. Can I exchange it for a large?'],
        ['Wholesale enquiry', 'We run a small boutique and would love to stock some of your knitwear. Who should we talk to?'],
        ['Thank you!', 'Just wanted to say the cardigan arrived beautifully packed. It is perfect, thank you so much.'],
    ];

    public function run(): void
    {
        if (DB::table('orders')->exists()) {
            $this->command?->warn('orders already has rows, skipping demo activity.');

            return;
        }

        $products = Product::where('status', 'active')->get();
        $shippings = DB::table('shippings')->where('status', 'active')->get();
        if ($products->isEmpty() || $shippings->isEmpty()) {
            $this->command?->warn('Run DemoDataSeeder first.');

            return;
        }

        mt_srand(2026);
        $now = Carbon::now();

        // Customers, joined over the past year.
        $customers = collect(self::CUSTOMERS)->map(function ($c, $i) use ($now) {
            [$name, $city, $country] = $c;
            $joined = $now->copy()->subDays(360 - $i * 25)->setTime(mt_rand(8, 21), mt_rand(0, 59));
            $id = DB::table('users')->insertGetId([
                'name' => $name,
                'email' => Str::slug($name, '.').'@example.com',
                'password' => Hash::make(Str::random(40)),
                'role' => 'user',
                'status' => 'active',
                'created_at' => $joined,
                'updated_at' => $joined,
            ]);

            return (object) compact('id', 'name', 'city', 'country', 'joined');
        });

        // Orders: about a year of sales, growing towards today.
        $orders = [];
        for ($day = 364; $day >= 0; $day -= ($day > 14 ? mt_rand(3, 9) : mt_rand(1, 2))) {
            $ordersToday = $day < 60 ? mt_rand(1, 2) : 1;
            for ($n = 0; $n < $ordersToday; $n++) {
                $orders[] = $this->order($customers, $products, $shippings, $now->copy()->subDays($day)->setTime(mt_rand(8, 22), mt_rand(0, 59)), $day);
            }
        }

        // Reviews from customers who bought something.
        foreach ($products->random(min(16, $products->count())) as $product) {
            foreach ($customers->random(mt_rand(1, 3)) as $customer) {
                $rate = [5, 5, 5, 4, 4, 3][mt_rand(0, 5)];
                $when = $now->copy()->subDays(mt_rand(1, 200));
                DB::table('product_reviews')->insert([
                    'user_id' => $customer->id,
                    'product_id' => $product->id,
                    'rate' => $rate,
                    'review' => self::REVIEWS[$rate][mt_rand(0, count(self::REVIEWS[$rate]) - 1)],
                    'status' => 'active',
                    'created_at' => $when,
                    'updated_at' => $when,
                ]);
            }
        }

        // Blog comments.
        $posts = DB::table('posts')->where('status', 'active')->pluck('id');
        foreach (self::COMMENTS as $i => $comment) {
            $when = $now->copy()->subDays(mt_rand(1, 30));
            DB::table('post_comments')->insert([
                'user_id' => $customers[$i * 2]->id,
                'post_id' => $posts[$i % $posts->count()],
                'comment' => $comment,
                'status' => 'active',
                'created_at' => $when,
                'updated_at' => $when,
            ]);
        }

        // Contact messages: the newest three are unread.
        foreach (self::MESSAGES as $i => [$subject, $text]) {
            $customer = $customers[($i * 3 + 1) % $customers->count()];
            $when = $now->copy()->subDays($i * 3)->subHours(mt_rand(1, 10));
            DB::table('messages')->insert([
                'name' => $customer->name,
                'email' => Str::slug($customer->name, '.').'@example.com',
                'phone' => '+1 555 01'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'subject' => $subject,
                'message' => $text,
                'read_at' => $i < 3 ? null : $when->copy()->addHours(2),
                'created_at' => $when,
                'updated_at' => $when,
            ]);
        }

        // Admin notifications for the newest orders.
        $admins = DB::table('users')->where('role', 'admin')->pluck('id');
        foreach (collect($orders)->sortByDesc('created_at')->take(4) as $order) {
            foreach ($admins as $adminId) {
                DB::table('notifications')->insert([
                    'id' => (string) Str::uuid(),
                    'type' => StatusNotification::class,
                    'notifiable_type' => \App\Models\User::class,
                    'notifiable_id' => $adminId,
                    'data' => json_encode(['title' => 'New order created', 'actionURL' => route('order.show', $order->id), 'fas' => 'fa-file-alt']),
                    'read_at' => $order->status === 'new' ? null : $order->created_at,
                    'created_at' => $order->created_at,
                    'updated_at' => $order->created_at,
                ]);
            }
        }
    }

    private function order($customers, $products, $shippings, Carbon $when, int $daysAgo): object
    {
        $customer = $customers->filter(fn ($c) => $c->joined <= $when)->whenEmpty(fn () => $customers->take(1))->random();
        $shipping = $shippings[mt_rand(0, $shippings->count() - 1)];
        [$first, $last] = explode(' ', $customer->name, 2);

        $status = match (true) {
            $daysAgo < 3 => 'new',
            $daysAgo < 8 => ['new', 'process'][mt_rand(0, 1)],
            mt_rand(1, 12) === 1 => 'cancel',
            default => 'delivered',
        };
        $method = mt_rand(1, 3) === 1 ? 'paypal' : 'cod';
        $paid = $method === 'paypal' ? $status !== 'cancel' : $status === 'delivered';

        $items = $products->random(mt_rand(1, 3))->map(function ($product) {
            $sizes = array_values(array_filter(explode(',', (string) $product->size)));
            $quantity = mt_rand(1, 6) === 1 ? 2 : 1;
            $price = round($product->finalPrice(), 2);

            return ['product_id' => $product->id, 'size' => $sizes ? $sizes[mt_rand(0, count($sizes) - 1)] : null,
                'price' => $price, 'quantity' => $quantity, 'amount' => round($price * $quantity, 2)];
        });

        $subTotal = round($items->sum('amount'), 2);
        $orderId = DB::table('orders')->insertGetId([
            'order_number' => 'ORD-'.strtoupper(Str::random(10)),
            'user_id' => $customer->id,
            'sub_total' => $subTotal,
            'shipping_id' => $shipping->id,
            'shipping_charge' => $shipping->price,
            'coupon' => 0,
            'total_amount' => round($subTotal + (float) $shipping->price, 2),
            'quantity' => $items->sum('quantity'),
            'payment_method' => $method,
            'payment_status' => $paid ? 'paid' : 'unpaid',
            'status' => $status,
            'first_name' => $first,
            'last_name' => $last,
            'email' => Str::slug($customer->name, '.').'@example.com',
            'phone' => '+1 555 0'.mt_rand(100, 199),
            'country' => $customer->country,
            'post_code' => (string) mt_rand(10000, 99999),
            'address1' => mt_rand(1, 220).' Market Street, '.$customer->city,
            'created_at' => $when,
            'updated_at' => $when,
        ]);

        foreach ($items as $item) {
            DB::table('carts')->insert($item + [
                'order_id' => $orderId, 'user_id' => $customer->id, 'status' => 'new',
                'created_at' => $when, 'updated_at' => $when,
            ]);
        }

        return (object) ['id' => $orderId, 'status' => $status, 'created_at' => $when];
    }
}
