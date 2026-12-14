@php
    $tcbBotName = $config['botName'] ?? 'Trevora Assistant';
    $tcbInitial = mb_strtoupper(mb_substr($tcbBotName, 0, 1));
@endphp
<div class="tcb-root" id="tcb-root">
    <style>{!! $css !!}</style>

    <button type="button" class="tcb-launcher" aria-label="Chat with {{ $tcbBotName }}" aria-haspopup="dialog" aria-expanded="false">
        <span class="tcb-badge" style="display:none" aria-hidden="true">1</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
        <span class="tcb-launcher-label">Chat with us</span>
    </button>

    <div class="tcb-teaser" role="button" tabindex="0" aria-label="Open chat" hidden>
        <span class="tcb-teaser-text"></span>
        <button type="button" class="tcb-teaser-close" aria-label="Dismiss">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>

    <section class="tcb-panel" aria-label="{{ $tcbBotName }}" role="dialog" aria-modal="false" aria-hidden="true">
        <header class="tcb-head">
            <div class="tcb-avatar" aria-hidden="true">{{ $tcbInitial }}</div>
            <div class="tcb-head-text">
                <div class="tcb-title">{{ $tcbBotName }}</div>
                <div class="tcb-status"><span class="tcb-dot" aria-hidden="true"></span><span class="tcb-status-text">Online · replies instantly</span></div>
            </div>
            <div class="tcb-lang" role="group" aria-label="Language"></div>
            <button type="button" class="tcb-voice-toggle" aria-label="Read answers aloud" aria-pressed="false" hidden>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M18.5 5.5a9 9 0 0 1 0 13"/></svg>
            </button>
            <button type="button" class="tcb-clear" aria-label="Clear chat" hidden>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg>
            </button>
            <button type="button" class="tcb-close" aria-label="Close chat">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </header>

        <div class="tcb-messages" dir="ltr" role="log" aria-live="polite" aria-label="Chat messages"></div>
        <div class="tcb-quick" role="group" aria-label="Quick replies"></div>

        <footer class="tcb-foot">
            <form class="tcb-form">
                <label class="tcb-sr-only" for="tcb-input-field">Message</label>
                <input type="text" id="tcb-input-field" class="tcb-input" placeholder="Type your message..." autocomplete="off" maxlength="1000">
                <button type="button" class="tcb-mic" aria-label="Voice input" aria-pressed="false" hidden>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10a7 7 0 0 0 14 0"/><path d="M12 19v3"/></svg>
                </button>
                <button type="submit" class="tcb-send" aria-label="Send message">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                </button>
            </form>
            <div class="tcb-powered">Powered by <strong>Trevora Media</strong></div>
        </footer>
    </section>

    <script>window.TREVORA_CHATBOT_CONFIG = {!! $configJson !!};</script>
    <script>{!! $js !!}</script>
</div>
