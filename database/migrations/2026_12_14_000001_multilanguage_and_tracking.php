<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('trevora_chatbot_entries')) {
            Schema::table('trevora_chatbot_entries', function (Blueprint $table): void {
                if (! Schema::hasColumn('trevora_chatbot_entries', 'answers')) {
                    $table->json('answers')->nullable();
                }

                if (! Schema::hasColumn('trevora_chatbot_entries', 'keywords_map')) {
                    $table->json('keywords_map')->nullable();
                }
            });

            // Backfill the per-language maps from the legacy EN/AR columns.
            DB::table('trevora_chatbot_entries')->orderBy('id')->each(function ($row): void {
                $answers = ['en' => (string) $row->answer_en];

                if (! empty($row->answer_ar)) {
                    $answers['ar'] = (string) $row->answer_ar;
                }

                DB::table('trevora_chatbot_entries')->where('id', $row->id)->update([
                    'answers' => json_encode($answers, JSON_UNESCAPED_UNICODE),
                    'keywords_map' => json_encode(['en' => (string) ($row->keywords ?? '')], JSON_UNESCAPED_UNICODE),
                ]);
            });
        }

        if (Schema::hasTable('trevora_chatbot_messages')) {
            Schema::table('trevora_chatbot_messages', function (Blueprint $table): void {
                $table->string('language', 20)->default('en')->change();

                if (! Schema::hasColumn('trevora_chatbot_messages', 'engine')) {
                    $table->string('engine', 30)->nullable();
                }

                if (! Schema::hasColumn('trevora_chatbot_messages', 'matched')) {
                    $table->boolean('matched')->default(false);
                }

                if (! Schema::hasColumn('trevora_chatbot_messages', 'sentiment')) {
                    $table->string('sentiment', 20)->nullable();
                }

                if (! Schema::hasColumn('trevora_chatbot_messages', 'escalated')) {
                    $table->boolean('escalated')->default(false);
                }

                if (! Schema::hasColumn('trevora_chatbot_messages', 'cached')) {
                    $table->boolean('cached')->default(false);
                }

                if (! Schema::hasColumn('trevora_chatbot_messages', 'page_url')) {
                    $table->string('page_url', 500)->nullable();
                }
            });
        }

        if (Schema::hasTable('trevora_chatbot_leads')) {
            Schema::table('trevora_chatbot_leads', function (Blueprint $table): void {
                if (! Schema::hasColumn('trevora_chatbot_leads', 'qualification')) {
                    $table->json('qualification')->nullable();
                }

                if (! Schema::hasColumn('trevora_chatbot_leads', 'estimate')) {
                    $table->json('estimate')->nullable();
                }

                if (! Schema::hasColumn('trevora_chatbot_leads', 'source')) {
                    $table->string('source', 40)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('trevora_chatbot_entries')) {
            Schema::table('trevora_chatbot_entries', function (Blueprint $table): void {
                $table->dropColumn(['answers', 'keywords_map']);
            });
        }

        if (Schema::hasTable('trevora_chatbot_messages')) {
            Schema::table('trevora_chatbot_messages', function (Blueprint $table): void {
                $table->dropColumn(['engine', 'matched', 'sentiment', 'escalated', 'cached', 'page_url']);
            });
        }

        if (Schema::hasTable('trevora_chatbot_leads')) {
            Schema::table('trevora_chatbot_leads', function (Blueprint $table): void {
                $table->dropColumn(['qualification', 'estimate', 'source']);
            });
        }
    }
};
