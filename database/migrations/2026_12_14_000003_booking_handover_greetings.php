<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('trevora_chatbot_bookings')) {
            Schema::create('trevora_chatbot_bookings', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->nullable();
                $table->string('phone', 60)->nullable();
                $table->string('email')->nullable();
                $table->string('service')->nullable();
                $table->dateTime('starts_at')->index();
                $table->dateTime('ends_at')->nullable();
                $table->string('timezone', 60)->default('Asia/Qatar');
                $table->string('status', 20)->default('booked')->index();
                $table->string('google_event_id')->nullable();
                $table->string('google_event_link')->nullable();
                $table->boolean('calendar_synced')->default(false);
                $table->timestamp('reminder_sent_at')->nullable();
                $table->text('notes')->nullable();
                $table->json('qualification')->nullable();
                $table->string('session_id', 80)->nullable();
                $table->string('page_url', 500)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('trevora_chatbot_handovers')) {
            Schema::create('trevora_chatbot_handovers', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->nullable();
                $table->string('phone', 60)->nullable();
                $table->string('email')->nullable();
                $table->text('message')->nullable();
                $table->json('transcript')->nullable();
                $table->json('qualification')->nullable();
                $table->string('status', 20)->default('open')->index();
                $table->text('admin_reply')->nullable();
                $table->timestamp('replied_at')->nullable();
                $table->string('session_id', 80)->nullable();
                $table->string('page_url', 500)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('trevora_chatbot_greetings')) {
            Schema::create('trevora_chatbot_greetings', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('url_pattern', 500)->default('*');
                $table->unsignedInteger('delay_seconds')->default(8);
                $table->json('messages')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('trevora_chatbot_qualification_steps')) {
            Schema::create('trevora_chatbot_qualification_steps', function (Blueprint $table): void {
                $table->id();
                $table->json('questions')->nullable();
                $table->json('options')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('trevora_chatbot_qualification_steps');
        Schema::dropIfExists('trevora_chatbot_greetings');
        Schema::dropIfExists('trevora_chatbot_handovers');
        Schema::dropIfExists('trevora_chatbot_bookings');
    }
};
