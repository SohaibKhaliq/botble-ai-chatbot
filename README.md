# Trevora Chatbot

A smart website chatbot plugin for Trevora Media (Botble CMS). It answers
visitors from an admin-editable knowledge base, shows monthly packages,
hands over to WhatsApp or a phone call, and captures leads that are emailed
to the team and stored in the admin panel.

## What it does

- Floating chat widget on every frontend page (gold launcher, chat panel,
  quick-reply chips, typing indicator, EN/AR language toggle).
- Answers in English and Arabic. Language is detected from the visitor's
  message, and Arabic answers are used when present.
- Knowledge base with keyword matching: services (social media, SEO, paid
  ads, websites, content and video, branding, influencer marketing, AI
  video, custom software, mobile apps), packages, process, timelines,
  results, industries, portfolio, contact, hours, location, social pages,
  languages, team, testimonials and FAQs.
- Packages answer is built from admin settings: Basic, Standard and Premium
  names, prices and feature lists are all editable.
- Human handover: WhatsApp, call and free-consultation buttons on answers.
- Lead capture: visitors can leave name, phone, email and message in the
  chat. Leads are emailed to the lead notification address and stored under
  **Trevora Chatbot → Chatbot Leads**, with status tracking
  (new / contacted / closed).
- Every question and answer is logged in `trevora_chatbot_messages`, so
  unanswered questions can be reviewed and turned into new entries.
- Guardrail: when no entry matches confidently, the bot says it does not
  have a confirmed answer instead of guessing, and offers WhatsApp or the
  lead form.

## Data sources

Seeded 13 Dec 2026 from three sources, merged:

1. Knowledge base gathered 2 Dec 2026 from trevoramedia.com, its theme
   files and Instagram @trevoramedia.qa (identity, 10 services, portfolio,
   testimonials, blog topics, FAQs, contact).
2. The Trevora team chatbot details PDF (working hours, WhatsApp, team
   departments, Facebook/LinkedIn pages, delivery timelines, languages,
   expanded client list, office details, welcome message).
3. The public packages poster (Basic 1,499 QAR/month, Standard 2,499
   QAR/month, Premium 4,999 QAR/month, ad spend not included, customised
   packages available).

Conflicts resolved: the primary email is info@trevoramedia.com (the PDF's
".co" is treated as a typo); trevoramedia@gmail.com is kept as the careers
email. WhatsApp is now published as https://wa.me/97455221471 per the team
PDF. On pricing, the PDF says packages are customised while the poster
shows fixed monthly prices, so the plugin has a **Show package prices**
switch in Settings. It is on by default because the poster is public
customer material, and every price answer also states that ad spend is not
included, customised packages are available and the final proposal follows
a free discovery call. Turn the switch off and the bot stops quoting
prices immediately.

## Admin

- **Trevora Chatbot → Knowledge Base**: add, edit, deactivate entries.
  Keywords are comma-separated words/phrases in English and Arabic.
  Answers are plain text: new lines for paragraphs, `•` for bullets,
  `**text**` for bold. Links are detected automatically.
- **Trevora Chatbot → Chatbot Leads**: view leads, update status.
- **Settings → Trevora Chatbot**: enable/disable, bot name, welcome
  messages, show-prices switch, the three packages, phone, WhatsApp,
  emails, address, hours, social links, lead notification email, color
  and fallback answers.

Nothing on the live site is hardcoded after activation: the seed data in
`config/knowledge.php` is copied into the database/settings on activation
and the admin panel becomes the source of truth.

## Install

1. Copy this folder to `platform/plugins/trevora-chatbot`.
2. In the admin panel, open **Plugins** and activate **Trevora Chatbot**.
   Activation runs the migrations and seeds the knowledge base.
3. Open the homepage: the chat launcher appears at the bottom right.

The widget CSS/JS ship inside the plugin and are inlined by the plugin at
render time, so no asset publishing step is required after deployment.

## Tables

- `trevora_chatbot_entries` — knowledge base entries.
- `trevora_chatbot_leads` — captured leads.
- `trevora_chatbot_messages` — question/answer log with match score.

Removing the plugin from the admin panel drops these tables and deletes
its settings.
