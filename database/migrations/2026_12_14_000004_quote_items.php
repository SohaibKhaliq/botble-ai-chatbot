<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('trevora_chatbot_quote_items')) {
            Schema::create('trevora_chatbot_quote_items', function (Blueprint $table): void {
                $table->id();
                $table->json('names')->nullable();
                $table->json('descriptions')->nullable();
                $table->string('unit', 60)->default('item');
                $table->decimal('unit_price', 12, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->integer('order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('trevora_chatbot_quote_items');
    }
};
