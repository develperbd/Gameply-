<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Video Poker · Gameply</title>
    <style>
        :root{color-scheme:dark;--gold:#e8c77b;--panel:#111d2a;--muted:#a4b4c6;--line:#31465a}
        *{box-sizing:border-box}body{margin:0;min-height:100vh;background:radial-gradient(ellipse at 50% -20%,#2b455b 0,#0c1925 48%,#060c12 100%);color:#f5f1e8;font:15px/1.5 Inter,ui-sans-serif,system-ui,-apple-system,Segoe UI,sans-serif}
        .shell{max-width:1120px;margin:auto;padding:26px 18px 48px}.top{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:22px}.brand{display:flex;align-items:center;gap:12px}.mark{width:44px;height:44px;border:1px solid #b89553;border-radius:50%;display:grid;place-items:center;color:var(--gold);font-size:22px}.brand h1{font:22px Georgia,serif;letter-spacing:.1em;margin:0}.brand small{display:block;color:var(--muted);font-size:10px;letter-spacing:.17em;text-transform:uppercase}.badge{border:1px solid #6c5732;color:var(--gold);padding:7px 12px;border-radius:30px;font-size:10px;letter-spacing:.13em;text-transform:uppercase}
        .table{border:1px solid #8d7142;border-radius:24px;padding:28px 20px;background:radial-gradient(ellipse at 50% 45%,#17634e 0,#0b4c3a 45%,#073326 100%);box-shadow:0 24px 70px #0008,inset 0 0 0 7px #4d3a22,inset 0 0 0 9px #c5a15d33;text-align:center}
        .table h2{font:13px Georgia,serif;letter-spacing:.2em;text-transform:uppercase;color:#e6d3a4;margin:0 0 18px}.cards{display:flex;justify-content:center;align-items:center;gap:14px;flex-wrap:wrap;min-height:145px}
        .card{position:relative;width:92px;height:132px;border-radius:10px;background:linear-gradient(145deg,#fffefa,#e8e5dc);color:#17202b;box-shadow:0 8px 16px #0006;border:2px solid #d4d0c5;display:flex;flex-direction:column;justify-content:space-between;padding:9px 10px;font-family:Georgia,serif;cursor:pointer}
        .card.red{color:#b02e3b}.card .rank{font-size:21px;font-weight:bold;line-height:1}.card .suit{font-size:30px;align-self:center}.card .bottom{transform:rotate(180deg);align-self:flex-end}.card.held{border:3px solid var(--gold);box-shadow:0 0 0 4px #e8c77b44,0 8px 16px #0006;transform:translateY(-8px)}.card:disabled{cursor:default}.card:focus-visible,.button:focus-visible{outline:3px solid white;outline-offset:3px}
        .hold-note{min-height:22px;color:#f0dfb5;font-size:12px;margin:12px 0}.controls{display:flex;justify-content:center;gap:12px;flex-wrap:wrap;margin:12px auto}.button{border:1px solid #c9a867;border-radius:10px;padding:12px 22px;background:linear-gradient(125deg,#f0d995,#b17d38);color:#1a1720;font-weight:800;cursor:pointer;min-width:150px}.button.secondary{background:#172b37;color:#f1e2bd;border-color:#607b7a}.button:disabled{opacity:.4;cursor:not-allowed}
        .status{margin:14px auto 0;text-align:center;color:#d8e7df;font-size:13px;min-height:24px}.notice{max-width:720px;margin:12px auto 0;text-align:center;border:1px solid #5c786d;background:#092c24aa;border-radius:10px;padding:10px 13px;color:#d1e6db;font-size:12px}.notice.success{border-color:#b99a57;color:#f3dfa9}.notice.error{border-color:#a74c55;color:#ffc3c8}
        .lower{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:20px}.panel{background:linear-gradient(145deg,#172638ed,#0d1724f2);border:1px solid var(--line);border-radius:16px;padding:18px}.panel h3{font-size:14px;margin:0 0 12px}.score{font:24px Georgia,serif;color:var(--gold)}.muted{color:var(--muted);font-size:12px}.history{display:flex;gap:8px;flex-wrap:wrap}.history-item{border:1px solid #34495d;border-radius:9px;padding:8px 10px;background:#0d1a27;font-size:11px}.rules{margin-top:18px;border-top:1px solid #304253;padding-top:14px;color:#d4dfeb;font-size:12px}.rules summary{cursor:pointer;color:var(--gold);font-weight:700}.rules p{color:var(--muted);line-height:1.7}.footer{text-align:center;color:#7e90a3;font-size:11px;margin-top:20px}
        @media(max-width:650px){.shell{padding:18px 10px 32px}.top{align-items:flex-start}.brand h1{font-size:18px}.table{padding:20px 8px;border-radius:18px}.card{width:61px;height:90px;padding:6px}.card .rank{font-size:15px}.card .suit{font-size:20px}.cards{gap:7px;min-height:100px}.lower{grid-template-columns:1fr}.button{min-width:125px}}
        @media(prefers-reduced-motion:reduce){*,*:before,*:after{transition:none!important;scroll-behavior:auto!important}}
    </style>
</head>
<body>
<main class="shell">
    <header class="top">
        <div class="brand"><div class="mark">♣</div><div><h1>VIDEO POKER</h1><small>Five-card draw · Hold &amp; draw</small></div></div>
        <div class="badge">Practice table · No cash play</div>
    </header>
    <section class="table" aria-label="Video Poker table">
        <h2>Your five-card hand</h2>
        <div class="cards" id="cards" aria-live="polite"><span class="muted">Deal a hand to begin</span></div>
        <div class="hold-note" id="holdNote">Select the cards you want to hold.</div>
        <div class="controls">
            <button class="button" id="deal">Deal new hand</button>
            <button class="button secondary" id="draw" disabled>Draw replacements</button>
        </div>
        <div class="status" id="status" aria-live="polite">Deal five cards, hold any cards you want, then draw.</div>
        <div class="notice" id="integrity">The deck is shuffled and dealt on the server. Undealt cards remain hidden until the hand is settled.</div>
    </section>
    <section class="lower">
        <div class="panel">
            <h3>Practice score</h3>
            <div class="score" id="score">0 points</div>
            <p class="muted" id="category">No completed hand yet.</p>
            <p class="muted" id="commitment">Deck commitment: —</p>
            <p class="muted">Points are entertainment-only. They are not money, a balance, or redeemable rewards.</p>
        </div>
        <div class="panel">
            <h3>Recent hands</h3>
            <div class="history" id="history"><span class="muted">No completed hands yet.</span></div>
        </div>
    </section>
    <details class="rules">
        <summary>Hand rankings and practice scores</summary>
        <p>Royal Flush 800 · Straight Flush 500 · Four of a Kind 250 · Full House 100 · Flush 80 · Straight 50 · Three of a Kind 25 · Two Pair 10 · Jacks or Better 5 · Other hands 0.</p>
        <p>Aces are high or low only for A-2-3-4-5 and 10-J-Q-K-A. Jacks or Better means a pair of Jacks, Queens, Kings, or Aces. Hold any subset of the first five cards; replacements are drawn by the server. No stake is deducted, and scores have no monetary value.</p>
    </details>
    <div class="footer">Video Poker is a free entertainment game. No deposits, wagers, cash prizes, withdrawals or redeemable balances.</div>
</main>
<script>
(() => {
    const csrf=document.querySelector('meta[name="csrf-token"]').content;
    const cardsElement=document.getElementById('cards'),deal=document.getElementById('deal'),draw=document.getElementById('draw');
    const status=document.getElementById('status'),holdNote=document.getElementById('holdNote');
    const symbols={clubs:'♣',diamonds:'♦',hearts:'♥',spades:'♠'};
    let round=null,held=new Set();

    function cardElement(card,index,canHold){
        const button=document.createElement('button');button.type='button';button.className='card '+(['hearts','diamonds'].includes(card.suit)?'red':'black');
        const isHeld=held.has(index);button.classList.toggle('held',isHeld);button.disabled=!canHold;
        button.dataset.position=String(index);button.setAttribute('aria-pressed',String(isHeld));button.setAttribute('aria-label',(isHeld?'Held: ':'Not held: ')+card.rank+' of '+card.suit);
        const rank=document.createElement('span');rank.className='rank';rank.textContent=card.rank;
        const suit=document.createElement('span');suit.className='suit';suit.textContent=symbols[card.suit];
        const bottom=document.createElement('span');bottom.className='rank bottom';bottom.textContent=card.rank;
        button.append(rank,suit,bottom);
        if(canHold)button.addEventListener('click',()=>{if(held.has(index))held.delete(index);else held.add(index);render();cardsElement.querySelector('[data-position="'+index+'"]')?.focus();});
        return button;
    }

    function renderHistory(items){
        const list=document.getElementById('history');list.replaceChildren();
        if(!items.length){const empty=document.createElement('span');empty.className='muted';empty.textContent='No completed hands yet.';list.appendChild(empty);return;}
        items.forEach(item=>{const entry=document.createElement('div');entry.className='history-item';entry.textContent=item.hand_category.replaceAll('_',' ')+' · '+item.score_awarded+' pts';entry.title=item.uuid;list.appendChild(entry);});
    }

    function render(){
        if(!round){deal.disabled=false;draw.disabled=true;return;}
        const open=round.status==='hold_open';
        const visibleCards=open?round.initial_cards:round.final_cards;
        cardsElement.replaceChildren();
        (visibleCards||[]).forEach((card,index)=>cardsElement.appendChild(cardElement(card,index,open)));
        deal.disabled=open;draw.disabled=!open;
        holdNote.textContent=open?'Held '+held.size+' of 5 cards. Tap a card to toggle hold.':'Final hand — cards are locked.';
        document.getElementById('commitment').textContent='Deck commitment: '+round.deck_commitment;
        if(round.status==='settled'){
            document.getElementById('score').textContent=round.score_awarded+' points';
            document.getElementById('category').textContent=round.hand_category.replaceAll('_',' ').toUpperCase();
            status.textContent=round.hand_category.replaceAll('_',' ').toUpperCase()+' · '+round.score_awarded+' practice points';
            if(round.revealed_deck)verifyDeck(round);
        }else{status.textContent='Choose the cards to hold, then draw replacements.';}
    }

    async function verifyDeck(value){
        try{
            const digest=await crypto.subtle.digest('SHA-256',new TextEncoder().encode(JSON.stringify(value.revealed_deck)));
            const hash=Array.from(new Uint8Array(digest)).map(byte=>byte.toString(16).padStart(2,'0')).join('');
            const valid=hash===value.deck_commitment;const notice=document.getElementById('integrity');
            notice.textContent=valid?'Deck commitment verified in this browser.':'WARNING: revealed deck does not match its commitment.';
            notice.className='notice '+(valid?'success':'error');
        }catch(error){document.getElementById('integrity').textContent='Deck verification is unavailable in this browser.';}
    }

    async function load(){
        const response=await fetch('/video-poker/rounds/current',{headers:{'Accept':'application/json'}});
        const json=await response.json();round=json.data;held=new Set(round?.held_positions||[]);renderHistory(json.history||[]);render();
    }

    async function start(){
        deal.disabled=true;
        try{
            const response=await fetch('/video-poker/rounds',{method:'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf}});
            const json=await response.json();if(!response.ok)throw new Error(json.message||Object.values(json.errors||{}).flat().join(' ')||'Could not deal a hand.');
            round=json.data;held=new Set();document.getElementById('score').textContent='0 points';document.getElementById('category').textContent='Choose cards to hold.';document.getElementById('integrity').textContent='The deck is shuffled and dealt on the server. Undealt cards remain hidden until the hand is settled.';document.getElementById('integrity').className='notice';render();
        }catch(error){status.textContent=error.message;deal.disabled=false;}
    }

    async function drawCards(){
        if(!round)return;draw.disabled=true;
        try{
            const response=await fetch('/video-poker/rounds/'+round.id+'/draw',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({held_positions:[...held].sort((a,b)=>a-b),idempotency_key:crypto.randomUUID(),state_version:round.state_version})});
            const json=await response.json();if(!response.ok)throw new Error(json.message||Object.values(json.errors||{}).flat().join(' ')||'Could not draw replacements.');
            round=json.data;held=new Set(round.held_positions||[]);render();await load();
        }catch(error){status.textContent=error.message;render();}
    }

    deal.addEventListener('click',start);draw.addEventListener('click',drawCards);
    load().catch(error=>{status.textContent=error.message;});
})();
</script>
</body>
</html>
