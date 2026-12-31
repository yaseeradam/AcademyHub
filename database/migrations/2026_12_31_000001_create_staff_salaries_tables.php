<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('staff_salary_profiles')) {
            Schema::create('staff_salary_profiles', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->decimal('base_salary', 12, 2)->default(0);
                $table->decimal('allowances', 12, 2)->default(0);
                $table->string('allowance_note', 255)->nullable();
                $table->decimal('deductions', 12, 2)->default(0);
                $table->string('deduction_note', 255)->nullable();
                $table->string('pay_frequency', 30)->default('Monthly');
                $table->string('bank_name', 120)->nullable();
                $table->string('account_number', 30)->nullable();
                $table->string('account_name', 150)->nullable();
                $table->date('effective_date')->nullable();
                $table->string('status', 30)->default('active'); // active, on_leave, inactive
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['tenant_id', 'user_id'], 'salary_profile_tenant_user_unique');
                $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('staff_salary_adjustments')) {
            Schema::create('staff_salary_adjustments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('profile_id')->nullable()->index();
                $table->decimal('old_base_salary', 12, 2)->default(0);
                $table->decimal('new_base_salary', 12, 2)->default(0);
                $table->decimal('old_allowances', 12, 2)->default(0);
                $table->decimal('new_allowances', 12, 2)->default(0);
                $table->decimal('old_deductions', 12, 2)->default(0);
                $table->decimal('new_deductions', 12, 2)->default(0);
                $table->string('reason', 255)->nullable();
                $table->date('effective_date')->nullable();
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->timestamps();

                $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('changed_by')->references('id')->on('users')->onDelete('set null');
            });
        }

        if (! Schema::hasTable('salary_payments')) {
            Schema::create('salary_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('pay_month', 7)->index(); // YYYY-MM
                $table->string('payslip_number', 50)->nullable()->index();
                $table->decimal('base_salary', 12, 2)->default(0);
                $table->decimal('allowances', 12, 2)->default(0);
                $table->decimal('bonus', 12, 2)->default(0);
                $table->decimal('deductions', 12, 2)->default(0);
                $table->decimal('attendance_deduction', 12, 2)->default(0);
                $table->decimal('net_pay', 12, 2)->default(0);
                $table->decimal('amount_paid', 12, 2)->default(0);
                $table->decimal('balance', 12, 2)->default(0);
                $table->string('status', 30)->default('draft'); // draft, part_paid, paid, on_hold, void
                $table->string('payment_method', 50)->nullable();
                $table->date('payment_date')->nullable()->index();
                $table->string('reference', 120)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('paid_by')->nullable();
                $table->boolean('is_void')->default(false)->index();
                $table->string('void_reason', 255)->nullable();
                $table->timestamp('voided_at')->nullable();
                $table->timestamps();

                $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('paid_by')->references('id')->on('users')->onDelete('set null');
                $table->index(['tenant_id', 'pay_month'], 'salary_payments_tenant_month_idx');
                $table->index(['tenant_id', 'user_id', 'pay_month'], 'salary_payments_tenant_user_month_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_payments');
        Schema::dropIfExists('staff_salary_adjustments');
        Schema::dropIfExists('staff_salary_profiles');
    }
};
