# Botble AI Chatbot

A smart website chatbot plugin for **Botble CMS**, powered by **Google Gemini** and grounded in an admin-editable knowledge base. It answers visitors in **English and Arabic**, quotes your packages, hands over to WhatsApp, and captures leads in the admin panel and by email.

Built by [Sohaib Khaliq](https://sohaibkhaliq.com) ([ZentaCode](https://zentacode.com)) and running live on [trevoramedia.com](https://trevoramedia.com).

## Features

- **Gemini-powered answers** — visitors can ask in their own words, including follow-up questions; the bot keeps conversation context (last 6 turns).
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
- Optional but recommended: a **Google Gemini API key** ([Google AI Studio](https://aistudio.google.com/apikey)). Without a key the plugin still works with the built-in rule engine.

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

### Enable Gemini (optional, recommended)

1. Create an API key in [Google AI Studio](https://aistudio.google.com/apikey).
2. Give the key to the plugin in either of two ways:
   - **From the admin panel (quickest):** open **Trevora Chatbot → Customize Chatbot** in the sidebar (or Settings → Trevora Chatbot), paste the key into **Gemini API key**, and save. The field stays blank afterwards — saving other settings with it blank keeps the saved key.
   - **From server environment variables (recommended for production):** set **`GEMINI_API_KEY`** — add `GEMINI_API_KEY=your-key` to `.env`, or in Coolify open your app → Environment Variables → add `GEMINI_API_KEY` (Production and Preview), then redeploy. A key saved in the admin panel takes priority over the environment variable.
3. On the same settings page, keep **Use Gemini AI to compose answers** on and choose a model (default `gemini-3.5-flash-lite`; `gemini-3.8-flash` also works). If the configured model id is retired, the plugin retries once on `gemini-3.8-flash` automatically.

> Cost note: each question sends only the most relevant knowledge entries (not your whole site), so token usage stays small. The Gemini free tier is rate-limited and Google may use free-tier data to improve its products; use a paid tier if your visitors' questions are sensitive.

## Configuration

All settings live in **Admin → Settings → Trevora Chatbot** — the same page is also one click away in the admin sidebar under **Trevora Chatbot → Customize Chatbot**, next to Knowledge Base and Chatbot Leads:

| Setting | What it does |
| --- | --- |
| Enable chatbot on the website | Master on/off switch for the widget. |
| Bot name | Name shown in the chat header (default "Trevora Assistant"). |
| Primary color | Launcher and accent color. |
| Welcome message (EN / AR) | First message visitors see. |
| Show package prices in chatbot answers | On: bot quotes prices. Off: bot lists features only and offers a free discovery call. |
| Use Gemini AI to compose answers | On: Gemini composes answers from the knowledge base. Off: rule engine only. |
| Gemini model | Model id, e.g. `gemini-3.5-flash-lite`. |
| Gemini API key | Paste a key to use it immediately, or leave empty to use the `GEMINI_API_KEY` server environment variable. Blank on save keeps the saved key. |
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
3. The top entries plus always-on core facts (packages, contact, WhatsApp, hours, location) are sent to Gemini with strict guardrails: answer only from this knowledge, never invent prices/services/results/links, reply in the visitor's language, and return JSON with a confidence flag.
4. If Gemini is off, unconfigured, or fails for any reason, the rule engine answers directly with the best-matching entry — or the honest fallback text when nothing matches.
5. Every exchange is logged (question, answer, matched entry, score, language, session id) in `trevora_chatbot_messages` for review.

Public endpoints (registered under your theme routes, JSON + CSRF protected):

- `POST /trevora-chatbot/ask` — `{ message, session_id, history[] }` → `{ answer, language, matched, suggest_lead, actions[], engine }`
- `POST /trevora-chatbot/lead` — `{ name, phone, email, message, session_id, page_url }` (phone or email required)

## Troubleshooting

- **Widget does not appear** — confirm the plugin is activated and "Enable chatbot" is on; your theme must render `Theme::footer()` (the `THEME_FRONT_FOOTER` filter). Hard-refresh in a fresh tab after deploys.
- **Bot answers but never uses Gemini** — check a key is saved in Settings or `GEMINI_API_KEY` is set in the server environment (redeploy after adding it in Coolify), the Gemini toggle is on, and the model id is current. Failures are logged as `Trevora chatbot Gemini ...` warnings in `storage/logs/laravel.log`; the rule engine keeps answering meanwhile.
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
    │   └── GeminiChatService.php Gemini generateContent client with guardrails
    ├── Supports/ChatbotHelper.php Settings, packages, placeholders, seeding, render
    ├── Models/                  ChatbotEntry, ChatbotLead, ChatbotMessage
    ├── Forms/ Tables/ Http/     Admin CRUD, leads list, settings form, controllers
```

## License

MIT — see [LICENSE](LICENSE). You may use, modify and distribute this plugin, including commercially. Attribution is appreciated.

## Author

**Sohaib Khaliq** — full-stack developer (Laravel, Flutter, Botble CMS), founder of [ZentaCode](https://zentacode.com). Portfolio: [sohaibkhaliq.com](https://sohaibkhaliq.com).

Issues and pull requests are welcome. If you use this plugin on your site, a ⭐ on the repository helps others find it.
