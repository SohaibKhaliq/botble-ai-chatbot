<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('trevora_chatbot_entries')) {
            Schema::create('trevora_chatbot_entries', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('category', 60)->default('general')->index();
                $table->text('keywords')->nullable();
                $table->text('answer_en');
                $table->text('answer_ar')->nullable();
                $table->unsignedSmallInteger('priority')->default(0);
                $table->unsignedSmallInteger('order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('trevora_chatbot_leads')) {
            Schema::create('trevora_chatbot_leads', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->nullable();
                $table->string('phone', 60)->nullable();
                $table->string('email')->nullable();
                $table->text('message')->nullable();
                $table->string('session_id', 80)->nullable()->index();
                $table->string('page_url', 500)->nullable();
                $table->string('status', 30)->default('new')->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('trevora_chatbot_messages')) {
            Schema::create('trevora_chatbot_messages', function (Blueprint $table): void {
                $table->id();
                $table->string('session_id', 80)->nullable()->index();
                $table->text('question');
                $table->text('answer')->nullable();
                $table->unsignedBigInteger('matched_entry_id')->nullable()->index();
                $table->unsignedSmallInteger('score')->default(0);
                $table->string('language', 10)->default('en');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('trevora_chatbot_messages');
        Schema::dropIfExists('trevora_chatbot_leads');
        Schema::dropIfExists('trevora_chatbot_entries');
    }
};
