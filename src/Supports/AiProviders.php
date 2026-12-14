<?php

namespace Botble\TrevoraChatbot\Supports;

class AiProviders
{
    public const SLOT_COUNT = 4;

    /**
     * Provider presets. "driver" selects the API dialect:
     * gemini (Google generateContent), anthropic (Messages API),
     * openai (Chat Completions, also used by every OpenAI-compatible API).
     */
    public static function presets(): array
    {
        return [
            'gemini' => [
                'price_in' => 0.1, 'price_out' => 0.4,
                'label' => 'Google Gemini',
                'driver' => 'gemini',
                'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
                'default_model' => 'gemini-3.5-flash-lite',
                'env_key' => 'GEMINI_API_KEY',
                'key_url' => 'https://aistudio.google.com/apikey',
            ],
            'openai' => [
                'price_in' => 0.25, 'price_out' => 2.0,
                'label' => 'OpenAI (ChatGPT)',
                'driver' => 'openai',
                'base_url' => 'https://api.openai.com/v1',
                'default_model' => 'gpt-5-mini',
                'env_key' => 'OPENAI_API_KEY',
                'key_url' => 'https://platform.openai.com/api-keys',
            ],
            'anthropic' => [
                'price_in' => 3.0, 'price_out' => 15.0,
                'label' => 'Anthropic Claude',
                'driver' => 'anthropic',
                'base_url' => 'https://api.anthropic.com/v1',
                'default_model' => 'claude-sonnet-4-5',
                'env_key' => 'ANTHROPIC_API_KEY',
                'key_url' => 'https://console.anthropic.com/settings/keys',
            ],
            'deepseek' => [
                'price_in' => 0.27, 'price_out' => 1.1,
                'label' => 'DeepSeek',
                'driver' => 'openai',
                'base_url' => 'https://api.deepseek.com/v1',
                'default_model' => 'deepseek-chat',
                'env_key' => 'DEEPSEEK_API_KEY',
                'key_url' => 'https://platform.deepseek.com/api_keys',
            ],
            'qwen' => [
                'price_in' => 0.4, 'price_out' => 1.2,
                'label' => 'Alibaba Qwen',
                'driver' => 'openai',
                'base_url' => 'https://dashscope-intl.aliyuncs.com/compatible-mode/v1',
                'default_model' => 'qwen-plus',
                'env_key' => 'DASHSCOPE_API_KEY',
                'key_url' => 'https://bailian.console.alibabacloud.com/',
            ],
            'kimi' => [
                'price_in' => 0.6, 'price_out' => 2.5,
                'label' => 'Moonshot Kimi',
                'driver' => 'openai',
                'base_url' => 'https://api.moonshot.ai/v1',
                'default_model' => 'kimi-k2-0905',
                'env_key' => 'MOONSHOT_API_KEY',
                'key_url' => 'https://platform.moonshot.ai/console/api-keys',
            ],
            'glm' => [
                'price_in' => 0.6, 'price_out' => 2.2,
                'label' => 'Zhipu GLM',
                'driver' => 'openai',
                'base_url' => 'https://open.bigmodel.cn/api/paas/v4',
                'default_model' => 'glm-4.6',
                'env_key' => 'ZHIPU_API_KEY',
                'key_url' => 'https://open.bigmodel.cn/usercenter/apikeys',
            ],
            'groq' => [
                'price_in' => 0.59, 'price_out' => 0.79,
                'label' => 'Groq',
                'driver' => 'openai',
                'base_url' => 'https://api.groq.com/openai/v1',
                'default_model' => 'llama-3.3-70b-versatile',
                'env_key' => 'GROQ_API_KEY',
                'key_url' => 'https://console.groq.com/keys',
            ],
            'openrouter' => [
                'price_in' => 0.25, 'price_out' => 2.0,
                'label' => 'OpenRouter',
                'driver' => 'openai',
                'base_url' => 'https://openrouter.ai/api/v1',
                'default_model' => 'openai/gpt-5-mini',
                'env_key' => 'OPENROUTER_API_KEY',
                'key_url' => 'https://openrouter.ai/settings/keys',
            ],
            'xai' => [
                'price_in' => 3.0, 'price_out' => 15.0,
                'label' => 'xAI Grok',
                'driver' => 'openai',
                'base_url' => 'https://api.x.ai/v1',
                'default_model' => 'grok-4',
                'env_key' => 'XAI_API_KEY',
                'key_url' => 'https://console.x.ai/',
            ],
            'custom' => [
                'price_in' => 0.5, 'price_out' => 1.5,
                'label' => 'Custom (OpenAI-compatible)',
                'driver' => 'openai',
                'base_url' => '',
                'default_model' => '',
                'env_key' => 'CUSTOM_AI_API_KEY',
                'key_url' => '',
            ],
        ];
    }

    public static function preset(string $provider): array
    {
        return self::presets()[$provider] ?? self::presets()['custom'];
    }

    /** Estimated USD cost of a call from the preset per-million-token prices. */
    public static function costFor(string $provider, int $tokensIn, int $tokensOut): float
    {
        $preset = self::preset($provider);

        return ($tokensIn * (float) ($preset['price_in'] ?? 0) + $tokensOut * (float) ($preset['price_out'] ?? 0)) / 1000000;
    }

    public static function options(): array
    {
        $options = [];

        foreach (self::presets() as $id => $preset) {
            $options[$id] = $preset['label'];
        }

        return $options;
    }

    public static function aiEnabled(): bool
    {
        $enabled = ChatbotHelper::getSetting('trevora_chatbot_ai_enabled');

        if ($enabled === null) {
            $enabled = ChatbotHelper::getSetting('trevora_chatbot_gemini_enabled', true);
        }

        return (bool) $enabled;
    }

    public static function strategy(): string
    {
        $strategy = (string) ChatbotHelper::getSetting('trevora_chatbot_ai_strategy', 'round_robin');

        return in_array($strategy, ['round_robin', 'priority'], true) ? $strategy : 'round_robin';
    }

    /**
     * Configured provider slots that are enabled and have an API key.
     * Slot 1 falls back to the legacy single-Gemini settings so existing
     * installs keep working without touching the admin panel.
     */
    public static function slots(): array
    {
        $slots = [];

        for ($i = 1; $i <= self::SLOT_COUNT; $i++) {
            $slot = self::slot($i);

            if ($slot !== null) {
                $slots[] = $slot;
            }
        }

        return $slots;
    }

    public static function slot(int $index): ?array
    {
        $prefix = 'trevora_chatbot_ai_slot_' . $index . '_';

        $provider = (string) ChatbotHelper::getSetting($prefix . 'provider', '');
        $enabled = ChatbotHelper::getSetting($prefix . 'enabled');
        $enabled = ($enabled === '' || $enabled === null) ? null : (bool) $enabled;
        $model = trim((string) ChatbotHelper::getSetting($prefix . 'model', ''));
        $apiKey = trim((string) ChatbotHelper::getSetting($prefix . 'api_key', ''));
        $baseUrl = trim((string) ChatbotHelper::getSetting($prefix . 'base_url', ''));

        if ($index === 1 && $provider === '') {
            $provider = 'gemini';
            $enabled = $enabled ?? true;
            $model = $model !== '' ? $model : (string) ChatbotHelper::getSetting('trevora_chatbot_gemini_model', 'gemini-3.5-flash-lite');
            $apiKey = $apiKey !== '' ? $apiKey : ChatbotHelper::geminiApiKey();
        }

        if ($provider === '' || ! array_key_exists($provider, self::presets())) {
            return null;
        }

        if ($enabled === false) {
            return null;
        }

        $preset = self::preset($provider);

        if ($apiKey === '' && $preset['env_key'] !== '') {
            $apiKey = trim((string) env($preset['env_key'], ''));
        }

        if ($apiKey === '') {
            return null;
        }

        return [
            'index' => $index,
            'provider' => $provider,
            'driver' => $preset['driver'],
            'model' => $model !== '' ? $model : $preset['default_model'],
            'api_key' => $apiKey,
            'base_url' => $baseUrl !== '' ? rtrim($baseUrl, '/') : $preset['base_url'],
        ];
    }

    public static function hasSavedSlotKey(int $index): bool
    {
        return trim((string) ChatbotHelper::getSetting('trevora_chatbot_ai_slot_' . $index . '_api_key', '')) !== '';
    }
}
