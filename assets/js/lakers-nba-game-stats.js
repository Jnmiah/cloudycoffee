/* LakeShow NBA Game Stats. Fetches ESPN's public, unofficial NBA feeds. */
(() => {
 'use strict';
 const TEAMS=[['13','LAL','Los Angeles Lakers'],['1','ATL','Atlanta Hawks'],['2','BOS','Boston Celtics'],['17','BKN','Brooklyn Nets'],['30','CHA','Charlotte Hornets'],['4','CHI','Chicago Bulls'],['5','CLE','Cleveland Cavaliers'],['6','DAL','Dallas Mavericks'],['7','DEN','Denver Nuggets'],['8','DET','Detroit Pistons'],['9','GSW','Golden State Warriors'],['10','HOU','Houston Rockets'],['11','IND','Indiana Pacers'],['12','LAC','LA Clippers'],['14','MIA','Miami Heat'],['15','MIL','Milwaukee Bucks'],['16','MIN','Minnesota Timberwolves'],['3','NOP','New Orleans Pelicans'],['18','NY','New York Knicks'],['25','OKC','Oklahoma City Thunder'],['19','ORL','Orlando Magic'],['20','PHI','Philadelphia 76ers'],['21','PHX','Phoenix Suns'],['22','POR','Portland Trail Blazers'],['23','SAC','Sacramento Kings'],['24','SAS','San Antonio Spurs'],['28','TOR','Toronto Raptors'],['26','UTA','Utah Jazz'],['27','WAS','Washington Wizards'],['29','MEM','Memphis Grizzlies']];
 const $=id=>document.getElementById(id);
 const select=$('gs-team'), view=$('gs-view'), gamesEl=$('gs-games'), gamesStatus=$('gs-games-status'), box=$('gs-boxscore'), gameHead=$('gs-game-head'), tables=$('gs-tables'), boxStatus=$('gs-box-status');
 if(!select||!view||!gamesEl||!gamesStatus||!box) return;
 const S=(tag,className,text)=>{const el=document.createElement(tag);if(className)el.className=className;if(text!==undefined&&text!==null)el.textContent=String(text);return el;};
 const teamById=id=>TEAMS.find(t=>t[0]===String(id));
 const nowParts=Object.fromEntries(new Intl.DateTimeFormat('en-US',{timeZone:'America/Los_Angeles',year:'numeric',month:'numeric'}).formatToParts(new Date()).map(x=>[x.type,x.value]));
 const season=Number(nowParts.month)>=8?Number(nowParts.year)+1:Number(nowParts.year);
 let chosenId=null, loadedEvents=[], activeTeam='13', run=0, boxRun=0, currentGame=null;
 const cache=new Map();
 function when(iso){const d=new Date(iso);return Number.isNaN(+d)?'Date TBA':new Intl.DateTimeFormat('en-US',{timeZone:'America/Los_Angeles',weekday:'short',month:'short',day:'numeric',hour:'numeric',minute:'2-digit',timeZoneName:'short'}).format(d);}
 async function json(url,ttl=60000){const cached=cache.get(url);if(cached&&Date.now()-cached.at<ttl)return cached.data;
   const abort=new AbortController(),timer=setTimeout(()=>abort.abort(),14000);
   try{const res=await fetch(url,{signal:abort.signal,cache:'no-store'});if(!res.ok)throw Error('HTTP '+res.status);const data=await res.json();if(!data||typeof data!=='object')throw Error('Invalid feed response');cache.set(url,{data,at:Date.now()});return data;}finally{clearTimeout(timer);}}
 function announce(el,message,error=false){el.textContent=message;el.classList.toggle('gs-error',error);}
 function score(c){const v=c?.score;return String(typeof v==='object'?(v?.displayValue??v?.value??''):(v??''));}
 function competitors(event){return event?.competitions?.[0]?.competitors||[];}
 function parseGames(data,teamId){return (Array.isArray(data?.events)?data.events:[]).map(ev=>{
   const players=competitors(ev),us=players.find(c=>String(c?.team?.id)===teamId)||players.find(c=>c.team?.abbreviation===teamById(teamId)?.[1]);if(!us||players.length<2)return null;
   const them=players.find(c=>c!==us);const status=ev?.status?.type||ev?.competitions?.[0]?.status?.type||{};
   return {id:String(ev.id||''),date:ev.date||ev.competitions?.[0]?.date||'', us,them,status, event:ev,gameState:status.state||'pre',final:Boolean(status.completed)};
 }).filter(x=>/^\d+$/.test(x.id)).sort((a,b)=>Date.parse(b.date)-Date.parse(a.date));}
 function markSelected(){gamesEl.querySelectorAll('.gs-game').forEach(el=>el.setAttribute('aria-pressed',String(el.dataset.gameId===chosenId)));}
 function showGames(){gamesEl.replaceChildren();const games=view.value==='all'?loadedEvents:loadedEvents.filter(x=>x.final||x.gameState==='in').slice(0,12).concat(loadedEvents.filter(x=>x.gameState==='pre').sort((a,b)=>Date.parse(a.date)-Date.parse(b.date)).slice(0,3));
  if(!games.length){announce(gamesStatus,'No games found for this view. Switch to Full season schedule.');return;}
  for(const game of games){const b=S('button','gs-game');b.type='button';b.dataset.gameId=game.id;const left=S('div','gs-game-main');const own=teamById(activeTeam)?.[2]||'Team';left.append(S('strong','',`${game.us.homeAway==='home'?'vs':'@'} ${game.them?.team?.displayName||'NBA opponent'}`),S('small','',when(game.date)));const right=S('div','gs-game-side');
    const finalText=game.final?'Final':game.gameState==='in'?'Live':'Scheduled';
    const scores=game.gameState==='pre'?'':`${score(game.us)}–${score(game.them)}`;
    right.append(S('span','gs-game-score',scores),S('span','gs-game-tag',finalText));b.append(left,right);b.setAttribute('aria-pressed',String(chosenId===game.id));b.setAttribute('aria-label',`View ${own} ${game.us.homeAway==='home'?'versus':'at'} ${game.them?.team?.displayName||'NBA team'} box score`);
    b.addEventListener('click',()=>selectGame(game,true));gamesEl.append(b);
  }
 }
 async function loadTeam(id,force=false){const seq=++run;activeTeam=id;chosenId=null;currentGame=null;++boxRun;box.hidden=true;loadedEvents=[];gamesEl.replaceChildren();announce(gamesStatus,'Loading actual NBA games…');
  const url=`https://site.api.espn.com/apis/site/v2/sports/basketball/nba/teams/${encodeURIComponent(id)}/schedule?season=${season}&seasontype=2`;
  if(force)cache.delete(url);
  try{const data=await json(url,5*60*1000);if(seq!==run)return;loadedEvents=parseGames(data,id);if(!loadedEvents.length)throw Error('The feed returned no regular-season games.');announce(gamesStatus,`Showing ${loadedEvents.length} ${season-1}–${String(season).slice(-2)} regular-season games for ${teamById(id)?.[2]||'selected team'}.`);showGames();
   const last=loadedEvents.find(g=>g.id===initialGameId)||loadedEvents.find(g=>g.final)||loadedEvents.find(g=>g.gameState==='in');if(last)await selectGame(last,false);
  }catch(e){if(seq!==run)return;announce(gamesStatus,'Could not load this team’s games from ESPN. Check your connection and try Refresh. '+e.message,true);}
 }
 function safePhoto(raw,id){try{const u=new URL(raw||'');if(u.protocol==='https:'&&['a.espncdn.com','a1.espncdn.com','cdn.nba.com'].includes(u.hostname))return u.href;}catch{}
  return /^\d+$/.test(String(id))?`https://a.espncdn.com/i/headshots/nba/players/full/${id}.png`:'';}
 function athleteCell(row){const athlete=row.athlete||{};const td=S('td'),wrap=S('div','gs-athlete');const id=String(athlete.id||'');const src=safePhoto(athlete.headshot?.href||row.headshot?.href,id);if(src){const img=S('img');img.src=src;img.alt='';img.loading='lazy';img.addEventListener('error',()=>img.remove());wrap.append(img);}const name=S('div');const link=S('strong','',athlete.displayName||athlete.shortName||'Player');name.append(link);if(athlete.jersey||athlete.position?.abbreviation)name.append(S('span','',[athlete.jersey?'#'+athlete.jersey:'',athlete.position?.abbreviation||''].filter(Boolean).join(' · ')));wrap.append(name);td.append(wrap);return td;}
 const standard=['MIN','PTS','FG','3PT','FT','REB','AST','STL','BLK','TO','PF','+/-'];
 function toColumn(label){const k=String(label||'').toUpperCase().replace(/\s/g,'');return k==='3P'||k==='3PM-A'?'3PT':k==='FGM-A'?'FG':k==='FTM-A'?'FT':k==='TREB'?'REB':k==='TURNOVERS'?'TO':k==='PLUSMINUS'?'+/-':k;}
 function renderTeamBox(group){const team=group?.team||{},sets=Array.isArray(group.statistics)?group.statistics:[];const athletes=sets.flatMap(s=>(Array.isArray(s.athletes)?s.athletes:[]).map(a=>({athlete:a.athlete||{},stats:Array.isArray(a.stats)?a.stats:[], names:Array.isArray(s.names)?s.names:Array.isArray(s.labels)?s.labels:[],didNotPlay:a.didNotPlay||a.didNotDress,reason:a.reason||'', starter:a.starter===true})));
    const block=S('section','gs-table-block');const title=S('h3');title.append(S('span','',team.displayName||team.name||'NBA team'),S('span','',`${athletes.length} players listed`));block.append(title);
    if(!athletes.length){block.append(S('p','gs-status-line','ESPN has not posted individual stat lines for this team.'));return block;}
    const scroll=S('div','gs-table-scroll'),table=S('table','gs-stats-table');const hdr=S('thead'),tr=S('tr');tr.append(S('th','','PLAYER'));standard.forEach(col=>tr.append(S('th','',col)));hdr.append(tr);table.append(hdr);
    const body=S('tbody');athletes.sort((a,b)=>(Number(b.starter)-Number(a.starter)));
    for(const player of athletes){const row=S('tr');row.append(athleteCell(player));const mapping=new Map();player.names.forEach((n,i)=>mapping.set(toColumn(n),player.stats[i]===undefined?'—':String(player.stats[i])));
      for(const col of standard){const td=S('td');const value=player.didNotPlay?'—':(mapping.get(col)??'—');td.textContent=value;row.append(td);}
      if(player.didNotPlay){const first=row.firstElementChild;first.append(S('span','gs-dnp',player.reason||'Did not play'));}
      body.append(row);
    }
    table.append(body);scroll.append(table);block.append(scroll);return block;
 }
 function gameTitle(game,data){const head=data?.header?.competitions?.[0]?.competitors||competitors(game.event);const home=head.find(c=>c.homeAway==='home')||game.event.competitions?.[0]?.competitors?.find(c=>c.homeAway==='home');const away=head.find(c=>c.homeAway==='away')||game.event.competitions?.[0]?.competitors?.find(c=>c.homeAway==='away');
  gameHead.replaceChildren();const el=S('div','gs-game-summary'),info=S('div');info.append(S('h3','',`${away?.team?.displayName||'Away'} at ${home?.team?.displayName||'Home'}`),S('p','',when(game.date)));
  const scoreDiv=S('div','gs-score');const state=data?.header?.competitions?.[0]?.status?.type||game.status;scoreDiv.textContent=game.gameState==='pre'?'—':`${score(away)} – ${score(home)}`;scoreDiv.append(S('small','',state?.shortDetail||state?.description||(game.final?'Final':game.gameState==='in'?'Live':'Scheduled')));el.append(info,scoreDiv);gameHead.append(el);
 }
 async function selectGame(game,scroll){chosenId=game.id;currentGame=game;markSelected();box.hidden=false;boxStatus.replaceChildren(S('p','gs-status-line','Loading player box score…'));tables.replaceChildren();const seq=++boxRun;
  if(scroll)box.scrollIntoView({block:'start',behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});
  const url=`https://site.api.espn.com/apis/site/v2/sports/basketball/nba/summary?event=${encodeURIComponent(game.id)}`;
  try{const data=await json(url,game.gameState==='in'?15000:game.final?20*60*1000:60*1000);if(seq!==boxRun)return;gameTitle(game,data);const groups=data?.boxscore?.players;
    boxStatus.replaceChildren();if(!Array.isArray(groups)||!groups.length){boxStatus.append(S('p','gs-status-line','No player box-score data has been published for this game yet. Choose a completed game.'));return;}
    groups.forEach(g=>tables.append(renderTeamBox(g)));
    $('gs-updated').textContent=`ESPN game #${game.id} · Checked ${new Intl.DateTimeFormat('en-US',{timeZone:'America/Los_Angeles',hour:'numeric',minute:'2-digit'}).format(new Date())}`;
  }catch(e){if(seq!==boxRun)return;boxStatus.replaceChildren(S('p','gs-status-line gs-error','Box score unavailable for this game. '+e.message));}
 }
 TEAMS.slice().sort((a,b)=>a[2].localeCompare(b[2])).forEach(([id,ab,name])=>{const o=S('option','',name);o.value=id;select.append(o);});
 const q=new URLSearchParams(location.search);const initialGameId=/^\d+$/.test(q.get('event')||'')?q.get('event'):null;const teamParam=(q.get('team')||'').toUpperCase();const found=TEAMS.find(t=>t[1]===teamParam||t[0]===teamParam);activeTeam=found?found[0]:'13';select.value=activeTeam;
 select.addEventListener('change',()=>{history.replaceState(null,'',`nba-game-stats.php?team=${encodeURIComponent(teamById(select.value)?.[1]||'LAL')}`);loadTeam(select.value);});
 view.addEventListener('change',showGames);
 $('gs-refresh').addEventListener('click',()=>{cache.clear();loadTeam(activeTeam,true);});
 /* Refresh a currently live game's stat lines, but do not poll the whole NBA. */
 setInterval(()=>{if(!document.hidden&&currentGame?.gameState==='in')selectGame(currentGame,false);},30000);
 loadTeam(activeTeam);
})();
