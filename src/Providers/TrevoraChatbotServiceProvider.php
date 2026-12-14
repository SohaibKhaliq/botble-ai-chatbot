<?php

namespace Botble\TrevoraChatbot\Providers;

use Botble\Base\Facades\DashboardMenu;
use Botble\Base\Facades\PanelSectionManager;
use Botble\Base\PanelSections\PanelSectionItem;
use Botble\Base\Supports\DashboardMenuItem;
use Botble\Base\Supports\ServiceProvider;
use Botble\Base\Traits\LoadAndPublishDataTrait;
use Botble\Setting\PanelSections\SettingOthersPanelSection;
use Botble\TrevoraChatbot\Supports\ChatbotHelper;
use Illuminate\Foundation\Application;

class TrevoraChatbotServiceProvider extends ServiceProvider
{
    use LoadAndPublishDataTrait;

    public function boot(): void
    {
        $this
            ->setNamespace('plugins/trevora-chatbot')
            ->loadHelpers()
            ->loadAndPublishConfigurations(['permissions', 'knowledge'])
            ->loadMigrations()
            ->loadAndPublishTranslations()
            ->loadRoutes()
            ->loadAndPublishViews()
            ->publishAssets();

        $this->app->booted(fn (Application $app) => $app->register(HookServiceProvider::class));

        // Activation can run before the plugin tables exist, so seed lazily
        // on boot as well. seedDefaults() is a no-op once seeded.
        try {
            ChatbotHelper::seedDefaults();
        } catch (\Throwable) {
            // Never let seeding break a page load.
        }

        DashboardMenu::default()->beforeRetrieving(function (): void {
            DashboardMenu::make()
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-trevora-chatbot')
                        ->priority(430)
                        ->name('plugins/trevora-chatbot::chatbot.name')
                        ->icon('ti ti-message-chatbot')
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-trevora-chatbot-entries')
                        ->priority(0)
                        ->parentId('cms-plugins-trevora-chatbot')
                        ->name('plugins/trevora-chatbot::chatbot.entries')
                        ->icon('ti ti-list-check')
                        ->route('trevora-chatbot.index')
                        ->permissions(['trevora-chatbot.index'])
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-trevora-chatbot-leads')
                        ->priority(10)
                        ->parentId('cms-plugins-trevora-chatbot')
                        ->name('plugins/trevora-chatbot::chatbot.leads')
                        ->icon('ti ti-mail')
                        ->route('trevora-chatbot.leads.index')
                        ->permissions(['trevora-chatbot.leads'])
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-trevora-chatbot-settings')
                        ->priority(20)
                        ->parentId('cms-plugins-trevora-chatbot')
                        ->name('plugins/trevora-chatbot::chatbot.customize')
                        ->icon('ti ti-adjustments')
                        ->route('trevora-chatbot.settings')
                        ->permissions(['trevora-chatbot.settings'])
                );
        });

        PanelSectionManager::default()->beforeRendering(function (): void {
            PanelSectionManager::registerItem(
                SettingOthersPanelSection::class,
                fn () => PanelSectionItem::make('trevora-chatbot-settings')
                    ->setTitle(trans('plugins/trevora-chatbot::chatbot.settings.name'))
                    ->withIcon('ti ti-message-chatbot')
                    ->withPriority(430)
                    ->withDescription(trans('plugins/trevora-chatbot::chatbot.settings.description'))
                    ->withRoute('trevora-chatbot.settings')
            );
        });
    }
}
