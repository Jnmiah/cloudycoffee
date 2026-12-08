/* Lakers demo ticket checkout: confirms DB write before the arena celebration.
   AudioContext is unlocked by the Buy Ticket click on the SAME page.
   If JavaScript is unavailable, the original POST/redirect still works. */
(() => {
  'use strict';

  const forms = Array.from(document.querySelectorAll('.ticket-page .ticket-buy-form'));
  if (!forms.length || typeof fetch !== 'function') return;

  const AudioContextClass = window.AudioContext || window.webkitAudioContext;
  const soundChoice = document.getElementById('ticket-auto-sound');
  const files = {
    swish: 'assets/media/basketball-swish.mp3?v=8',
    crowd: 'assets/media/arena-crowd.mp3?v=8'
  };
  let audioContext = null;
  const audioBuffers = {};
  const loads = [];
  let purchaseInProgress = false;

  // Preload and decode short effects. Browsers normally keep the context
  // suspended until the user clicks Buy Ticket.
  if (AudioContextClass) {
    try {
      audioContext = new AudioContextClass({ latencyHint: 'interactive' });
      for (const [kind, path] of Object.entries(files)) {
        loads.push(
          fetch(path, { cache: 'force-cache' })
            .then(response => {
              if (!response.ok) throw new Error('Missing ' + path);
              return response.arrayBuffer();
            })
            .then(bytes => audioContext.decodeAudioData(bytes))
            .then(buffer => { audioBuffers[kind] = buffer; })
            .catch(error => console.warn('[Lakers Tickets] Audio:', error.message))
        );
      }
    } catch (error) {
      console.warn('[Lakers Tickets] Audio setup unavailable:', error);
    }
  }

  function setStatus(message, error = false) {
    let status = document.getElementById('ticket-buy-feedback');
    if (!status) {
      status = document.createElement('div');
      status.id = 'ticket-buy-feedback';
      status.className = 'ticket-buy-feedback';
      status.setAttribute('role', 'status');
      status.setAttribute('aria-live', 'polite');
      document.body.appendChild(status);
    }
    status.textContent = message;
    status.classList.toggle('is-error', error);
    if (error) {
      const link = document.createElement('a');
      link.href = 'tickets.php';
      link.textContent = 'Check My Tickets →';
      status.appendChild(document.createElement('br'));
      status.appendChild(link);
    }
  }

  function celebrationOverlay() {
    const overlay = document.createElement('div');
    overlay.className = 'ticket-purchase-overlay';
    overlay.innerHTML = '<div class="ticket-purchase-overlay-message">'
      + '<span class="ticket-purchase-overlay-icon" aria-hidden="true">🏆</span>'
      + '<strong>TICKET SECURED!</strong>'
      + "<p>You're going to the LakeShow! 🏀</p>"
      + '</div>';
    document.body.appendChild(overlay);

    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      const colors = ['#fdb927', '#552583', '#ffffff'];
      for (let i = 0; i < 42; i++) {
        const bit = document.createElement('span');
        bit.className = 'ticket-purchase-confetti';
        bit.style.left = (Math.random() * 100) + 'vw';
        bit.style.animationDelay = (Math.random() * .35) + 's';
        bit.style.background = colors[i % colors.length];
        overlay.appendChild(bit);
      }
    }
  }

  function playBuffer(buffer, atTime, volume) {
    if (!audioContext || !buffer) return;
    const source = audioContext.createBufferSource();
    const gain = audioContext.createGain();
    source.buffer = buffer;
    gain.gain.value = volume;
    source.connect(gain).connect(audioContext.destination);
    source.start(atTime);
    source.addEventListener('ended', () => {
      source.disconnect();
      gain.disconnect();
    }, { once: true });
  }

  function wait(milliseconds) {
    return new Promise(resolve => setTimeout(resolve, milliseconds));
  }

  async function playPurchaseCheer(unlocked) {
    if (!audioContext || !unlocked) return;
    try {
      await unlocked; // resume() was initiated during the original click
      if (audioContext.state !== 'running') return;
      await Promise.race([Promise.all(loads), wait(900)]);
      const swish = audioBuffers.swish;
      const crowd = audioBuffers.crowd;
      if (!swish && !crowd) return;
      const now = audioContext.currentTime + .03;
      if (swish) playBuffer(swish, now, .8);
      const crowdDelay = swish ? Math.max(.45, swish.duration - .05) : 0;
      if (crowd) playBuffer(crowd, now + crowdDelay, .85);
      const timeToHear = crowd
        ? crowdDelay + Math.min(crowd.duration, 2.4)
        : Math.min(swish.duration, 1.3);
      await wait(Math.min(3400, Math.max(1200, timeToHear * 1000)));
    } catch (error) {
      console.warn('[Lakers Tickets] Sound not permitted:', error);
    }
  }

  for (const form of forms) {
    form.addEventListener('submit', async event => {
      event.preventDefault();
      if (purchaseInProgress) return;
      purchaseInProgress = true;

      // Critical: resume the audio context NOW, inside the user's click/submit
      // activation, not on the destination page and not after awaiting the POST.
      const playSound = !soundChoice || soundChoice.checked;
      const unlocked = playSound && audioContext
        ? audioContext.resume().catch(() => {})
        : null;
      const formData = new FormData(form);
      for (const button of document.querySelectorAll('.ticket-buy-form button[type="submit"]')) {
        button.disabled = true;
        button.setAttribute('aria-disabled', 'true');
      }
      setStatus('Recording your demo ticket…');

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          credentials: 'same-origin',
          redirect: 'follow',
          body: formData,
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          }
        });
        const contentType = response.headers.get('Content-Type') || '';
        if (!response.ok || !contentType.includes('application/json')) {
          throw new Error('The server did not confirm the purchase.');
        }
        const data = await response.json();
        if (!data || data.ok !== true || data.redirect !== 'buy-ticket.php?success=1') {
          throw new Error('Unexpected purchase response.');
        }

        // The database insert has already succeeded at this point.
        celebrationOverlay();
        setStatus('Ticket confirmed! Enjoy the arena celebration.');
        if (playSound) {
          await playPurchaseCheer(unlocked);
        } else {
          await wait(900);
        }
        window.location.assign(data.redirect);
      } catch (error) {
        console.error('[Lakers Tickets]', error);
        // Never re-POST automatically after an ambiguous network failure:
        // the database might already contain the ticket.
        setStatus('Could not confirm this purchase. Check My Tickets before trying again.', true);
      }
    });
  }
})();
