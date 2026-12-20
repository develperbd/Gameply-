<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Royal Roulette</title>
    <style>
        :root{color-scheme:dark;--gold:#e8c77b;--gold2:#9c7535;--ink:#080d17;--panel:#111b2b;--muted:#9aa9bd;--line:#27364a}
        *{box-sizing:border-box}body{margin:0;background:radial-gradient(ellipse at 50% -20%,#263d58 0,#0d1726 48%,#070b12 100%);color:#f6f2e9;font:15px/1.5 Inter,ui-sans-serif,system-ui,-apple-system,Segoe UI,sans-serif;min-height:100vh}
        .shell{max-width:1180px;margin:auto;padding:28px 18px 54px}.top{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:24px}.brand{display:flex;align-items:center;gap:12px}.mark{width:44px;height:44px;border:1px solid #b89553;border-radius:50%;display:grid;place-items:center;color:var(--gold);font-size:22px;box-shadow:0 0 24px #d3a74b22}.brand h1{font-family:Georgia,serif;letter-spacing:.08em;font-size:21px;margin:0}.brand small{display:block;color:var(--muted);letter-spacing:.16em;font-size:10px;text-transform:uppercase}.practice{border:1px solid #6d5731;color:var(--gold);padding:7px 12px;border-radius:30px;font-size:11px;letter-spacing:.12em;text-transform:uppercase}
        .layout{display:grid;grid-template-columns:minmax(300px,1.1fr) minmax(340px,.9fr);gap:20px}.panel{background:linear-gradient(145deg,#172438ed,#0d1624f2);border:1px solid var(--line);border-radius:18px;padding:22px;box-shadow:0 18px 50px #0005}.wheel-panel{text-align:center;display:flex;flex-direction:column;align-items:center}.eyebrow{color:var(--gold);font-size:10px;letter-spacing:.2em;text-transform:uppercase}.wheel-wrap{position:relative;width:min(100%,390px);aspect-ratio:1;margin:20px auto 14px;display:grid;place-items:center}.wheel-outer{position:absolute;inset:0;border-radius:50%;background:linear-gradient(135deg,#f3d997,#725125 28%,#1a2635 52%,#d6ad62 80%,#533b1c);padding:12px;box-shadow:0 0 0 2px #f5dc9a44,0 20px 48px #0009}.wheel-track{position:relative;width:100%;height:100%;border-radius:50%;border:7px solid #9d7941;background:#101b2b;overflow:hidden;transition:transform 5s cubic-bezier(.12,.75,.12,1);box-shadow:inset 0 0 30px #000}.wheel-track:before{content:"";position:absolute;inset:0;border-radius:50%;background:conic-gradient(#b88b42 0 2deg,#172335 2deg 9.72deg,#b88b42 9.72deg 10deg,#172335 10deg 19.44deg,#b88b42 19.44deg 19.72deg,#172335 19.72deg 29.16deg,#b88b42 29.16deg 29.44deg,#172335 29.44deg 360deg);opacity:.7}.number-ring{position:absolute;inset:0}.pocket{position:absolute;left:50%;top:50%;width:29px;height:29px;margin:-14.5px;border-radius:50%;display:grid;place-items:center;font-size:10px;font-weight:800;border:1px solid #d6b46d;color:#fff;text-shadow:0 1px 2px #000;transform:rotate(var(--angle)) translateY(-145px) rotate(calc(-1 * var(--angle)));z-index:2}.pocket.red{background:#a8323a}.pocket.black{background:#10141c}.pocket.green{background:#16815c}.hub{position:absolute;z-index:3;width:82px;height:82px;border-radius:50%;display:grid;place-items:center;background:radial-gradient(circle at 35% 30%,#f4dda2,#8a642e 65%,#322316);border:5px solid #6e5129;box-shadow:0 0 0 5px #142237,0 0 24px #eac56a33;font-family:Georgia,serif;color:#1a1720;font-size:17px;font-weight:bold}.pointer{position:absolute;z-index:5;top:-4px;left:50%;transform:translateX(-50%);width:0;height:0;border-left:13px solid transparent;border-right:13px solid transparent;border-top:29px solid #f5d88f;filter:drop-shadow(0 2px 3px #000)}
        .result{display:flex;align-items:center;gap:12px;min-height:54px}.result-ball{width:48px;height:48px;border-radius:50%;display:grid;place-items:center;font-size:21px;font-weight:800;border:2px solid #d4b36e;background:#152134}.result-ball.red{background:#a8323a}.result-ball.black{background:#090e16}.result-ball.green{background:#16815c}.status{color:var(--muted);font-size:12px;text-align:left}.status strong{display:block;color:#f5e6c5;font-size:14px}.muted{color:var(--muted);font-size:12px}
        .section-title{display:flex;justify-content:space-between;align-items:center;margin:0 0 14px}.section-title h2{font-size:16px;margin:0;font-weight:650}.picks{display:grid;gap:14px}.pick-group{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:7px}.pick-group.wide{grid-template-columns:repeat(3,minmax(0,1fr))}.pick{border:1px solid #34455b;background:#17263a;color:#dce4ef;border-radius:9px;padding:9px 5px;font-size:12px;cursor:pointer;transition:.15s}.pick:hover{border-color:var(--gold)}.pick.active{background:#6b5128;border-color:#e5c47a;color:#fff4d8;box-shadow:0 0 0 1px #e5c47a44}.pick.red{background:#632b35}.pick.black{background:#0a101a}.pick.green{background:#126044}.pick.active.red,.pick.active.black,.pick.active.green{outline:2px solid var(--gold);outline-offset:1px}.number-grid{display:grid;grid-template-columns:repeat(12,1fr);gap:5px}.number-grid .pick{padding:8px 0;font-weight:700}.actions{display:flex;align-items:center;gap:12px;margin-top:18px}.primary{border:0;border-radius:10px;padding:13px 18px;background:linear-gradient(120deg,#f1d48e,#bd8d43);color:#1b1720;font-weight:800;cursor:pointer;flex:1}.primary:disabled{opacity:.45;cursor:not-allowed}.clear{border:1px solid #42536a;background:transparent;color:#c5d0de;border-radius:10px;padding:12px 14px;cursor:pointer}.notice{margin-top:12px;padding:11px 13px;border:1px solid #34465d;border-radius:10px;color:#b9c6d6;font-size:12px}.notice.error{border-color:#8f3d49;color:#ffb6bc}.notice.success{border-color:#287a5d;color:#a7e7c8}.history{margin-top:20px}.history-row{display:flex;justify-content:space-between;border-top:1px solid #29384b;padding:9px 0;color:#b8c6d8;font-size:12px}.footer{text-align:center;color:#77879d;font-size:11px;margin-top:22px}
        @media(max-width:820px){.layout{grid-template-columns:1fr}.wheel-wrap{width:min(88vw,360px)}.pocket{transform:rotate(var(--angle)) translateY(-132px) rotate(calc(-1 * var(--angle)))}}
        @media(max-width:440px){.shell{padding:18px 11px 36px}.panel{padding:15px}.brand h1{font-size:17px}.pick-group{grid-template-columns:repeat(3,minmax(0,1fr))}.number-grid{grid-template-columns:repeat(6,1fr)}.practice{font-size:9px}.pocket{width:25px;height:25px;margin:-12.5px;transform:rotate(var(--angle)) translateY(-115px) rotate(calc(-1 * var(--angle)))}}
        @media(prefers-reduced-motion:reduce){*,*:before,*:after{transition:none!important;scroll-behavior:auto!important}}
    </style>
</head>
<body>
<main class="shell">
    <header class="top">
        <div class="brand"><div class="mark">♛</div><div><h1>ROYAL ROULETTE</h1><small>Classic European • Single Zero</small></div></div>
        <div style="display:flex;align-items:center;gap:10px">
            <div class="practice">Practice mode · No cash play</div>
            @can('royal-roulette.manage')
                <button class="clear" id="openRound" type="button">Open next round</button>
            @endcan
        </div>
    </header>
    <div class="layout">
        <section class="panel wheel-panel">
            <div class="eyebrow">The grand wheel</div>
            <div class="wheel-wrap" aria-label="European roulette wheel">
                <div class="wheel-outer"><div class="wheel-track" id="wheel"><div class="number-ring" id="numberRing"></div></div></div>
                <div class="pointer"></div><div class="hub">ROYAL</div>
            </div>
            <div class="result">
                <div class="result-ball" id="resultBall">—</div>
                <div class="status"><strong id="roundStatus">Connecting to table…</strong><span id="roundInfo">Loading the current round</span></div>
            </div>
            <div class="notice" id="integrity">Server-authoritative results. The winning number is not chosen by this browser.</div>
            <div class="history" style="width:100%;text-align:left"><div class="section-title"><h2>Latest result</h2><span class="muted" id="roundId">Round —</span></div><div class="history-row"><span>Commitment</span><span id="commitment" style="max-width:65%;overflow-wrap:anywhere">Waiting…</span></div></div>
        </section>
        <section class="panel">
            <div class="section-title"><h2>Place your prediction</h2><span class="muted">Choose up to 12</span></div>
            <div class="picks">
                <div><div class="eyebrow" style="margin-bottom:8px">Straight number</div><div class="number-grid" id="numbers"></div></div>
                <div><div class="eyebrow" style="margin-bottom:8px">Outside selections</div><div class="pick-group">
                    <button class="pick red" data-type="color" data-value="red">Red</button><button class="pick black" data-type="color" data-value="black">Black</button>
                    <button class="pick" data-type="parity" data-value="odd">Odd</button><button class="pick" data-type="parity" data-value="even">Even</button>
                    <button class="pick" data-type="range" data-value="low">1–18</button><button class="pick" data-type="range" data-value="high">19–36</button>
                </div></div>
                <div><div class="eyebrow" style="margin-bottom:8px">Dozens & columns</div><div class="pick-group wide">
                    <button class="pick" data-type="dozen" data-value="1">1st dozen</button><button class="pick" data-type="dozen" data-value="2">2nd dozen</button><button class="pick" data-type="dozen" data-value="3">3rd dozen</button>
                    <button class="pick" data-type="column" data-value="1">Column 1</button><button class="pick" data-type="column" data-value="2">Column 2</button><button class="pick" data-type="column" data-value="3">Column 3</button>
                </div></div>
            </div>
            <div class="actions"><button class="primary" id="submit" disabled>Submit prediction</button><button class="clear" id="clear">Clear</button></div>
            <div class="notice" id="message" role="status" aria-live="polite">Waiting for an administrator to open a practice round.</div>
            <div class="history"><div class="section-title"><h2>Your selections</h2><span class="muted" id="selectionCount">0 / 12</span></div><div class="muted" id="selectionList">No selections yet.</div></div>
        </section>
    </div>
    <div class="footer">Royal Roulette is a free entertainment experience. No deposits, wagers, cash prizes or redeemable points.</div>
</main>
<script>
(() => {
    const order=[0,32,15,19,4,21,2,25,17,34,6,27,13,36,11,30,8,23,10,5,24,16,33,1,20,14,31,9,22,18,29,7,28,12,35,3,26];
    const red=new Set([1,3,5,7,9,12,14,16,18,19,21,23,25,27,30,32,34,36]);
    const wheel=document.getElementById('wheel'), ring=document.getElementById('numberRing');
    const openRound=document.getElementById('openRound');
    const numbers=document.getElementById('numbers'), submit=document.getElementById('submit');
    const message=document.getElementById('message'), selections=[];
    let current=null, submitted=false, lastResolved=null, lastRoundId=null;
    const color=n=>n===0?'green':red.has(n)?'red':'black';
    order.forEach((n,i)=>{const el=document.createElement('span');el.className='pocket '+color(n);el.textContent=n;el.style.setProperty('--angle',(i*360/order.length)+'deg');ring.appendChild(el);});
    for(let n=0;n<=36;n++){const b=document.createElement('button');b.className='pick '+color(n);b.textContent=n;b.dataset.type='number';b.dataset.value=n;numbers.appendChild(b);}
    const label=s=>({number:'Number '+s.value,color:s.value,parity:s.value,range:s.value==='low'?'1–18':'19–36',dozen:'Dozen '+s.value,column:'Column '+s.value}[s.type]);
    function render(){document.querySelectorAll('.pick').forEach(b=>b.classList.toggle('active',selections.some(s=>s.type===b.dataset.type&&String(s.value)===b.dataset.value)));document.getElementById('selectionCount').textContent=selections.length+' / 12';document.getElementById('selectionList').textContent=selections.length?selections.map(label).join(' · '):'No selections yet.';submit.disabled=!current||current.status!=='open'||submitted||selections.length===0;}
    document.querySelectorAll('.pick').forEach(b=>b.addEventListener('click',()=>{if(!current||current.status!=='open'||submitted)return;const item={type:b.dataset.type,value:['number','dozen','column'].includes(b.dataset.type)?Number(b.dataset.value):b.dataset.value};const i=selections.findIndex(s=>s.type===item.type&&s.value===item.value);if(i>=0)selections.splice(i,1);else if(selections.length<12)selections.push(item);render();}));
    document.getElementById('clear').addEventListener('click',()=>{if(submitted)return;selections.splice(0);render();});
    function notice(text,kind=''){message.textContent=text;message.className='notice '+kind;}
    if(openRound){openRound.addEventListener('click',async()=>{openRound.disabled=true;try{const res=await fetch('/royal-roulette/rounds',{method:'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content}});const json=await res.json();if(!res.ok)throw new Error(json.message||Object.values(json.errors||{}).flat().join(' ')||'Could not open a new round.');selections.splice(0);submitted=false;lastRoundId=null;notice('A new practice round is open.','success');await loadRound();}catch(e){notice(e.message,'error');openRound.disabled=false;}});}
    async function showResult(round){const n=Number(round.result);const ball=document.getElementById('resultBall');ball.textContent=n;ball.className='result-ball '+color(n);document.getElementById('roundStatus').textContent='Result: '+n+' · '+color(n);try{const payload='gameply.royal-roulette.v1|'+round.uuid+'|'+round.revealed_seed+'|'+n;const digest=await crypto.subtle.digest('SHA-256',new TextEncoder().encode(payload));const actual=Array.from(new Uint8Array(digest)).map(b=>b.toString(16).padStart(2,'0')).join('');const valid=actual===round.commitment;document.getElementById('roundInfo').textContent=valid?'Commitment verified':'Commitment mismatch';document.getElementById('integrity').textContent=valid?'Result commitment verified in this browser.':'WARNING: result commitment did not match the revealed seed.';document.getElementById('integrity').className='notice '+(valid?'success':'error');}catch(e){document.getElementById('roundInfo').textContent='Verification unavailable in this browser';}}
    async function loadRound(){try{const res=await fetch('/royal-roulette/rounds/current',{headers:{'Accept':'application/json'}});if(!res.ok)throw new Error('Could not load the round.');const json=await res.json();current=json.data;if(!current){document.getElementById('roundStatus').textContent='No open practice round';document.getElementById('roundInfo').textContent='Please wait for the next round';render();return;}if(lastRoundId!==current.uuid){selections.splice(0);if(current.prediction&&Array.isArray(current.prediction.selections))selections.push(...current.prediction.selections);submitted=!!current.prediction_submitted;lastRoundId=current.uuid;lastResolved=null;wheel.style.transition='none';wheel.style.transform='rotate(0deg)';void wheel.offsetWidth;wheel.style.transition='';}else{submitted=!!current.prediction_submitted;}if(openRound)openRound.disabled=current.status==='open';document.getElementById('roundId').textContent='Round '+current.uuid.slice(0,8);document.getElementById('commitment').textContent=current.commitment; if(current.status==='resolved'){if(lastResolved!==current.uuid){const index=order.indexOf(Number(current.result));const angle=360*8-(index*360/order.length);wheel.style.transform='rotate('+angle+'deg)';lastResolved=current.uuid;setTimeout(()=>showResult(current),5100);}else showResult(current);submitted=true;if(current.prediction&&Array.isArray(current.prediction.outcomes)){notice('Your predictions: '+current.prediction.outcomes.map(o=>label(o)+' '+(o.correct?'✓':'✕')).join(' · '),'success');}else{notice('This round has finished. Waiting for the next round.');}}else{document.getElementById('roundStatus').textContent='Predictions are open';document.getElementById('roundInfo').textContent='Closes '+new Date(current.closes_at).toLocaleTimeString();notice('Choose your predictions and submit once before the round closes.');}render();}catch(e){notice(e.message,'error');}}
    submit.addEventListener('click',async()=>{if(!current||!selections.length)return;submit.disabled=true;try{const res=await fetch('/royal-roulette/rounds/'+current.id+'/predictions',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify({idempotency_key:crypto.randomUUID(),selections})});const json=await res.json();if(!res.ok)throw new Error(json.message||Object.values(json.errors||{}).flat().join(' ')||'Prediction could not be submitted.');submitted=true;notice('Prediction submitted successfully. You cannot change it after submission.','success');render();}catch(e){notice(e.message,'error');render();}});
    loadRound();setInterval(loadRound,5000);
})();
</script>
</body>
</html>
