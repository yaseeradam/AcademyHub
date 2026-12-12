<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('report_card_remarks')) {
            return;
        }

        Schema::create('report_card_remarks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->default(1)->index();
            $table->unsignedBigInteger('student_id')->index();
            $table->unsignedBigInteger('class_id')->nullable()->index();
            $table->unsignedTinyInteger('term');
            $table->string('session', 20);
            $table->text('teacher_remark')->nullable();
            $table->text('principal_remark')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'student_id', 'term', 'session'], 'rc_remarks_tenant_student_term_session_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_card_remarks');
    }
};
