<?php

namespace Botble\TrevoraChatbot\Supports;

use Botble\Setting\Facades\Setting;
use Botble\TrevoraChatbot\Models\ChatbotEntry;
use Botble\TrevoraChatbot\Models\ChatbotGreeting;
use Botble\TrevoraChatbot\Models\QualificationStep;
use Illuminate\Support\Facades\Schema;

class ChatbotHelper
{
    public static function isEnabled(): bool
    {
        return (bool) setting('trevora_chatbot_enabled', true);
    }

    public static function getSetting(string $key, mixed $default = null): mixed
    {
        $defaults = config('plugins.trevora-chatbot.knowledge.settings', []);

        return setting($key, $defaults[$key] ?? $default);
    }

    public static function showPrices(): bool
    {
        return (bool) self::getSetting('trevora_chatbot_show_prices', true);
    }

    /**
     * Gemini API key: the admin-saved key wins; the GEMINI_API_KEY server
     * environment variable is the fallback when no key is saved in admin.
     */
    public static function geminiApiKey(): string
    {
        $saved = trim((string) self::getSetting('trevora_chatbot_gemini_api_key', ''));

        return $saved !== '' ? $saved : trim((string) env('GEMINI_API_KEY', ''));
    }

    public static function hasSavedGeminiApiKey(): bool
    {
        return trim((string) self::getSetting('trevora_chatbot_gemini_api_key', '')) !== '';
    }

    /**
     * Quick-reply chips from admin settings ("Label | Message" per line),
     * falling back to the config defaults when the setting is empty.
     */
    public static function quickReplies(string $language = 'en'): array
    {
        $text = trim((string) self::getSetting('trevora_chatbot_quick_replies_' . $language, ''));

        if ($text === '' && $language === 'en') {
            $text = trim((string) self::getSetting('trevora_chatbot_quick_replies', ''));
        }

        if ($text !== '') {
            $replies = [];

            foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
                $parts = array_map('trim', explode('|', $line, 2));

                if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
                    $replies[] = ['label' => $parts[0], 'message' => $parts[1]];
                }
            }

            if ($replies) {
                return $replies;
            }
        }

        $configKey = $language === 'ar' ? 'quick_replies_ar' : 'quick_replies';

        return config('plugins.trevora-chatbot.knowledge.' . $configKey, []);
    }

    /**
     * Quick replies as editable text for the settings form.
     */
    public static function quickRepliesText(string $language = 'en'): string
    {
        $lines = array_map(
            fn (array $reply) => ($reply['label'] ?? '') . ' | ' . ($reply['message'] ?? ''),
            self::quickReplies($language)
        );

        return implode("\n", $lines);
    }

    public static function packages(): array
    {
        $packages = [];

        foreach (['basic', 'standard', 'premium'] as $index => $slug) {
            $defaults = config('plugins.trevora-chatbot.knowledge.packages.' . $index, []);
            $features = setting('trevora_chatbot_package_' . $slug . '_features');

            $packages[] = [
                'name' => setting('trevora_chatbot_package_' . $slug . '_name', $defaults['name'] ?? ucfirst($slug)),
                'price' => setting('trevora_chatbot_package_' . $slug . '_price', $defaults['price'] ?? ''),
                'features' => $features
                    ? array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $features))))
                    : ($defaults['features'] ?? []),
            ];
        }

        return $packages;
    }

    public static function packagesAnswer(string $language = 'en'): string
    {
        $showPrices = self::showPrices();
        $lines = [];

        if ($language === 'ar') {
            $lines[] = 'باقاتنا الشهرية مصممة كفريق تسويق رقمي متكامل في باقة واحدة:';
            $lines[] = '';

            foreach (self::packages() as $package) {
                $price = $showPrices && $package['price']
                    ? ' — ' . $package['price'] . ' ريال قطري / شهر'
                    : '';
                $lines[] = '**' . $package['name'] . '**' . $price;
                foreach ($package['features'] as $feature) {
                    $lines[] = '• ' . $feature;
                }
                $lines[] = '';
            }

            $lines[] = 'ملاحظة: ميزانية الإعلان غير مشمولة. تتوفر باقات مخصصة حسب أهداف عملكم وميزانيتكم.';
            $lines[] = 'للحصول على مقترح مخصص، احجزوا مكالمة اكتشاف مجانية وسنعدّ لكم خطة مناسبة.';

            return implode("\n", $lines);
        }

        $lines[] = 'Our monthly packages give you a complete digital marketing team in one package:';
        $lines[] = '';

        foreach (self::packages() as $package) {
            $price = $showPrices && $package['price']
                ? ' — ' . $package['price'] . ' QAR/month'
                : '';
            $lines[] = '**' . $package['name'] . '**' . $price;
            foreach ($package['features'] as $feature) {
                $lines[] = '• ' . $feature;
            }
            $lines[] = '';
        }

        $lines[] = 'Please note: ad spend is not included. Customised packages are available based on your industry, goals and budget.';
        $lines[] = 'For a customised proposal, book a free discovery call and we will build a plan around your goals.';

        return implode("\n", $lines);
    }

    public static function contactAnswer(string $language = 'en'): string
    {
        $phone = self::getSetting('trevora_chatbot_phone');
        $email = self::getSetting('trevora_chatbot_email');
        $whatsapp = self::getSetting('trevora_chatbot_whatsapp');

        if ($language === 'ar') {
            return "يمكنكم التواصل معنا عبر:\n\n• الهاتف: {$phone}\n• واتساب: {$whatsapp}\n• البريد: {$email}\n• نموذج طلب مكالمة استراتيجية مجانية في موقعنا: trevoramedia.com/#contact\n\nأو اتركوا اسمكم ورقمكم ورسالتكم هنا في هذه المحادثة وسيتواصل معكم فريقنا.";
        }

        return "You can reach us here:\n\n• Phone: {$phone}\n• WhatsApp: {$whatsapp}\n• Email: {$email}\n• Free strategy call form on our homepage: trevoramedia.com/#contact\n\nOr leave your name, phone and message right here in this chat and our team will get back to you.";
    }

    public static function whatsappAnswer(string $language = 'en'): string
    {
        $whatsapp = self::getSetting('trevora_chatbot_whatsapp');
        $phone = self::getSetting('trevora_chatbot_phone');

        if ($language === 'ar') {
            return "بالتأكيد! يمكنكم مراسلة فريقنا مباشرة على واتساب:\n{$whatsapp}\n\nرقم الهاتف: {$phone}. اضغطوا زر واتساب بالأسفل لبدء المحادثة، وسيرد عليكم الفريق خلال ساعات العمل.";
        }

        return "Of course! You can message our team directly on WhatsApp:\n{$whatsapp}\n\nPhone: {$phone}. Tap the WhatsApp button below to start the chat, and the team will reply during business hours.";
    }

    public static function humanAnswer(string $language = 'en'): string
    {
        $whatsapp = self::getSetting('trevora_chatbot_whatsapp');
        $email = self::getSetting('trevora_chatbot_email');
        $phone = self::getSetting('trevora_chatbot_phone');

        if ($language === 'ar') {
            return "سأحوّلكم إلى فريقنا. أسرع طريقة هي واتساب:\n{$whatsapp}\n\nأو اتصلوا على {$phone}، أو راسلونا على {$email}.\n\nيمكنكم أيضاً ترك اسمكم ورقمكم ورسالتكم هنا، وسأرسلها إلى الفريق فوراً.";
        }

        return "I'll connect you with our team. The fastest way is WhatsApp:\n{$whatsapp}\n\nOr call {$phone}, or email {$email}.\n\nYou can also leave your name, phone and message here and I will pass it to the team straight away.";
    }

    public static function hoursAnswer(string $language = 'en'): string
    {
        $hours = self::getSetting('trevora_chatbot_hours');

        if ($language === 'ar') {
            return "أنا متاح لمساعدتكم على مدار الساعة. ساعات عمل فريقنا: السبت إلى الخميس، 9 صباحاً إلى 6 مساءً بتوقيت قطر (GMT+3)، والجمعة مغلق أو بموعد مسبق.\n\nإذا تركتم رسالة خارج ساعات العمل، سيتواصل معكم الفريق في يوم العمل التالي.";
        }

        return "I'm available to help 24/7. Our team works: {$hours}\n\nIf you leave a message outside business hours, the team will get back to you on the next working day.";
    }

    public static function locationAnswer(string $language = 'en'): string
    {
        $address = self::getSetting('trevora_chatbot_address');

        if ($language === 'ar') {
            return "مكتبنا في الدوحة، قطر: برج جيتكو، شارع الإمرير، المنطقة 18، الطابق الخامس، مكتب 506. تتوفر مواقف للسيارات.\n\nالزيارات بموعد مسبق، ويمكن أيضاً ترتيب اجتماع عبر الإنترنت. راسلونا على واتساب لترتيب موعد.";
        }

        return "Our office is in Doha, Qatar: {$address}\n\nSearch \"Trevora Media - Marketing Agency in Qatar\" on Google Maps for directions. Message us on WhatsApp to arrange an office meeting or an online consultation.";
    }

    public static function socialAnswer(string $language = 'en'): string
    {
        $instagram = self::getSetting('trevora_chatbot_instagram');
        $facebook = self::getSetting('trevora_chatbot_facebook');
        $linkedin = self::getSetting('trevora_chatbot_linkedin');

        if ($language === 'ar') {
            return "تابعونا على:\n\n• إنستغرام: {$instagram}\n• فيسبوك: {$facebook}\n• لينكدإن: {$linkedin}";
        }

        return "Follow us here:\n\n• Instagram: {$instagram}\n• Facebook: {$facebook}\n• LinkedIn: {$linkedin}";
    }

    public static function careersAnswer(string $language = 'en'): string
    {
        $careers = self::getSetting('trevora_chatbot_careers_email');

        if ($language === 'ar') {
            return "لطلبات التوظيف، يرجى إرسال سيرتكم الذاتية إلى: {$careers}\n\nيرجى ذكر المسمى الوظيفي الذي تتقدمون له في عنوان الرسالة.";
        }

        return "For career enquiries, please send your CV to: {$careers}\n\nPlease mention the role you are applying for in the email subject.";
    }

    public static function resolvePlaceholders(string $answer, string $language = 'en'): string
    {
        return match (trim($answer)) {
            'PACKAGES_PLACEHOLDER' => self::packagesAnswer($language),
            'CONTACT_PLACEHOLDER' => self::contactAnswer($language),
            'WHATSAPP_PLACEHOLDER' => self::whatsappAnswer($language),
            'HUMAN_PLACEHOLDER' => self::humanAnswer($language),
            'HOURS_PLACEHOLDER' => self::hoursAnswer($language),
            'LOCATION_PLACEHOLDER' => self::locationAnswer($language),
            'SOCIAL_PLACEHOLDER' => self::socialAnswer($language),
            'CAREERS_PLACEHOLDER' => self::careersAnswer($language),
            default => $answer,
        };
    }

    public static function entries(): array
    {
        if (Schema::hasTable('trevora_chatbot_entries')) {
            $rows = ChatbotEntry::query()->active()->get();

            if ($rows->isNotEmpty()) {
                return $rows->map(fn (ChatbotEntry $entry) => [
                    'id' => $entry->id,
                    'name' => $entry->name,
                    'category' => $entry->category,
                    'keywords' => (string) $entry->keywords,
                    'keywords_map' => is_array($entry->keywords_map) ? $entry->keywords_map : ['en' => (string) $entry->keywords],
                    'answer_en' => (string) $entry->answer_en,
                    'answer_ar' => (string) $entry->answer_ar,
                    'answers' => is_array($entry->answers) && $entry->answers !== []
                        ? $entry->answers
                        : array_filter(['en' => (string) $entry->answer_en, 'ar' => (string) $entry->answer_ar]),
                    'priority' => (int) $entry->priority,
                ])->all();
            }
        }

        return array_map(fn (array $entry) => $entry + [
            'keywords_map' => ['en' => (string) ($entry['keywords'] ?? '')],
            'answers' => array_filter([
                'en' => (string) ($entry['answer_en'] ?? ''),
                'ar' => (string) ($entry['answer_ar'] ?? ''),
            ]),
        ], config('plugins.trevora-chatbot.knowledge.entries', []));
    }

    /** Entry answer in a locale with placeholder resolution. */
    public static function entryAnswer(array $entry, string $locale): string
    {
        $answers = is_array($entry['answers'] ?? null) ? $entry['answers'] : [];
        $raw = $answers[$locale]
            ?? $answers[ChatbotLanguages::defaultLocale()]
            ?? $answers['en']
            ?? ($entry['answer_en'] ?? '');

        return self::resolvePlaceholders((string) $raw, $locale);
    }

    /** All keywords of an entry across every language, comma separated. */
    public static function entryKeywords(array $entry): string
    {
        $parts = [(string) ($entry['keywords'] ?? '')];

        foreach ((array) ($entry['keywords_map'] ?? []) as $keywords) {
            $parts[] = (string) $keywords;
        }

        return implode(',', array_filter(array_map('trim', $parts)));
    }

    public static function seedDefaults(): void
    {
        if (setting('trevora_chatbot_seeded') === '1') {
            return;
        }

        if (! Schema::hasTable('trevora_chatbot_entries')) {
            return;
        }

        if (ChatbotEntry::query()->exists()) {
            Setting::set(['trevora_chatbot_seeded' => '1'])->save();

            return;
        }

        foreach (config('plugins.trevora-chatbot.knowledge.entries', []) as $index => $entry) {
            ChatbotEntry::query()->create([
                'name' => $entry['name'],
                'category' => $entry['category'] ?? 'general',
                'keywords' => $entry['keywords'] ?? '',
                'keywords_map' => ['en' => $entry['keywords'] ?? ''],
                'answer_en' => $entry['answer_en'],
                'answer_ar' => $entry['answer_ar'] ?? null,
                'answers' => array_filter([
                    'en' => $entry['answer_en'],
                    'ar' => $entry['answer_ar'] ?? null,
                ]),
                'priority' => $entry['priority'] ?? 0,
                'order' => $index,
                'is_active' => true,
            ]);
        }

        $defaults = config('plugins.trevora-chatbot.knowledge.settings', []);
        $values = [];

        foreach ($defaults as $key => $value) {
            if (setting($key) === null) {
                $values[$key] = is_bool($value) ? ($value ? '1' : '0') : $value;
            }
        }

        foreach (config('plugins.trevora-chatbot.knowledge.packages', []) as $index => $package) {
            $slug = ['basic', 'standard', 'premium'][$index] ?? 'package' . $index;

            if (setting('trevora_chatbot_package_' . $slug . '_name') === null) {
                $values['trevora_chatbot_package_' . $slug . '_name'] = $package['name'];
                $values['trevora_chatbot_package_' . $slug . '_price'] = $package['price'];
                $values['trevora_chatbot_package_' . $slug . '_features'] = implode("\n", $package['features']);
            }
        }

        $values['trevora_chatbot_seeded'] = '1';

        Setting::set($values)->save();
    }

    public static function seedD4Defaults(): void
    {
        if (Schema::hasTable('trevora_chatbot_qualification_steps') && setting('trevora_chatbot_qualification_seeded') !== '1') {
            if (! QualificationStep::query()->exists()) {
                foreach (config('plugins.trevora-chatbot.knowledge.qualification_steps', []) as $index => $step) {
                    QualificationStep::query()->create([
                        'questions' => $step['questions'] ?? [],
                        'options' => $step['options'] ?? [],
                        'is_active' => true,
                        'order' => $index,
                    ]);
                }
            }

            Setting::set(['trevora_chatbot_qualification_seeded' => '1'])->save();
        }

        if (Schema::hasTable('trevora_chatbot_greetings') && setting('trevora_chatbot_greetings_seeded') !== '1') {
            if (! ChatbotGreeting::query()->exists()) {
                foreach (config('plugins.trevora-chatbot.knowledge.greetings', []) as $index => $greeting) {
                    ChatbotGreeting::query()->create([
                        'name' => $greeting['name'],
                        'url_pattern' => $greeting['url_pattern'] ?? '*',
                        'delay_seconds' => $greeting['delay_seconds'] ?? 8,
                        'messages' => $greeting['messages'] ?? [],
                        'is_active' => true,
                        'order' => $index,
                    ]);
                }
            }

            Setting::set(['trevora_chatbot_greetings_seeded' => '1'])->save();
        }
    }

    protected static function assetContents(string $relativePath): string
    {
        static $cache = [];

        if (isset($cache[$relativePath])) {
            return $cache[$relativePath];
        }

        $path = base_path('platform/plugins/trevora-chatbot/public/' . $relativePath);
        $contents = is_file($path) ? (string) file_get_contents($path) : '';

        return $cache[$relativePath] = $contents;
    }

    public static function services(string $locale): array
    {
        $services = (array) config('plugins.trevora-chatbot.knowledge.services', []);
        $default = ChatbotLanguages::defaultLocale();

        return array_values((array) ($services[$locale] ?? $services[$default] ?? $services['en'] ?? []));
    }

    public static function qualificationSteps(string $locale): array
    {
        if (! (bool) self::getSetting('trevora_chatbot_qualification_enabled', true) || ! Schema::hasTable('trevora_chatbot_qualification_steps')) {
            return [];
        }

        $default = ChatbotLanguages::defaultLocale();

        return QualificationStep::query()
            ->where('is_active', true)
            ->orderBy('order')
            ->orderBy('id')
            ->get()
            ->map(fn (QualificationStep $step) => [
                'id' => $step->id,
                'question' => $step->questionFor($locale, $default),
                'options' => $step->optionsFor($locale, $default),
            ])
            ->filter(fn (array $step) => $step['question'] !== '')
            ->values()
            ->all();
    }

    public static function greetings(): array
    {
        if (! (bool) self::getSetting('trevora_chatbot_greetings_enabled', true) || ! Schema::hasTable('trevora_chatbot_greetings')) {
            return [];
        }

        $default = ChatbotLanguages::defaultLocale();

        return ChatbotGreeting::query()
            ->where('is_active', true)
            ->orderBy('order')
            ->orderBy('id')
            ->get()
            ->map(function (ChatbotGreeting $greeting) use ($default): array {
                $messages = [];

                foreach (ChatbotLanguages::configured() as $locale) {
                    $message = $greeting->messageFor($locale, $default);

                    if ($message !== '') {
                        $messages[$locale] = $message;
                    }
                }

                return [
                    'id' => $greeting->id,
                    'pattern' => $greeting->url_pattern,
                    'delay' => max(0, (int) $greeting->delay_seconds),
                    'messages' => $messages,
                ];
            })
            ->filter(fn (array $greeting) => $greeting['messages'] !== [])
            ->values()
            ->all();
    }

    public static function render(): string
    {
        if (! self::isEnabled()) {
            return '';
        }

        $texts = [];
        $services = [];
        $qualification = [];
        $quoteItems = [];
        $quoteService = app(\Botble\TrevoraChatbot\Services\QuoteService::class);

        foreach (ChatbotLanguages::configured() as $locale) {
            $texts[$locale] = ChatbotLanguages::ui($locale) + [
                'quickReplies' => self::quickReplies($locale),
            ];
            $services[$locale] = self::services($locale);
            $qualification[$locale] = self::qualificationSteps($locale);
            $quoteItems[$locale] = $quoteService->items($locale);
        }

        $quote = [
            'enabled' => $quoteService->enabled(),
            'currency' => $quoteService->currency(),
            'note' => (string) self::getSetting('trevora_chatbot_quote_note', ''),
            'items' => $quoteItems,
        ];

        $config = [
            'botName' => self::getSetting('trevora_chatbot_bot_name'),
            'languages' => ChatbotLanguages::meta(),
            'defaultLanguage' => ChatbotLanguages::defaultLocale(),
            'texts' => $texts,
            'askUrl' => route('public.trevora-chatbot.ask'),
            'streamUrl' => route('public.trevora-chatbot.ask.stream'),
            'streamingEnabled' => (bool) self::getSetting('trevora_chatbot_streaming_enabled', true),
            'leadUrl' => route('public.trevora-chatbot.lead'),
            'bookingUrl' => route('public.trevora-chatbot.booking'),
            'handoverUrl' => route('public.trevora-chatbot.handover'),
            'booking' => app(\Botble\TrevoraChatbot\Services\BookingService::class)->config(),
            'services' => $services,
            'qualification' => $qualification,
            'greetings' => self::greetings(),
            'handoverEnabled' => (bool) self::getSetting('trevora_chatbot_handover_enabled', true),
            'whatsappSummaryEnabled' => (bool) self::getSetting('trevora_chatbot_whatsapp_summary_enabled', true),
            'quoteUrl' => route('public.trevora-chatbot.quote'),
            'quote' => $quote,
            'voiceInputEnabled' => (bool) self::getSetting('trevora_chatbot_voice_input_enabled', true),
            'voiceOutputEnabled' => (bool) self::getSetting('trevora_chatbot_voice_output_enabled', false),
            'historyEnabled' => (bool) self::getSetting('trevora_chatbot_history_enabled', true),
            'whatsapp' => self::getSetting('trevora_chatbot_whatsapp'),
            'phone' => self::getSetting('trevora_chatbot_phone'),
            'email' => self::getSetting('trevora_chatbot_email'),
            'primaryColor' => self::getSetting('trevora_chatbot_primary_color', '#FFB91D'),
            'csrfToken' => csrf_token(),
        ];

        $configJson = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $css = self::assetContents('css/chatbot.css');
        $js = self::assetContents('js/chatbot.js');

        return view('plugins/trevora-chatbot::widget', compact('config', 'configJson', 'css', 'js'))->render();
    }
}
