<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Requirement 3 - indexes found with EXPLAIN (php artisan perf:explain).
 *
 * Measured on 300 000 orders, a user with 15 000 orders (see docs):
 *
 *  orders (user_id, created_at)
 *      "my orders" = WHERE user_id = ? ORDER BY created_at DESC LIMIT 10.
 *      Before: MySQL reads all 15 000 orders of the user and sorts them
 *      (Using filesort) = ~16 ms. After: it walks the index backwards and
 *      stops after 10 rows = ~0.15 ms.
 *
 *  orders (user_id, status)
 *      "does the user already have an open order?" runs on every order
 *      creation (CreateOrderAction). Before: ~15 ms (reads all the user's
 *      orders). After: ~0.1 ms. IMPORTANT: this only works because the query
 *      uses status IN (pending, confirmed, on_the_way); MySQL cannot use the
 *      index for status NOT IN (...) (measured: still ~17 ms).
 *
 * Not added on purpose: products (category_id, is_active). Measured gain was
 * zero (a category only has ~170 products), and every extra index slows writes.
 *
 * Note about rollback: MySQL silently drops the plain user_id index that the
 * foreign key created, because the new composite index covers it. So down()
 * must put a plain user_id index back BEFORE dropping the composite ones,
 * otherwise MySQL refuses (error 1553: needed in a foreign key constraint).
 *
 * To measure "before": php artisan migrate:rollback --step=1
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['user_id', 'created_at'], 'orders_user_created_idx');
            $table->index(['user_id', 'status'], 'orders_user_status_idx');
        });
    }

    public function down(): void
    {
        if (! Schema::hasIndex('orders', 'orders_user_id_foreign')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->index('user_id', 'orders_user_id_foreign');
            });
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_user_created_idx');
            $table->dropIndex('orders_user_status_idx');
        });
    }
};
