<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('trevora_chatbot_unanswered')) {
            Schema::create('trevora_chatbot_unanswered', function (Blueprint $table): void {
                $table->id();
                $table->text('question');
                $table->string('question_hash', 64)->unique();
                $table->string('language', 20)->default('en');
                $table->text('sample_answer')->nullable();
                $table->unsignedInteger('ask_count')->default(1);
                $table->string('status', 20)->default('new')->index();
                $table->unsignedBigInteger('entry_id')->nullable()->index();
                $table->string('session_id', 80)->nullable();
                $table->timestamp('last_asked_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('trevora_chatbot_ai_usage')) {
            Schema::create('trevora_chatbot_ai_usage', function (Blueprint $table): void {
                $table->id();
                $table->date('usage_date')->index();
                $table->string('provider', 40)->index();
                $table->string('model', 150)->nullable();
                $table->unsignedInteger('requests')->default(0);
                $table->unsignedInteger('tokens_in')->default(0);
                $table->unsignedInteger('tokens_out')->default(0);
                $table->decimal('cost_usd', 12, 6)->default(0);
                $table->unsignedInteger('cached_hits')->default(0);
                $table->timestamps();
                $table->unique(['usage_date', 'provider', 'model']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('trevora_chatbot_ai_usage');
        Schema::dropIfExists('trevora_chatbot_unanswered');
    }
};
