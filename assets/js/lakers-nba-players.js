/* LakeShow Player Center — no MySQL writes, uses public ESPN data and NBA.com image CDN. */
(() => {
  'use strict';
  const TEAM_LIST = [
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
  const $ = id => document.getElementById(id);
  const teamSelect = $('lp-team');
  const query = $('lp-search');
  const message = $('lp-message');
  const rosterGrid = $('lp-roster');
  const detail = $('lp-detail');
  const profile = $('lp-player-profile');
  const statsDiv = $('lp-player-stats');
  const gameLogEl = $('lp-game-log');
  const nbaKnown = new Map(Object.entries({
    'Luka Doncic':1629029,'Austin Reaves':1630559,'LeBron James':2544,
    'Rui Hachimura':1629060,'Bronny James':1642355,'Jake LaRavia':1631222,
    'Dalton Knecht':1642261,'Kevon Looney':1626172,'Stephen Curry':201939,
    'Jayson Tatum':1628369,'Shai Gilgeous-Alexander':1628983,
    'Nikola Jokic':203999,'Victor Wembanyama':1641705,'Kevin Durant':201142,
    'Anthony Edwards':1630162,'Giannis Antetokounmpo':203507,
    'Devin Booker':1626164,'Jalen Brunson':1628973,'Jaylen Brown':1627759
  }).map(([name, id]) => [normalize(name),id]));
  const rosterCache = new Map();
  const statsCache = new Map();
  const seasonYear = (() => {
    const p = Object.fromEntries(new Intl.DateTimeFormat('en-US', {timeZone:'America/Los_Angeles',year:'numeric',month:'numeric'}).formatToParts(new Date()).map(x=>[x.type,x.value]));
    return Number(p.month) >= 8 ? Number(p.year)+1 : Number(p.year);
  })();
  const seasonLabel = `${seasonYear-1}–${String(seasonYear).slice(-2)}`;
  let roster = [];
  let currentTeam = '13';
  let activePlayerId = '';
  let loadSerial = 0;
  const E = (tag, className, textValue) => {
    const el = document.createElement(tag);
    if (className) el.className = className;
    if (textValue != null) el.textContent = String(textValue);
    return el;
  };
  function normalize(name) {
    return String(name||'').normalize('NFKD').replace(/[\u0300-\u036f]/g,'')
      .replace(/[’‘]/g,"'").replace(/\b(jr|iii|ii)\.?$/i,'')
      .replace(/[^\p{L}\p{N}]/gu,' ').replace(/\s+/g,' ').trim().toLowerCase();
  }
  function note(text, isError=false) {
    message.textContent = text;
    message.classList.toggle('lp-error',isError);
  }
  async function loadJSON(url, milliseconds=14000) {
    const controller = new AbortController();
    const timer = setTimeout(()=>controller.abort(),milliseconds);
    try {
      const res = await fetch(url,{signal:controller.signal,cache:'no-cache'});
      if (!res.ok) throw new Error(`Feed returned ${res.status}`);
      return await res.json();
    } finally { clearTimeout(timer); }
  }
  function isTrustedImage(url) {
    try {
      const u = new URL(url);
      return u.protocol === 'https:' && ['cdn.nba.com','a.espncdn.com','a1.espncdn.com'].includes(u.hostname);
    } catch { return false; }
  }
  function getEspnImage(player) {
    const href = player.headshot?.href || player.headshot?.url || '';
    if (isTrustedImage(href)) return href;
    return `https://a.espncdn.com/i/headshots/nba/players/full/${player.id}.png`;
  }
  function nbaImage(id) { return `https://cdn.nba.com/headshots/nba/latest/260x190/${id}.png`; }
  function nbaId(player) { return nbaKnown.get(normalize(player.displayName)) || null; }
  function playerPicture(player, cls) {
    const wrapper = E('div',cls);
    const photo = E('img');
    photo.alt = `Portrait of ${player.displayName}`;
    photo.loading = 'lazy';
    photo.decoding = 'async';
    const official = nbaId(player);
    const espn = getEspnImage(player);
    let usedFallback = false;
    photo.src = official ? nbaImage(official) : espn;
    photo.addEventListener('error', () => {
      if (!usedFallback && official) { usedFallback = true; photo.src = espn; return; }
      photo.remove();
      wrapper.appendChild(E('span','lp-player-initials',player.displayName.split(/\s+/).slice(0,2).map(p=>p[0]).join('')));
    });
    wrapper.appendChild(photo);
    return wrapper;
  }
  function safeRosterItems(data) {
    const arr = Array.isArray(data?.athletes) ? data.athletes : [];
    return arr.flatMap(item => Array.isArray(item?.items) ? item.items : (item?.id ? [item] : []))
      .map(a => ({
        id: /^\d+$/.test(String(a.id||'')) ? String(a.id) : '',
        displayName:String(a.displayName||a.fullName||a.name||'Unknown player'),
        jersey:String(a.jersey||''),
        position:String(a.position?.displayName||a.position?.abbreviation||a.position?.name||'Player'),
        height:a.displayHeight||'', weight:a.displayWeight||'', headshot:a.headshot||null,
        age:a.age||'', experience:a.experience?.years
      })).filter(a=>a.id).sort((a,b)=>a.displayName.localeCompare(b.displayName));
  }
  function headerForTeam(id) {
    const t = TEAM_LIST.find(t=>t[0]===id) || TEAM_LIST[0];
    const header = $('lp-team-header'); header.replaceChildren();
    const img = E('img'); img.src=`https://a.espncdn.com/i/teamlogos/nba/500/${t[1].toLowerCase()}.png`;
    img.alt=''; img.addEventListener('error',()=>img.remove());
    header.append(img,E('span','',t[2]));
  }
  function showRoster() {
    const text = normalize(query.value);
    const filtered = roster.filter(p=>normalize(p.displayName+' '+p.position+' '+p.jersey).includes(text));
    $('lp-count').textContent = `${filtered.length} player${filtered.length===1?'':'s'}`;
    rosterGrid.replaceChildren();
    if (!filtered.length) {rosterGrid.appendChild(E('p','lp-note', 'No matching players on this roster.'));return;}
    const frag = document.createDocumentFragment();
    for (const player of filtered) {
      const b = E('button','lp-player'); b.type='button';b.dataset.player=player.id;
      b.setAttribute('aria-pressed', String(activePlayerId===player.id));
      b.setAttribute('aria-label', `View stats for ${player.displayName}`);
      b.appendChild(playerPicture(player,'lp-player-photo'));
      const info=E('div','lp-player-details');
      info.append(E('span','lp-player-num', player.jersey ? `#${player.jersey} / ROSTER` : 'NBA ROSTER'),
        E('strong','',player.displayName), E('small','',player.position));
      b.appendChild(info);
      b.addEventListener('click',()=>openPlayer(player));
      frag.appendChild(b);
    }
    rosterGrid.appendChild(frag);
  }
  async function showTeam(id) {
    if (!TEAM_LIST.some(t=>t[0]===id)) return;
    currentTeam=id;
    const serial=++loadSerial;
    activePlayerId=''; detail.hidden=true; query.value='';roster=[];rosterGrid.replaceChildren();
    headerForTeam(id);
    note('Loading current roster from ESPN…');
    $('lp-count').textContent='Loading…';
    try {
      const data = rosterCache.has(id) ? rosterCache.get(id) : await loadJSON(`https://site.api.espn.com/apis/site/v2/sports/basketball/nba/teams/${id}/roster`);
      if (serial!==loadSerial) return;
      rosterCache.set(id,data);
      roster=safeRosterItems(data);
      if (!roster.length) throw new Error('No players were returned for this team.');
      note('Select a player card to see stats. Official NBA photos load where IDs match.');
      showRoster();
    } catch(e) {
      if (serial!==loadSerial)return;
      $('lp-count').textContent='Unavailable';
      note('Roster couldn’t load right now. Check your internet connection, or try again later. '+e.message,true);
    }
  }
  function extractStatRows(obj) {
    const rows=[];
    const addRow = x => {
      if(!x||typeof x!=='object')return;
      const labels=Array.isArray(x.labels)?x.labels:[];
      const vals=Array.isArray(x.displayValues)?x.displayValues:Array.isArray(x.totals)?x.totals:Array.isArray(x.values)?x.values:[];
      const names=Array.isArray(x.names)?x.names:[];
      if(labels.length && vals.length && labels.length===vals.length) {
        const named={}; labels.forEach((label,i)=>{ named[String(label).toUpperCase()]=String(vals[i]);if(names[i])named[String(names[i]).toLowerCase()]=String(vals[i]);});
        rows.push({name:String(x.name||x.displayName||''),named});
      }
      if (Array.isArray(x.stats)) x.stats.forEach(addRow);
      if (Array.isArray(x.splits)) x.splits.forEach(addRow);
    };
    if(obj.statistics)addRow(obj.statistics);
    if(Array.isArray(obj.categories))obj.categories.forEach(addRow);
    return rows;
  }
  const metricAliases = {
    GP:['gamesplayed','gp'], PTS:['avgpoints','pts','points'], REB:['avgrebounds','reb','rebounds'],
    AST:['avgassists','ast','assists'], STL:['avgsteals','stl'], BLK:['avgblocks','blk'],
    'FG%':['fieldgoalpct','fg%'], '3P%':['threepointpct','3p%','3pt%'],
    'FT%':['freethrowpct','ft%'], MIN:['avgminutes','min']
  };
  function readMetric(row,key) {
    for (const k of metricAliases[key]||[]) {
      if(row.named[k] != null && row.named[k] !== '')return row.named[k];
    }
    return '—';
  }
  function metricRowFromData(data) {
    const options=extractStatRows(data);
    const rated = options.map(r=>({r,score:Object.keys(metricAliases).filter(k=>readMetric(r,k)!=='—').length
        + (/avg|per game|average/i.test(r.name)?2:0)})).sort((a,b)=>b.score-a.score);
    return rated.length && rated[0].score >= 2 ? rated[0].r : null;
  }
  async function seasonStats(player) {
    if(statsCache.has(player.id))return statsCache.get(player.id);
    const urls=[
      `https://site.web.api.espn.com/apis/common/v3/sports/basketball/nba/athletes/${player.id}/stats?season=${seasonYear}&seasontype=2`,
      `https://site.web.api.espn.com/apis/common/v3/sports/basketball/nba/athletes/${player.id}/overview`
    ];
    let selected=null,source='';
    for (const [index,url] of urls.entries()) {
      try {const data=await loadJSON(url);
        const row=metricRowFromData(data);
        if(row) {selected=row;source=index===0?`${seasonLabel} regular season • ESPN stats`:'ESPN player overview (season may differ)';break;}
      } catch(_e) { /* fallback to another endpoint */ }
    }
    const result={row:selected,source};statsCache.set(player.id,result);return result;
  }
  async function openPlayer(player) {
    activePlayerId=player.id;
    rosterGrid.querySelectorAll('.lp-player').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.player===player.id)));
    profile.replaceChildren();statsDiv.replaceChildren();
    detail.hidden=false;
    const wrapper=E('div','lp-profile');
    const head=playerPicture(player,'lp-profile-photo');
    head.classList.remove('lp-profile-photo'); head.classList.add('lp-profile-photo-wrap');
    const info=E('div');
    info.append(E('h2','',player.displayName),E('p','',`#${player.jersey||'—'} · ${player.position} · ${TEAM_LIST.find(t=>t[0]===currentTeam)?.[2]||'NBA'}`));
    if(player.height||player.weight)info.append(E('p','',[player.height,player.weight].filter(Boolean).join(' · ')));
    const id=nbaId(player);
    const link=E('a','',id ? 'View NBA.com player profile ↗' : 'View ESPN player profile ↗');
    link.href=id ? `https://www.nba.com/player/${id}` : `https://www.espn.com/nba/player/_/id/${player.id}`;
    link.target='_blank';link.rel='noopener noreferrer';info.append(link);
    wrapper.append(head,info);profile.append(wrapper);
    statsDiv.append(E('p','lp-note','Loading season statistics…'));
    showGameLog(player, currentTeam);
    detail.scrollIntoView({behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'start'});
    try {
      const stats=await seasonStats(player);
      if(activePlayerId!==player.id)return;
      statsDiv.replaceChildren();
      if (!stats.row) {statsDiv.append(E('p','lp-note','No current-season stats are available for this player yet.'));return;}
      statsDiv.append(E('h3','lp-stats-heading',`Season statistics`));
      const grid=E('div','lp-stats-grid');
      for(const name of ['PTS','REB','AST','GP']) {
        const item=E('div','lp-stat'); item.append(E('small','',name), E('strong','',readMetric(stats.row,name)));grid.append(item);
      }
      statsDiv.append(grid,E('p','lp-stat-source',stats.source+'. Values are shown as provided by ESPN; availability and stat definitions vary by feed.'));
      const other=E('div','lp-stat-list');
      for(const name of ['FG%','3P%','FT%','STL','BLK','MIN']) {
        const value=readMetric(stats.row,name);
        if(value==='—')continue;
        const el=E('span');el.append(E('b','',name+': '),document.createTextNode(value));other.append(el);
      }
      if(other.childNodes.length)statsDiv.append(other);
    } catch(e) {
      if(activePlayerId===player.id){statsDiv.replaceChildren(E('p','lp-note lp-error','Player statistics are temporarily unavailable. Try again later.'));}
    }
  }

  // Current-season game-by-game numbers for every NBA player selected from any roster.
  const logCache = new Map();
  const gameCols = ['MIN','PTS','REB','AST','FG','3PT','FT','STL','BLK'];
  function statName(value) {
    const n=String(value||'').toUpperCase().replace(/\s+/g,'');
    return {'3P':'3PT','3PM-A':'3PT','FGM-A':'FG','FTM-A':'FT','TREB':'REB','TOTREB':'REB','TOV':'TO','POINTS':'PTS','REBOUNDS':'REB','ASSISTS':'AST'}[n]||n;
  }
  function buildLog(data) {
    const events=(data?.events && typeof data.events==='object' && !Array.isArray(data.events))?data.events:{};
    const defaults=Array.isArray(data?.labels)?data.labels:[];
    const seasonTypes=Array.isArray(data?.seasonTypes)?data.seasonTypes:[];
    const all=[];
    for (const period of seasonTypes) {
      if (/preseason|postseason|playoffs/i.test(String(period?.displayName||'')))continue;
      for (const category of (Array.isArray(period?.categories)?period.categories:[])) {
        const labels=(Array.isArray(category?.labels)?category.labels:defaults).map(statName);
        for (const record of (Array.isArray(category?.events)?category.events:[])) {
          const id=String(record?.eventId||record?.id||'');
          if(!/^\d+$/.test(id))continue;
          const info=events[id]||{};
          const stats=Array.isArray(record.stats)?record.stats:[];
          const row={id,date:info.gameDate||info.date||'',opponent:info.opponent?.abbreviation||info.opponent?.shortDisplayName||info.opponent?.displayName||'Opponent',result:info.gameResult||'',values:{}};
          labels.forEach((key,i)=>{if(stats[i]!==undefined)row.values[key]=String(stats[i]);});
          if(!Object.keys(row.values).length)continue;
          all.push(row);
        }
      }
    }
    const byId=new Map();
    for(const row of all){const old=byId.get(row.id);if(!old)byId.set(row.id,row);else Object.assign(old.values,row.values);}
    return [...byId.values()].sort((a,b)=>Date.parse(b.date||0)-Date.parse(a.date||0)).slice(0,15);
  }
  async function showGameLog(player, teamId) {
    if(!gameLogEl)return;
    gameLogEl.replaceChildren(E('p','lp-note','Loading game-by-game stats…'));
    const url=`https://site.web.api.espn.com/apis/common/v3/sports/basketball/nba/athletes/${player.id}/gamelog?season=${seasonYear}`;
    try {
      let data=logCache.get(player.id);
      if(!data){data=await loadJSON(url);logCache.set(player.id,data);}
      if(activePlayerId!==player.id||currentTeam!==teamId)return;
      const rows=buildLog(data);
      gameLogEl.replaceChildren(E('h3','lp-stats-heading',`GAME LOG · ${seasonLabel} REGULAR SEASON`));
      if(!rows.length){gameLogEl.append(E('p','lp-note','No regular-season individual game stats are available from ESPN for this player yet.'));return;}
      const outer=E('div','lp-game-log-scroll'),table=E('table','lp-game-log-table');
      const thead=E('thead'),thr=E('tr');['DATE','VS','W/L',...gameCols].forEach(name=>thr.append(E('th','',name)));thead.append(thr);table.append(thead);
      const tbody=E('tbody');
      rows.forEach(row=>{
        const tr=E('tr');const date=new Date(row.date);
        const dateText=Number.isNaN(+date)?'Game':new Intl.DateTimeFormat('en-US',{timeZone:'America/Los_Angeles',month:'short',day:'numeric'}).format(date);
        const a=E('a','',dateText+' ↗');a.href=`nba-game-stats.php?team=${encodeURIComponent(TEAM_LIST.find(t=>t[0]===teamId)?.[1]||'LAL')}&event=${encodeURIComponent(row.id)}`;
        const td=E('td');td.append(a);tr.append(td,E('td','',row.opponent),E('td','',row.result||'—'));
        gameCols.forEach(key=>tr.append(E('td','',row.values[key]??'—')));
        tbody.append(tr);
      });
      table.append(tbody);outer.append(table);gameLogEl.append(outer,E('p','lp-note','Click a date to view both teams’ full player box scores. ESPN figures may update after the game.'));
    }catch(e){
      if(activePlayerId===player.id&&currentTeam===teamId){gameLogEl.replaceChildren(E('h3','lp-stats-heading','GAME LOG'),E('p','lp-note lp-error','Game-by-game stats could not load from ESPN right now.'));}
    }
  }

  async function installOfficialNBAIndex() {
    /* nba_api maintains current NBA player IDs based on NBA's IDs.
       Download the *public* reference listing; do not execute it. Parse records as text.
       The file may not be accessible; ESPN roster headshots still work without it. */
    try {
      const res=await fetch('https://raw.githubusercontent.com/swar/nba_api/master/src/nba_api/stats/library/data.py',{cache:'force-cache'});
      if(!res.ok) return;
      const text=await res.text();
      if(text.length>1000000) return;
      const record=/\[\s*(\d+),\s*"[^"]*",\s*"[^"]*",\s*"([^"]+)",\s*(?:True|False)\s*\]/g;
      let m;while((m=record.exec(text))) {
        const key=normalize(m[2]);if(key && !nbaKnown.has(key))nbaKnown.set(key,Number(m[1]));
      }
      if(roster.length)showRoster();
      if(activePlayerId) {
        // The selected player card may upgrade to the official NBA photo on next selection.
      }
    } catch(_e) { /* Image fallback remains functional */ }
  }
  for(const [id,,name] of TEAM_LIST){const o=E('option','',name);o.value=id;teamSelect.append(o);}
  const params = new URLSearchParams(location.search);
  const requested=(params.get('team')||'').toUpperCase();
  const found=TEAM_LIST.find(t=>t[1]===requested||t[0]===requested);
  if(found)currentTeam=found[0];
  teamSelect.value=currentTeam;
  teamSelect.addEventListener('change',()=>{
    history.replaceState(null,'',`nba-players.php?team=${encodeURIComponent(TEAM_LIST.find(t=>t[0]===teamSelect.value)?.[1]||'LAL')}`);
    showTeam(teamSelect.value);
  });
  query.addEventListener('input',showRoster);
  $('lp-close').addEventListener('click',()=>{activePlayerId='';detail.hidden=true;showRoster();});
  showTeam(currentTeam);
  installOfficialNBAIndex();
})();
