LAKERS ARENA - INSTANT SOUND + DUNK FIX
======================================

WHY IT WAS BROKEN:
The prior dunk-impact.mp3 was extracted from the START of your video and contained
more than FIVE SECONDS OF SILENCE before any sound. The JS also created a new
Audio object each time you clicked, which could add playback latency.

WHAT'S FIXED:
- dunk-impact.mp3 is now a purpose-built 1.3-second rim slam: whoosh, ball impact,
  metal-rim clang, and net rustle. This new sound is SYNTHESIZED, not a recorded NBA dunk.
  (Your original uploaded video is untouched.)
- basketball-swish.mp3 now starts immediately and runs less than a second.
- arena-crowd.mp3 is a short, cropped version of your previously uploaded recording.
- The same buttons preload/decode audio once and play it via Web Audio for low latency.
- The Game Call attribution remains accurate and unverified, as before.

INSTALL:
1. Extract this ZIP.
2. Drag its assets folder into C:\xampp\htdocs\lakersstore\
3. Approve folder merge / replacement for the FOUR files inside assets.
4. In C:\xampp\htdocs\lakersstore\includes\footer.php change your existing
   <script defer src="assets/js/lakers-arena.js?v=5"></script>
   to:
   <script defer src="assets/js/lakers-arena.js?v=6"></script>
   Do NOT add a second script tag. If yours uses v=1, use v=6 instead.
5. Save, reload the homepage with Ctrl+F5, click Sound On, then Dunk.

Files this patch replaces ONLY:
assets/js/lakers-arena.js
assets/media/dunk-impact.mp3
assets/media/basketball-swish.mp3
assets/media/arena-crowd.mp3

It does not replace index.php, footer.php, header.php, games, orders, tickets,
or the database. You manually update the footer cache version as noted above.
