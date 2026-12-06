<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_chat_logs')) {
            return;
        }

        Schema::create('whatsapp_chat_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('phone', 32)->index();
            $table->string('direction', 8); // 'in' (parent -> bot) or 'out' (bot -> parent)
            $table->text('message');
            $table->boolean('is_sensitive')->default(false);
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_chat_logs');
    }
};
