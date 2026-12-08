/* Lakers Arena FX: independent front-end enhancement, no database changes. */
(() => {
  'use strict';
  if (window.LakersArena) return;

  // Load our add-on stylesheet from the document head; leave style.css alone.
  const addonStyle = document.createElement('link');
  addonStyle.rel = 'stylesheet';
  addonStyle.href = 'assets/css/lakers-arena.css?v=5';
  document.head.appendChild(addonStyle);

  const reducedMotion = window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const AudioContextClass = window.AudioContext || window.webkitAudioContext;
  let audioContext = null;
  let soundEnabled = false;
  let activeSource = null;
  let activeHtmlClip = null;
  const decodedClips = new Map();
  const realClips = {
    swish: 'assets/media/basketball-swish.mp3',
    dunk: 'assets/media/dunk-impact.mp3',
    crowd: 'assets/media/arena-crowd.mp3',
    chick: 'assets/media/chick-hearn.mp3'
  };

  const root = document.createElement('div');
  root.className = 'lakers-arena-ui';
  root.innerHTML = `
    <button type="button" class="arena-launcher" aria-expanded="false"
            aria-controls="arena-effects-panel">🏀 Arena FX</button>
    <section id="arena-effects-panel" class="arena-panel" hidden
             aria-label="Lakers arena experience">
      <div class="arena-panel-heading">
        <strong>🏆 LAKERS ARENA</strong>
        <span>Optional sounds and celebrations</span>
      </div>
      <button type="button" class="arena-sound-toggle" aria-pressed="false">🔇 Sound Off</button>
      <div class="arena-button-grid">
        <button type="button" data-arena-sound="swish">🏀 Swish</button>
        <button type="button" data-arena-sound="dunk">💥 Dunk</button>
        <button type="button" data-arena-sound="crowd">🙌 Crowd</button>
        <button type="button" data-arena-sound="chick">🎙️ Game Call</button>
        <button type="button" data-arena-celebrate>✨ Celebrate</button>
        <button type="button" data-arena-intro>🎵 Arena Music</button>
      </div>
      <a href="legends.php" class="arena-legends-link">🎙️ Lakers Legends & Interviews ↗</a>
      <p class="arena-panel-note">Your uploaded audio plays when available. Click a button to hear a sample. The Game Call is from the uploaded 2002 WCF broadcast; commentator attribution is not verified. Sounds never play automatically.</p>
    </section>`;
  document.body.appendChild(root);

  const launcher = root.querySelector('.arena-launcher');
  const panel = root.querySelector('.arena-panel');
  const toggle = root.querySelector('.arena-sound-toggle');
  launcher.addEventListener('click', () => {
    panel.hidden = !panel.hidden;
    launcher.setAttribute('aria-expanded', String(!panel.hidden));
  });

  function updateSoundToggle() {
    toggle.textContent = soundEnabled ? '🔊 Sound On' : '🔇 Sound Off';
    toggle.setAttribute('aria-pressed', String(soundEnabled));
  }
  // Build the low-latency playback engine once, never a new media player on each click.
  function getAudioContext() {
    if (!AudioContextClass) return null;
    if (!audioContext) audioContext = new AudioContextClass({ latencyHint: 'interactive' });
    return audioContext;
  }

  async function ensureAudio() {
    const ctx = getAudioContext();
    if (!ctx) return null;
    if (ctx.state === 'suspended') await ctx.resume();
    return ctx;
  }

  // Decode the supplied sound files ahead of time for instantaneous button response.
  // Version parameter also prevents stale, silent audio files from browser cache.
  function preloadArenaSounds() {
    const ctx = getAudioContext();
    if (!ctx) return;
    Object.entries(realClips).forEach(([kind, path]) => {
      fetch(path + '?v=7', { cache: 'force-cache' })
        .then(response => {
          if (!response.ok) throw new Error('Missing audio: ' + path);
          return response.arrayBuffer();
        })
        .then(bytes => ctx.decodeAudioData(bytes))
        .then(buffer => decodedClips.set(kind, buffer))
        .catch(error => console.warn('[Lakers Arena]', error.message));
    });
  }

  function stopCurrentEffect() {
    if (activeSource) {
      try { activeSource.stop(); } catch { /* already ended */ }
      activeSource = null;
    }
    if (activeHtmlClip) {
      activeHtmlClip.pause();
      activeHtmlClip = null;
    }
  }

  toggle.addEventListener('click', async () => {
    if (!AudioContextClass) {
      toggle.textContent = 'Audio unavailable in this browser';
      return;
    }
    soundEnabled = !soundEnabled;
    if (!soundEnabled) {
      stopCurrentEffect();
      introAudio.pause();
      introButton.textContent = '🎵 Arena Music';
    }
    updateSoundToggle();
    if (soundEnabled) {
      try { await ensureAudio(); playEffect('bounce'); }
      catch { soundEnabled = false; updateSoundToggle(); }
    }
  });

  // A short band-limited noise burst simulates net, crowd and rim textures.
  function noise(ctx, time, duration, frequency, peak) {
    const sampleCount = Math.max(1, Math.ceil(ctx.sampleRate * duration));
    const buffer = ctx.createBuffer(1, sampleCount, ctx.sampleRate);
    const samples = buffer.getChannelData(0);
    for (let i = 0; i < sampleCount; i++) samples[i] = (Math.random() * 2 - 1);
    const source = ctx.createBufferSource();
    source.buffer = buffer;
    const filter = ctx.createBiquadFilter();
    filter.type = 'bandpass';
    filter.frequency.value = frequency;
    filter.Q.value = 0.65;
    const amp = ctx.createGain();
    amp.gain.setValueAtTime(0.0001, time);
    amp.gain.exponentialRampToValueAtTime(peak, time + Math.min(0.05, duration / 4));
    amp.gain.exponentialRampToValueAtTime(0.0001, time + duration);
    source.connect(filter).connect(amp).connect(ctx.destination);
    source.start(time);
    source.stop(time + duration + 0.01);
  }

  function tone(ctx, time, frequency, targetFrequency, duration, peak, wave = 'sine') {
    const osc = ctx.createOscillator();
    osc.type = wave;
    const amp = ctx.createGain();
    osc.frequency.setValueAtTime(frequency, time);
    osc.frequency.exponentialRampToValueAtTime(targetFrequency, time + duration);
    amp.gain.setValueAtTime(0.0001, time);
    amp.gain.exponentialRampToValueAtTime(peak, time + 0.008);
    amp.gain.exponentialRampToValueAtTime(0.0001, time + duration);
    osc.connect(amp).connect(ctx.destination);
    osc.start(time);
    osc.stop(time + duration + 0.01);
  }

  function playEffect(kind) {
    if (!soundEnabled || !audioContext) return;
    const ctx = audioContext;
    const t = ctx.currentTime + 0.015;
    if (kind === 'swish') {
      noise(ctx, t, 0.36, 3100, 0.15);
      noise(ctx, t + 0.10, 0.28, 1900, 0.08);
      tone(ctx, t, 280, 175, 0.18, 0.045);
    } else if (kind === 'dunk') {
      tone(ctx, t, 135, 66, 0.36, 0.36);
      tone(ctx, t + 0.028, 1150, 730, 0.21, 0.085, 'triangle');
      noise(ctx, t + 0.02, 0.31, 1400, 0.18);
      noise(ctx, t + 0.23, 0.9, 500, 0.06);
    } else if (kind === 'crowd') {
      noise(ctx, t, 1.6, 700, 0.13);
      noise(ctx, t + 0.24, 1.18, 1350, 0.06);
    } else if (kind === 'bounce') {
      tone(ctx, t, 170, 80, 0.21, 0.16);
    }
  }

  function requestEffect(kind) {
    if (!soundEnabled) {
      soundEnabled = true;
      updateSoundToggle();
    }
    const ctx = getAudioContext();
    if (!ctx) return;

    const begin = () => {
      if (!soundEnabled) return;
      stopCurrentEffect();
      const buffer = decodedClips.get(kind);
      if (buffer) {
        const source = ctx.createBufferSource();
        const volume = ctx.createGain();
        source.buffer = buffer;
        volume.gain.value = kind === 'chick' ? 0.78 : 0.88;
        source.connect(volume).connect(ctx.destination);
        source.start(ctx.currentTime);
        activeSource = source;
        source.onended = () => {
          if (activeSource === source) activeSource = null;
          source.disconnect();
          volume.disconnect();
        };
        return;
      }
      // Play synthesized impact immediately if the tiny media file is still loading.
      if (kind === 'swish' || kind === 'dunk' || kind === 'crowd') {
        playEffect(kind);
      } else if (realClips[kind]) {
        const player = new Audio(realClips[kind] + '?v=7');
        activeHtmlClip = player;
        player.volume = 0.75;
        player.play().catch(() => console.warn('[Lakers Arena] Audio not ready.'));
      }
    };
    if (ctx.state === 'running') begin();
    else ctx.resume().then(begin).catch(error => console.warn('[Lakers Arena]', error));
  }

  // Optional locally supplied, properly licensed arena music.
  const introAudio = new Audio('assets/media/lakers-intro.mp3');
  introAudio.preload = 'metadata';
  introAudio.volume = 0.45;
  introAudio.addEventListener('ended', () => {
    root.querySelector('[data-arena-intro]').textContent = '🎵 Arena Music';
  });
  const introButton = root.querySelector('[data-arena-intro]');
  introButton.addEventListener('click', async () => {
    if (!introAudio.paused) {
      introAudio.pause();
      introButton.textContent = '🎵 Arena Music';
      return;
    }
    try {
      await introAudio.play();
      introButton.textContent = '⏸ Pause Music';
    } catch {
      introButton.textContent = 'Add licensed lakers-intro.mp3';
      setTimeout(() => { introButton.textContent = '🎵 Arena Music'; }, 2700);
    }
  });

  root.addEventListener('click', (event) => {
    const soundButton = event.target.closest('[data-arena-sound]');
    if (soundButton) requestEffect(soundButton.dataset.arenaSound);
    if (event.target.closest('[data-arena-celebrate]')) celebrate();
  });

  function celebrate() {
    if (reducedMotion) return;
    const colors = ['#552583', '#FDB927', '#ffffff', '#9055b3'];
    for (let i = 0; i < 55; i++) {
      const piece = document.createElement('span');
      piece.className = 'arena-confetti';
      piece.style.left = `${Math.random() * 100}vw`;
      piece.style.backgroundColor = colors[i % colors.length];
      piece.style.animationDuration = `${2 + Math.random() * 1.7}s`;
      piece.style.animationDelay = `${Math.random() * 0.45}s`;
      piece.style.setProperty('--drift', `${(Math.random() - 0.5) * 220}px`);
      document.body.appendChild(piece);
      setTimeout(() => piece.remove(), 4400);
    }
  }

  // Gentle bouncing basketball accent on the HOME hero only.
  const homepageHero = document.querySelector('.lakers-hero');
  if (homepageHero) {
    const ball = document.createElement('span');
    ball.className = 'arena-floating-ball';
    ball.setAttribute('aria-hidden', 'true');
    ball.textContent = '🏀';
    homepageHero.appendChild(ball);
  }

  // Visual enhancements only; do not change checkout, forms or PHP routes.
  const pageCards = document.querySelectorAll(
    '.ticket-card, .shop-card, .order-card, .ticket-pass, .lakers-feature-card'
  );
  pageCards.forEach((card) => card.classList.add('arena-glow-card'));
  document.querySelectorAll('.lakers-hero, .page-heading').forEach((element) => {
    element.classList.add('arena-fade-in');
  });

  preloadArenaSounds();
  window.LakersArena = { play: requestEffect, celebrate };
})();
