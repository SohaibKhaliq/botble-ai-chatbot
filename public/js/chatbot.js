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
  var langEl = root.querySelector('.tcb-lang');
  var statusText = root.querySelector('.tcb-status-text');
  var sendBtn = root.querySelector('.tcb-send');

  var languages = config.languages || [{ code: 'en', name: 'English', rtl: false }];
  var texts = config.texts || {};
  var defaultLang = config.defaultLanguage || 'en';

  function langMeta(code) {
    for (var i = 0; i < languages.length; i++) {
      if (languages[i].code === code) return languages[i];
    }
    return null;
  }

  function t(key) {
    var pack = texts[lang] || texts[defaultLang] || {};
    return pack[key] || (texts[defaultLang] || {})[key] || '';
  }

  function initialLang() {
    try {
      var stored = localStorage.getItem('tcb-lang');
      if (stored && langMeta(stored)) return stored;
    } catch (e) { /* storage unavailable */ }

    var nav = (navigator.language || '').replace('-', '_');
    if (langMeta(nav)) return nav;

    var base = nav.slice(0, 2);
    for (var i = 0; i < languages.length; i++) {
      if (languages[i].code.slice(0, 2) === base) return languages[i].code;
    }

    return langMeta(defaultLang) ? defaultLang : languages[0].code;
  }

  var lang = initialLang();
  var greeted = false;
  var history = [];
  var historyRestored = false;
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
        el.addEventListener('click', function () { startFlow('lead'); });
      } else if (action.type === 'human') {
        el = document.createElement('button');
        el.type = 'button';
        el.addEventListener('click', function () { startFlow('handover'); });
      } else if (action.type === 'booking') {
        el = document.createElement('button');
        el.type = 'button';
        el.addEventListener('click', function () { startFlow('booking'); });
      } else if (action.type === 'quote') {
        el = document.createElement('button');
        el.type = 'button';
        el.addEventListener('click', function () { startFlow('quote'); });
      } else if (action.type === 'whatsapp_summary') {
        el = document.createElement('button');
        el.type = 'button';
        el.addEventListener('click', openWhatsAppSummary);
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

  function buildLangSwitcher() {
    langEl.innerHTML = '';
    if (languages.length < 2) {
      langEl.style.display = 'none';
      return;
    }

    langEl.style.display = '';

    if (languages.length <= 3) {
      languages.forEach(function (meta) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.dataset.lang = meta.code;
        btn.textContent = meta.code.replace('_', '-').toUpperCase();
        btn.title = meta.name;
        btn.setAttribute('aria-label', meta.name);
        btn.setAttribute('aria-pressed', meta.code === lang ? 'true' : 'false');
        btn.addEventListener('click', function () { setLang(meta.code); });
        langEl.appendChild(btn);
      });
    } else {
      var select = document.createElement('select');
      select.className = 'tcb-lang-select';
      select.setAttribute('aria-label', 'Language');
      languages.forEach(function (meta) {
        var option = document.createElement('option');
        option.value = meta.code;
        option.textContent = meta.name;
        select.appendChild(option);
      });
      select.value = lang;
      select.addEventListener('change', function () { setLang(select.value); });
      langEl.appendChild(select);
    }
  }

  function setLang(next) {
    if (!langMeta(next)) return;
    lang = next;

    try { localStorage.setItem('tcb-lang', lang); } catch (e) { /* ignore */ }

    var meta = langMeta(lang);
    var dir = meta && meta.rtl ? 'rtl' : 'ltr';
    messagesEl.setAttribute('dir', dir);
    messagesEl.setAttribute('lang', lang.replace('_', '-'));
    input.setAttribute('dir', dir);
    input.placeholder = t('placeholder');
    input.setAttribute('aria-label', t('placeholder'));
    if (statusText) statusText.textContent = t('online');
    closeBtn.setAttribute('aria-label', t('close'));
    if (sendBtn) sendBtn.setAttribute('aria-label', t('send'));

    langEl.querySelectorAll('button').forEach(function (btn) {
      var active = btn.dataset.lang === lang;
      btn.classList.toggle('tcb-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });

    var select = langEl.querySelector('select');
    if (select) select.value = lang;

    renderQuickReplies();
  }

  function renderQuickReplies() {
    var replies = (texts[lang] && texts[lang].quickReplies) || [];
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
    el.setAttribute('aria-hidden', 'true');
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

  var sending = false;

  function setBusy(busy) {
    sending = busy;
    messagesEl.setAttribute('aria-busy', busy ? 'true' : 'false');
    if (sendBtn) sendBtn.disabled = busy;
  }

  function handleAnswer(data, bubble) {
    if (data.language && data.language !== lang) setLang(data.language);
    var answerText = data.answer || t('error');
    history.push({ role: 'assistant', text: answerText });
    persistHistory();
    speakAnswer(answerText);
    if (bubble) {
      bubble.innerHTML = format(answerText);
      scrollDown();
    } else {
      addMessage(answerText, 'bot');
    }
    addActions(data.actions || []);
    if (data.escalated) showHandoverForm(t('handover_message'));
    else if (data.suggest_lead && !data.matched) startFlow('lead');
  }

  function sendPlain(payload, typing) {
    return fetch(config.askUrl, {
      method: 'POST',
      headers: headers(),
      body: JSON.stringify(payload)
    })
      .then(function (res) { return res.json(); })
      .then(function (json) {
        typing.remove();
        handleAnswer((json && json.data) || {}, null);
      });
  }

  function canStream() {
    return !!(config.streamingEnabled && config.streamUrl && window.ReadableStream && window.TextDecoder);
  }

  function sendStreaming(payload, typing) {
    var streamHeaders = headers();
    streamHeaders['Accept'] = 'text/event-stream, application/json';

    return fetch(config.streamUrl, {
      method: 'POST',
      headers: streamHeaders,
      body: JSON.stringify(payload)
    }).then(function (res) {
      if (!res.ok || !res.body || !res.body.getReader) throw new Error('stream unavailable');

      var reader = res.body.getReader();
      var decoder = new TextDecoder();
      var buffer = '';
      var streamText = '';
      var bubble = null;
      var finalData = null;

      function ensureBubble() {
        if (!bubble) {
          typing.remove();
          bubble = addMessage('', 'bot');
        }
        return bubble;
      }

      function handleEvent(event, dataText) {
        var data = {};
        try { data = JSON.parse(dataText || '{}'); } catch (e) { data = {}; }

        if (event === 'delta') {
          streamText += data.text || '';
          ensureBubble().innerHTML = format(streamText);
          scrollDown();
        } else if (event === 'reset') {
          streamText = '';
          if (bubble) bubble.innerHTML = '';
        } else if (event === 'final') {
          finalData = data;
        } else if (event === 'error') {
          throw new Error('stream error');
        }
      }

      function processBuffer(flush) {
        var parts = buffer.split('\n\n');
        buffer = flush ? '' : parts.pop();
        parts.forEach(function (part) {
          var event = 'message';
          var data = '';
          part.split('\n').forEach(function (line) {
            if (line.indexOf('event:') === 0) event = line.slice(6).trim();
            else if (line.indexOf('data:') === 0) data += line.slice(5).trim();
          });
          if (data) handleEvent(event, data);
        });
      }

      function pump() {
        return reader.read().then(function (result) {
          if (result.done) {
            if (buffer.trim()) processBuffer(true);
            if (!finalData) throw new Error('stream ended without final answer');
            return finalData;
          }
          buffer += decoder.decode(result.value, { stream: true });
          processBuffer(false);
          return pump();
        });
      }

      return pump().then(function (data) {
        typing.remove();
        if (!data.answer && streamText) data.answer = streamText;
        handleAnswer(data, bubble);
      });
    });
  }

  function sendMessage(text) {
    var message = String(text || '').trim();
    if (!message || sending) return;

    addMessage(message, 'user');
    input.value = '';
    setBusy(true);

    var typing = showTyping();

    var payload = {
      message: message,
      session_id: sessionId,
      history: history.slice(-6),
      language: lang,
      page_url: window.location.href
    };
    history.push({ role: 'user', text: message });
    persistHistory();

    var request = canStream()
      ? sendStreaming(payload, typing).catch(function () { return sendPlain(payload, typing); })
      : sendPlain(payload, typing);

    request
      .catch(function () {
        typing.remove();
        addMessage(t('connect_error') + ' ' + (config.whatsapp || ''), 'bot');
        addActions([{ label: t('whatsapp'), url: config.whatsapp, type: 'whatsapp' }]);
      })
      .then(function () {
        setBusy(false);
        input.focus();
      });
  }

  var qualificationAnswers = [];
  var qualificationDone = false;
  var lastBooking = null;

  function qualificationSteps() {
    var all = config.qualification || {};
    return all[lang] || all[config.defaultLanguage] || [];
  }

  function startFlow(target) {
    var steps = qualificationSteps();
    if (steps.length && !qualificationDone) {
      runQualification(steps, 0, target);
      return;
    }
    openFlowForm(target);
  }

  function openFlowForm(target) {
    if (target === 'booking') showBookingForm();
    else if (target === 'handover') showHandoverForm(t('handover_message'));
    else if (target === 'quote') showQuoteForm();
    else showLeadForm();
  }

  function showQuoteForm() {
    var existing = messagesEl.querySelector('.tcb-quote');
    if (existing) {
      existing.scrollIntoView({ behavior: 'smooth', block: 'end' });
      return;
    }

    var quote = config.quote || {};
    var items = (quote.items || {})[lang] || (quote.items || {})[config.defaultLanguage] || [];
    var currency = quote.currency || 'QAR';

    var wrap = document.createElement('div');
    wrap.className = 'tcb-lead tcb-quote';

    var itemsHtml = items.map(function (item) {
      return '<div class="tcb-quote-item">' +
        '<div class="tcb-quote-item-text"><strong>' + escapeHtml(item.name) + '</strong>' +
        (item.description ? '<span>' + escapeHtml(item.description) + '</span>' : '') +
        '<span>' + Number(item.unit_price).toLocaleString() + ' ' + escapeHtml(currency) + ' / ' + escapeHtml(item.unit || '') + '</span></div>' +
        '<label>' + escapeHtml(t('quote_quantity')) + '<input type="number" min="0" max="1000" step="1" value="0" data-quote-id="' + item.id + '" data-quote-price="' + item.unit_price + '"></label>' +
        '</div>';
    }).join('');

    wrap.innerHTML =
      '<h4>' + escapeHtml(t('quote_title')) + '</h4>' +
      itemsHtml +
      '<div class="tcb-quote-total">' + escapeHtml(t('quote_total')) + ': <strong>0 ' + escapeHtml(currency) + '</strong></div>' +
      (quote.note ? '<p>' + escapeHtml(quote.note) + '</p>' : '') +
      '<input type="text" name="name" placeholder="' + escapeHtml(t('lead_name')) + '" autocomplete="name">' +
      '<input type="tel" name="phone" placeholder="' + escapeHtml(t('lead_phone')) + '" autocomplete="tel">' +
      '<input type="email" name="email" placeholder="' + escapeHtml(t('lead_email')) + '" autocomplete="email">' +
      '<textarea name="message" rows="2" placeholder="' + escapeHtml(t('lead_message')) + '"></textarea>' +
      '<button type="button">' + escapeHtml(t('quote_submit')) + '</button>';

    var totalEl = wrap.querySelector('.tcb-quote-total strong');
    var button = wrap.querySelector('button');

    function refreshTotal() {
      var total = 0;
      wrap.querySelectorAll('[data-quote-id]').forEach(function (qtyInput) {
        total += (parseInt(qtyInput.value, 10) || 0) * parseFloat(qtyInput.getAttribute('data-quote-price') || '0');
      });
      totalEl.textContent = total.toLocaleString() + ' ' + currency;
    }

    wrap.querySelectorAll('[data-quote-id]').forEach(function (qtyInput) {
      qtyInput.addEventListener('input', refreshTotal);
      qtyInput.addEventListener('change', refreshTotal);
    });

    button.addEventListener('click', function () {
      var chosen = [];
      wrap.querySelectorAll('[data-quote-id]').forEach(function (qtyInput) {
        var qty = parseInt(qtyInput.value, 10) || 0;
        if (qty > 0) chosen.push({ id: parseInt(qtyInput.getAttribute('data-quote-id'), 10), quantity: qty });
      });

      var payload = {
        name: wrap.querySelector('[name="name"]').value.trim(),
        phone: wrap.querySelector('[name="phone"]').value.trim(),
        email: wrap.querySelector('[name="email"]').value.trim(),
        message: wrap.querySelector('[name="message"]').value.trim(),
        session_id: sessionId,
        page_url: window.location.href,
        language: lang,
        items: chosen,
        qualification: qualificationAnswers
      };

      if (!payload.phone && !payload.email) {
        addMessage(t('lead_contact_required'), 'bot');
        return;
      }

      if (!chosen.length) {
        addMessage(t('quote_error'), 'bot');
        return;
      }

      button.disabled = true;
      button.textContent = t('quote_sending');

      fetch(config.quoteUrl, {
        method: 'POST',
        headers: headers(),
        body: JSON.stringify(payload)
      })
        .then(function (res) { return res.json(); })
        .then(function (json) {
          if (json && json.error) throw new Error(json.message || t('quote_error'));
          var estimate = ((json && json.data) || {}).estimate || {};
          wrap.remove();
          addMessage(t('quote_success') + ' ' + t('quote_total') + ': ' + Number(estimate.total || 0).toLocaleString() + ' ' + (estimate.currency || currency) + '.', 'bot');
          addActions([
            { label: t('book_call'), url: '#booking', type: 'booking' },
            { label: t('whatsapp_summary'), url: '#whatsapp-summary', type: 'whatsapp_summary' },
            { label: t('whatsapp'), url: config.whatsapp, type: 'whatsapp' }
          ]);
        })
        .catch(function (err) {
          button.disabled = false;
          button.textContent = t('quote_submit');
          addMessage(err && err.message ? err.message : t('quote_error'), 'bot');
        });
    });

    messagesEl.appendChild(wrap);
    scrollDown();
  }

  function runQualification(steps, index, target) {
    if (index === 0) addMessage(t('qualification_intro'), 'bot');

    if (index >= steps.length) {
      qualificationDone = true;
      openFlowForm(target);
      return;
    }

    var step = steps[index];
    addMessage(step.question, 'bot');

    var wrap = document.createElement('div');
    wrap.className = 'tcb-qual';

    function answer(value) {
      qualificationAnswers.push({ question: step.question, answer: value });
      persistHistory();
      addMessage(value, 'user');
      wrap.remove();
      runQualification(steps, index + 1, target);
    }

    (step.options || []).forEach(function (option) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'tcb-qual-option';
      btn.textContent = option;
      btn.addEventListener('click', function () { answer(option); });
      wrap.appendChild(btn);
    });

    var row = document.createElement('div');
    row.className = 'tcb-qual-row';
    row.innerHTML = '<input type="text" maxlength="300" placeholder="' + escapeHtml(t('qualification_type')) + '">';
    var freeInput = row.querySelector('input');
    var sendFree = document.createElement('button');
    sendFree.type = 'button';
    sendFree.className = 'tcb-qual-option';
    sendFree.textContent = t('send');
    sendFree.addEventListener('click', function () {
      var value = freeInput.value.trim();
      if (value) answer(value);
    });
    freeInput.addEventListener('keydown', function (event) {
      if (event.key === 'Enter') {
        event.preventDefault();
        var value = freeInput.value.trim();
        if (value) answer(value);
      }
    });
    var skip = document.createElement('button');
    skip.type = 'button';
    skip.className = 'tcb-qual-option tcb-qual-skip';
    skip.textContent = t('qualification_skip');
    skip.addEventListener('click', function () {
      wrap.remove();
      runQualification(steps, index + 1, target);
    });
    row.appendChild(sendFree);
    row.appendChild(skip);
    wrap.appendChild(row);

    messagesEl.appendChild(wrap);
    scrollDown();
  }

  function openWhatsAppSummary() {
    var lines = [t('summary_intro')];

    history.filter(function (turn) { return turn.role === 'user'; }).slice(-5).forEach(function (turn) {
      lines.push('- ' + turn.text);
    });

    qualificationAnswers.forEach(function (item) {
      lines.push(item.question + ' ' + item.answer);
    });

    if (lastBooking) {
      lines.push('Booking: ' + lastBooking.starts_at + ' (' + lastBooking.timezone + ')');
    }

    var base = config.whatsapp || 'https://wa.me/97455221471';
    window.open(base + '?text=' + encodeURIComponent(lines.join('\n')), '_blank', 'noopener');
  }

  function slotsForDate(dateStr) {
    var booking = config.booking || {};
    var parts = dateStr.split('-').map(Number);
    if (parts.length !== 3) return [];
    var date = new Date(parts[0], parts[1] - 1, parts[2]);
    var isoDay = ((date.getDay() + 6) % 7) + 1;
    if ((booking.days || []).indexOf(isoDay) === -1) return [];

    var duration = booking.duration || 30;
    var slots = [];
    var now = new Date();
    var earliest = new Date(now.getTime() + (booking.leadHours || 0) * 3600000);

    for (var minutes = (booking.startHour || 9) * 60; minutes + duration <= (booking.endHour || 18) * 60; minutes += duration) {
      var slot = new Date(parts[0], parts[1] - 1, parts[2], Math.floor(minutes / 60), minutes % 60);
      if (slot < earliest) continue;
      var hh = String(slot.getHours()).padStart(2, '0');
      var mm = String(slot.getMinutes()).padStart(2, '0');
      slots.push(hh + ':' + mm);
    }

    return slots;
  }

  function showBookingForm() {
    var existing = messagesEl.querySelector('.tcb-booking');
    if (existing) {
      existing.scrollIntoView({ behavior: 'smooth', block: 'end' });
      return;
    }

    var services = (config.services || {})[lang] || (config.services || {})[config.defaultLanguage] || [];
    var serviceOptions = services.map(function (service) {
      return '<option value="' + escapeHtml(service) + '">' + escapeHtml(service) + '</option>';
    }).join('');

    var today = new Date();
    var minDate = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');

    var wrap = document.createElement('div');
    wrap.className = 'tcb-lead tcb-booking';
    wrap.innerHTML =
      '<h4>' + escapeHtml(t('booking_title')) + '</h4>' +
      '<input type="text" name="name" placeholder="' + escapeHtml(t('lead_name')) + '" autocomplete="name">' +
      '<input type="tel" name="phone" placeholder="' + escapeHtml(t('lead_phone')) + '" autocomplete="tel">' +
      '<input type="email" name="email" placeholder="' + escapeHtml(t('lead_email')) + '" autocomplete="email">' +
      '<label>' + escapeHtml(t('booking_service')) + '<select name="service">' + serviceOptions + '</select></label>' +
      '<label>' + escapeHtml(t('booking_date')) + '<input type="date" name="date" min="' + minDate + '"></label>' +
      '<label>' + escapeHtml(t('booking_time')) + ' (' + escapeHtml((config.booking || {}).timezone || '') + ')<select name="time"></select></label>' +
      '<textarea name="notes" rows="2" placeholder="' + escapeHtml(t('booking_notes')) + '"></textarea>' +
      '<button type="button">' + escapeHtml(t('booking_submit')) + '</button>';

    var dateInput = wrap.querySelector('[name="date"]');
    var timeSelect = wrap.querySelector('[name="time"]');
    var button = wrap.querySelector('button');

    function refreshSlots() {
      var slots = dateInput.value ? slotsForDate(dateInput.value) : [];
      timeSelect.innerHTML = slots.map(function (slot) {
        return '<option value="' + slot + '">' + slot + '</option>';
      }).join('');
      if (dateInput.value && !slots.length) addMessage(t('booking_no_slots'), 'bot');
    }

    dateInput.addEventListener('change', refreshSlots);
    dateInput.value = minDate;
    refreshSlots();

    button.addEventListener('click', function () {
      var payload = {
        name: wrap.querySelector('[name="name"]').value.trim(),
        phone: wrap.querySelector('[name="phone"]').value.trim(),
        email: wrap.querySelector('[name="email"]').value.trim(),
        service: wrap.querySelector('[name="service"]').value,
        starts_at: dateInput.value && timeSelect.value ? dateInput.value + 'T' + timeSelect.value : '',
        notes: wrap.querySelector('[name="notes"]').value.trim(),
        session_id: sessionId,
        page_url: window.location.href,
        qualification: qualificationAnswers
      };

      if (!payload.phone && !payload.email) {
        addMessage(t('lead_contact_required'), 'bot');
        return;
      }

      if (!payload.starts_at) {
        addMessage(t('booking_no_slots'), 'bot');
        return;
      }

      button.disabled = true;
      button.textContent = t('booking_sending');

      fetch(config.bookingUrl, {
        method: 'POST',
        headers: headers(),
        body: JSON.stringify(payload)
      })
        .then(function (res) { return res.json(); })
        .then(function (json) {
          if (json && json.error) throw new Error(json.message || t('booking_error'));
          var data = (json && json.data) || {};
          lastBooking = data;
          wrap.remove();
          addMessage(t('booking_success') + ' ' + (data.starts_at || '') + ' (' + (data.timezone || '') + ').', 'bot');
          addActions([
            { label: t('booking_add_calendar'), url: data.google_link || '#', type: 'link' },
            { label: t('whatsapp_summary'), url: '#whatsapp-summary', type: 'whatsapp_summary' },
            { label: t('whatsapp'), url: config.whatsapp, type: 'whatsapp' }
          ]);
        })
        .catch(function (err) {
          button.disabled = false;
          button.textContent = t('booking_submit');
          addMessage(err && err.message ? err.message : t('booking_error'), 'bot');
        });
    });

    messagesEl.appendChild(wrap);
    scrollDown();
  }

  function showHandoverForm(prefill) {
    var existing = messagesEl.querySelector('.tcb-handover');
    if (existing) {
      existing.scrollIntoView({ behavior: 'smooth', block: 'end' });
      return;
    }

    var wrap = document.createElement('div');
    wrap.className = 'tcb-lead tcb-handover';
    wrap.innerHTML =
      '<h4>' + escapeHtml(t('handover_title')) + '</h4>' +
      '<p>' + escapeHtml(t('handover_intro')) + '</p>' +
      '<input type="text" name="name" placeholder="' + escapeHtml(t('lead_name')) + '" autocomplete="name">' +
      '<input type="tel" name="phone" placeholder="' + escapeHtml(t('lead_phone')) + '" autocomplete="tel">' +
      '<input type="email" name="email" placeholder="' + escapeHtml(t('lead_email')) + '" autocomplete="email">' +
      '<textarea name="message" rows="3" placeholder="' + escapeHtml(t('lead_message')) + '"></textarea>' +
      '<button type="button">' + escapeHtml(t('handover_submit')) + '</button>';

    if (prefill) wrap.querySelector('[name="message"]').value = prefill;

    var button = wrap.querySelector('button');
    button.addEventListener('click', function () {
      var payload = {
        name: wrap.querySelector('[name="name"]').value.trim(),
        phone: wrap.querySelector('[name="phone"]').value.trim(),
        email: wrap.querySelector('[name="email"]').value.trim(),
        message: wrap.querySelector('[name="message"]').value.trim(),
        session_id: sessionId,
        page_url: window.location.href,
        transcript: history.slice(-20),
        qualification: qualificationAnswers
      };

      if (!payload.phone && !payload.email) {
        addMessage(t('lead_contact_required'), 'bot');
        return;
      }

      button.disabled = true;
      button.textContent = t('handover_sending');

      fetch(config.handoverUrl, {
        method: 'POST',
        headers: headers(),
        body: JSON.stringify(payload)
      })
        .then(function (res) { return res.json(); })
        .then(function (json) {
          if (json && json.error) throw new Error(json.message || 'error');
          wrap.remove();
          addMessage(t('handover_success'), 'bot');
          addActions([
            { label: t('whatsapp_summary'), url: '#whatsapp-summary', type: 'whatsapp_summary' },
            { label: t('whatsapp'), url: config.whatsapp, type: 'whatsapp' }
          ]);
        })
        .catch(function () {
          button.disabled = false;
          button.textContent = t('handover_submit');
          addMessage(t('send_failed'), 'bot');
        });
    });

    messagesEl.appendChild(wrap);
    scrollDown();
  }

  function showLeadForm(prefill) {
    var existing = messagesEl.querySelector('.tcb-lead');
    if (existing) {
      var existingMessage = existing.querySelector('[name="message"]');
      if (prefill && existingMessage && !existingMessage.value) existingMessage.value = prefill;
      existing.scrollIntoView({ behavior: 'smooth', block: 'end' });
      return;
    }

    var wrap = document.createElement('div');
    wrap.className = 'tcb-lead';
    wrap.innerHTML =
      '<h4>' + escapeHtml(t('lead_title')) + '</h4>' +
      '<p>' + escapeHtml(t('lead_intro')) + '</p>' +
      '<label class="tcb-sr-only" for="tcb-lead-name">' + escapeHtml(t('lead_name')) + '</label>' +
      '<input type="text" id="tcb-lead-name" name="name" placeholder="' + escapeHtml(t('lead_name')) + '" autocomplete="name">' +
      '<label class="tcb-sr-only" for="tcb-lead-phone">' + escapeHtml(t('lead_phone')) + '</label>' +
      '<input type="tel" id="tcb-lead-phone" name="phone" placeholder="' + escapeHtml(t('lead_phone')) + '" autocomplete="tel">' +
      '<label class="tcb-sr-only" for="tcb-lead-email">' + escapeHtml(t('lead_email')) + '</label>' +
      '<input type="email" id="tcb-lead-email" name="email" placeholder="' + escapeHtml(t('lead_email')) + '" autocomplete="email">' +
      '<label class="tcb-sr-only" for="tcb-lead-message">' + escapeHtml(t('lead_message')) + '</label>' +
      '<textarea id="tcb-lead-message" name="message" rows="3" placeholder="' + escapeHtml(t('lead_message')) + '"></textarea>' +
      '<button type="button">' + escapeHtml(t('lead_send')) + '</button>';

    var button = wrap.querySelector('button');
    button.addEventListener('click', function () {
      var payload = {
        name: wrap.querySelector('[name="name"]').value.trim(),
        phone: wrap.querySelector('[name="phone"]').value.trim(),
        email: wrap.querySelector('[name="email"]').value.trim(),
        message: wrap.querySelector('[name="message"]').value.trim(),
        session_id: sessionId,
        page_url: window.location.href,
        qualification: qualificationAnswers,
        source: 'chatbot'
      };

      if (!payload.phone && !payload.email) {
        addMessage(t('lead_contact_required'), 'bot');
        return;
      }

      button.disabled = true;
      button.textContent = t('lead_sending');

      fetch(config.leadUrl, {
        method: 'POST',
        headers: headers(),
        body: JSON.stringify(payload)
      })
        .then(function (res) { return res.json(); })
        .then(function (json) {
          if (json && json.error) throw new Error(json.message || 'error');
          wrap.remove();
          addMessage(t('lead_thanks'), 'bot');
          addActions([{ label: t('whatsapp'), url: config.whatsapp, type: 'whatsapp' }]);
        })
        .catch(function () {
          button.disabled = false;
          button.textContent = t('lead_send');
          addMessage(t('send_failed'), 'bot');
        });
    });

    if (prefill) wrap.querySelector('[name="message"]').value = prefill;

    messagesEl.appendChild(wrap);
    scrollDown();
  }

  function showWelcome() {
    addMessage(t('welcome'), 'bot');
    addActions([
      { label: t('whatsapp'), url: config.whatsapp, type: 'whatsapp' },
      { label: t('book_call'), url: '#booking', type: 'booking' },
      { label: t('leave_details'), url: '#lead', type: 'lead' }
    ]);
  }

  function persistHistory() {
    if (!config.historyEnabled) return;
    try {
      window.localStorage.setItem('tcb-history-v1', JSON.stringify({
        history: history.slice(-40),
        qualificationAnswers: qualificationAnswers,
        qualificationDone: qualificationDone
      }));
    } catch (e) { /* storage unavailable */ }
  }

  function restoreHistory() {
    if (!config.historyEnabled) return false;
    try {
      var raw = window.localStorage.getItem('tcb-history-v1');
      if (!raw) return false;
      var data = JSON.parse(raw);
      if (!data || !Array.isArray(data.history) || !data.history.length) return false;
      history = data.history;
      qualificationAnswers = Array.isArray(data.qualificationAnswers) ? data.qualificationAnswers : [];
      qualificationDone = !!data.qualificationDone;
      return true;
    } catch (e) {
      return false;
    }
  }

  function clearChat() {
    history = [];
    qualificationAnswers = [];
    qualificationDone = false;
    lastBooking = null;
    try { window.localStorage.removeItem('tcb-history-v1'); } catch (e) { /* ignore */ }
    if (window.speechSynthesis) window.speechSynthesis.cancel();
    messagesEl.innerHTML = '';
    greeted = true;
    showWelcome();
    input.focus();
  }

  function openPanel() {
    panel.classList.add('tcb-open');
    panel.setAttribute('aria-hidden', 'false');
    launcher.style.display = 'none';
    launcher.setAttribute('aria-expanded', 'true');
    if (badge) badge.style.display = 'none';
    var teaser = root.querySelector('.tcb-teaser');
    if (teaser) teaser.hidden = true;
    if (!greeted) {
      greeted = true;
      setLang(lang);
      if (historyRestored && history.length) {
        history.forEach(function (turn) {
          addMessage(turn.text, turn.role === 'assistant' ? 'bot' : 'user');
        });
        addActions([
          { label: t('whatsapp'), url: config.whatsapp, type: 'whatsapp' },
          { label: t('book_call'), url: '#booking', type: 'booking' },
          { label: t('leave_details'), url: '#lead', type: 'lead' }
        ]);
      } else {
        showWelcome();
      }
    }
    setTimeout(function () { input.focus(); }, 80);
  }

  function closePanel() {
    panel.classList.remove('tcb-open');
    panel.setAttribute('aria-hidden', 'true');
    launcher.style.display = '';
    launcher.setAttribute('aria-expanded', 'false');
    launcher.focus();
  }

  launcher.addEventListener('click', openPanel);
  closeBtn.addEventListener('click', closePanel);
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    sendMessage(input.value);
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && panel.classList.contains('tcb-open')) closePanel();
  });

  function greetingMatches(pattern) {
    var href = window.location.href;
    var path = window.location.pathname;
    if (!pattern || pattern === '*') return true;
    if (pattern.indexOf('*') !== -1) {
      var regex = new RegExp('^' + pattern.split('*').map(function (part) {
        return part.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
      }).join('.*') + '$');
      return regex.test(href) || regex.test(path);
    }
    return href.indexOf(pattern) !== -1;
  }

  function scheduleGreetings() {
    var teaser = root.querySelector('.tcb-teaser');
    var teaserText = root.querySelector('.tcb-teaser-text');
    var teaserClose = root.querySelector('.tcb-teaser-close');
    if (!teaser) return;

    (config.greetings || []).forEach(function (greeting) {
      if (!greetingMatches(greeting.pattern)) return;

      var storageKey = 'tcb-greeted-' + greeting.id;
      try {
        if (window.sessionStorage.getItem(storageKey)) return;
      } catch (e) { /* session storage unavailable */ }

      var message = (greeting.messages || {})[lang] || (greeting.messages || {})[config.defaultLanguage] || '';
      if (!message) return;

      setTimeout(function () {
        try { window.sessionStorage.setItem(storageKey, '1'); } catch (e) { /* ignore */ }

        if (panel.classList.contains('tcb-open')) {
          addMessage(message, 'bot');
          return;
        }

        teaserText.textContent = message;
        teaser.hidden = false;
        if (badge) badge.style.display = 'flex';

        teaser.onclick = function () {
          teaser.hidden = true;
          openPanel();
          addMessage(message, 'bot');
        };
        teaser.onkeydown = function (event) {
          if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            teaser.hidden = true;
            openPanel();
            addMessage(message, 'bot');
          }
        };
        if (teaserClose) {
          teaserClose.onclick = function (event) {
            event.stopPropagation();
            teaser.hidden = true;
          };
        }
      }, Math.max(0, greeting.delay || 0) * 1000);
    });
  }

  var speakEnabled = !!config.voiceOutputEnabled;

  function speakAnswer(text) {
    if (!speakEnabled || !window.speechSynthesis) return;
    var clean = String(text || '')
      .replace(/\*\*/g, '')
      .replace(/https?:\/\/\S+/g, '')
      .replace(/\s+/g, ' ')
      .trim();
    if (!clean) return;
    window.speechSynthesis.cancel();
    var utterance = new SpeechSynthesisUtterance(clean.slice(0, 600));
    utterance.lang = speechLang();
    window.speechSynthesis.speak(utterance);
  }

  function speechLang() {
    var map = { en: 'en-US', ar: 'ar-SA', ur: 'ur-PK', fr: 'fr-FR', de: 'de-DE', es: 'es-ES', hi: 'hi-IN', ml: 'ml-IN', zh_CN: 'zh-CN', ko: 'ko-KR', ja: 'ja-JP' };
    return map[lang] || lang || 'en-US';
  }

  function initVoice() {
    var micBtn = root.querySelector('.tcb-mic');
    var voiceToggle = root.querySelector('.tcb-voice-toggle');
    var clearBtn = root.querySelector('.tcb-clear');

    if (clearBtn && config.historyEnabled) {
      clearBtn.hidden = false;
      clearBtn.setAttribute('aria-label', t('clear_chat'));
      clearBtn.addEventListener('click', clearChat);
    }

    if (voiceToggle && window.speechSynthesis) {
      voiceToggle.hidden = false;
      voiceToggle.setAttribute('aria-label', t('voice_speak'));
      voiceToggle.setAttribute('aria-pressed', speakEnabled ? 'true' : 'false');
      voiceToggle.classList.toggle('tcb-voice-on', speakEnabled);
      voiceToggle.addEventListener('click', function () {
        speakEnabled = !speakEnabled;
        voiceToggle.setAttribute('aria-pressed', speakEnabled ? 'true' : 'false');
        voiceToggle.classList.toggle('tcb-voice-on', speakEnabled);
        if (!speakEnabled) window.speechSynthesis.cancel();
      });
    }

    var Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!micBtn || !config.voiceInputEnabled || !Recognition) return;

    micBtn.hidden = false;
    micBtn.setAttribute('aria-label', t('voice_start'));

    var recognition = null;
    var listening = false;

    micBtn.addEventListener('click', function () {
      if (listening && recognition) {
        recognition.stop();
        return;
      }

      recognition = new Recognition();
      recognition.lang = speechLang();
      recognition.interimResults = true;
      recognition.maxAlternatives = 1;

      recognition.onstart = function () {
        listening = true;
        micBtn.setAttribute('aria-pressed', 'true');
        micBtn.setAttribute('aria-label', t('voice_stop'));
        micBtn.classList.add('tcb-mic-on');
        input.placeholder = t('voice_listening');
      };

      recognition.onresult = function (event) {
        var interim = '';
        var finalText = '';
        for (var i = event.resultIndex; i < event.results.length; i++) {
          if (event.results[i].isFinal) finalText += event.results[i][0].transcript;
          else interim += event.results[i][0].transcript;
        }
        input.value = finalText || interim;
        if (finalText.trim()) {
          recognition.stop();
          sendMessage(finalText.trim());
        }
      };

      recognition.onerror = function (event) {
        if (event.error === 'not-allowed' || event.error === 'service-not-allowed') {
          addMessage(t('voice_unsupported'), 'bot');
        }
      };

      recognition.onend = function () {
        listening = false;
        micBtn.setAttribute('aria-pressed', 'false');
        micBtn.setAttribute('aria-label', t('voice_start'));
        micBtn.classList.remove('tcb-mic-on');
        input.placeholder = t('placeholder');
      };

      try {
        recognition.start();
      } catch (e) {
        addMessage(t('voice_unsupported'), 'bot');
      }
    });
  }

  panel.addEventListener('keydown', function (event) {
    if (event.key !== 'Tab' || !panel.classList.contains('tcb-open')) return;
    var focusable = panel.querySelectorAll('button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])');
    var visible = [];
    focusable.forEach(function (el) {
      if (el.offsetParent !== null || el === document.activeElement) visible.push(el);
    });
    if (!visible.length) return;
    var first = visible[0];
    var last = visible[visible.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  });

  buildLangSwitcher();
  setLang(lang);
  historyRestored = restoreHistory();
  initVoice();
  scheduleGreetings();
  setTimeout(function () {
    if (badge && !greeted) badge.style.display = 'flex';
  }, 2500);
})();
