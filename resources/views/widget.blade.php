@php
    $tcbBotName = $config['botName'] ?? 'Trevora Assistant';
    $tcbInitial = mb_strtoupper(mb_substr($tcbBotName, 0, 1));
@endphp
<div class="tcb-root" id="tcb-root">
    <style>{!! $css !!}</style>

    <button type="button" class="tcb-launcher" aria-label="Chat with {{ $tcbBotName }}">
        <span class="tcb-badge" style="display:none">1</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
        <span class="tcb-launcher-label">Chat with us</span>
    </button>

    <section class="tcb-panel" aria-label="{{ $tcbBotName }}" role="dialog" aria-modal="false">
        <header class="tcb-head">
            <div class="tcb-avatar" aria-hidden="true">{{ $tcbInitial }}</div>
            <div class="tcb-head-text">
                <div class="tcb-title">{{ $tcbBotName }}</div>
                <div class="tcb-status"><span class="tcb-dot"></span> Online · replies instantly</div>
            </div>
            <div class="tcb-lang" role="group" aria-label="Language">
                <button type="button" data-lang="en" class="tcb-active">EN</button>
                <button type="button" data-lang="ar">عربي</button>
            </div>
            <button type="button" class="tcb-close" aria-label="Close chat">&times;</button>
        </header>

        <div class="tcb-messages" dir="ltr" aria-live="polite"></div>
        <div class="tcb-quick"></div>

        <footer class="tcb-foot">
            <form class="tcb-form">
                <input type="text" class="tcb-input" placeholder="Type your message..." autocomplete="off" maxlength="1000" aria-label="Type your message">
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
