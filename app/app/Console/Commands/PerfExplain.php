<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;


class PerfExplain extends Command
{
    protected $signature = 'perf:explain {--analyze : also run the query and show the real time} {--user= : user id to test}';

    protected $description = 'EXPLAIN the main read queries of the order service (requirement 3)';

    public function handle(): int
    {

        $db = DB::connection();
        $db->useWriteConnectionWhenReading();

        $userId = $this->option('user') ?: $db->table('orders')
            ->select('user_id')->groupBy('user_id')->orderByRaw('count(*) desc')->limit(1)->value('user_id');

        if (! $userId) {
            $this->error('No orders found. Run: php artisan db:seed --class=LargeDataSeeder');

            return self::FAILURE;
        }

        $categoryId = $db->table('products')->orderBy('id')->value('category_id') ?? 1;

        $this->info("Tested user_id = {$userId}, category_id = {$categoryId}");
        $this->line('Orders in table: '.number_format($db->table('orders')->count()));
        $this->newLine();

        $queries = [
            'My orders page (API OrderController@myOrders)' =>
                ['select * from orders where user_id = ? order by created_at desc limit 10', [$userId]],
            'My orders - total for the paginator' =>
                ['select count(*) as aggregate from orders where user_id = ?', [$userId]],
            'Does the user have an open order? (every order creation)' =>
                ['select * from orders where user_id = ? and status not in (\'canceled\',\'success\') limit 1', [$userId]],
            'Same check, written with IN (what CreateOrderAction runs now)' =>
                ["select * from orders where user_id = ? and status in ('pending','confirmed','on_the_way') limit 1", [$userId]],
            'Active products of a category (catalog)' =>
                ['select * from products where category_id = ? and is_active = 1', [$categoryId]],
            'Admin: orders table total' =>
                ['select count(*) as aggregate from orders', []],
        ];

        foreach ($queries as $title => [$sql, $bindings]) {
            $this->line("== {$title}");
            $this->line("   {$sql}");

            foreach ($db->select('EXPLAIN '.$sql, $bindings) as $row) {
                $row = (array) $row;
                $this->line(sprintf(
                    '   type=%s  key=%s  rows=%s  Extra=%s',
                    $row['type'] ?? '-', $row['key'] ?? 'NULL', $row['rows'] ?? '-', $row['Extra'] ?? '-'
                ));
            }

            $start = hrtime(true);
            $db->select($sql, $bindings);
            $this->line(sprintf('   real time: %.2f ms', (hrtime(true) - $start) / 1e6));

            if ($this->option('analyze')) {
                $this->printAnalyze($db, $sql, $bindings);
            }

            $this->newLine();
        }

        $this->line('Indexes on orders: '.implode(', ', array_unique(array_map(
            fn ($i) => $i->Key_name,
            $db->select('SHOW INDEX FROM orders')
        ))));

        return self::SUCCESS;
    }


    private function printAnalyze($db, string $sql, array $bindings): void
    {
        try {
            $pdo = $db->getPdo();
            $version = strtolower((string) ($db->selectOne('select version() as v')->v ?? ''));
            $isMariaDb = str_contains($version, 'mariadb');

            $inlined = $sql;
            foreach ($bindings as $value) {
                $inlined = preg_replace('/\?/', addcslashes($pdo->quote((string) $value), '\\$'), $inlined, 1);
            }

            $rows = $pdo->query(($isMariaDb ? 'ANALYZE ' : 'EXPLAIN ANALYZE ').$inlined)
                ->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                if ($isMariaDb) {

                    $this->line(sprintf(
                        '   ANALYZE: key=%s  rows(estimate)=%s  r_rows(real)=%s  r_total_time_ms=%s  Extra=%s',
                        $row['key'] ?? 'NULL', $row['rows'] ?? '-', $row['r_rows'] ?? '-',
                        $row['r_total_time_ms'] ?? '-', $row['Extra'] ?? '-'
                    ));
                } else {
                    $this->line('   '.trim((string) array_values($row)[0]));
                }
            }
        } catch (\Throwable $e) {
            $this->warn('   (analyze is not supported by this server: '.$e->getMessage().')');
        }
    }
}
