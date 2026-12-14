# Botble AI Chatbot

A smart website chatbot plugin for **Botble CMS**, powered by **Google Gemini** and grounded in an admin-editable knowledge base. It answers visitors in **English and Arabic**, quotes your packages, hands over to WhatsApp, and captures leads in the admin panel and by email.

Built by [Sohaib Khaliq](https://sohaibkhaliq.com) ([ZentaCode](https://zentacode.com)) and running live on [trevoramedia.com](https://trevoramedia.com).

## Features

- **Multi-provider AI answers** — Gemini, ChatGPT (OpenAI), Claude, DeepSeek, Alibaba Qwen, Moonshot Kimi, Zhipu GLM, Groq, OpenRouter, Grok, or any OpenAI-compatible API. Configure up to 4 providers; **round-robin** rotates them per question and fails over automatically, so one dead API never stops the bot. Visitors can ask in their own words, including follow-up questions (last 6 turns of context).
- **Grounded, not guessing** — Gemini only answers from your knowledge base. If the answer is not there, the bot says so honestly and offers WhatsApp or a lead form instead of inventing facts.
- **Built-in fallback engine** — a keyword-matching rule engine answers when Gemini is unavailable (no API key, quota, timeout, or model error), so the chat never breaks.
- **English + Arabic** — automatic language detection by script, full RTL support, Arabic-aware keyword matching (diacritics and definite-article handling).
- **Packages & pricing** — three packages with prices and features, editable in admin; a switch turns price quoting on or off instantly.
- **Lead capture** — inline lead form (name, phone, email, message); leads are stored in admin with status tracking and emailed to your team with reply-to set to the visitor.
- **Admin-editable everything** — knowledge entries, packages, contact details, working hours, welcome messages, bot name, color, fallback text, Gemini toggle and model. Nothing visitor-facing is hardcoded.
- **Action buttons** — WhatsApp, Call, Free consultation and Leave-my-details buttons under answers.
- **Zero build step** — widget CSS/JS ship inside the plugin and are inlined at render time; no asset publishing needed after deploy.
- **Safe by design** — the widget renders inside a try/catch footer hook, so a chatbot failure can never break your site footer. The Gemini API key can live in server environment variables (recommended) or be saved from the admin settings page; it is never in code.

## Requirements

- Botble CMS core **7.4.0+** (Laravel 11/12, PHP 8.2+)
- MySQL (or any Laravel-supported database)
- A theme that fires the `THEME_FRONT_FOOTER` filter (all standard Botble themes do)
- Optional but recommended: an API key from any supported AI provider (Gemini, OpenAI, Claude, DeepSeek, Qwen, Kimi, GLM, Groq, OpenRouter, Grok, or a custom OpenAI-compatible API). Without a key the plugin still works with the built-in rule engine.

## Installation

### Option A — Git clone (recommended for developers)

```bash
cd platform/plugins
git clone https://github.com/SohaibKhaliq/botble-ai-chatbot.git trevora-chatbot
```

### Option B — Upload in the admin panel

1. Download this repository as a ZIP (GitHub → Code → Download ZIP).
2. In the Botble admin go to **Plugins → Upload plugin** and upload the ZIP. Make sure the plugin folder is named `trevora-chatbot` under `platform/plugins/`.

### Activate

1. Go to **Admin → Plugins**, find **Trevora Chatbot**, and click **Activate**.
2. Activation runs the migrations (three tables: entries, leads, messages) and seeds the default knowledge base and settings. If activation happens before the tables exist on your setup, seeding also runs automatically on the next page load.
3. Visit your homepage — a chat launcher appears at the bottom-right.

### Enable AI providers (optional, recommended)

The plugin works with **any popular AI provider** — configure up to **4 providers** on the customization page (**Trevora Chatbot → Customize Chatbot** in the sidebar, or Settings → Trevora Chatbot). Switching providers never breaks anything: the knowledge base, guardrails and fallback stay the same.

| Provider | Default model | Get an API key | Env variable |
| --- | --- | --- | --- |
| Google Gemini | `gemini-3.5-flash-lite` | [aistudio.google.com/apikey](https://aistudio.google.com/apikey) | `GEMINI_API_KEY` |
| OpenAI (ChatGPT) | `gpt-5-mini` | [platform.openai.com/api-keys](https://platform.openai.com/api-keys) | `OPENAI_API_KEY` |
| Anthropic Claude | `claude-sonnet-4-5` | [console.anthropic.com](https://console.anthropic.com/settings/keys) | `ANTHROPIC_API_KEY` |
| DeepSeek | `deepseek-chat` | [platform.deepseek.com](https://platform.deepseek.com/api_keys) | `DEEPSEEK_API_KEY` |
| Alibaba Qwen | `qwen-plus` | [bailian.console.alibabacloud.com](https://bailian.console.alibabacloud.com/) | `DASHSCOPE_API_KEY` |
| Moonshot Kimi | `kimi-k2-0905` | [platform.moonshot.ai](https://platform.moonshot.ai/console/api-keys) | `MOONSHOT_API_KEY` |
| Zhipu GLM | `glm-4.6` | [open.bigmodel.cn](https://open.bigmodel.cn/usercenter/apikeys) | `ZHIPU_API_KEY` |
| Groq | `llama-3.3-70b-versatile` | [console.groq.com](https://console.groq.com/keys) | `GROQ_API_KEY` |
| OpenRouter | `openai/gpt-5-mini` | [openrouter.ai](https://openrouter.ai/settings/keys) | `OPENROUTER_API_KEY` |
| xAI Grok | `grok-4` | [console.x.ai](https://console.x.ai/) | `XAI_API_KEY` |
| Custom (OpenAI-compatible) | your model | your provider | `CUSTOM_AI_API_KEY` |

For each provider slot: pick the provider, set the model, and paste the API key (or set the env variable on the server instead — a saved key takes priority). Key fields stay blank after saving; saving with them blank keeps the saved keys.

**Round robin + failover:** with the default *Round robin* strategy, questions rotate across your enabled providers. If a provider errors, times out or hits its quota, the bot instantly tries the next one and rests the failed provider for 5 minutes. *Priority* strategy always tries Provider 1 first. If every provider fails, the built-in rule engine answers — the chat never goes down.

> Cost note: each question sends only the most relevant knowledge entries (not your whole site), so token usage stays small on every provider. Free tiers are rate-limited and some providers may use free-tier data to improve their products; use a paid tier if your visitors' questions are sensitive.

## Configuration

All settings live in **Admin → Settings → Trevora Chatbot** — the same page is also one click away in the admin sidebar under **Trevora Chatbot → Customize Chatbot**, next to Knowledge Base and Chatbot Leads:

| Setting | What it does |
| --- | --- |
| Enable chatbot on the website | Master on/off switch for the widget. |
| Bot name | Name shown in the chat header (default "Trevora Assistant"). |
| Primary color | Launcher and accent color. |
| Welcome message (EN / AR) | First message visitors see. |
| Show package prices in chatbot answers | On: bot quotes prices. Off: bot lists features only and offers a free discovery call. |
| Use AI to compose answers | On: the providers below compose answers from the knowledge base. Off: rule engine only. |
| Provider strategy | Round robin (rotate + fail over) or Priority (Provider 1 first). |
| Provider 1–4: enabled, provider, model, API key, base URL | Configure up to 4 AI providers. API key: paste here or use the provider's env variable; blank on save keeps the saved key. Base URL only needed for Custom providers. |
| Quick-reply chips (EN / AR) | One chip per line: `Label \| Message`. Shown under the welcome message. |
| Package name / price / features (×3) | The three packages the bot quotes. Features: one per line. |
| Phone, WhatsApp link, Email, Careers email | Contact facts used in answers and action buttons. |
| Office address, Working hours | Used in location/hours answers. |
| Facebook, Instagram, LinkedIn | Social links the bot can share. |
| Lead notification email | Where new leads are emailed (default `info@trevoramedia.com`). |
| Fallback answer (EN / AR) | Exact text used when the bot has no confirmed answer. |

## Customization

### Knowledge base (the bot's brain)

**Admin → Trevora Chatbot → Knowledge Base** holds every answer the bot can give. Each entry has:

- **Name** — internal label (e.g. "Packages and pricing").
- **Category** — grouping such as `services`, `pricing`, `contact`, `faq`. Entries in `sales`/`pricing` categories also trigger the lead form offer.
- **Keywords** — comma-separated English and Arabic phrases visitors might type. These drive retrieval: the best-matching entries are given to Gemini as its only source of truth, and they are what the fallback rule engine matches directly.
- **English answer / Arabic answer** — plain text. Use `**bold**`, `•` bullets and line breaks; links are detected automatically.
- **Priority** — tie-breaker when several entries match; higher wins.
- **Is active** — inactive entries are never used.

### Dynamic tokens

Some answers must always follow your Settings (prices, phone, hours…). Put one of these tokens as the whole answer and it is replaced with live settings at answer time:

| Token | Replaced with |
| --- | --- |
| `PACKAGES_PLACEHOLDER` | Package list from Settings (respects the show-prices switch) |
| `CONTACT_PLACEHOLDER` | Phone, email and contact details |
| `WHATSAPP_PLACEHOLDER` | WhatsApp link and number |
| `HUMAN_PLACEHOLDER` | "Talk to a human" handover text |
| `HOURS_PLACEHOLDER` | Working hours |
| `LOCATION_PLACEHOLDER` | Office address and visit note |
| `SOCIAL_PLACEHOLDER` | Social media links |
| `CAREERS_PLACEHOLDER` | Careers email text |

### Making it yours

The plugin ships with Trevora Media's knowledge (services, packages, FAQs) as working example data. To adapt it to your business:

1. Edit or replace the entries in **Admin → Trevora Chatbot → Knowledge Base**, and update **Settings → Trevora Chatbot** (bot name, packages, contacts, welcome text). That is all most sites need.
2. For a fresh install with your own defaults, edit `config/knowledge.php` before activating — it contains the seed entries, settings defaults, packages and quick-reply chips.
3. To re-seed after changing `config/knowledge.php` on an installed site: empty the `trevora_chatbot_entries` table and delete the `trevora_chatbot_seeded` setting, then load any page once.

### Widget look and quick replies

- Colors: the **Primary color** setting drives the launcher and accents.
- Quick-reply chips: edit them directly in Settings (one `Label | Message` per line, English and Arabic); `quick_replies` / `quick_replies_ar` in `config/knowledge.php` are only the install-time defaults.
- Deeper styling: `public/css/chatbot.css` and `public/js/chatbot.js` are single-source files inlined by the widget view (`resources/views/widget.blade.php`).

### Leads

**Admin → Trevora Chatbot → Chatbot Leads** lists every lead with status (`new`, `contacted`, `closed`). Open a lead to update its status; delete test leads from the row actions. Every lead is also emailed to the lead notification address with the visitor's email as reply-to, and the lead is stored even if mail delivery fails.

### Permissions

The plugin registers granular permissions (`trevora-chatbot.index/create/edit/destroy/leads/settings`), so you can give staff access to leads without giving them the knowledge base or settings.

## How answering works

1. The visitor's message is language-detected (Arabic script → Arabic).
2. The rule engine scores every active knowledge entry against the message (keyword phrases, token matches, Arabic article handling, priority).
3. The top entries plus always-on core facts (packages, contact, WhatsApp, hours, location) are sent to the next AI provider in rotation with strict guardrails: answer only from this knowledge, never invent prices/services/results/links, reply in the visitor's language, and return JSON with a confidence flag. A failed provider is skipped automatically and the next one tries.
4. If AI is off, unconfigured, or every provider fails, the rule engine answers directly with the best-matching entry — or the honest fallback text when nothing matches.
5. Every exchange is logged (question, answer, matched entry, score, language, session id) in `trevora_chatbot_messages` for review.

Public endpoints (registered under your theme routes, JSON + CSRF protected):

- `POST /trevora-chatbot/ask` — `{ message, session_id, history[] }` → `{ answer, language, matched, suggest_lead, actions[], engine }`
- `POST /trevora-chatbot/lead` — `{ name, phone, email, message, session_id, page_url }` (phone or email required)

## Troubleshooting

- **Widget does not appear** — confirm the plugin is activated and "Enable chatbot" is on; your theme must render `Theme::footer()` (the `THEME_FRONT_FOOTER` filter). Hard-refresh in a fresh tab after deploys.
- **Bot answers but never uses AI** — check at least one provider slot is enabled with a saved key (or its env variable set; redeploy after adding env vars in Coolify), the AI toggle is on, and the model id is current. Failures are logged as `Trevora chatbot AI ...` warnings in `storage/logs/laravel.log`; the rule engine keeps answering meanwhile.
- **Knowledge Base is empty after activation** — load any frontend page once; seeding runs on boot. If it stays empty, check the `trevora_chatbot_entries` table exists (activation runs migrations).
- **Leads list shows a DataTables Ajax error** — fixed in v1.0.1+ (the leads index route accepts POST). Update the plugin files and redeploy.
- **Prices should not be quoted** — turn off "Show package prices" in Settings; the bot immediately switches to features-only answers with a discovery-call offer.

## Project structure

```
trevora-chatbot/
├── plugin.json                  Plugin manifest (id: botble/trevora-chatbot)
├── config/
│   ├── knowledge.php            Seed entries, settings defaults, packages, quick replies
│   └── permissions.php          Admin permission flags
├── database/
│   ├── migrations/              Entries, leads and messages tables
│   └── seeders/                 Optional seeder
├── public/css/chatbot.css       Widget styles (inlined at render)
├── public/js/chatbot.js         Widget behavior (history, lead form, actions)
├── resources/
│   ├── lang/en/chatbot.php      Admin and widget strings
│   └── views/widget.blade.php   Chat panel markup
├── routes/web.php               Public ask/lead endpoints + admin routes
└── src/
    ├── Plugin.php               Activation seeding + removal cleanup
    ├── Providers/               Service provider (menus, settings) + footer hook
    ├── Services/
    │   ├── ChatbotEngine.php    Retrieval, ranking, rule answers, actions
    │   ├── AiChatService.php    Round-robin provider rotation, failover, guardrails
    │   └── Ai/                  Gemini, Anthropic and OpenAI-compatible drivers
    ├── Supports/ChatbotHelper.php Settings, packages, placeholders, seeding, render
    ├── Models/                  ChatbotEntry, ChatbotLead, ChatbotMessage
    ├── Forms/ Tables/ Http/     Admin CRUD, leads list, settings form, controllers
```

## License

MIT — see [LICENSE](LICENSE). You may use, modify and distribute this plugin, including commercially. Attribution is appreciated.

## Author

**Sohaib Khaliq** — full-stack developer (Laravel, Flutter, Botble CMS), founder of [ZentaCode](https://zentacode.com). Portfolio: [sohaibkhaliq.com](https://sohaibkhaliq.com).

Issues and pull requests are welcome. If you use this plugin on your site, a ⭐ on the repository helps others find it.
