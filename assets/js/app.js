/* Engine Empire — vanilla JS, no build step */
(() => {
  'use strict';
  const E = window.EE = window.EE || {};
  const $ = (s, r = document) => r.querySelector(s);
  const csrf = $('meta[name="csrf"]')?.content || '';
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  // Light / dark theme
  document.addEventListener('click', e => {
    if (!e.target.closest('[data-theme-toggle]')) return;
    const root = document.documentElement;
    const dark = root.dataset.theme ? root.dataset.theme === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches;
    root.dataset.theme = dark ? 'light' : 'dark';
    try { localStorage.setItem('ee-theme', root.dataset.theme); } catch (_) {}
  });

  // Mobile menu
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-menu]');
    if (!b) return;
    const open = $('#nav')?.classList.toggle('open');
    b.setAttribute('aria-expanded', open ? 'true' : 'false');
  });

  // Product gallery (thumbnails swap the main photo or video)
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-gi]'); if (!b) return;
    const gal = b.closest('.pd-gal'), items = JSON.parse(gal.dataset.gal), it = items[+b.dataset.gi];
    gal.querySelector('.pd-main').innerHTML = it.t === 'img'
      ? `<img src="${esc(it.src)}" alt="${esc(gal.dataset.title)}">`
      : `<video src="${esc(it.src)}" poster="${esc(it.th)}" controls playsinline autoplay></video>`;
    gal.querySelectorAll('[data-gi]').forEach(x => x.classList.toggle('on', x === b));
  });


  // ---- Ads & analytics (SEODNA §3) ----
  // Remember where a visitor came from (Google Ads click IDs, UTM tags, first page, referrer) for 90 days,
  // so the lead saved in admin shows "Google Ads" and can later be matched to a sale in Google Ads.
  const SRC_KEY = 'ee-src';
  const readSrc = () => { try { const s = JSON.parse(localStorage.getItem(SRC_KEY) || 'null'); return s && s.exp > Date.now() ? s : null; } catch (_) { return null; } };
  (() => {
    const q = new URLSearchParams(location.search), keys = ['gclid', 'gbraid', 'wbraid', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term'];
    const fresh = keys.some(k => q.get(k));
    const ext = document.referrer && !document.referrer.startsWith(location.origin);
    if (!fresh && (readSrc() || !ext)) return; // keep the paid click we already have
    const s = { exp: Date.now() + 90 * 864e5, landing: location.pathname, ref: ext ? document.referrer.split('?')[0] : '' };
    keys.forEach(k => { if (q.get(k)) s[k] = q.get(k).slice(0, 200); });
    try { localStorage.setItem(SRC_KEY, JSON.stringify(s)); } catch (_) {}
  })();
  E.leadSource = () => { const s = readSrc() || { landing: location.pathname, ref: document.referrer ? document.referrer.split('?')[0] : '' }; const o = { ...s }; delete o.exp; return JSON.stringify(o); };

  const T = E.track || null;
  const gt = (...a) => { if (typeof window.gtag === 'function') window.gtag(...a); };
  // A conversion in Google Ads (when its label is set) plus the same key event in GA4.
  E.convert = (kind, gaEvent, extra = {}) => {
    if (!T) return;
    gt('event', gaEvent, extra);
    const label = T.labels && T.labels[kind];
    if (T.ads && label) gt('event', 'conversion', { send_to: `${T.ads}/${label}`, ...extra });
  };

  // Thank-you page: the quote form lead, counted once per reference
  if (E.pendingLead) {
    const L = E.pendingLead;
    if (L.user && Object.keys(L.user).length) gt('set', 'user_data', L.user);
    E.convert('lead', 'generate_lead', { value: T ? T.leadValue : 0, currency: 'ZAR', transaction_id: L.ref });
  }

  // Cookie bar: Consent Mode v2 starts denied (see includes/tracking.php)
  const bar = $('[data-consent]');
  if (bar) {
    let choice = null; try { choice = localStorage.getItem('ee-consent'); } catch (_) {}
    if (!choice) bar.hidden = false;
    const set = yes => {
      try { localStorage.setItem('ee-consent', yes ? 'yes' : 'no'); } catch (_) {}
      const v = yes ? 'granted' : 'denied';
      gt('consent', 'update', { ad_storage: v, ad_user_data: v, ad_personalization: v, analytics_storage: v });
      bar.hidden = true;
    };
    bar.addEventListener('click', e => { if (e.target.closest('[data-consent-yes]')) set(true); else if (e.target.closest('[data-consent-no]')) set(false); });
  }

  // Phone and WhatsApp taps count as leads too
  document.addEventListener('click', e => {
    const a = e.target.closest('a[href]'); if (!a) return;
    const h = a.getAttribute('href');
    if (h.startsWith('tel:')) E.convert('call', 'call_click', { link_url: h });
    else if (/wa\.me|whatsapp\.com/.test(h)) E.convert('whatsapp', 'whatsapp_click', { page_path: location.pathname });
  });

  // Quote / enquiry forms
  document.querySelectorAll('form[data-enquiry]').forEach(form => {
    const err = $('[data-error]', form), done = $('[data-done]', form), btn = $('button[type=submit]', form);
    form.addEventListener('submit', async ev => {
      ev.preventDefault();
      err.hidden = true;
      const d = new FormData(form);
      if (!String(d.get('name')).trim() || String(d.get('phone')).replace(/\D/g, '').length < 9) { err.textContent = 'Please give your name and a valid cell number.'; err.hidden = false; return; }
      if (!d.get('consent')) { err.textContent = 'Please tick the box so we may contact you.'; err.hidden = false; return; }
      d.set('src', E.leadSource());
      btn.disabled = true;
      try {
        const r = await fetch((E.base || '') + '/ajax/enquiry.php', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf, 'Accept': 'application/json' }, body: new URLSearchParams(d) });
        const j = await r.json().catch(() => null);
        if (!j) throw new Error('The connection dropped. Please try again.');
        if (!j.ok) throw new Error(j.error || 'Something went wrong.');
        if (j.next) { location.href = j.next; return; }
        form.querySelectorAll('.field,.row2,.check,.sub,button[type=submit]').forEach(x => x.hidden = true);
        done.innerHTML = `Thank you! Your request <b>${esc(j.ref)}</b> is in. We will send your quote shortly.` +
          (j.whatsapp ? ` <a class="btn btn-wa btn-sm" style="margin-top:10px" href="${esc(j.whatsapp)}" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> Message us on WhatsApp</a>` : '');
        done.hidden = false;
      } catch (x) {
        err.textContent = x.message; err.hidden = false; btn.disabled = false;
      }
    });
  });
})();
