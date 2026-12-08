/* LakeShow merchandise demo checkout: confirms DB write before celebrating.
   Uses click-activated AudioContext so Chrome can play sounds before redirect.
   Without JavaScript, the existing form still makes a normal POST. */
(() => {
  'use strict';
  if (window.__lakersMerchCheckoutLoaded) return;
  window.__lakersMerchCheckoutLoaded = true;

  const forms = [...document.querySelectorAll('form[action]')].filter(form => {
    try {
      return new URL(form.action, location.href).pathname.endsWith('/buy-product.php') &&
        form.method.toLowerCase() === 'post';
    } catch (_) { return false; }
  });
  if (!forms.length || typeof fetch !== 'function') return;

  const AudioContextClass = window.AudioContext || window.webkitAudioContext;
  let context = null;
  const buffers = {};
  const loads = [];
  const files = {
    swish: 'assets/media/basketball-swish.mp3?v=9',
    crowd: 'assets/media/arena-crowd.mp3?v=9'
  };

  if (AudioContextClass) {
    try {
      context = new AudioContextClass({ latencyHint: 'interactive' });
      for (const [name, path] of Object.entries(files)) {
        loads.push(fetch(path, { cache: 'force-cache' })
          .then(response => {
            if (!response.ok) throw new Error('Missing sound: ' + path);
            return response.arrayBuffer();
          })
          .then(bytes => context.decodeAudioData(bytes))
          .then(buffer => { buffers[name] = buffer; })
          .catch(error => console.warn('[Lakers Merch]', error.message)));
      }
    } catch (error) { console.warn('[Lakers Merch] Audio unavailable', error); }
  }

  const preference = document.createElement('label');
  preference.style.cssText = 'display:inline-flex;align-items:center;gap:8px;padding:10px 14px;margin:12px 0 20px;border:1px solid #e4d3f0;border-radius:10px;background:#fff;color:#552583;font-weight:800;font-size:.9rem;cursor:pointer;';
  const checkbox = document.createElement('input');
  checkbox.type = 'checkbox';
  checkbox.checked = true;
  checkbox.setAttribute('aria-label', 'Play sounds after demo merchandise purchases');
  preference.append(checkbox, document.createTextNode('🔊 Purchase celebration sounds'));
  const heading = document.querySelector('.page-heading');
  if (heading) {
    heading.appendChild(preference);
  } else {
    const firstForm = forms[0];
    firstForm.parentNode.insertBefore(preference, firstForm);
  }

  const css = document.createElement('style');
  css.textContent = `
    .merch-purchase-overlay { position: fixed; inset:0; z-index:9999; display:grid; place-items:center;
      overflow:hidden; padding:22px; background:rgba(30,10,45,.91); text-align:center; color:#fff; }
    .merch-purchase-overlay-message { z-index:1; animation: merch-checkout-pop .5s both; }
    .merch-purchase-overlay-message strong { display:block; color:#fdb927; font-size:clamp(2rem,6vw,4rem); line-height:1.15; }
    .merch-purchase-overlay-message p { margin:16px auto; color:white; font-size:1.1rem; }
    .merch-purchase-overlay-icon { display:block; margin-bottom:16px; font-size:4.4rem; }
    .merch-purchase-confetti { position:absolute; top:-24px; width:11px; height:18px;
      animation: merch-checkout-fall 2.5s linear forwards; }
    @keyframes merch-checkout-pop { from { opacity:0; transform:scale(.72) } to {opacity:1;transform:scale(1)} }
    @keyframes merch-checkout-fall { to { transform:translateY(110vh) rotate(650deg); opacity:0 } }
    .merch-buy-feedback { position:fixed; bottom:20px; left:50%; transform:translateX(-50%); z-index:10000;
      max-width:min(90vw,550px); padding:16px 22px; border-radius:12px; background:#552583; color:#fff;
      font-weight:800; box-shadow:0 15px 40px #0004; text-align:center; }
    .merch-buy-feedback.is-error { background:#7e1e37; }
    .merch-buy-feedback a { color:#fff; text-decoration:underline; }
    @media (prefers-reduced-motion: reduce) { .merch-purchase-overlay-message, .merch-purchase-confetti {animation:none} .merch-purchase-confetti{display:none} }
  `;
  document.head.appendChild(css);

  let purchaseInProgress = false;
  let status = null;
  const wait = ms => new Promise(resolve => setTimeout(resolve, ms));
  function setStatus(message, error = false) {
    if (!status) {
      status = document.createElement('div');
      status.className = 'merch-buy-feedback';
      status.setAttribute('role', 'status');
      status.setAttribute('aria-live', 'polite');
      document.body.appendChild(status);
    }
    status.textContent = message;
    status.classList.toggle('is-error', error);
    if (error) {
      status.append(document.createElement('br'));
      const link = document.createElement('a');
      link.href = 'orders.php';
      link.textContent = 'Check My Orders →';
      status.append(link);
    }
  }

  function showCelebration() {
    const overlay = document.createElement('div');
    overlay.className = 'merch-purchase-overlay';
    overlay.innerHTML = '<div class="merch-purchase-overlay-message">'
      + '<span class="merch-purchase-overlay-icon" aria-hidden="true">🏆</span>'
      + '<strong>LAKESHOW ORDER SECURED!</strong>'
      + '<p>Your merchandise is in the collection! 💜💛</p></div>';
    document.body.appendChild(overlay);
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      const colors = ['#fdb927', '#552583', '#fff'];
      for (let i = 0; i < 50; i++) {
        const bit = document.createElement('span');
        bit.className = 'merch-purchase-confetti';
        bit.style.left = Math.random() * 100 + 'vw';
        bit.style.backgroundColor = colors[i % colors.length];
        bit.style.animationDelay = Math.random() * .35 + 's';
        overlay.appendChild(bit);
      }
    }
  }

  function playBuffer(buffer, at, volume) {
    if (!context || !buffer) return;
    const source = context.createBufferSource();
    const gain = context.createGain();
    source.buffer = buffer;
    gain.gain.value = volume;
    source.connect(gain).connect(context.destination);
    source.start(at);
    source.addEventListener('ended', () => { source.disconnect(); gain.disconnect(); }, { once: true });
  }

  async function playSuccess(unlocked) {
    if (!context || !unlocked) return;
    try {
      await unlocked;
      if (context.state !== 'running') return;
      await Promise.race([Promise.all(loads), wait(900)]);
      const now = context.currentTime + .03;
      if (buffers.swish) playBuffer(buffers.swish, now, .7);
      if (buffers.crowd) playBuffer(buffers.crowd, now + .5, .8);
    } catch (error) { console.warn('[Lakers Merch] Playback blocked', error); }
  }

  for (const form of forms) {
    form.addEventListener('submit', async event => {
      event.preventDefault();
      if (purchaseInProgress) return;
      purchaseInProgress = true;
      const playSound = checkbox.checked;
      const unlocked = playSound && context ? context.resume().catch(() => {}) : null;
      for (const button of forms.flatMap(f => [...f.querySelectorAll('[type="submit"]')])) {
        button.disabled = true;
      }
      setStatus('Recording your Lakers demo order…');
      try {
        const response = await fetch(form.action, {
          method: 'POST',
          credentials: 'same-origin',
          body: new FormData(form),
          headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!response.ok || !(response.headers.get('Content-Type') || '').includes('application/json')) {
          throw new Error('The server did not confirm the demo order.');
        }
        const payload = await response.json();
        if (!payload || payload.ok !== true || payload.redirect !== 'buy-product.php?success=1') {
          throw new Error('Unexpected confirmation.');
        }
        // Only celebrate after the server confirms it recorded the order.
        setStatus('Order recorded! Enjoy the LakeShow celebration.');
        showCelebration();
        if (playSound) await playSuccess(unlocked);
        await wait(2200);
        window.location.assign(payload.redirect);
      } catch (error) {
        console.error('[Lakers Merch]', error);
        // Don't resubmit after an uncertain network response; it could duplicate the order.
        setStatus('Could not confirm the order. Check My Orders before trying again.', true);
      }
    });
  }
})();
