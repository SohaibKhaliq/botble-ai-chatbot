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
            ChatbotHelper::seedD4Defaults();
        } catch (\Throwable) {
            // Never let seeding break a page load.
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                \Botble\TrevoraChatbot\Commands\SendBookingRemindersCommand::class,
                \Botble\TrevoraChatbot\Commands\SendLeadDigestCommand::class,
            ]);

            $this->app->afterResolving(\Illuminate\Console\Scheduling\Schedule::class, function (\Illuminate\Console\Scheduling\Schedule $schedule): void {
                $schedule->command(\Botble\TrevoraChatbot\Commands\SendBookingRemindersCommand::class)->everyFifteenMinutes();

                $digestHour = max(0, min(23, (int) ChatbotHelper::getSetting('trevora_chatbot_lead_digest_hour', 9)));
                $schedule->command(\Botble\TrevoraChatbot\Commands\SendLeadDigestCommand::class)->dailyAt(str_pad((string) $digestHour, 2, '0', STR_PAD_LEFT) . ':00');
            });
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
                        ->id('cms-plugins-trevora-chatbot-bookings')
                        ->priority(12)
                        ->parentId('cms-plugins-trevora-chatbot')
                        ->name('plugins/trevora-chatbot::chatbot.bookings')
                        ->icon('ti ti-calendar-event')
                        ->route('trevora-chatbot.bookings.index')
                        ->permissions(['trevora-chatbot.bookings'])
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-trevora-chatbot-quote-items')
                        ->priority(13)
                        ->parentId('cms-plugins-trevora-chatbot')
                        ->name('plugins/trevora-chatbot::chatbot.quote_items')
                        ->icon('ti ti-calculator')
                        ->route('trevora-chatbot.quote-items.index')
                        ->permissions(['trevora-chatbot.quote'])
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-trevora-chatbot-handovers')
                        ->priority(14)
                        ->parentId('cms-plugins-trevora-chatbot')
                        ->name('plugins/trevora-chatbot::chatbot.handovers')
                        ->icon('ti ti-user-check')
                        ->route('trevora-chatbot.handovers.index')
                        ->permissions(['trevora-chatbot.handovers'])
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-trevora-chatbot-unanswered')
                        ->priority(15)
                        ->parentId('cms-plugins-trevora-chatbot')
                        ->name('plugins/trevora-chatbot::chatbot.unanswered')
                        ->icon('ti ti-help-circle')
                        ->route('trevora-chatbot.unanswered.index')
                        ->permissions(['trevora-chatbot.unanswered'])
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-trevora-chatbot-greetings')
                        ->priority(16)
                        ->parentId('cms-plugins-trevora-chatbot')
                        ->name('plugins/trevora-chatbot::chatbot.greetings')
                        ->icon('ti ti-message-circle')
                        ->route('trevora-chatbot.greetings.index')
                        ->permissions(['trevora-chatbot.greetings'])
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-trevora-chatbot-qualification')
                        ->priority(17)
                        ->parentId('cms-plugins-trevora-chatbot')
                        ->name('plugins/trevora-chatbot::chatbot.qualification')
                        ->icon('ti ti-list-details')
                        ->route('trevora-chatbot.qualification.index')
                        ->permissions(['trevora-chatbot.qualification'])
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-trevora-chatbot-analytics')
                        ->priority(18)
                        ->parentId('cms-plugins-trevora-chatbot')
                        ->name('plugins/trevora-chatbot::chatbot.analytics')
                        ->icon('ti ti-chart-bar')
                        ->route('trevora-chatbot.analytics')
                        ->permissions(['trevora-chatbot.analytics'])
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
