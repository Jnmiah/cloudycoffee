LAKERS ARENA: REAL-SOURCE DUNK SOUND UPGRADE
================================================
This package replaces the synthetic dunk impact with a new short audio
mix taken from your uploaded Top 10 Lakers Playoff Highlights and NBA
dunk sound effects videos. It uses real game-recording audio, plus a
subtle editing effect. This is an edited sound mix, not a claim that a
specific dunk's raw rim audio is isolated.

INSTALL
1. Make a backup copy of assets/media/dunk-impact.mp3 (optional).
2. Copy the 'assets' folder into C:\xampp\htdocs\lakersstore and
   allow folder merge and replacement of the two changed files.
3. In your existing index.php, find the ONE script line that loads
   assets/js/lakers-arena.js; change its URL to:
   <script defer src="assets/js/lakers-arena.js?v=7"></script>
4. Save. Reload http://localhost/lakersstore/index.php with Ctrl+F5.
5. Turn Sound On; click Dunk.

ALTERNATE CHOICES (if you prefer a different vibe)
- dunk-impact.mp3 = DEFAULT, game audio + subtle impact layer.
- dunk-impact-live.mp3 = raw short Lakers highlight game audio.
- dunk-impact-edit.mp3 = edited dunk-effect montage snippet.
To try an alternate, copy its contents over dunk-impact.mp3 in the same
assets/media folder. Then change both '?v=7' occurrences in
assets/js/lakers-arena.js to '?v=8', etc., and bump the script URL in
index.php to match, OR disable cache in Chrome DevTools and hard refresh.

The extra alternate files are optional and not called by the webpage.
Other sound effects, videos, PHP files, tickets/orders and MySQL are unchanged.
