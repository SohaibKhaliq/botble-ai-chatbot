<?php

namespace Botble\TrevoraChatbot\Providers;

use Botble\Base\Supports\ServiceProvider;
use Botble\TrevoraChatbot\Supports\ChatbotHelper;

class HookServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! defined('THEME_FRONT_FOOTER')) {
            return;
        }

        add_filter(THEME_FRONT_FOOTER, function (?string $footer): string {
            if (! ChatbotHelper::isEnabled()) {
                return (string) $footer;
            }

            try {
                return $footer . ChatbotHelper::render();
            } catch (\Throwable) {
                return (string) $footer;
            }
        }, 20);
    }
}
