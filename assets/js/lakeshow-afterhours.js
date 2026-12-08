/* The homepage only uses the existing Arena FX API and media already in your project. */
(() => {
  'use strict';
  document.querySelectorAll('.ls-page [data-ls-sound]').forEach((button) => {
    button.addEventListener('click', () => {
      const kind = button.dataset.lsSound;
      if (kind && window.LakersArena?.play) window.LakersArena.play(kind);
    });
  });
  document.querySelector('[data-ls-music]')?.addEventListener('click', () => {
    const existing = document.querySelector('[data-arena-intro]');
    if (existing) existing.click();
  });
  document.querySelector('[data-ls-open-controls]')?.addEventListener('click', () => {
    const launcher = document.querySelector('.arena-launcher');
    if (!launcher) return;
    if (launcher.getAttribute('aria-expanded') !== 'true') launcher.click();
    launcher.focus();
  });
  document.querySelector('[data-ls-celebrate]')?.addEventListener('click', () => {
    if (window.LakersArena?.celebrate) window.LakersArena.celebrate();
    if (window.LakersArena?.play) window.LakersArena.play('crowd');
  });
  // Avoid multiple videos (and soundtracks) playing at the same time.
  const videos = document.querySelectorAll('.ls-vault-grid video');
  videos.forEach((video) => {
    video.addEventListener('play', () => {
      videos.forEach((other) => { if (other !== video) other.pause(); });
    });
  });
})();
