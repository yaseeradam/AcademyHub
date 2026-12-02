<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('student_fee_discounts')) {
            return;
        }

        Schema::create('student_fee_discounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('student_id')->index();
            $table->string('category', 100)->default('Tuition');
            $table->string('session', 20)->nullable()->index();
            $table->unsignedTinyInteger('term')->nullable(); // null = applies to all terms
            $table->string('discount_type', 20)->default('percent'); // 'percent' or 'fixed'
            $table->decimal('discount_value', 12, 2);
            $table->string('reason', 255)->nullable(); // e.g. Staff Child, Full Scholarship, Sibling Discount
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'student_id', 'category', 'is_active'], 'sfd_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_fee_discounts');
    }
};
