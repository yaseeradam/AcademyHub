<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Expand tenants.plan ENUM on MySQL so 'trial' and 'free' both work without truncation
        if (DB::getDriverName() === 'mysql' && Schema::hasTable('tenants')) {
            DB::statement("ALTER TABLE tenants MODIFY COLUMN plan ENUM('free', 'trial', 'basic', 'pro', 'enterprise') NOT NULL DEFAULT 'basic'");
        }

        // 2. Add frozen post-payment ledger snapshot columns to transactions so historical receipts stay immutable
        if (Schema::hasTable('transactions')) {
            Schema::table('transactions', function (Blueprint $table) {
                if (! Schema::hasColumn('transactions', 'total_due_snapshot')) {
                    $table->decimal('total_due_snapshot', 12, 2)->nullable()->after('amount_paid');
                }
                if (! Schema::hasColumn('transactions', 'total_paid_snapshot')) {
                    $table->decimal('total_paid_snapshot', 12, 2)->nullable()->after('total_due_snapshot');
                }
                if (! Schema::hasColumn('transactions', 'balance_after')) {
                    $table->decimal('balance_after', 12, 2)->nullable()->after('total_paid_snapshot');
                }
            });
        }

        // 3. Enforce database-level uniqueness on active (non-void) monthly salary payments per staff member
        if (DB::getDriverName() === 'mysql' && Schema::hasTable('salary_payments')) {
            if (! Schema::hasColumn('salary_payments', 'active_month_key')) {
                DB::statement("
                    ALTER TABLE salary_payments
                    ADD COLUMN active_month_key VARCHAR(64)
                    GENERATED ALWAYS AS (
                        CASE WHEN is_void = 0 THEN CONCAT(tenant_id, '-', user_id, '-', pay_month) ELSE NULL END
                    ) VIRTUAL,
                    ADD UNIQUE KEY salary_payments_active_month_unique (active_month_key)
                ");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql' && Schema::hasTable('salary_payments') && Schema::hasColumn('salary_payments', 'active_month_key')) {
            DB::statement('ALTER TABLE salary_payments DROP INDEX salary_payments_active_month_unique, DROP COLUMN active_month_key');
        }

        if (Schema::hasTable('transactions')) {
            Schema::table('transactions', function (Blueprint $table) {
                $cols = array_values(array_filter(
                    ['total_due_snapshot', 'total_paid_snapshot', 'balance_after'],
                    fn (string $c) => Schema::hasColumn('transactions', $c)
                ));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
