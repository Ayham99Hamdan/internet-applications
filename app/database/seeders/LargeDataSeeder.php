<?php

namespace Database\Seeders;

use App\Support\CatalogCache;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Requirement 3 - big fake data set, so slow queries are visible.
 *
 *   php artisan db:seed --class=LargeDataSeeder
 *
 * Default size (change the properties below):
 *   30 categories, 5 000 products, 20 000 users, 300 000 orders,
 *   ~750 000 order lines.
 *
 * It is generated INSIDE MySQL with INSERT ... SELECT (no PHP loops), so
 * 300 000 orders take seconds, not minutes.
 *
 * Data shape (on purpose, written down so the test is honest):
 *   - 10 "heavy" users (wholesale customers) own 150 000 of the orders
 *     (15 000 each). The other 150 000 orders are spread over all 20 000 users.
 *   - all orders are finished ('success' 95 %, 'canceled' 5 %).
 *   - every perf user has the password:  Perf@2026pass
 *   - perf users have mobiles +963930000001 ... +963930020000
 *     (valid Syrian mobile format: the login does phone($mobile, 'SY'))
 *
 * Run it once. To start again: php artisan migrate:fresh --seed
 */
class LargeDataSeeder extends Seeder
{
    public int $categories = 30;
    public int $products = 5000;
    public int $users = 20000;
    public int $orders = 300000;
    public int $heavyUsers = 10;
    public int $heavyOrders = 150000;

    public const PASSWORD = 'Perf@2026pass';

    public function run(): void
    {
        $alreadySeeded = DB::select("select 1 as x from users where mobile = '+963930000001' limit 1");

        if ($alreadySeeded) {
            $this->say('Perf data already exists. Use: php artisan migrate:fresh --seed');

            return;
        }

        $started = microtime(true);

        // Hash once: bcrypt is slow on purpose, 20 000 hashes would take minutes.
        // $hash = password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 10]);
        $hash = Hash::make(self::PASSWORD);

        DB::statement('SET FOREIGN_KEY_CHECKS = 0');

        try {
            $this->createNumbersTable();

            $this->seedCategories();
            $this->seedUsers($hash);
            $firstProductId = $this->seedProducts();
            $firstOrderId = $this->seedOrders();
            $this->seedOrderItems($firstOrderId, $firstProductId);
            $this->fillOrderTotals($firstOrderId);
        } finally {
            DB::statement('DROP TABLE IF EXISTS perf_seq');
            DB::statement('DROP TABLE IF EXISTS perf_digits');
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');
        }

        // Fresh statistics so EXPLAIN and the optimizer see the real sizes.
        DB::statement('ANALYZE TABLE users, categories, products, orders, order_items');

        // These inserts bypass Eloquent, so the catalog cache is cleared by hand.
        app(CatalogCache::class)->bump();

        $this->say(sprintf('Done in %.1f s.', microtime(true) - $started));
    }

    /** A table with the numbers 1..N, used to generate rows in SQL. */
    private function createNumbersTable(): void
    {
        DB::statement('DROP TABLE IF EXISTS perf_seq');
        DB::statement('DROP TABLE IF EXISTS perf_digits');
        DB::statement('CREATE TABLE perf_digits (d TINYINT UNSIGNED NOT NULL PRIMARY KEY)');
        DB::statement('INSERT INTO perf_digits (d) VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9)');
        DB::statement('CREATE TABLE perf_seq (n INT UNSIGNED NOT NULL PRIMARY KEY)');

        $max = max($this->orders, $this->users, $this->products, 10);

        DB::statement(
            'INSERT INTO perf_seq (n)
             SELECT x.n FROM (
                 SELECT a.d + b.d*10 + c.d*100 + d.d*1000 + e.d*10000 + f.d*100000 + 1 AS n
                 FROM perf_digits a, perf_digits b, perf_digits c,
                      perf_digits d, perf_digits e, perf_digits f
             ) x WHERE x.n <= '.(int) $max
        );
    }

    private function seedCategories(): void
    {
        DB::statement(
            "INSERT INTO categories (name, is_active, created_at, updated_at)
             SELECT CONCAT('Perf Category ', n), 1, NOW(), NOW()
             FROM perf_seq WHERE n <= ".(int) $this->categories
        );
    }

    private function seedUsers(string $hash): void
    {
        DB::statement(
            "INSERT INTO users
                (f_name, l_name, mobile, password, balance, is_active, latitude, longitude, created_at, updated_at)
             SELECT CONCAT('User', n), 'Perf', CONCAT('+96393', LPAD(n, 7, '0')), ?,
                    0, 1, 33.5, 36.3,
                    NOW() - INTERVAL (n % 700) DAY, NOW()
             FROM perf_seq WHERE n <= ".(int) $this->users,
            [$hash]
        );
    }

    /** @return int id of the first inserted product (ids are consecutive) */
    private function seedProducts(): int
    {
        $base = (int) DB::select('select coalesce(max(id), 0) as m from products')[0]->m;

        // 5 % of the products are inactive.
        DB::statement(
            "INSERT INTO products
                (id, name, price, price_dollar, category_id, is_active, created_at, updated_at)
             SELECT ".$base." + p.n,
                    CONCAT('Perf Product ', p.n),
                    ROUND(5 + (p.n * 37 % 99500) / 100, 2),
                    ROUND((5 + (p.n * 37 % 99500) / 100) / 100, 2),
                    c.id,
                    p.n % 20 <> 0,
                    NOW() - INTERVAL (p.n % 400) DAY,
                    NOW()
             FROM perf_seq p
             JOIN categories c ON c.name = CONCAT('Perf Category ', (p.n % ".(int) $this->categories.") + 1)
             WHERE p.n <= ".(int) $this->products
        );

        return $base + 1;
    }

    /** @return int id of the first inserted order (ids are consecutive) */
    private function seedOrders(): int
    {
        $base = (int) DB::select('select coalesce(max(id), 0) as m from orders')[0]->m;

        // order i belongs to: heavy user ((i-1) % heavyUsers + 1) for the first
        // heavyOrders orders, otherwise to user ((i-1) % users + 1).
        DB::statement(
            "INSERT INTO orders
                (id, user_id, delivery_cost, part_cost, full_cost, status, cancel_by, cancel_reason, created_at, updated_at)
             SELECT ".$base." + s.n,
                    u.id, 0, 0, 0,
                    IF(s.n % 20 = 0, 'canceled', 'success'),
                    IF(s.n % 20 = 0, 'user', NULL),
                    IF(s.n % 20 = 0, 'perf data', NULL),
                    NOW() - INTERVAL (s.n % 730) DAY - INTERVAL (s.n % 86400) SECOND,
                    NOW() - INTERVAL (s.n % 730) DAY - INTERVAL (s.n % 86400) SECOND
             FROM perf_seq s
             JOIN users u ON u.mobile = CONCAT('+96393', LPAD(
                    IF(s.n <= ".(int) $this->heavyOrders.",
                       (s.n - 1) % ".(int) $this->heavyUsers." + 1,
                       (s.n - 1) % ".(int) $this->users." + 1), 7, '0'))
             WHERE s.n <= ".(int) $this->orders
        );

        return $base + 1;
    }

    /** 1 to 4 lines per order, product chosen by a fixed formula. */
    private function seedOrderItems(int $firstOrderId, int $firstProductId): void
    {
        DB::statement(
            "INSERT INTO order_items (order_id, product_id, price, quantity, created_at, updated_at)
             SELECT o.id, p.id, p.price, 1 + ((o.id + k.n) % 3), o.created_at, o.created_at
             FROM orders o
             JOIN perf_seq k ON k.n <= 4 AND k.n <= 1 + (o.id % 4)
             JOIN products p ON p.id = ".$firstProductId." + ((o.id * 7 + k.n * 13) % ".(int) $this->products.")
             WHERE o.id >= ".$firstOrderId
        );
    }

    private function fillOrderTotals(int $firstOrderId): void
    {
        DB::statement(
            "UPDATE orders o
             JOIN (SELECT order_id, SUM(price * quantity) AS total
                   FROM order_items WHERE order_id >= ".$firstOrderId."
                   GROUP BY order_id) t ON t.order_id = o.id
             SET o.part_cost = t.total, o.full_cost = t.total
             WHERE o.id >= ".$firstOrderId
        );
    }

    private function say(string $message): void
    {
        if ($this->command) {
            $this->command->info($message);
        }
    }
}
