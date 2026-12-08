/* LakeShow / NBA Live: real season schedule, dated league scores and conferences.
 * ESPN's publicly readable feeds are unofficial and can change or deny access.
 * Browser fetch means no PHP cURL setting, API key or MySQL schema changes.
 * Every displayed stat is returned by the feed; no fabricated fallback records.
 */
(() => {
  'use strict';

  const site = 'https://site.api.espn.com';
  const timezone = 'America/Los_Angeles';
  const defaults = [
    ['13','LAL','Los Angeles Lakers'], ['1','ATL','Atlanta Hawks'],
    ['2','BOS','Boston Celtics'], ['17','BKN','Brooklyn Nets'],
    ['30','CHA','Charlotte Hornets'], ['4','CHI','Chicago Bulls'],
    ['5','CLE','Cleveland Cavaliers'], ['6','DAL','Dallas Mavericks'],
    ['7','DEN','Denver Nuggets'], ['8','DET','Detroit Pistons'],
    ['9','GSW','Golden State Warriors'], ['10','HOU','Houston Rockets'],
    ['11','IND','Indiana Pacers'], ['12','LAC','LA Clippers'],
    ['14','MIA','Miami Heat'], ['15','MIL','Milwaukee Bucks'],
    ['16','MIN','Minnesota Timberwolves'], ['3','NOP','New Orleans Pelicans'],
    ['18','NY','New York Knicks'], ['25','OKC','Oklahoma City Thunder'],
    ['19','ORL','Orlando Magic'], ['20','PHI','Philadelphia 76ers'],
    ['21','PHX','Phoenix Suns'], ['22','POR','Portland Trail Blazers'],
    ['23','SAC','Sacramento Kings'], ['24','SAS','San Antonio Spurs'],
    ['28','TOR','Toronto Raptors'], ['26','UTA','Utah Jazz'],
    ['27','WAS','Washington Wizards'], ['29','MEM','Memphis Grizzlies']
  ];

  const qs = (s, node = document) => node.querySelector(s);
  const qsa = (s, node = document) => Array.from(node.querySelectorAll(s));
  const node = (tag, cls, text) => {
    const el = document.createElement(tag);
    if (cls) el.className = cls;
    if (text !== undefined && text !== null) el.textContent = String(text);
    return el;
  };
  const append = (parent, ...nodes) => { nodes.forEach(x => parent.appendChild(x)); return parent; };
  const now = () => new Date();

  function laParts(date = new Date()) {
    const format = new Intl.DateTimeFormat('en-US', {
      timeZone: timezone, year: 'numeric', month: '2-digit', day: '2-digit'
    });
    const parts = Object.fromEntries(format.formatToParts(date).map(x => [x.type, x.value]));
    return { year: +parts.year, month: +parts.month, day: +parts.day };
  }
  const fmtYmd = (p) => `${p.year}-${String(p.month).padStart(2, '0')}-${String(p.day).padStart(2, '0')}`;
  const laToday = () => fmtYmd(laParts());
  const season = (() => { const p = laParts(); return p.month >= 8 ? p.year + 1 : p.year; })();
  const seasonLabel = `${season-1}–${String(season).slice(-2)}`;
  const when = iso => {
    if (!iso) return 'TBD';
    const dt = new Date(iso);
    if (Number.isNaN(+dt)) return 'TBD';
    return new Intl.DateTimeFormat('en-US', {
      timeZone: timezone, weekday: 'short', month: 'short', day: 'numeric',
      hour: 'numeric', minute: '2-digit', timeZoneName: 'short'
    }).format(dt);
  };

  // Only ESPN's own CDN image URLs, and never raw HTML from the data source.
  function logoURL(team) {
    const address = team?.logo || team?.logos?.[0]?.href || '';
    try {
      const u = new URL(address);
      return u.protocol === 'https:' && /(^|\.)espncdn\.com$/i.test(u.hostname) ? address : '';
    } catch { return ''; }
  }
  function teamMark(team, size = 'sm') {
    const holder = node('span', `nba-team-logo nba-team-logo--${size}`);
    const url = logoURL(team);
    if (url) {
      const img = node('img');
      img.src = url;
      img.alt = '';
      img.loading = 'lazy';
      img.referrerPolicy = 'no-referrer';
      holder.appendChild(img);
    } else {
      holder.textContent = String(team?.abbreviation || 'NBA').slice(0, 3);
    }
    return holder;
  }
  function notice(holder, message, kind = 'info') {
    holder.replaceChildren(node('p', `nba-notice nba-notice--${kind}`, message));
  }
  function fromCache(key) {
    try {
      const item = JSON.parse(sessionStorage.getItem('lakeshow-nba:'+key));
      if (item && (Date.now() - item.time) < 5 * 60 * 1000) return item.data;
    } catch { /* private-mode storage disabled */ }
    return null;
  }
  function toCache(key, data) {
    try { sessionStorage.setItem('lakeshow-nba:'+key, JSON.stringify({time:Date.now(), data})); }
    catch { /* no storage needed */ }
  }
  async function getJson(path, options = {}) {
    // A live game cannot use the default five-minute schedule/standings cache.
    const saved = options.fresh ? null : fromCache(path);
    if (saved) return saved;
    const ctrl = new AbortController();
    const timer = setTimeout(() => ctrl.abort(), 14000);
    try {
      const response = await fetch(site + path, {signal:ctrl.signal, cache:'no-store'});
      if (!response.ok) throw Error(`Sports data service returned HTTP ${response.status}`);
      const data = await response.json();
      if (!data || typeof data !== 'object') throw Error('Unexpected sports data');
      if (!options.fresh) toCache(path, data);
      return data;
    } finally { clearTimeout(timer); }
  }

  function stat(entry, ...names) {
    const stats = entry?.stats || [];
    for (const name of names) {
      const found = stats.find(s => s.name?.toLowerCase() === name.toLowerCase() || s.abbreviation?.toLowerCase() === name.toLowerCase());
      if (found) return String(found.displayValue ?? found.value ?? '—');
    }
    return '—';
  }
  function setStamp(el) {
    if (el) el.textContent = `${seasonLabel} NBA data • Checked ${new Intl.DateTimeFormat('en-US', { timeZone: timezone, hour:'numeric', minute:'2-digit', timeZoneName:'short' }).format(now())} • ESPN feed`;
  }

  function parseGame(event, wantedId = '13') {
    const comp = event?.competitions?.[0];
    const players = Array.isArray(comp?.competitors) ? comp.competitors : [];
    if (players.length < 2) return null;
    let us = players.find(c => String(c.team?.id) === String(wantedId));
    if (!us && wantedId === '13') us = players.find(c => c.team?.abbreviation === 'LAL');
    if (!us) return null;
    const them = players.find(c => c !== us);
    if (!them) return null;
    const completed = Boolean(event?.status?.type?.completed ?? comp?.status?.type?.completed);
    const state = event?.status?.type?.state || comp?.status?.type?.state || 'pre';
    const stamp = Date.parse(event?.date || comp?.date || '');
    if (Number.isNaN(stamp)) return null;
    const venue = comp?.venue?.fullName || comp?.venue?.address?.city || 'Venue TBA';
    const usScore = String(us.score?.displayValue ?? us.score ?? '');
    const themScore = String(them.score?.displayValue ?? them.score ?? '');
    return {
      id: event.id, date: new Date(stamp), opponent:them.team || {},
      isHome: us.homeAway === 'home', completed, state,
      score: (usScore && themScore) ? `${usScore}–${themScore}` : '',
      result: completed && us.winner === true ? 'W' : completed && them.winner === true ? 'L' : '',
      venue, detail:comp?.status?.type?.shortDetail || event?.status?.type?.shortDetail || ''
    };
  }

  function matchupRow(g) {
    const row = node('article', 'nba-matchrow');
    const left = node('div', 'nba-matchrow__left');
    append(left, teamMark(g.opponent), (() => {
      const wrap = node('div');
      append(wrap, node('strong', '', `${g.isHome ? 'vs' : '@'} ${g.opponent.displayName || g.opponent.shortDisplayName || g.opponent.name || 'Opponent'}`), node('small', '', g.venue));
      return wrap;
    })());
    const right = node('div', 'nba-matchrow__right');
    append(right, node('span', 'nba-matchrow__date', when(g.date)));
    const desc = g.completed ? `${g.result ? g.result + ' · ' : ''}${g.score || 'Final'}` : g.state === 'in' ? `LIVE · ${g.score || g.detail}` : 'Scheduled';
    append(right, node('strong', g.completed ? (g.result === 'W' ? 'nba-win' : '') : 'nba-status', desc));
    append(row,left,right);
    return row;
  }
  async function renderLakersPreview() {
    const host = qs('#nba-lakers-preview');
    if (!host) return;
    notice(host, 'Loading real Lakers schedule…');
    try {
      const data = await getJson(`/apis/site/v2/sports/basketball/nba/teams/13/schedule?season=${season}&seasontype=2`);
      const games = (data.events || []).map(e => parseGame(e)).filter(Boolean).sort((a,b) => +a.date - +b.date);
      if (!games.length) throw Error('No Lakers games returned');
      const upcoming = games.filter(g => !g.completed && (+g.date > Date.now() - 6 * 60 * 60 * 1000 || g.state === 'in')).slice(0, 8);
      const recent = games.filter(g => g.completed).slice(-3).reverse();
      host.replaceChildren();
      const title = node('div', 'nba-small-heading');
      append(title, node('h3', '', `Lakers • ${seasonLabel} regular season`), node('span', '', 'Times in Los Angeles'));
      host.appendChild(title);
      if (upcoming.length) {
        const heading = node('h4', 'nba-subheading', 'Next matchups'); host.appendChild(heading);
        upcoming.forEach(g => host.appendChild(matchupRow(g)));
      } else host.appendChild(node('p', 'nba-notice', 'No upcoming Lakers games returned for this season.'));
      if (recent.length) {
        host.appendChild(node('h4', 'nba-subheading', 'Latest results'));
        recent.forEach(g => host.appendChild(matchupRow(g)));
      }
      setStamp(qs('#nba-preview-updated'));
    } catch (err) {
      notice(host, 'Real schedule could not be loaded right now. Your demo ticket section below still works.', 'error');
      console.warn('[LakeShow NBA]', err);
    }
  }

  const shortTeams = Object.fromEntries(defaults.map(([id, abbr, title]) => [id,{id,abbreviation:abbr,displayName:title}]));
  function populateTeamSelect(select) {
    if (!select) return;
    const items = defaults.slice().sort((a,b) => a[2].localeCompare(b[2]));
    for (const [id,,name] of items) {
      const opt = node('option', '', name); opt.value = id; select.appendChild(opt);
    }
    select.value = '13';
  }
  async function renderTeamSchedule(id) {
    const holder = qs('#nba-team-schedule'); if (!holder) return;
    notice(holder, 'Loading the actual NBA schedule…');
    try {
      const data = await getJson(`/apis/site/v2/sports/basketball/nba/teams/${encodeURIComponent(id)}/schedule?season=${season}&seasontype=2`);
      const team = data.team || shortTeams[id];
      const all = (data.events || []).map(e=>parseGame(e,id)).filter(Boolean).sort((a,b)=>+a.date-+b.date);
      if (!all.length) throw Error('No schedule events returned');
      const upcoming = all.filter(x=>!x.completed && (+x.date > Date.now() - 21600000 || x.state==='in')).slice(0,12);
      const recent = all.filter(x=>x.completed).slice(-5).reverse();
      holder.replaceChildren();
      const title = node('div', 'nba-team-title');
      append(title, teamMark(team, 'lg'), node('div', '', team.displayName || shortTeams[id]?.displayName || 'NBA Team'));
      holder.appendChild(title);
      holder.appendChild(node('h3','nba-subheading','Upcoming games'));
      if (!upcoming.length) holder.appendChild(node('p','nba-notice','No further regular-season games available.'));
      upcoming.forEach(g=>holder.appendChild(matchupRow(g)));
      holder.appendChild(node('h3','nba-subheading','Recent results'));
      if (!recent.length) holder.appendChild(node('p','nba-notice','No completed regular-season games yet.'));
      recent.forEach(g=>holder.appendChild(matchupRow(g)));
      setStamp(qs('#nba-live-stamp'));
    } catch (err) {
      notice(holder,'We could not contact ESPN for this schedule. Try again later or check the official NBA schedule.', 'error');
      console.warn('[LakeShow NBA]',err);
    }
  }

  function dateShift(ymd, days) {
    const date = new Date(`${ymd}T12:00:00Z`);
    if (Number.isNaN(+date)) return laToday();
    date.setUTCDate(date.getUTCDate() + days);
    return date.toISOString().slice(0,10);
  }
  // Scores update in place: no clearing/rebuilding the table every 25 seconds.
  // This keeps the user's scroll position, reduces flicker, and lets us mark
  // newly scored points without animating unrelated elements.
  let scoreboardRequestId = 0;
  function scoreValue(side) {
    return String(side?.score?.displayValue ?? side?.score ?? '—');
  }
  function getScoreboardParts(event) {
    const competition = event?.competitions?.[0];
    const contestants = competition?.competitors || [];
    const away = contestants.find(x => x.homeAway === 'away');
    const home = contestants.find(x => x.homeAway === 'home');
    if (!away || !home) return null;
    const status = event?.status || competition?.status || {};
    const kind = status.type || {};
    const state = kind.state || (kind.completed ? 'post' : 'pre');
    const detail = kind.shortDetail || kind.detail || (state === 'post' ? 'Final' : 'Scheduled');
    return {id:String(event.id || ''), event, away, home, state,
      statusText:state === 'in' ? (/^live/i.test(detail) ? detail : `LIVE · ${detail}`) : detail};
  }
  function scoreboardRow(parts) {
    const row = node('article', 'nba-score-row');
    row.dataset.gameId = parts.id;
    const teams = node('div','nba-score-teams');
    for (const [sideName, side] of [['away',parts.away],['home',parts.home]]) {
      const line = node('div','nba-score-team');
      line.dataset.side = sideName;
      append(line, teamMark(side.team), node('span','', side.team?.shortDisplayName || side.team?.displayName || 'Team'));
      append(line, node('strong','nba-score-number',scoreValue(side)));
      teams.appendChild(line);
    }
    const status = node('div','nba-score-status');
    append(status,node('strong','nba-game-status',parts.statusText),node('small','',when(parts.event.date)));
    append(row,teams,status);
    row.classList.toggle('nba-score-is-live',parts.state === 'in');
    return row;
  }
  function updateScoreboardRow(row, parts, animate) {
    for (const [key,side] of [['away',parts.away],['home',parts.home]]) {
      const el = qs(`[data-side="${key}"] .nba-score-number`,row);
      if (!el) continue;
      const oldScore = el.textContent;
      const newScore = scoreValue(side);
      if (oldScore !== newScore) {
        el.textContent = newScore;
        if (animate && /^\d+$/.test(oldScore) && /^\d+$/.test(newScore) && +newScore > +oldScore) {
          el.classList.remove('nba-score-number--changed');
          // Allow repeated scoring plays to retrigger the short highlight.
          void el.offsetWidth;
          el.classList.add('nba-score-number--changed');
        }
      }
    }
    const label = qs('.nba-game-status',row);
    if (label) label.textContent = parts.statusText;
    const at = qs('.nba-score-status small',row);
    if (at) at.textContent = when(parts.event.date);
    row.classList.toggle('nba-score-is-live',parts.state === 'in');
  }
  function updateScoreTools(ymd, games, problem = '') {
    const indicator = qs('#nba-live-indicator');
    const checked = qs('#nba-refresh-time');
    if (checked) checked.textContent = problem || `Checked ${new Intl.DateTimeFormat('en-US',{timeZone:timezone,hour:'numeric',minute:'2-digit',second:'2-digit'}).format(new Date())} PT`;
    if (!indicator) return;
    if (ymd !== laToday()) {indicator.textContent = 'PAST / FUTURE DATE'; indicator.classList.remove('is-live'); return;}
    const liveCount = games.filter(g=>g.state === 'in').length;
    if (liveCount) {
      indicator.textContent = `${liveCount} LIVE ${liveCount === 1 ? 'GAME' : 'GAMES'}`;
      indicator.classList.add('is-live');
    } else {
      indicator.textContent = 'AUTO UPDATES · 25s';
      indicator.classList.remove('is-live');
    }
  }
  async function renderScoreboard(ymd, options = {}) {
    const holder = qs('#nba-scoreboard'); if (!holder) return;
    const silent = options.silent === true;
    const requestId = ++scoreboardRequestId;
    if (!silent) notice(holder,'Loading actual games and scores…');
    try {
      const rawDate = ymd.replaceAll('-','');
      // Always fetch today's scores afresh; old dates may use the 5-minute cache.
      const data = await getJson(`/apis/site/v2/sports/basketball/nba/scoreboard?dates=${rawDate}&limit=100`,
        {fresh: options.force === true || ymd === laToday()});
      if (requestId !== scoreboardRequestId || qs('#nba-score-date')?.value !== ymd) return;
      const events = Array.isArray(data.events) ? data.events : [];
      const games = events.map(getScoreboardParts).filter(Boolean);
      if (!games.length) {
        notice(holder,'No NBA games scheduled for this day.');
        updateScoreTools(ymd,[]);
        return;
      }
      const oldRows = new Map(qsa('[data-game-id]',holder).map(row=>[row.dataset.gameId,row]));
      const newRows = [];
      for (const game of games) {
        const existing = oldRows.get(game.id);
        if (existing) updateScoreboardRow(existing,game,silent);
        newRows.push(existing || scoreboardRow(game));
      }
      if (newRows.length !== holder.children.length || newRows.some((row,i)=>holder.children[i]!==row)) {
        holder.replaceChildren(...newRows);
      }
      updateScoreTools(ymd,games);
      setStamp(qs('#nba-live-stamp'));
    } catch (err) {
      if (requestId !== scoreboardRequestId || qs('#nba-score-date')?.value !== ymd) return;
      if (!silent || !holder.querySelector('[data-game-id]')) {
        notice(holder,'The current NBA scores could not load. Please check your internet connection or try again.','error');
      }
      updateScoreTools(ymd,[], 'Connection problem · showing last received scores');
      console.warn('[LakeShow NBA]',err);
    }
  }

  function collectConferences(json) {
    const confs = [];
    const walk = (item, fallback) => {
      if (!item || typeof item !== 'object') return;
      const entries = item.standings?.entries || [];
      const name = String(item.name || fallback || 'Conference');
      if (entries.length) confs.push({name,entries});
      else if (Array.isArray(item.children)) item.children.forEach(x => walk(x,name));
    };
    if (Array.isArray(json.children)) json.children.forEach(item=>walk(item,''));
    if (!confs.length && json.standings?.entries?.length) confs.push({name:'NBA',entries:json.standings.entries});
    return confs;
  }
  // ESPN's entries array is not guaranteed to arrive in standings order.
  // Prefer distinct provider-supplied seeds when available; otherwise rank
  // teams by their actual regular-season results. Ties may differ from the
  // NBA's official head-to-head/division/conference tiebreak procedures.
  function standingNumber(entry, ...names) {
    const raw = stat(entry, ...names);
    const value = Number(String(raw).replaceAll(',', ''));
    return raw !== '—' && String(raw).trim() !== '' && Number.isFinite(value)
      ? value : null;
  }
  function rankedConferenceEntries(entries) {
    const ranked = entries.slice();
    const seedNames = ['playoffSeed', 'conferenceRank'];
    const seeds = ranked.map(entry => standingNumber(entry, ...seedNames));
    const providerSeedsValid = seeds.length > 0 &&
      seeds.every(seed => Number.isInteger(seed) && seed >= 1 && seed <= ranked.length) &&
      new Set(seeds).size === ranked.length;
    return ranked.sort((a, b) => {
      if (providerSeedsValid) {
        return standingNumber(a, ...seedNames) - standingNumber(b, ...seedNames);
      }
      const pctA = standingNumber(a, 'winPercent', 'PCT') ?? -1;
      const pctB = standingNumber(b, 'winPercent', 'PCT') ?? -1;
      if (pctA !== pctB) return pctB - pctA;
      const gbA = standingNumber(a, 'gamesBehind', 'GB') ?? Infinity;
      const gbB = standingNumber(b, 'gamesBehind', 'GB') ?? Infinity;
      if (gbA !== gbB) return gbA - gbB;
      const winsA = standingNumber(a, 'wins', 'W') ?? -1;
      const winsB = standingNumber(b, 'wins', 'W') ?? -1;
      if (winsA !== winsB) return winsB - winsA;
      const lossesA = standingNumber(a, 'losses', 'L') ?? Infinity;
      const lossesB = standingNumber(b, 'losses', 'L') ?? Infinity;
      if (lossesA !== lossesB) return lossesA - lossesB;
      return String(a.team?.displayName || '').localeCompare(String(b.team?.displayName || ''));
    });
  }
  function drawConference(conf) {
    const section = node('section','nba-standing-conference');
    section.appendChild(node('h3','',conf.name));
    const scroll = node('div','nba-table-wrap');
    const tbl = node('table','nba-table');
    const head = node('thead'); const hdr = node('tr');
    for (const h of ['#','Team','W','L','PCT','GB','STRK']) hdr.appendChild(node('th','',h));
    head.appendChild(hdr); tbl.appendChild(head);
    const body = node('tbody');
    rankedConferenceEntries(conf.entries).forEach((entry,index) => {
      const tr = node('tr',String(entry.team?.abbreviation||'').toUpperCase()==='LAL'?'is-lakers':'');
      tr.appendChild(node('td','', index + 1));
      const name = node('td');
      const content = node('div','nba-table-team');
      append(content,teamMark(entry.team),node('span','',entry.team?.displayName || entry.team?.name || 'Unknown'));
      name.appendChild(content);
      tr.appendChild(name);
      for (const vals of [['wins','W'],['losses','L'],['winPercent','PCT'],['gamesBehind','GB'],['streak','STRK']])
        tr.appendChild(node('td','',stat(entry,...vals)));
      body.appendChild(tr);
    });
    tbl.appendChild(body);scroll.appendChild(tbl);section.appendChild(scroll);
    return section;
  }
  async function renderStandings() {
    const holder = qs('#nba-standings'); if (!holder) return;
    notice(holder, 'Loading all 30 NBA team records…');
    try {
      const json = await getJson(`/apis/v2/sports/basketball/nba/standings?season=${season}&seasontype=2`);
      const confs = collectConferences(json);
      if (!confs.length) throw Error('No standings entries in response');
      holder.replaceChildren(...confs.map(drawConference));
      const count = confs.reduce((n,c)=>n+c.entries.length,0);
      const subtitle = qs('#nba-standings-count');
      if (subtitle) subtitle.textContent = `${count} teams returned • ${seasonLabel} regular season`;
      setStamp(qs('#nba-live-stamp'));
    } catch (err) {
      notice(holder,'NBA standings are temporarily unavailable. We will not show made-up records.', 'error');
      console.warn('[LakeShow NBA]',err);
    }
  }

  const preview = qs('#nba-lakers-preview');
  if (preview) renderLakersPreview();

  const teamSelect = qs('#nba-team-select');
  if (teamSelect) {
    populateTeamSelect(teamSelect);
    teamSelect.addEventListener('change',()=>renderTeamSchedule(teamSelect.value));
    renderTeamSchedule(teamSelect.value);
  }
  const dateInput = qs('#nba-score-date');
  if (dateInput) {
    dateInput.value = laToday();
    const autoToggle = qs('#nba-auto-refresh');
    const refresh = (options = {}) => {
      if (dateInput.value) renderScoreboard(dateInput.value,options);
    };
    dateInput.addEventListener('change',()=>refresh());
    qsa('[data-date-shift]').forEach(button=>button.addEventListener('click',()=>{
      const cmd = button.dataset.dateShift;
      dateInput.value = cmd === 'today' ? laToday() : dateShift(dateInput.value,Number(cmd));
      refresh();
    }));
    qs('#nba-refresh-now')?.addEventListener('click',()=>refresh({force:true,silent:true}));
    // 25 seconds is near-live, not a guaranteed real-time streaming feed.
    // Avoid needless requests while the tab is hidden or a historic date is selected.
    window.setInterval(()=>{
      if (document.visibilityState === 'visible' &&
          dateInput.value === laToday() && autoToggle?.checked !== false) {
        refresh({force:true,silent:true});
      }
    },25000);
    document.addEventListener('visibilitychange',()=>{
      if (document.visibilityState === 'visible' && dateInput.value === laToday() && autoToggle?.checked !== false) {
        refresh({force:true,silent:true});
      }
    });
    autoToggle?.addEventListener('change',()=>{
      if (autoToggle.checked && dateInput.value === laToday()) refresh({force:true,silent:true});
    });
    refresh();
  }
  if (qs('#nba-standings')) renderStandings();
})();
