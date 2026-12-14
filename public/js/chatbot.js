(function () {
  'use strict';

  var config = window.TREVORA_CHATBOT_CONFIG || {};
  var root = document.getElementById('tcb-root');
  if (!root || root.dataset.tcbReady) return;
  root.dataset.tcbReady = '1';

  if (config.primaryColor) root.style.setProperty('--tcb-accent', config.primaryColor);

  var launcher = root.querySelector('.tcb-launcher');
  var panel = root.querySelector('.tcb-panel');
  var closeBtn = root.querySelector('.tcb-close');
  var messagesEl = root.querySelector('.tcb-messages');
  var quickEl = root.querySelector('.tcb-quick');
  var form = root.querySelector('.tcb-form');
  var input = root.querySelector('.tcb-input');
  var badge = root.querySelector('.tcb-badge');
  var langBtns = root.querySelectorAll('.tcb-lang button');

  var lang = 'en';
  var greeted = false;
  var history = [];
  var sessionId = '';
  try {
    sessionId = sessionStorage.getItem('tcb-session') || '';
    if (!sessionId) {
      sessionId = 'tcb-' + Math.random().toString(36).slice(2, 10) + Date.now().toString(36);
      sessionStorage.setItem('tcb-session', sessionId);
    }
  } catch (e) {
    sessionId = 'tcb-' + Date.now().toString(36);
  }

  function escapeHtml(text) {
    return String(text || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function format(text) {
    var html = escapeHtml(text);
    html = html.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
    html = html.replace(/(https?:\/\/[^\s<]+)/g, '<a href="$1" target="_blank" rel="noopener">$1</a>');
    html = html.replace(/(^|[\s(])((?:www\.)?trevoramedia\.com(?:\/[^\s<]*)?)/g, '$1<a href="https://$2" target="_blank" rel="noopener">$2</a>');
    html = html.replace(/\n/g, '<br>');
    return html;
  }

  function scrollDown() {
    messagesEl.scrollTop = messagesEl.scrollHeight;
  }

  function addMessage(text, who) {
    var el = document.createElement('div');
    el.className = 'tcb-msg ' + (who === 'user' ? 'tcb-user' : 'tcb-bot');
    el.innerHTML = format(text);
    messagesEl.appendChild(el);
    scrollDown();
    return el;
  }

  function addActions(actions) {
    if (!actions || !actions.length) return;
    var wrap = document.createElement('div');
    wrap.className = 'tcb-actions';
    actions.forEach(function (action) {
      var el;
      if (action.type === 'lead') {
        el = document.createElement('button');
        el.type = 'button';
        el.addEventListener('click', showLeadForm);
      } else {
        el = document.createElement('a');
        el.href = action.url;
        if (action.type === 'whatsapp') {
          el.target = '_blank';
          el.rel = 'noopener';
        }
      }
      el.className = 'tcb-action tcb-action-' + action.type;
      el.textContent = action.label;
      wrap.appendChild(el);
    });
    messagesEl.appendChild(wrap);
    scrollDown();
  }

  function setLang(next) {
    lang = next === 'ar' ? 'ar' : 'en';
    messagesEl.setAttribute('dir', lang === 'ar' ? 'rtl' : 'ltr');
    input.placeholder = lang === 'ar' ? 'اكتبوا رسالتكم هنا...' : 'Type your message...';
    langBtns.forEach(function (btn) {
      btn.classList.toggle('tcb-active', btn.dataset.lang === lang);
    });
    renderQuickReplies();
  }

  function renderQuickReplies() {
    var replies = lang === 'ar' ? (config.quickRepliesAr || []) : (config.quickReplies || []);
    quickEl.innerHTML = '';
    replies.forEach(function (reply) {
      var chip = document.createElement('button');
      chip.type = 'button';
      chip.className = 'tcb-chip';
      chip.textContent = reply.label;
      chip.addEventListener('click', function () {
        sendMessage(reply.message);
      });
      quickEl.appendChild(chip);
    });
  }

  function showTyping() {
    var el = document.createElement('div');
    el.className = 'tcb-typing';
    el.innerHTML = '<span></span><span></span><span></span>';
    messagesEl.appendChild(el);
    scrollDown();
    return el;
  }

  function headers() {
    return {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-TOKEN': config.csrfToken || ''
    };
  }

  function sendMessage(text) {
    var message = String(text || '').trim();
    if (!message) return;

    addMessage(message, 'user');
    input.value = '';

    if (/[\u0600-\u06FF]/.test(message) && lang !== 'ar') setLang('ar');

    var typing = showTyping();

    var payload = { message: message, session_id: sessionId, history: history.slice(-6) };
    history.push({ role: 'user', text: message });

    fetch(config.askUrl, {
      method: 'POST',
      headers: headers(),
      body: JSON.stringify(payload)
    })
      .then(function (res) { return res.json(); })
      .then(function (json) {
        typing.remove();
        var data = (json && json.data) || {};
        if (data.language) setLang(data.language);
        var answerText = data.answer || (lang === 'ar'
          ? 'عذراً، حدث خطأ. يرجى مراسلتنا على واتساب.'
          : 'Sorry, something went wrong. Please message us on WhatsApp.');
        history.push({ role: 'assistant', text: answerText });
        addMessage(answerText, 'bot');
        addActions(data.actions || []);
        if (data.suggest_lead && !data.matched) showLeadForm();
      })
      .catch(function () {
        typing.remove();
        addMessage(lang === 'ar'
          ? 'عذراً، تعذّر الاتصال. يرجى مراسلتنا على واتساب: ' + (config.whatsapp || '')
          : 'Sorry, I could not connect. Please message us on WhatsApp: ' + (config.whatsapp || ''), 'bot');
        addActions([{ label: lang === 'ar' ? 'واتساب' : 'WhatsApp us', url: config.whatsapp, type: 'whatsapp' }]);
      });
  }

  function showLeadForm() {
    if (messagesEl.querySelector('.tcb-lead')) {
      messagesEl.querySelector('.tcb-lead').scrollIntoView({ behavior: 'smooth', block: 'end' });
      return;
    }

    var wrap = document.createElement('div');
    wrap.className = 'tcb-lead';
    var ar = lang === 'ar';
    wrap.innerHTML =
      '<h4>' + (ar ? 'اتركوا بياناتكم' : 'Leave your details') + '</h4>' +
      '<p>' + (ar ? 'سيتواصل معكم فريقنا خلال ساعات العمل. نحتاج رقم هاتف أو بريد إلكتروني.' : 'Our team will get back to you during business hours. A phone number or email is required.') + '</p>' +
      '<input type="text" name="name" placeholder="' + (ar ? 'الاسم' : 'Your name') + '" autocomplete="name">' +
      '<input type="tel" name="phone" placeholder="' + (ar ? 'رقم الهاتف / واتساب' : 'Phone / WhatsApp') + '" autocomplete="tel">' +
      '<input type="email" name="email" placeholder="' + (ar ? 'البريد الإلكتروني' : 'Email') + '" autocomplete="email">' +
      '<textarea name="message" rows="3" placeholder="' + (ar ? 'كيف يمكننا مساعدتكم؟' : 'How can we help your business?') + '"></textarea>' +
      '<button type="button">' + (ar ? 'إرسال إلى الفريق' : 'Send to the team') + '</button>';

    var button = wrap.querySelector('button');
    button.addEventListener('click', function () {
      var payload = {
        name: wrap.querySelector('[name="name"]').value.trim(),
        phone: wrap.querySelector('[name="phone"]').value.trim(),
        email: wrap.querySelector('[name="email"]').value.trim(),
        message: wrap.querySelector('[name="message"]').value.trim(),
        session_id: sessionId,
        page_url: window.location.href
      };

      if (!payload.phone && !payload.email) {
        addMessage(ar ? 'يرجى إضافة رقم هاتف أو بريد إلكتروني حتى يتمكن الفريق من التواصل معكم.' : 'Please add a phone number or an email so the team can reach you.', 'bot');
        return;
      }

      button.disabled = true;
      button.textContent = ar ? 'جارٍ الإرسال...' : 'Sending...';

      fetch(config.leadUrl, {
        method: 'POST',
        headers: headers(),
        body: JSON.stringify(payload)
      })
        .then(function (res) { return res.json(); })
        .then(function (json) {
          if (json && json.error) throw new Error(json.message || 'error');
          wrap.remove();
          addMessage(ar
            ? 'شكراً لكم! تم إرسال بياناتكم إلى فريق تريفورا ميديا وسيتواصل معكم خلال ساعات العمل. لأمر عاجل، راسلونا على واتساب.'
            : 'Thank you! Your details have been sent to the Trevora Media team and they will get back to you during business hours. For anything urgent, message us on WhatsApp.', 'bot');
          addActions([{ label: ar ? 'واتساب' : 'WhatsApp us', url: config.whatsapp, type: 'whatsapp' }]);
        })
        .catch(function () {
          button.disabled = false;
          button.textContent = ar ? 'إرسال إلى الفريق' : 'Send to the team';
          addMessage(ar ? 'عذراً، تعذّر الإرسال. يرجى مراسلتنا على واتساب.' : 'Sorry, sending failed. Please message us on WhatsApp.', 'bot');
        });
    });

    messagesEl.appendChild(wrap);
    scrollDown();
  }

  function openPanel() {
    panel.classList.add('tcb-open');
    launcher.style.display = 'none';
    if (badge) badge.style.display = 'none';
    if (!greeted) {
      greeted = true;
      setLang(lang);
      addMessage(lang === 'ar' ? (config.welcomeAr || config.welcome) : config.welcome, 'bot');
      addActions([
        { label: lang === 'ar' ? 'واتساب' : 'WhatsApp us', url: config.whatsapp, type: 'whatsapp' },
        { label: lang === 'ar' ? 'اترك بياناتي' : 'Leave my details', url: '#lead', type: 'lead' }
      ]);
    }
    setTimeout(function () { input.focus(); }, 80);
  }

  function closePanel() {
    panel.classList.remove('tcb-open');
    launcher.style.display = '';
  }

  launcher.addEventListener('click', openPanel);
  closeBtn.addEventListener('click', closePanel);
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    sendMessage(input.value);
  });
  langBtns.forEach(function (btn) {
    btn.addEventListener('click', function () { setLang(btn.dataset.lang); });
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && panel.classList.contains('tcb-open')) closePanel();
  });

  renderQuickReplies();
  setTimeout(function () {
    if (badge && !greeted) badge.style.display = 'flex';
  }, 2500);
})();
