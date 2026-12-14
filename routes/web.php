<?php

use Botble\Base\Facades\AdminHelper;
use Botble\Base\Http\Middleware\RequiresJsonRequestMiddleware;
use Botble\Theme\Facades\Theme;
use Botble\TrevoraChatbot\Http\Controllers\AnalyticsController;
use Botble\TrevoraChatbot\Http\Controllers\ChatbotBookingController;
use Botble\TrevoraChatbot\Http\Controllers\ChatbotEntryController;
use Botble\TrevoraChatbot\Http\Controllers\ChatbotGreetingController;
use Botble\TrevoraChatbot\Http\Controllers\ChatbotHandoverController;
use Botble\TrevoraChatbot\Http\Controllers\ChatbotLeadController;
use Botble\TrevoraChatbot\Http\Controllers\KnowledgeTransferController;
use Botble\TrevoraChatbot\Http\Controllers\PublicChatbotController;
use Botble\TrevoraChatbot\Http\Controllers\QuoteItemController;
use Botble\TrevoraChatbot\Http\Controllers\QualificationStepController;
use Botble\TrevoraChatbot\Http\Controllers\UnansweredQuestionController;
use Botble\TrevoraChatbot\Http\Controllers\Settings\ChatbotSettingController;
use Illuminate\Support\Facades\Route;

Theme::registerRoutes(function (): void {
    Route::group(['prefix' => 'trevora-chatbot', 'middleware' => RequiresJsonRequestMiddleware::class], function (): void {
        Route::post('ask', [PublicChatbotController::class, 'ask'])->name('public.trevora-chatbot.ask');
        Route::post('ask/stream', [PublicChatbotController::class, 'stream'])->name('public.trevora-chatbot.ask.stream');
        Route::post('lead', [PublicChatbotController::class, 'lead'])->name('public.trevora-chatbot.lead');
        Route::post('booking', [PublicChatbotController::class, 'booking'])->name('public.trevora-chatbot.booking');
        Route::post('handover', [PublicChatbotController::class, 'handover'])->name('public.trevora-chatbot.handover');
        Route::post('quote', [PublicChatbotController::class, 'quote'])->name('public.trevora-chatbot.quote');
    });
});

AdminHelper::registerRoutes(function (): void {
    Route::prefix('trevora-chatbot')
        ->name('trevora-chatbot.')
        ->group(function (): void {
            Route::resource('/', ChatbotEntryController::class)
                ->parameters(['' => 'trevora_chatbot_entry']);

            Route::group(['prefix' => 'transfer', 'as' => 'transfer.', 'permission' => 'trevora-chatbot.create'], function (): void {
                Route::get('export', [KnowledgeTransferController::class, 'export'])->name('export');
                Route::get('import', [KnowledgeTransferController::class, 'importForm'])->name('import');
                Route::post('import', [KnowledgeTransferController::class, 'import'])->name('import.store');
            });

            Route::group(['permission' => 'trevora-chatbot.quote'], function (): void {
                Route::resource('quote-items', QuoteItemController::class)
                    ->parameters(['quote-items' => 'quoteItem']);
            });

            Route::group(['prefix' => 'leads', 'as' => 'leads.', 'permission' => 'trevora-chatbot.leads'], function (): void {
                Route::match(['GET', 'POST'], '/', [ChatbotLeadController::class, 'index'])->name('index');
                Route::get('{lead}/edit', [ChatbotLeadController::class, 'edit'])->name('edit');
                Route::put('{lead}', [ChatbotLeadController::class, 'update'])->name('update');
                Route::delete('{lead}', [ChatbotLeadController::class, 'destroy'])->name('destroy');
            });

            Route::group(['prefix' => 'bookings', 'as' => 'bookings.', 'permission' => 'trevora-chatbot.bookings'], function (): void {
                Route::match(['GET', 'POST'], '/', [ChatbotBookingController::class, 'index'])->name('index');
                Route::get('{booking}/edit', [ChatbotBookingController::class, 'edit'])->name('edit');
                Route::put('{booking}', [ChatbotBookingController::class, 'update'])->name('update');
                Route::delete('{booking}', [ChatbotBookingController::class, 'destroy'])->name('destroy');
            });

            Route::group(['prefix' => 'handovers', 'as' => 'handovers.', 'permission' => 'trevora-chatbot.handovers'], function (): void {
                Route::match(['GET', 'POST'], '/', [ChatbotHandoverController::class, 'index'])->name('index');
                Route::get('{handover}/edit', [ChatbotHandoverController::class, 'edit'])->name('edit');
                Route::put('{handover}', [ChatbotHandoverController::class, 'update'])->name('update');
                Route::delete('{handover}', [ChatbotHandoverController::class, 'destroy'])->name('destroy');
            });

            Route::group(['permission' => 'trevora-chatbot.greetings'], function (): void {
                Route::resource('greetings', ChatbotGreetingController::class)
                    ->parameters(['greetings' => 'greeting']);
            });

            Route::group(['permission' => 'trevora-chatbot.qualification'], function (): void {
                Route::resource('qualification', QualificationStepController::class)
                    ->parameters(['qualification' => 'qualification']);
            });

            Route::group(['prefix' => 'unanswered', 'as' => 'unanswered.', 'permission' => 'trevora-chatbot.unanswered'], function (): void {
                Route::match(['GET', 'POST'], '/', [UnansweredQuestionController::class, 'index'])->name('index');
                Route::get('{unanswered}/add', [UnansweredQuestionController::class, 'add'])->name('add');
                Route::post('{unanswered}/dismiss', [UnansweredQuestionController::class, 'dismiss'])->name('dismiss');
                Route::delete('{unanswered}', [UnansweredQuestionController::class, 'destroy'])->name('destroy');
            });

            Route::group(['prefix' => 'analytics', 'permission' => 'trevora-chatbot.analytics'], function (): void {
                Route::get('/', [AnalyticsController::class, 'index'])->name('analytics');
            });

            Route::group(['prefix' => 'settings', 'permission' => 'trevora-chatbot.settings'], function (): void {
                Route::get('/', [ChatbotSettingController::class, 'edit'])->name('settings');
                Route::put('/', [ChatbotSettingController::class, 'update'])->name('settings.update');
            });
        });
});
