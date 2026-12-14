<?php

/*
|--------------------------------------------------------------------------
| Trevora Chatbot — default knowledge base
|--------------------------------------------------------------------------
| Sources (merged 13 Dec 2026):
|  1. Old knowledge base gathered 2 Dec 2026 from trevoramedia.com,
|     its theme files and Instagram @trevoramedia.qa.
|  2. "Trevora_chat_bot_detailes" PDF supplied by the Trevora team
|     (fills the old gaps: hours, WhatsApp, team, social pages,
|     timelines, languages, portfolio, office, welcome message).
|  3. Packages poster supplied 13 Dec 2026 (Basic / Standard / Premium
|     monthly packages in QAR, ad spend not included).
|
| These values are SEED defaults only. On plugin activation they are
| copied into the database / settings, and from then on everything is
| edited from the admin panel (Chatbot → Knowledge Base, and
| Settings → Trevora Chatbot). The engine reads the database first and
| only falls back to this file when no admin entries exist yet.
|
| Pricing note: the team PDF says packages are customized and no price
| should be quoted without sales approval, while the public poster
| shows the three monthly prices. The chatbot therefore has an admin
| switch "Show package prices" (Settings → Trevora Chatbot). It is ON
| by default because the poster is public customer material, and every
| price answer also says ad spend is not included, customized packages
| are available and the final proposal follows a free discovery call.
| Turn the switch off and the bot stops quoting prices immediately.
*/

return [
    'settings' => [
        'trevora_chatbot_enabled' => true,
        'trevora_chatbot_bot_name' => 'Trevora Assistant',
        'trevora_chatbot_welcome' => "Hello! Welcome to Trevora Media. I'm your AI marketing assistant, here to help you discover the right digital marketing and creative solutions for your business. Whether you're looking to generate more leads, improve your brand presence, create AI-powered videos or grow your business online, our team is ready to assist. How can we help your business grow today?",
        'trevora_chatbot_welcome_ar' => 'مرحباً بكم في تريفورا ميديا! أنا مساعدكم الذكي للتسويق، هنا لمساعدتكم في اختيار الحلول التسويقية والإبداعية المناسبة لأعمالكم. سواء كنتم تبحثون عن عملاء جدد، أو تقوية حضور علامتكم، أو فيديوهات بالذكاء الاصطناعي، فريقنا جاهز لمساعدتكم. كيف يمكننا مساعدة أعمالكم على النمو اليوم؟',
        'trevora_chatbot_show_prices' => true,
        'trevora_chatbot_gemini_enabled' => true,
        'trevora_chatbot_gemini_model' => 'gemini-3.5-flash-lite',
        'trevora_chatbot_ai_enabled' => true,
        'trevora_chatbot_ai_strategy' => 'round_robin',
        'trevora_chatbot_ai_slot_1_enabled' => true,
        'trevora_chatbot_ai_slot_1_provider' => 'gemini',
        'trevora_chatbot_ai_slot_1_model' => 'gemini-3.5-flash-lite',
        'trevora_chatbot_cache_enabled' => true,
        'trevora_chatbot_cache_ttl_hours' => 24,
        'trevora_chatbot_ai_daily_cost_cap' => 0,
        'trevora_chatbot_ai_monthly_cost_cap' => 0,
        'trevora_chatbot_ai_daily_request_cap' => 0,
        'trevora_chatbot_auto_add_mode' => 'review',
        'trevora_chatbot_streaming_enabled' => true,
        'trevora_chatbot_escalation_email_enabled' => true,
        'trevora_chatbot_personality_tone' => 'professional',
        'trevora_chatbot_personality_length' => 'medium',
        'trevora_chatbot_personality_emoji' => false,
        'trevora_chatbot_personality_custom' => '',
        'trevora_chatbot_booking_enabled' => true,
        'trevora_chatbot_booking_duration' => 30,
        'trevora_chatbot_booking_timezone' => 'Asia/Qatar',
        'trevora_chatbot_booking_start_hour' => 9,
        'trevora_chatbot_booking_end_hour' => 18,
        'trevora_chatbot_booking_lead_hours' => 2,
        'trevora_chatbot_booking_days' => '[1,2,3,4,6,7]',
        'trevora_chatbot_booking_reminder_hours' => 24,
        'trevora_chatbot_google_calendar_enabled' => false,
        'trevora_chatbot_google_calendar_id' => '',
        'trevora_chatbot_google_service_account_json' => '',
        'trevora_chatbot_qualification_enabled' => true,
        'trevora_chatbot_handover_enabled' => true,
        'trevora_chatbot_whatsapp_summary_enabled' => true,
        'trevora_chatbot_greetings_enabled' => true,
        'trevora_chatbot_quote_enabled' => false,
        'trevora_chatbot_quote_currency' => 'QAR',
        'trevora_chatbot_quote_note' => 'Estimate only. Final pricing follows a free discovery call.',
        'trevora_chatbot_voice_input_enabled' => true,
        'trevora_chatbot_voice_output_enabled' => false,
        'trevora_chatbot_history_enabled' => true,
        'trevora_chatbot_lead_alert_instant' => true,
        'trevora_chatbot_lead_digest_enabled' => false,
        'trevora_chatbot_lead_digest_hour' => 9,
        'trevora_chatbot_languages' => '["en","ar"]',
        'trevora_chatbot_default_language' => 'en',
        'trevora_chatbot_phone' => '+974 5522 1471',
        'trevora_chatbot_whatsapp' => 'https://wa.me/97455221471',
        'trevora_chatbot_email' => 'info@trevoramedia.com',
        'trevora_chatbot_careers_email' => 'trevoramedia@gmail.com',
        'trevora_chatbot_address' => 'Gitco Tower, Emrair Street, Zone 18, 5th Floor, Office 506, Doha, Qatar. Parking is available. Office visits are by appointment.',
        'trevora_chatbot_hours' => 'Saturday to Thursday, 9:00 AM to 6:00 PM Qatar time (GMT+3). Friday closed or by appointment. This AI assistant is available 24/7.',
        'trevora_chatbot_facebook' => 'https://www.facebook.com/trevoramedia/',
        'trevora_chatbot_instagram' => 'https://www.instagram.com/trevoramedia.qa/',
        'trevora_chatbot_linkedin' => 'https://www.linkedin.com/company/trevoramedia/',
        'trevora_chatbot_lead_email' => 'info@trevoramedia.com',
        'trevora_chatbot_primary_color' => '#FFB91D',
        'trevora_chatbot_fallback' => "I don't have a confirmed answer for that yet, so I won't guess. I can connect you with our team on WhatsApp, or take your details here and the team will get back to you during business hours.",
        'trevora_chatbot_fallback_ar' => 'ليس لدي إجابة مؤكدة عن هذا السؤال بعد، ولن أخمّن. يمكنني تحويلكم إلى فريقنا عبر واتساب، أو أخذ بياناتكم هنا وسيتواصل معكم الفريق خلال ساعات العمل.',
    ],

    'services' => [
        'en' => [
            'Social Media Marketing',
            'SEO',
            'Paid Advertising',
            'Content Creation',
            'Video Production',
            'Branding',
            'Web Development',
            'AI Animation',
            'Influencer Marketing',
            'Email Marketing',
        ],
        'ar' => [
            'التسويق عبر وسائل التواصل الاجتماعي',
            'تحسين محركات البحث',
            'الإعلانات المدفوعة',
            'صناعة المحتوى',
            'إنتاج الفيديو',
            'الهوية البصرية',
            'تطوير المواقع',
            'الرسوم المتحركة بالذكاء الاصطناعي',
            'التسويق عبر المؤثرين',
            'التسويق عبر البريد الإلكتروني',
        ],
    ],

    'qualification_steps' => [
        [
            'questions' => [
                'en' => 'Which service are you most interested in?',
                'ar' => 'ما الخدمة التي تهمك أكثر؟',
            ],
            'options' => [
                'en' => ['Social Media Marketing', 'SEO', 'Paid Advertising', 'Video Production', 'Branding', 'Web Development', 'Not sure yet'],
                'ar' => ['التسويق عبر وسائل التواصل الاجتماعي', 'تحسين محركات البحث', 'الإعلانات المدفوعة', 'إنتاج الفيديو', 'الهوية البصرية', 'تطوير المواقع', 'لست متأكداً بعد'],
            ],
        ],
        [
            'questions' => [
                'en' => 'What monthly budget range are you considering? (Ad spend is separate.)',
                'ar' => 'ما نطاق الميزانية الشهرية الذي تفكر فيه؟ (ميزانية الإعلانات منفصلة.)',
            ],
            'options' => [
                'en' => ['Under 1,500 QAR', '1,500–2,500 QAR', '2,500–5,000 QAR', 'Over 5,000 QAR', 'Need guidance'],
                'ar' => ['أقل من 1,500 ر.ق', '1,500–2,500 ر.ق', '2,500–5,000 ر.ق', 'أكثر من 5,000 ر.ق', 'أحتاج إلى إرشاد'],
            ],
        ],
        [
            'questions' => [
                'en' => 'When would you like to start?',
                'ar' => 'متى تود البدء؟',
            ],
            'options' => [
                'en' => ['Immediately', 'Within a month', 'In 2–3 months', 'Just exploring'],
                'ar' => ['فوراً', 'خلال شهر', 'خلال 2–3 أشهر', 'أستكشف فقط'],
            ],
        ],
        [
            'questions' => [
                'en' => 'What is your main goal?',
                'ar' => 'ما هدفك الرئيسي؟',
            ],
            'options' => [
                'en' => ['More sales', 'More leads', 'Brand awareness', 'Better online presence'],
                'ar' => ['مبيعات أكثر', 'عملاء محتملون أكثر', 'وعي بالعلامة', 'حضور رقمي أفضل'],
            ],
        ],
    ],

    'greetings' => [
        [
            'name' => 'Homepage greeting',
            'url_pattern' => '/',
            'delay_seconds' => 10,
            'messages' => [
                'en' => 'Hello, welcome to Trevora Media. Looking to grow your brand in Qatar? Ask me about our services or packages.',
                'ar' => 'مرحباً بك في تريفورا ميديا. هل تريد تنمية علامتك التجارية في قطر؟ اسألني عن خدماتنا أو باقاتنا.',
            ],
        ],
        [
            'name' => 'Pricing greeting',
            'url_pattern' => '*#contact*',
            'delay_seconds' => 8,
            'messages' => [
                'en' => 'Considering a package? I can explain what fits your goals, or book you a free discovery call.',
                'ar' => 'هل تفكر في إحدى الباقات؟ يمكنني شرح ما يناسب أهدافك أو حجز مكالمة اكتشاف مجانية لك.',
            ],
        ],
    ],

    'packages' => [
        [
            'name' => 'Basic',
            'price' => '1,499',
            'currency' => 'QAR',
            'period' => 'month',
            'features' => [
                '6 social media posters',
                '2 reels',
                '4 platform management',
                'Meta Ads management',
                'Content planning',
                'Monthly report',
            ],
        ],
        [
            'name' => 'Standard',
            'price' => '2,499',
            'currency' => 'QAR',
            'period' => 'month',
            'features' => [
                '8 social media posters',
                '4 reels',
                '4 platform management',
                'Meta Ads management',
                'Google Ads management',
                'SEO + monthly report',
            ],
        ],
        [
            'name' => 'Premium',
            'price' => '4,999',
            'currency' => 'QAR',
            'period' => 'month',
            'features' => [
                '12 social media posters',
                '8 reels',
                '3 AI animation videos',
                '4 platform management',
                'Meta + Google Ads',
                'SEO + strategy report',
            ],
        ],
    ],

    'quick_replies' => [
        ['label' => 'Our services', 'message' => 'What services do you offer?'],
        ['label' => 'Packages & prices', 'message' => 'What are your packages and prices?'],
        ['label' => 'Free consultation', 'message' => 'I want a free consultation'],
        ['label' => 'Talk on WhatsApp', 'message' => 'I want to talk to your team on WhatsApp'],
        ['label' => 'Our work', 'message' => 'Show me your portfolio'],
        ['label' => 'Contact details', 'message' => 'How can I contact you?'],
    ],

    'quick_replies_ar' => [
        ['label' => 'خدماتنا', 'message' => 'ما هي خدماتكم؟'],
        ['label' => 'الباقات والأسعار', 'message' => 'ما هي باقاتكم وأسعاركم؟'],
        ['label' => 'استشارة مجانية', 'message' => 'أريد استشارة مجانية'],
        ['label' => 'واتساب', 'message' => 'أريد التحدث مع فريقكم عبر واتساب'],
        ['label' => 'أعمالنا', 'message' => 'اعرضوا لي أعمالكم السابقة'],
        ['label' => 'بيانات التواصل', 'message' => 'كيف يمكنني التواصل معكم؟'],
    ],

    'entries' => [
        [
            'name' => 'Greeting',
            'category' => 'general',
            'keywords' => 'hello, hi, hey, salam, assalam, good morning, good afternoon, good evening, مرحبا, السلام عليكم, اهلا, هلا',
            'answer_en' => "Hello! Welcome to Trevora Media, an AI-driven digital marketing agency in Qatar.\nI can help you with our services, packages, portfolio and booking a free consultation. What would you like to know?",
            'answer_ar' => "مرحباً بكم في تريفورا ميديا، وكالة تسويق رقمي في قطر تعتمد على الذكاء الاصطناعي.\nيمكنني مساعدتكم في خدماتنا وباقاتنا وأعمالنا وحجز استشارة مجانية. بماذا أستطيع مساعدتكم؟",
            'priority' => 50,
        ],
        [
            'name' => 'About Trevora Media',
            'category' => 'general',
            'keywords' => 'about, who are you, company, agency, trevora media, tell me about, عن الشركة, من انتم, نبذة',
            'answer_en' => "Trevora Media is a Qatar-based digital marketing and creative agency combining strategy, creativity, technology and performance marketing to help businesses grow.\n\nWe specialise in AI-powered content creation, commercial video production, social media management, paid advertising, branding, website development and SEO.\n\nOur approach: understand each client's business, build a customised marketing strategy, create high-quality content, and deliver measurable results through continuous optimisation. All content and campaigns are delivered in English and Arabic.",
            'answer_ar' => "تريفورا ميديا وكالة تسويق رقمي وإبداعي في قطر تجمع بين الاستراتيجية والإبداع والتقنية والتسويق بالأداء لمساعدة الشركات على النمو.\n\nنتخصص في صناعة المحتوى بالذكاء الاصطناعي، وإنتاج الفيديو التجاري، وإدارة وسائل التواصل الاجتماعي، والإعلانات المدفوعة، والهوية البصرية، وتطوير المواقع، وتحسين محركات البحث.\n\nنقدم المحتوى والحملات بالعربية والإنجليزية.",
            'priority' => 40,
        ],
        [
            'name' => 'Services overview',
            'category' => 'services',
            'keywords' => 'services, what services, what do you offer, list of services, all services, خدمات, خدماتكم, ماذا تقدمون, ما هي خدماتكم',
            'answer_en' => "We offer a complete digital growth service under one roof:\n\n• Social Media Marketing & Management\n• Search Engine Optimisation (SEO)\n• Paid Advertising (Meta, Google and TikTok Ads)\n• Website Design & Development\n• Content Creation & Video Production\n• Branding & Graphic Design\n• Influencer Marketing\n• AI Video Production\n• Custom Software Development\n• Mobile Application Development\n\nAlso shown on our Instagram: VFX / CGI and 3D billboard ads, product photography and podcast production.\n\nTell me which service you are interested in and I will explain it in detail.",
            'answer_ar' => "نقدم خدمة نمو رقمي متكاملة تحت سقف واحد:\n\n• التسويق وإدارة وسائل التواصل الاجتماعي\n• تحسين محركات البحث SEO\n• الإعلانات المدفوعة (ميتا وجوجل وتيك توك)\n• تصميم وتطوير المواقع\n• صناعة المحتوى وإنتاج الفيديو\n• الهوية البصرية والتصميم\n• التسويق عبر المؤثرين\n• إنتاج الفيديو بالذكاء الاصطناعي\n• تطوير البرمجيات المخصصة\n• تطوير تطبيقات الجوال\n\nأخبروني بالخدمة التي تهمكم وسأشرحها بالتفصيل.",
            'priority' => 45,
        ],
        [
            'name' => 'Social media marketing',
            'category' => 'services',
            'keywords' => 'social media, instagram marketing, facebook marketing, tiktok marketing, snapchat, linkedin marketing, page management, account management, posts, posters, reels management, سوشيال ميديا, التواصل الاجتماعي, ادارة حسابات',
            'answer_en' => "Our social media management covers Instagram, Snapchat, Facebook, TikTok and LinkedIn.\n\nWe handle strategy, content creation, scheduling, community management and monthly performance reporting, so your brand shows up consistently and converts followers into customers.\n\nOur monthly packages include posters and reels: Basic has 6 posters and 2 reels, Standard has 8 posters and 4 reels, and Premium has 12 posters and 8 reels, each with 4 platform management. Ask me about packages for the full details.",
            'answer_ar' => "تشمل إدارة وسائل التواصل الاجتماعي لدينا إنستغرام وسناب شات وفيسبوك وتيك توك ولينكدإن.\n\nنتولى الاستراتيجية وصناعة المحتوى والجدولة وإدارة المجتمع وتقارير الأداء الشهرية.\n\nتتضمن باقاتنا الشهرية منشورات وريلز وإدارة 4 منصات. اسألوني عن الباقات للتفاصيل الكاملة.",
            'priority' => 35,
        ],
        [
            'name' => 'SEO service',
            'category' => 'services',
            'keywords' => 'seo, search engine, google ranking, rank on google, organic traffic, keywords, local seo, google business profile, تحسين محركات البحث, سيو, جوجل',
            'answer_en' => "Our SEO services in Qatar cover technical audits, keyword research, on-page optimisation, local SEO, Google Business Profile optimisation and relevant link building.\n\nWe optimise your website and its English and Arabic content to improve search visibility and bring relevant visitors who turn into enquiries.\n\nOn timelines: meaningful ranking improvements usually come within 3 to 6 months, with traffic and leads compounding after that. SEO is included in our Standard and Premium packages.",
            'answer_ar' => "تشمل خدمات تحسين محركات البحث لدينا التدقيق التقني والبحث عن الكلمات المفتاحية والتحسين الداخلي والسيو المحلي وتحسين ملف جوجل التجاري وبناء الروابط.\n\nنحسّن موقعكم ومحتواه بالعربية والإنجليزية. عادة تظهر تحسينات ملموسة في الترتيب خلال 3 إلى 6 أشهر. السيو مشمول في باقتي ستاندرد وبريميوم.",
            'priority' => 35,
        ],
        [
            'name' => 'Paid advertising',
            'category' => 'services',
            'keywords' => 'paid ads, advertising, meta ads, google ads, tiktok ads, facebook ads, instagram ads, ppc, ad campaign, ads management, اعلانات, اعلانات مدفوعة, ميتا, جوجل ادز',
            'answer_en' => "We manage paid advertising on Google, Facebook, Instagram and TikTok across Qatar and the GCC.\n\nThat includes audience targeting, ad creatives, A/B testing, conversion tracking and ongoing optimisation, with clear reporting and careful budget management.\n\nPaid ads typically start generating leads within the first 2 to 4 weeks. Our homepage reports an average 3.8x return on ad spend, and our paid ads guide reports 5x ROAS for Doha businesses using our Google and Meta strategies.\n\nMeta Ads management is in all three packages; Google Ads management is in Standard and Premium. Ad spend itself is not included in the package price.",
            'answer_ar' => "ندير الإعلانات المدفوعة على جوجل وفيسبوك وإنستغرام وتيك توك في قطر ودول الخليج، مع استهداف الجمهور وتصميم الإعلانات واختبارها وتتبع التحويلات والتحسين المستمر.\n\nعادة تبدأ الإعلانات في جلب العملاء خلال أول أسبوعين إلى أربعة أسابيع. إدارة إعلانات ميتا مشمولة في جميع الباقات، وإعلانات جوجل في ستاندرد وبريميوم. ميزانية الإعلان نفسها غير مشمولة في سعر الباقة.",
            'priority' => 35,
        ],
        [
            'name' => 'Website development',
            'category' => 'services',
            'keywords' => 'website, web design, web development, landing page, e-commerce website, ecommerce, online store, موقع, تصميم موقع, متجر الكتروني',
            'answer_en' => "We build fast, SEO-optimised websites and landing pages designed to convert: brand websites, e-commerce stores and lead generation landing pages.\n\nEvery site is mobile-first, bilingual-ready (English and Arabic) and engineered for search performance from day one. We build on WordPress and Laravel depending on the business's needs.\n\nIndicative timelines: a landing page takes 5 to 10 working days, a business website 2 to 4 weeks, and an e-commerce website 3 to 6 weeks. Final dates are confirmed with the team after a free discovery call.",
            'answer_ar' => "نبني مواقع وصفحات هبوط سريعة ومحسّنة لمحركات البحث ومصممة لتحويل الزوار إلى عملاء، بما في ذلك مواقع الشركات والمتاجر الإلكترونية.\n\nجميع مواقعنا متوافقة مع الجوال وجاهزة بالعربية والإنجليزية، ونبني على ووردبريس ولارافيل حسب احتياج العمل.\n\nالمدد التقريبية: صفحة الهبوط 5 إلى 10 أيام عمل، موقع الشركة أسبوعان إلى 4 أسابيع، المتجر الإلكتروني 3 إلى 6 أسابيع.",
            'priority' => 35,
        ],
        [
            'name' => 'Content and video production',
            'category' => 'services',
            'keywords' => 'content creation, video production, videography, photography, photo shoot, reels production, ad creatives, copywriting, صناعة محتوى, انتاج فيديو, تصوير',
            'answer_en' => "We produce scroll-stopping content for Qatar's digital audience: ad creatives, professional photography, brand video production, social media content, scriptwriting and editing.\n\nAll content is produced in English and Arabic and optimised for the platform it runs on, from Instagram Reels to paid campaigns.\n\nIndicative timelines: a social media poster takes 1 to 2 working days, video editing 2 to 5 working days, and product photography 2 to 5 working days. Video shoots are scheduled with the team.",
            'answer_ar' => "ننتج محتوى يلفت الانتباه لجمهور قطر الرقمي: تصاميم إعلانية وتصوير احترافي وإنتاج فيديو للعلامات ومحتوى سوشيال ميديا وكتابة ومونتاج، بالعربية والإنجليزية.\n\nالمدد التقريبية: المنشور يوم إلى يومي عمل، المونتاج 2 إلى 5 أيام عمل، تصوير المنتجات 2 إلى 5 أيام عمل.",
            'priority' => 35,
        ],
        [
            'name' => 'AI video production',
            'category' => 'services',
            'keywords' => 'ai video, ai animation, ai commercial, ai tv commercial, artificial intelligence video, motion graphics, فيديو ذكاء اصطناعي, انيميشن',
            'answer_en' => "Our AI video production creates brand films, social media ads, service reels, AI TV commercials, product videos and motion graphics built around your brand and message.\n\nFrom concept and scripting to AI visuals, voiceovers and editing, every AI video goes through a human edit: brand check, cultural check and quality check.\n\nIndicative timelines: an AI animation video takes 2 to 5 working days and an AI TV commercial 5 to 10 working days. The Premium package includes 3 AI animation videos every month.",
            'answer_ar' => "ينتج فريقنا فيديوهات بالذكاء الاصطناعي: أفلام علامات وإعلانات سوشيال ميديا وإعلانات تلفزيونية وفيديوهات منتجات، مع مراجعة بشرية للعلامة والثقافة والجودة.\n\nالمدد التقريبية: فيديو الأنيميشن 2 إلى 5 أيام عمل، الإعلان التلفزيوني 5 إلى 10 أيام عمل. باقة بريميوم تشمل 3 فيديوهات أنيميشن شهرياً.",
            'priority' => 35,
        ],
        [
            'name' => 'Branding and design',
            'category' => 'services',
            'keywords' => 'branding, logo, brand identity, graphic design, brand guidelines, corporate profile, هوية بصرية, شعار, تصميم',
            'answer_en' => "We create distinctive brand identities for the Qatar market: logos, visual identity systems, brand guidelines, corporate profiles and graphic design.\n\nEvery brand is designed for both Arabic and English-speaking audiences, culturally considered and built to perform across digital and physical touchpoints.\n\nIndicative timeline: branding and logo design takes 5 to 10 working days, and a corporate profile 5 to 10 working days.",
            'answer_ar' => "نصمم هويات بصرية مميزة لسوق قطر: شعارات وأنظمة هوية وأدلة علامة وملفات تعريفية وتصاميم، مصممة للجمهور العربي والإنجليزي معاً.\n\nالمدة التقريبية: الهوية والشعار 5 إلى 10 أيام عمل، الملف التعريفي 5 إلى 10 أيام عمل.",
            'priority' => 35,
        ],
        [
            'name' => 'Influencer marketing',
            'category' => 'services',
            'keywords' => 'influencer, influencers, creator campaign, content creators, مؤثرين, تسويق مؤثرين',
            'answer_en' => "We connect your brand with Qatar's most relevant content creators and influencers on Instagram and other platforms.\n\nWe manage the full campaign: creator sourcing and vetting, brief development, content review, publication and full performance reporting, so your brand reaches the right audience through trusted, authentic voices.",
            'answer_ar' => "نربط علامتكم بأهم صناع المحتوى والمؤثرين في قطر، وندير الحملة كاملة: اختيار المؤثرين والتحقق منهم وإعداد الموجز ومراجعة المحتوى والنشر وتقارير الأداء.",
            'priority' => 30,
        ],
        [
            'name' => 'Custom software development',
            'category' => 'services',
            'keywords' => 'custom software, software development, erp, crm, saas, web platform, booking system, api, automation, برمجيات, نظام, برمجة',
            'answer_en' => "We build tailor-made, scalable software for businesses in Qatar and the GCC: web platforms, enterprise ERP and CRM systems, booking systems, SaaS products, API integrations and custom automation tools.\n\nOur stack is Laravel for backends and APIs, with Flutter for mobile. We start with discovery, build the smallest useful version first, then improve in short cycles. You own your data and hosting, and you receive training and documentation.",
            'answer_ar' => "نبني برمجيات مخصصة قابلة للتوسع: منصات ويب وأنظمة ERP وCRM وأنظمة حجز ومنتجات SaaS وربط واجهات برمجية وأدوات أتمتة، باستخدام لارافيل وفلاتر.\n\nنبدأ بالاكتشاف ثم نبني أصغر نسخة مفيدة ونطوّر على دورات قصيرة، مع تدريب وتوثيق كامل.",
            'priority' => 30,
        ],
        [
            'name' => 'Mobile app development',
            'category' => 'services',
            'keywords' => 'mobile app, app development, ios app, android app, flutter app, تطبيق جوال, تطبيق',
            'answer_en' => "We build end-to-end mobile apps for iOS and Android: UI/UX design, smooth onboarding, robust backend architecture and App Store deployment.\n\nWe usually recommend Flutter, one codebase for both apps, and build native when a project needs native-only features. Apps are designed bilingual (Arabic RTL and English), fast, and ready for local payments.",
            'answer_ar' => "نبني تطبيقات جوال متكاملة لنظامي iOS وأندرويد: تصميم واجهات وتجربة استخدام وبنية خلفية قوية ونشر على المتاجر.\n\nنوصي عادة بفلاتر، كود واحد للتطبيقين، ونبني تطبيقات أصلية عند الحاجة. التطبيقات ثنائية اللغة وجاهزة لوسائل الدفع المحلية.",
            'priority' => 30,
        ],
        [
            'name' => 'Packages and pricing',
            'category' => 'pricing',
            'keywords' => 'price, prices, pricing, package, packages, cost, how much, monthly package, quotation, quote, سعر, اسعار, باقة, باقات, كم السعر, التكلفة',
            'answer_en' => 'PACKAGES_PLACEHOLDER',
            'answer_ar' => 'PACKAGES_PLACEHOLDER',
            'priority' => 60,
        ],
        [
            'name' => 'Free consultation and audit',
            'category' => 'sales',
            'keywords' => 'free consultation, free audit, discovery call, strategy call, book a call, meeting, consultation, get started, start, استشارة مجانية, تدقيق مجاني, احجز, ابدأ',
            'answer_en' => "We offer a free discovery consultation and a free marketing audit.\n\nTell us about your website, current monthly ad spend and target revenue goals, and we will show you how to grow in your market. After the call we prepare a customised proposal built around your goals and budget.\n\nYou can book through the strategy call form on our homepage, call us on +974 5522 1471, or message us on WhatsApp. I can also take your name, phone and message right here in this chat and pass it to the team.",
            'answer_ar' => "نقدم استشارة اكتشاف مجانية وتدقيقاً تسويقياً مجانياً.\n\nأخبرونا عن موقعكم وميزانية إعلاناتكم الحالية وأهدافكم، وسنوضح لكم كيف تنمون في سوقكم، ثم نعدّ مقترحاً مخصصاً لأهدافكم وميزانيتكم.\n\nيمكنكم الحجز عبر نموذج الموقع، أو الاتصال على ‎+974 5522 1471‎، أو مراسلتنا على واتساب. ويمكنني أيضاً أخذ اسمكم ورقمكم ورسالتكم هنا وتمريرها للفريق.",
            'priority' => 55,
        ],
        [
            'name' => 'Onboarding process',
            'category' => 'process',
            'keywords' => 'process, how do you work, how it works, onboarding, steps, workflow, procedure, كيف تعملون, خطوات, الية العمل',
            'answer_en' => "Our client onboarding process has 9 steps:\n\n1. Initial enquiry: we understand your business and requirements\n2. Free discovery consultation: objectives, challenges and budget\n3. Business and competitor analysis\n4. Customised proposal: strategy, scope and pricing\n5. Agreement and onboarding: approvals and assets\n6. Strategy and content planning\n7. Production and campaign launch\n8. Monitoring and optimisation\n9. Performance reporting and next phase planning\n\nOn campaigns we follow: market and audience research, high-converting ad campaigns, conversion and funnel optimisation, and full-funnel ROI tracking.",
            'answer_ar' => "خطوات العمل معنا تسع: الاستفسار الأولي، استشارة اكتشاف مجانية، تحليل العمل والمنافسين، مقترح مخصص، الاتفاق والإعداد، التخطيط للاستراتيجية والمحتوى، الإنتاج وإطلاق الحملة، المراقبة والتحسين، ثم تقارير الأداء وتخطيط المرحلة التالية.",
            'priority' => 30,
        ],
        [
            'name' => 'Delivery timelines',
            'category' => 'process',
            'keywords' => 'timeline, timelines, how long, delivery time, duration, deadline, كم تستغرق, المدة, وقت التسليم',
            'answer_en' => "Indicative timelines (confirmed with the team for each project):\n\n• Initial marketing strategy: 3 to 5 working days\n• Monthly content calendar: 3 to 5 working days\n• Social media poster: 1 to 2 working days\n• AI animation video: 2 to 5 working days\n• AI TV commercial: 5 to 10 working days\n• Video editing: 2 to 5 working days\n• Product photography: 2 to 5 working days\n• Meta Ads setup: 1 to 3 working days\n• Google Ads setup: 2 to 4 working days\n• TikTok Ads setup: 1 to 3 working days\n• Branding and logo design: 5 to 10 working days\n• Landing page: 5 to 10 working days\n• Business website: 2 to 4 weeks\n• E-commerce website: 3 to 6 weeks\n\nFor results: paid ads typically generate leads in 2 to 4 weeks, and meaningful SEO improvement takes 3 to 6 months or longer. These are estimates, not guaranteed outcomes.",
            'answer_ar' => "المدد التقريبية (تؤكد مع الفريق لكل مشروع): الاستراتيجية الأولى 3 إلى 5 أيام عمل، المنشور يوم إلى يومي عمل، فيديو الأنيميشن 2 إلى 5 أيام، إعداد إعلانات ميتا 1 إلى 3 أيام، إعلانات جوجل 2 إلى 4 أيام، الهوية والشعار 5 إلى 10 أيام، صفحة الهبوط 5 إلى 10 أيام، موقع الشركة أسبوعان إلى 4 أسابيع، المتجر الإلكتروني 3 إلى 6 أسابيع.\n\nالنتائج: الإعلانات المدفوعة تجلب عملاء عادة خلال أسبوعين إلى أربعة أسابيع، وتحسين السيو الملموس يحتاج 3 إلى 6 أشهر أو أكثر.",
            'priority' => 30,
        ],
        [
            'name' => 'Results and reporting',
            'category' => 'process',
            'keywords' => 'results, roas, return on ad spend, reporting, report, analytics, performance, نتائج, تقارير, عائد',
            'answer_en' => "We track every spend and report transparently.\n\nOur homepage reports an average 3.8x return on ad spend and 100+ leading enterprises trusting us. Our paid ads guide reports 5x ROAS for Doha businesses using our Google and Meta strategies.\n\nEvery package includes reporting: Basic and Standard include a monthly report, and Premium includes an SEO and strategy report. We judge campaigns on enquiries, bookings and sales, not reach alone.",
            'answer_ar' => "نتتبع كل إنفاق ونقدم تقارير شفافة. يذكر موقعنا متوسط عائد على الإنفاق الإعلاني 3.8 ضعف وثقة أكثر من 100 شركة رائدة، ويذكر دليل الإعلانات لدينا عائداً 5 أضعاف لشركات الدوحة.\n\nكل باقة تشمل تقارير: تقرير شهري في الأساسي وستاندرد، وتقرير سيو واستراتيجية في بريميوم.",
            'priority' => 30,
        ],
        [
            'name' => 'Industries we serve',
            'category' => 'general',
            'keywords' => 'industries, industry, sectors, who do you work with, clients type, قطاعات, صناعات, مجالات',
            'answer_en' => "We mainly work with: automotive, real estate, grooming and beauty, facilities and construction, B2B and corporate services, luxury transport, retail, home services and hospitality.\n\nOur documented projects also cover business centres and office spaces, food and beverage, education and professional services. Tell me your industry and I will point you to the most relevant work.",
            'answer_ar' => "نعمل أساساً مع: السيارات، العقارات، التجميل والعناية، المرافق والإنشاءات، خدمات الشركات، النقل الفاخر، التجزئة، الخدمات المنزلية والضيافة، إضافة إلى مراكز الأعمال والأغذية والمشروبات والتعليم والخدمات المهنية.",
            'priority' => 25,
        ],
        [
            'name' => 'Portfolio and clients',
            'category' => 'general',
            'keywords' => 'portfolio, work, projects, clients, case studies, examples, previous work, اعمال, مشاريع, عملاء, سابقة اعمال',
            'answer_en' => "Here is a selection of our work:\n\nWebsites: Al Rehaab Services (corporate services), Face Off Barber (men's salon, Al Sadd), Banshee Auto Repair (auto repair, Al Thumama), Legacy Group (business setup and PRO services).\n\nBranding: Banshee Auto Repair, Excelsa Speciality Coffee, Durrat Al Binaa (construction) and Consultia (business services).\n\nOther documented clients include Cruise Garage, Redline Motorworks, Sema Auto Care, Season Beauty Center, Doha Oryx Business Centre, Classic Café, Le Arabian Construction & Contracting, and Meem Business Services.\n\nYou can see the full portfolio in the Work section of our homepage: trevoramedia.com/#work",
            'answer_ar' => "إليكم مختارات من أعمالنا:\n\nمواقع: خدمات الرحاب، فيس أوف باربر، بانشي لتصليح السيارات، مجموعة ليغاسي.\n\nهويات بصرية: بانشي، إكسيلسا للقهوة، درة البناء، كونسلتيا.\n\nومن عملائنا أيضاً: كروز غاراج، ريدلاين، سيما أوتو كير، سيزون بيوتي، مركز الدوحة أوريكس للأعمال، كلاسيك كافيه، العربية للإنشاءات، وخدمات ميم للأعمال.\n\nشاهدوا الأعمال كاملة في قسم الأعمال بموقعنا: trevoramedia.com/#work",
            'priority' => 30,
        ],
        [
            'name' => 'Contact details',
            'category' => 'contact',
            'keywords' => 'contact, phone, phone number, email, call, call you, reach you, تواصل, هاتف, رقم, بريد, اتصال',
            'answer_en' => 'CONTACT_PLACEHOLDER',
            'answer_ar' => 'CONTACT_PLACEHOLDER',
            'priority' => 55,
        ],
        [
            'name' => 'WhatsApp',
            'category' => 'contact',
            'keywords' => 'whatsapp, wa.me, chat on whatsapp, واتساب',
            'answer_en' => 'WHATSAPP_PLACEHOLDER',
            'answer_ar' => 'WHATSAPP_PLACEHOLDER',
            'priority' => 60,
        ],
        [
            'name' => 'Talk to a human',
            'category' => 'contact',
            'keywords' => 'human, agent, person, representative, talk to someone, sales team, real person, موظف, انسان, فريق المبيعات, تحدث مع شخص',
            'answer_en' => 'HUMAN_PLACEHOLDER',
            'answer_ar' => 'HUMAN_PLACEHOLDER',
            'priority' => 65,
        ],
        [
            'name' => 'Working hours',
            'category' => 'contact',
            'keywords' => 'hours, working hours, open, opening hours, timings, when are you open, ساعات العمل, اوقات, مواعيد',
            'answer_en' => 'HOURS_PLACEHOLDER',
            'answer_ar' => 'HOURS_PLACEHOLDER',
            'priority' => 40,
        ],
        [
            'name' => 'Office location',
            'category' => 'contact',
            'keywords' => 'location, address, office, where are you, visit, directions, map, عنوان, موقع, مكتب, اين انتم',
            'answer_en' => 'LOCATION_PLACEHOLDER',
            'answer_ar' => 'LOCATION_PLACEHOLDER',
            'priority' => 40,
        ],
        [
            'name' => 'Social media pages',
            'category' => 'contact',
            'keywords' => 'instagram, facebook page, linkedin, social media pages, follow, انستغرام, فيسبوك, لينكدإن',
            'answer_en' => 'SOCIAL_PLACEHOLDER',
            'answer_ar' => 'SOCIAL_PLACEHOLDER',
            'priority' => 40,
        ],
        [
            'name' => 'Languages of support',
            'category' => 'general',
            'keywords' => 'language, languages, arabic, english, malayalam, hindi, urdu, لغة, عربي, انجليزي',
            'answer_en' => "Our marketing content and campaigns are delivered in English and Arabic, and this assistant supports both languages.\n\nHuman support is available in English and Arabic. Support in Malayalam and Hindi depends on team availability, so please ask our team on WhatsApp and they will confirm. Just write to me in English or Arabic and I will reply in the same language.",
            'answer_ar' => "نقدم المحتوى والحملات بالعربية والإنجليزية، وهذا المساعد يدعم اللغتين.\n\nالدعم البشري متوفر بالعربية والإنجليزية، والدعم بالمالايالامية والهندية يعتمد على توفر الفريق، فيرجى سؤال فريقنا على واتساب للتأكيد.",
            'priority' => 30,
        ],
        [
            'name' => 'Team and departments',
            'category' => 'general',
            'keywords' => 'team, staff, departments, who works, employees, designers, فريق, موظفين, اقسام',
            'answer_en' => "Our team works across these departments:\n\n• Management: business operations and strategy\n• Digital Marketing and Performance Marketing: Meta, Google and TikTok advertising\n• Creative: creative director, graphic designers, AI visual artists\n• Production: videographers and video editors\n• Social Media Managers: content planning, publishing and engagement\n• SEO Specialists and Web Developers\n• Sales Executives and Account Managers: consultations, proposals and client coordination\n\nFor a consultation, our sales team will be your first point of contact.",
            'answer_ar' => "يعمل فريقنا عبر أقسام: الإدارة، التسويق الرقمي وتسويق الأداء، الإبداع والتصميم وفناني الذكاء الاصطناعي، الإنتاج والتصوير والمونتاج، إدارة السوشيال ميديا، السيو وتطوير الويب، والمبيعات وإدارة الحسابات.\n\nللحصول على استشارة، سيكون فريق المبيعات نقطة تواصلكم الأولى.",
            'priority' => 25,
        ],
        [
            'name' => 'Why choose Trevora',
            'category' => 'general',
            'keywords' => 'why choose, why trevora, why you, benefits, advantages, different, لماذا تريفورا, لماذا انتم',
            'answer_en' => "Why businesses choose Trevora Media:\n\n• AI-powered creative production\n• Customised, business-oriented marketing strategies\n• Multi-platform advertising expertise (Meta, Google, TikTok)\n• Professional content production in English and Arabic\n• Data-driven campaign optimisation, every spend tracked\n• Deep understanding of the Qatar market\n• Transparent performance reporting\n• Integrated creative and digital marketing under one roof\n• Focus on business growth and measurable outcomes: enquiries, bookings and sales",
            'answer_ar' => "لماذا تختار الشركات تريفورا ميديا: إنتاج إبداعي بالذكاء الاصطناعي، استراتيجيات مخصصة لأعمالكم، خبرة إعلانية متعددة المنصات، محتوى احترافي بالعربية والإنجليزية، تحسين يعتمد على البيانات، فهم عميق لسوق قطر، تقارير شفافة، وتركيز على النمو والنتائج القابلة للقياس.",
            'priority' => 30,
        ],
        [
            'name' => 'Traffic and enquiries FAQ',
            'category' => 'faq',
            'keywords' => 'more traffic, more enquiries, more leads, get customers, grow business, increase sales, عملاء اكثر, مبيعات, نمو',
            'answer_en' => "SEO grows your organic traffic over time, while paid ads on Google and Meta generate immediate leads. Used together they cover both existing demand and new demand, and every campaign is tracked so you can see what is working.\n\nFor a plan built around your business, book a free discovery call and we will prepare a customised proposal around your goals and budget.",
            'answer_ar' => "السيو ينمّي زيارات موقعكم العضوية مع الوقت، بينما الإعلانات المدفوعة على جوجل وميتا تجلب عملاء فوريين. معاً يغطيان الطلب الحالي والجديد، وكل حملة متتبعة لتعرفوا ما الذي يعمل.\n\nللحصول على خطة مصممة لأعمالكم، احجزوا مكالمة اكتشاف مجانية.",
            'priority' => 30,
        ],
        [
            'name' => 'Careers',
            'category' => 'general',
            'keywords' => 'career, careers, job, jobs, hiring, vacancy, work with you, وظائف, توظيف, عمل',
            'answer_en' => 'CAREERS_PLACEHOLDER',
            'answer_ar' => 'CAREERS_PLACEHOLDER',
            'priority' => 30,
        ],
        [
            'name' => 'Testimonials',
            'category' => 'general',
            'keywords' => 'testimonials, reviews, feedback, what clients say, اراء, تقييمات, شهادات',
            'answer_en' => "Here is what clients say about working with us:\n\n\"Trevora Media revamped our paid ad funnels and organic search. Our cost per acquisition dropped by 45% while total pipeline revenue tripled in 90 days.\" — Sophia Rahman, Head of Growth, BrightEdge\n\n\"Their Meta and Google Ads management is unmatched. The creative testing matrix they implemented scaled our store from 5-figures to 7-figures profitably.\" — Marcus Vance, Founder, Elevate D2C\n\n\"Trevora Media's technical and content SEO strategy pushed all our primary commercial keywords to top 3 positions. Organic search is now our #1 revenue channel.\" — David Sterling, Managing Director, Peak B2B",
            'answer_ar' => "إليكم ما يقوله عملاؤنا: انخفضت تكلفة اكتساب العميل لدينا بنسبة 45% بينما تضاعفت الإيرادات ثلاث مرات خلال 90 يوماً. إدارة إعلانات ميتا وجوجل لديهم لا مثيل لها. استراتيجيتهم للسيو أوصلت كلماتنا الأساسية إلى المراكز الثلاثة الأولى، وأصبح البحث العضوي قناة إيراداتنا الأولى.",
            'priority' => 25,
        ],
        [
            'name' => 'Thanks and closing',
            'category' => 'general',
            'keywords' => 'thank you, thanks, shukran, bye, goodbye, great, perfect, شكرا, مع السلامة',
            'answer_en' => "You're welcome! If you would like a free discovery call or a customised proposal, just tap WhatsApp below or leave your details here and our team will reach out. Have a great day!",
            'answer_ar' => 'على الرحب والسعة! إذا رغبتم في مكالمة اكتشاف مجانية أو مقترح مخصص، اضغطوا زر واتساب بالأسفل أو اتركوا بياناتكم هنا وسيتواصل معكم فريقنا. نتمنى لكم يوماً سعيداً!',
            'priority' => 20,
        ],
    ],
];
