<?php

use Botble\Base\Facades\AdminHelper;
use Botble\Base\Http\Middleware\RequiresJsonRequestMiddleware;
use Botble\Theme\Facades\Theme;
use Botble\TrevoraChatbot\Http\Controllers\ChatbotEntryController;
use Botble\TrevoraChatbot\Http\Controllers\ChatbotLeadController;
use Botble\TrevoraChatbot\Http\Controllers\PublicChatbotController;
use Botble\TrevoraChatbot\Http\Controllers\Settings\ChatbotSettingController;
use Illuminate\Support\Facades\Route;

Theme::registerRoutes(function (): void {
    Route::group(['prefix' => 'trevora-chatbot', 'middleware' => RequiresJsonRequestMiddleware::class], function (): void {
        Route::post('ask', [PublicChatbotController::class, 'ask'])->name('public.trevora-chatbot.ask');
        Route::post('lead', [PublicChatbotController::class, 'lead'])->name('public.trevora-chatbot.lead');
    });
});

AdminHelper::registerRoutes(function (): void {
    Route::prefix('trevora-chatbot')
        ->name('trevora-chatbot.')
        ->group(function (): void {
            Route::resource('/', ChatbotEntryController::class)
                ->parameters(['' => 'trevora_chatbot_entry']);

            Route::group(['prefix' => 'leads', 'as' => 'leads.', 'permission' => 'trevora-chatbot.leads'], function (): void {
                Route::match(['GET', 'POST'], '/', [ChatbotLeadController::class, 'index'])->name('index');
                Route::get('{lead}/edit', [ChatbotLeadController::class, 'edit'])->name('edit');
                Route::put('{lead}', [ChatbotLeadController::class, 'update'])->name('update');
                Route::delete('{lead}', [ChatbotLeadController::class, 'destroy'])->name('destroy');
            });

            Route::group(['prefix' => 'settings', 'permission' => 'trevora-chatbot.settings'], function (): void {
                Route::get('/', [ChatbotSettingController::class, 'edit'])->name('settings');
                Route::put('/', [ChatbotSettingController::class, 'update'])->name('settings.update');
            });
        });
});
