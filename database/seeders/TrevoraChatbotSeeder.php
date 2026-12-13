<?php

namespace Botble\TrevoraChatbot\Database\Seeders;

use Botble\TrevoraChatbot\Models\ChatbotEntry;
use Botble\TrevoraChatbot\Supports\ChatbotHelper;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class TrevoraChatbotSeeder extends Seeder
{
    public function run(): void
    {
        ChatbotHelper::seedDefaults();
    }
}
