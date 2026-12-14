<?php

namespace Botble\TrevoraChatbot\Supports;

use Botble\Base\Supports\Language;

/**
 * Chatbot languages, built on Botble's own locale list so any language
 * Botble supports can be enabled for the chatbot from the admin panel.
 */
class ChatbotLanguages
{
    /** All Botble locales: code => native name. */
    public static function all(): array
    {
        return Language::getLocales();
    }

    public static function isRtl(string $locale): bool
    {
        foreach (Language::getListLanguages() as $language) {
            if ($language[0] === $locale || $language[1] === $locale) {
                return $language[3] === 'rtl';
            }
        }

        return in_array($locale, ['ar', 'ur', 'fa', 'he', 'ps', 'sd', 'ug', 'ckb'], true);
    }

    public static function name(string $locale): string
    {
        return self::all()[$locale] ?? strtoupper($locale);
    }

    /**
     * Languages enabled for the chatbot in the admin panel.
     * Stored as a JSON list in the trevora_chatbot_languages setting.
     */
    public static function configured(): array
    {
        $raw = ChatbotHelper::getSetting('trevora_chatbot_languages', '');
        $codes = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);

        if (! is_array($codes) || $codes === []) {
            $codes = ['en', 'ar'];
        }

        $valid = array_keys(self::all());
        $codes = array_values(array_filter(
            array_map(fn ($code) => trim((string) $code), $codes),
            fn (string $code) => in_array($code, $valid, true)
        ));

        if ($codes === []) {
            $codes = ['en'];
        }

        $default = self::defaultLocale();

        if (! in_array($default, $codes, true)) {
            array_unshift($codes, $default);
        }

        return array_values(array_unique($codes));
    }

    public static function defaultLocale(): string
    {
        $default = trim((string) ChatbotHelper::getSetting('trevora_chatbot_default_language', 'en'));

        return $default !== '' && isset(self::all()[$default]) ? $default : 'en';
    }

    /** Widget metadata for every configured language. */
    public static function meta(): array
    {
        return array_map(fn (string $code) => [
            'code' => $code,
            'name' => self::name($code),
            'rtl' => self::isRtl($code),
        ], self::configured());
    }

    /**
     * Guess the visitor's language from the script they typed in.
     * Returns a locale code or null when the script is not distinctive.
     */
    public static function detectScript(string $message): ?string
    {
        if (preg_match('/\p{Hangul}/u', $message)) {
            return 'ko';
        }

        if (preg_match('/[\p{Hiragana}\p{Katakana}]/u', $message)) {
            return 'ja';
        }

        if (preg_match('/\p{Han}/u', $message)) {
            return 'zh_CN';
        }

        if (preg_match('/\p{Arabic}/u', $message)) {
            // Urdu-specific letters distinguish Urdu from Arabic.
            if (preg_match('/[ٹڈڑےھۓ]/u', $message)) {
                return 'ur';
            }

            return 'ar';
        }

        if (preg_match('/\p{Hebrew}/u', $message)) {
            return 'he';
        }

        if (preg_match('/\p{Devanagari}/u', $message)) {
            return 'hi';
        }

        if (preg_match('/\p{Bengali}/u', $message)) {
            return 'bn';
        }

        if (preg_match('/\p{Tamil}/u', $message)) {
            return 'ta';
        }

        if (preg_match('/\p{Telugu}/u', $message)) {
            return 'te';
        }

        if (preg_match('/\p{Malayalam}/u', $message)) {
            return 'ml';
        }

        if (preg_match('/\p{Cyrillic}/u', $message)) {
            return 'ru';
        }

        if (preg_match('/\p{Greek}/u', $message)) {
            return 'el';
        }

        if (preg_match('/\p{Thai}/u', $message)) {
            return 'th';
        }

        if (preg_match('/\p{Armenian}/u', $message)) {
            return 'hy';
        }

        if (preg_match('/\p{Georgian}/u', $message)) {
            return 'ka';
        }

        return null;
    }

    /**
     * Resolve the conversation language: the visitor's explicit widget
     * choice wins, then the script they typed in, then the default.
     */
    public static function resolve(string $message, ?string $requested = null): string
    {
        $configured = self::configured();

        if ($requested !== null && in_array($requested, $configured, true)) {
            return $requested;
        }

        $script = self::detectScript($message);

        if ($script !== null) {
            if (in_array($script, $configured, true)) {
                return $script;
            }

            $base = substr($script, 0, 2);

            foreach ($configured as $code) {
                if (substr($code, 0, 2) === $base) {
                    return $code;
                }
            }
        }

        return self::defaultLocale();
    }

    /**
     * The language name the AI should reply in. The AI can answer in the
     * visitor's language even when that language has no widget translation.
     */
    public static function aiLanguageName(string $message, string $resolved): string
    {
        $script = self::detectScript($message);

        if ($script !== null) {
            return self::name($script);
        }

        return self::name($resolved);
    }

    /**
     * Admin-editable per-language texts (welcome, fallback, placeholder).
     * Legacy EN/AR settings remain the source for en/ar.
     */
    public static function text(string $locale, string $key): string
    {
        $value = trim((string) ChatbotHelper::getSetting('trevora_chatbot_' . $key . '_' . $locale, ''));

        if ($value !== '') {
            return $value;
        }

        if ($locale === 'en') {
            $legacy = trim((string) ChatbotHelper::getSetting('trevora_chatbot_' . $key, ''));

            if ($legacy !== '') {
                return $legacy;
            }
        }

        if ($locale === 'ar') {
            $legacy = trim((string) ChatbotHelper::getSetting('trevora_chatbot_' . $key . '_ar', ''));

            if ($legacy !== '') {
                return $legacy;
            }
        }

        return self::builtInText($locale, $key);
    }

    protected static function builtInText(string $locale, string $key): string
    {
        $texts = [
            'en' => [
                'placeholder' => 'Type your message...',
                'fallback' => 'I do not have that information yet. Please leave your details or message us on WhatsApp and the team will help you.',
                'welcome' => 'Hi! I am the Trevora Assistant. Ask me about our services, packages, prices or timelines.',
            ],
            'ar' => [
                'placeholder' => 'اكتبوا رسالتكم هنا...',
                'fallback' => 'لا تتوفر لدي هذه المعلومة بعد. اتركوا بياناتكم أو راسلونا على واتساب وسيساعدكم الفريق.',
                'welcome' => 'مرحباً! أنا مساعد تريفورا. اسألوني عن خدماتنا وباقاتنا وأسعارنا ومدد التنفيذ.',
            ],
        ];

        return $texts[$locale][$key] ?? $texts['en'][$key] ?? '';
    }

    /**
     * Widget chrome strings for a locale. English and Arabic are built in;
     * other locales start from English and the admin welcome, fallback and
     * placeholder settings localize the most visible texts.
     */
    public static function ui(string $locale): array
    {
        $en = [
            'welcome' => self::text($locale, 'welcome'),
            'placeholder' => self::text($locale, 'placeholder'),
            'online' => 'Online · replies instantly',
            'close' => 'Close chat',
            'send' => 'Send message',
            'whatsapp' => 'WhatsApp us',
            'call' => 'Call',
            'consultation' => 'Free consultation',
            'leave_details' => 'Leave my details',
            'human' => 'Talk to a human',
            'escalation_intro' => 'I understand this is frustrating, and I am sorry for the trouble. I have flagged this for a human on our team — please leave your details below, or reach us right away on WhatsApp or by phone.',
            'handover_message' => 'I would like to talk to a human on the team.',
            'book_call' => 'Book a free discovery call',
            'booking_title' => 'Book your free discovery call',
            'booking_service' => 'Service',
            'booking_date' => 'Date',
            'booking_time' => 'Time',
            'booking_notes' => 'Anything we should know? (optional)',
            'booking_submit' => 'Confirm booking',
            'booking_sending' => 'Booking...',
            'booking_success' => 'Your discovery call is booked for',
            'booking_add_calendar' => 'Add to Google Calendar',
            'booking_error' => 'That time could not be booked. Please choose another time.',
            'booking_no_slots' => 'No times left on that day. Please pick another day.',
            'handover_title' => 'Talk to a human',
            'handover_intro' => 'Leave your details and a human on our team will reply by email.',
            'handover_submit' => 'Send to the team',
            'handover_sending' => 'Sending...',
            'handover_success' => 'Thank you. A human on our team has your message and conversation summary, and will reply during business hours.',
            'qualification_intro' => 'Before that, a few quick questions so the team can help you better.',
            'qualification_skip' => 'Skip',
            'qualification_type' => 'Or type your answer',
            'whatsapp_summary' => 'Send summary on WhatsApp',
            'summary_intro' => 'Hello Trevora Media, I was chatting with your website assistant. Here is my summary:',
            'quote' => 'Get an estimate',
            'quote_title' => 'Build your package estimate',
            'quote_total' => 'Estimated total',
            'quote_submit' => 'Send my estimate request',
            'quote_sending' => 'Sending...',
            'quote_success' => 'Thank you. Your estimate request is with the team, who will confirm final pricing after a free discovery call.',
            'quote_error' => 'The estimate could not be sent. Please try again.',
            'quote_quantity' => 'Qty',
            'voice_start' => 'Voice input',
            'voice_stop' => 'Stop listening',
            'voice_listening' => 'Listening... speak now.',
            'voice_unsupported' => 'Voice input is not supported in this browser.',
            'voice_speak' => 'Read answers aloud',
            'clear_chat' => 'Clear chat',
            'lead_title' => 'Leave your details',
            'lead_intro' => 'Our team will get back to you during business hours. A phone number or email is required.',
            'lead_name' => 'Your name',
            'lead_phone' => 'Phone / WhatsApp',
            'lead_email' => 'Email',
            'lead_message' => 'How can we help your business?',
            'lead_send' => 'Send to the team',
            'lead_sending' => 'Sending...',
            'lead_contact_required' => 'Please add a phone number or an email so the team can reach you.',
            'lead_thanks' => 'Thank you! Your details have been sent to the team and they will get back to you during business hours. For anything urgent, message us on WhatsApp.',
            'error' => 'Sorry, something went wrong. Please message us on WhatsApp.',
            'connect_error' => 'Sorry, I could not connect. Please message us on WhatsApp:',
            'send_failed' => 'Sorry, sending failed. Please message us on WhatsApp.',
        ];

        if ($locale !== 'ar') {
            return $en;
        }

        return array_merge($en, [
            'online' => 'متصل · يرد فوراً',
            'close' => 'إغلاق المحادثة',
            'send' => 'إرسال الرسالة',
            'whatsapp' => 'واتساب',
            'call' => 'اتصل بنا',
            'consultation' => 'استشارة مجانية',
            'leave_details' => 'اترك بياناتي',
            'human' => 'التحدث إلى موظف',
            'escalation_intro' => 'أفهم أن هذا محبط، وأعتذر عن الإزعاج. لقد أبلغت فريقنا البشري بهذا الأمر — اتركوا بياناتكم أدناه أو تواصلوا معنا فوراً عبر واتساب أو الهاتف.',
            'handover_message' => 'أرغب في التحدث إلى موظف من الفريق.',
            'book_call' => 'احجز مكالمة اكتشاف مجانية',
            'booking_title' => 'احجز مكالمة الاكتشاف المجانية',
            'booking_service' => 'الخدمة',
            'booking_date' => 'التاريخ',
            'booking_time' => 'الوقت',
            'booking_notes' => 'هل هناك ما يجب أن نعرفه؟ (اختياري)',
            'booking_submit' => 'تأكيد الحجز',
            'booking_sending' => 'جارٍ الحجز...',
            'booking_success' => 'تم حجز مكالمة الاكتشاف الخاصة بك في',
            'booking_add_calendar' => 'أضف إلى تقويم جوجل',
            'booking_error' => 'تعذر حجز هذا الوقت. اختر وقتاً آخر من فضلك.',
            'booking_no_slots' => 'لا توجد أوقات متبقية في هذا اليوم. اختر يوماً آخر.',
            'handover_title' => 'التحدث إلى موظف',
            'handover_intro' => 'اترك بياناتك وسيرد عليك أحد أعضاء فريقنا عبر البريد الإلكتروني.',
            'handover_submit' => 'إرسال إلى الفريق',
            'handover_sending' => 'جارٍ الإرسال...',
            'handover_success' => 'شكراً لك. استلم فريقنا رسالتك وملخص المحادثة، وسيرد خلال ساعات العمل.',
            'qualification_intro' => 'قبل ذلك، بعض الأسئلة السريعة حتى يتمكن الفريق من مساعدتك بشكل أفضل.',
            'qualification_skip' => 'تخطي',
            'qualification_type' => 'أو اكتب إجابتك',
            'whatsapp_summary' => 'إرسال الملخص عبر واتساب',
            'summary_intro' => 'مرحباً تريفورا ميديا، كنت أتحدث مع مساعد موقعكم. إليكم ملخصي:',
            'quote' => 'احصل على تقدير',
            'quote_title' => 'ابنِ تقدير باقتك',
            'quote_total' => 'المجموع التقديري',
            'quote_submit' => 'إرسال طلب التقدير',
            'quote_sending' => 'جارٍ الإرسال...',
            'quote_success' => 'شكراً لك. وصل طلب التقدير إلى الفريق، وسيؤكد الأسعار النهائية بعد مكالمة اكتشاف مجانية.',
            'quote_error' => 'تعذر إرسال التقدير. حاول مرة أخرى.',
            'quote_quantity' => 'الكمية',
            'voice_start' => 'الإدخال الصوتي',
            'voice_stop' => 'إيقاف الاستماع',
            'voice_listening' => 'أستمع... تحدث الآن.',
            'voice_unsupported' => 'الإدخال الصوتي غير مدعوم في هذا المتصفح.',
            'voice_speak' => 'قراءة الإجابات بصوت عالٍ',
            'clear_chat' => 'مسح المحادثة',
            'lead_title' => 'اتركوا بياناتكم',
            'lead_intro' => 'سيتواصل معكم فريقنا خلال ساعات العمل. نحتاج رقم هاتف أو بريد إلكتروني.',
            'lead_name' => 'الاسم',
            'lead_phone' => 'رقم الهاتف / واتساب',
            'lead_email' => 'البريد الإلكتروني',
            'lead_message' => 'كيف يمكننا مساعدتكم؟',
            'lead_send' => 'إرسال إلى الفريق',
            'lead_sending' => 'جارٍ الإرسال...',
            'lead_contact_required' => 'يرجى إضافة رقم هاتف أو بريد إلكتروني حتى يتمكن الفريق من التواصل معكم.',
            'lead_thanks' => 'شكراً لكم! تم إرسال بياناتكم إلى الفريق وسيتواصل معكم خلال ساعات العمل. لأمر عاجل، راسلونا على واتساب.',
            'error' => 'عذراً، حدث خطأ. يرجى مراسلتنا على واتساب.',
            'connect_error' => 'عذراً، تعذّر الاتصال. يرجى مراسلتنا على واتساب:',
            'send_failed' => 'عذراً، تعذّر الإرسال. يرجى مراسلتنا على واتساب.',
        ]);
    }
}
