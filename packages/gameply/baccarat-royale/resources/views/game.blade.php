<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Baccarat Royale · Gameply</title>
    <style>
        :root{color-scheme:dark;--gold:#e8c77b;--ink:#071018;--panel:#111d2a;--muted:#a4b4c6;--line:#31465a;--felt:#104b3b}
        *{box-sizing:border-box}body{margin:0;min-height:100vh;background:radial-gradient(ellipse at 50% -20%,#2b455b 0,#0c1925 48%,#060c12 100%);color:#f5f1e8;font:15px/1.5 Inter,ui-sans-serif,system-ui,-apple-system,Segoe UI,sans-serif}
        .shell{max-width:1120px;margin:auto;padding:26px 18px 48px}.top{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:22px}.brand{display:flex;align-items:center;gap:12px}.mark{width:44px;height:44px;border:1px solid #b89553;border-radius:50%;display:grid;place-items:center;color:var(--gold);font-size:22px}.brand h1{font:22px Georgia,serif;letter-spacing:.1em;margin:0}.brand small{display:block;color:var(--muted);font-size:10px;letter-spacing:.17em;text-transform:uppercase}.badge{border:1px solid #6c5732;color:var(--gold);padding:7px 12px;border-radius:30px;font-size:10px;letter-spacing:.13em;text-transform:uppercase}
        .table{border:1px solid #8d7142;border-radius:24px;padding:24px;background:radial-gradient(ellipse at 50% 45%,#17634e 0,#0b4c3a 45%,#073326 100%);box-shadow:0 24px 70px #0008,inset 0 0 0 7px #4d3a22,inset 0 0 0 9px #c5a15d33}
        .hands{display:grid;grid-template-columns:1fr 1fr;gap:18px}.hand-area{padding:14px;text-align:center}.hand-area h2{font:13px Georgia,serif;letter-spacing:.2em;text-transform:uppercase;color:#e6d3a4;margin:0 0 13px}.cards{display:flex;justify-content:center;align-items:center;gap:9px;min-height:116px;flex-wrap:wrap}
        .playing-card{position:relative;width:70px;height:100px;border-radius:9px;background:linear-gradient(145deg,#fffefa,#e8e5dc);color:#17202b;box-shadow:0 8px 16px #0006;border:1px solid #d4d0c5;display:flex;flex-direction:column;justify-content:space-between;padding:7px 8px;font-family:Georgia,serif}
        .playing-card.red{color:#b02e3b}.playing-card .rank{font-size:18px;font-weight:bold;line-height:1}.playing-card .suit{font-size:23px;align-self:center}.playing-card .bottom{transform:rotate(180deg);align-self:flex-end}
        .total{font:14px Georgia,serif;color:#f0dfb5;margin-top:9px}.total strong{font-size:20px;color:white}
        .prediction{display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin:22px auto 8px}.choice{border:1px solid #c9a867;border-radius:10px;padding:12px 22px;min-width:130px;background:#132b32;color:#f2e5c5;font-weight:800;cursor:pointer}.choice[data-value="player"].active{background:#174e91;border-color:#87b8ed}.choice[data-value="banker"].active{background:#872e3c;border-color:#f1a5ae}.choice[data-value="tie"].active{background:#17634e;border-color:#8de0b6}.choice:disabled{opacity:.4;cursor:not-allowed}.choice:focus-visible,.button:focus-visible{outline:3px solid white;outline-offset:3px}
        .button{border:1px solid #c9a867;border-radius:10px;padding:12px 20px;background:linear-gradient(125deg,#f0d995,#b17d38);color:#1a1720;font-weight:800;cursor:pointer;min-width:150px}.button:disabled{opacity:.4;cursor:not-allowed}.status{margin:14px auto 0;text-align:center;color:#d8e7df;font-size:13px;min-height:24px}.notice{max-width:720px;margin:12px auto 0;text-align:center;border:1px solid #5c786d;background:#092c24aa;border-radius:10px;padding:10px 13px;color:#d1e6db;font-size:12px}.notice.success{border-color:#b99a57;color:#f3dfa9}.notice.error{border-color:#a74c55;color:#ffc3c8}
        .lower{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:20px}.panel{background:linear-gradient(145deg,#172638ed,#0d1724f2);border:1px solid var(--line);border-radius:16px;padding:18px}.panel h3{font-size:14px;margin:0 0 12px}.score{font:24px Georgia,serif;color:var(--gold)}.muted{color:var(--muted);font-size:12px}.history{display:flex;gap:8px;flex-wrap:wrap}.history-item{border:1px solid #34495d;border-radius:9px;padding:8px 10px;background:#0d1a27;font-size:11px}.rules{margin-top:18px;border-top:1px solid #304253;padding-top:14px;color:#d4dfeb;font-size:12px}.rules summary{cursor:pointer;color:var(--gold);font-weight:700}.rules p{color:var(--muted);line-height:1.7}.footer{text-align:center;color:#7e90a3;font-size:11px;margin-top:20px}
        @media(max-width:650px){.shell{padding:18px 10px 32px}.top{align-items:flex-start}.brand h1{font-size:18px}.table{padding:14px 8px;border-radius:18px}.hands{grid-template-columns:1fr;gap:5px}.playing-card{width:60px;height:88px}.cards{min-height:96px;gap:6px}.lower{grid-template-columns:1fr}.choice{min-width:95px;padding:11px 13px}}
        @media(prefers-reduced-motion:reduce){*,*:before,*:after{transition:none!important;scroll-behavior:auto!important}}
    </style>
</head>
<body>
<main class="shell">
    <header class="top">
        <div class="brand"><div class="mark">♦</div><div><h1>BACCARAT ROYALE</h1><small>Player · Banker · Tie</small></div></div>
        <div class="badge">Practice table · No cash play</div>
    </header>
    <section class="table" aria-label="Baccarat practice table">
        <div class="hands">
            <section class="hand-area">
                <h2>Player</h2>
                <div class="cards" id="playerCards" aria-live="polite"><span class="muted">Awaiting deal</span></div>
                <div class="total" id="playerTotal">Total: —</div>
            </section>
            <section class="hand-area">
                <h2>Banker</h2>
                <div class="cards" id="bankerCards" aria-live="polite"><span class="muted">Awaiting deal</span></div>
                <div class="total" id="bankerTotal">Total: —</div>
            </section>
        </div>
        <div class="prediction" id="predictionChoices">
            <button type="button" class="choice" data-value="player">Player</button>
            <button type="button" class="choice" data-value="banker">Banker</button>
            <button type="button" class="choice" data-value="tie">Tie</button>
        </div>
        <div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap">
            <button class="button" id="startRound">Open practice round</button>
            <button class="button" id="lockPrediction" disabled>Lock prediction &amp; deal</button>
        </div>
        <div class="status" id="roundStatus" aria-live="polite">Open a round, choose Player, Banker, or Tie, then lock your prediction.</div>
        <div class="notice" id="integrity">The server shuffles and deals. The complete shoe is revealed only after settlement.</div>
    </section>
    <section class="lower">
        <div class="panel">
            <h3>Practice score</h3>
            <div class="score" id="score">0 points</div>
            <p class="muted">Correct Player or Banker: 100 points. Correct Tie: 800 points. No stake, no cash value, no redeemable balance.</p>
            <p class="muted" id="commitment">Shoe commitment: —</p>
        </div>
        <div class="panel">
            <h3>Recent rounds</h3>
            <div class="history" id="history"><span class="muted">No completed rounds yet.</span></div>
        </div>
    </section>
    <details class="rules">
        <summary>Rules and third-card guide</summary>
        <p>Ace is 1; 2–9 count face value; 10, Jack, Queen and King are 0. Hand totals use the last digit of the sum. A natural 8 or 9 stops all draws. Player draws on 0–5 and stands on 6–7. If Player stands, Banker draws on 0–5. If Player draws, Banker draws on 0–2; on 3 unless Player's third card is 8; on 4 with Player third card 2–7; on 5 with 4–7; on 6 with 6–7; Banker stands on 7.</p>
        <p>For context, standard eight-deck baccarat has approximate long-run outcomes of Player 44.62%, Banker 45.86%, and Tie 9.52%. These are theoretical reference frequencies, not guarantees or predictions for an individual round. Choose one practice prediction before the deal. Correct Player or Banker prediction earns 100 practice points; correct Tie earns 800. Incorrect predictions earn zero. These scores are entertainment-only and cannot be transferred or redeemed.</p>
    </details>
    <div class="footer">Baccarat Royale is a free entertainment game. No deposits, wagers, cash prizes, withdrawals or redeemable balances.</div>
</main>
<script>
(() => {
    const csrf=document.querySelector('meta[name="csrf-token"]').content;
    const playerCards=document.getElementById('playerCards'),bankerCards=document.getElementById('bankerCards');
    const start=document.getElementById('startRound'),lock=document.getElementById('lockPrediction'),status=document.getElementById('roundStatus');
    const choices=[...document.querySelectorAll('.choice')];
    const symbols={clubs:'♣',diamonds:'♦',hearts:'♥',spades:'♠'};
    let round=null,selected=null;

    function cardElement(card){
        const element=document.createElement('div');
        element.className='playing-card '+(['hearts','diamonds'].includes(card.suit)?'red':'black');
        element.setAttribute('aria-label',card.rank+' of '+card.suit);
        const rank=document.createElement('span');rank.className='rank';rank.textContent=card.rank;
        const suit=document.createElement('span');suit.className='suit';suit.textContent=symbols[card.suit];
        const bottom=document.createElement('span');bottom.className='rank bottom';bottom.textContent=card.rank;
        element.append(rank,suit,bottom);return element;
    }
    function renderCards(container,cards){
        container.replaceChildren();
        if(!cards.length){const empty=document.createElement('span');empty.className='muted';empty.textContent='Awaiting deal';container.appendChild(empty);return;}
        cards.forEach(card=>container.appendChild(cardElement(card)));
    }
    function renderHistory(items){
        const list=document.getElementById('history');list.replaceChildren();
        if(!items.length){const empty=document.createElement('span');empty.className='muted';empty.textContent='No completed rounds yet.';list.appendChild(empty);return;}
        items.forEach(item=>{const chip=document.createElement('div');chip.className='history-item';chip.textContent=item.outcome.toUpperCase()+' · '+item.score_awarded+' pts';chip.title=item.uuid;list.appendChild(chip);});
    }
    function render(){
        const open=round&&round.status==='prediction_open';
        choices.forEach(button=>{const active=selected===button.dataset.value;button.classList.toggle('active',active);button.setAttribute('aria-pressed',String(active));button.disabled=!open;});
        lock.disabled=!open||!selected;
        start.disabled=!!open;
        if(!round){status.textContent='Open a round, choose Player, Banker, or Tie, then lock your prediction.';return;}
        document.getElementById('commitment').textContent='Shoe commitment: '+round.shoe_commitment;
        renderCards(playerCards,round.player_cards||[]);
        renderCards(bankerCards,round.banker_cards||[]);
        if(round.status==='settled'){
            document.getElementById('playerTotal').innerHTML='Total: <strong>'+round.player_total+'</strong>';
            document.getElementById('bankerTotal').innerHTML='Total: <strong>'+round.banker_total+'</strong>';
            document.getElementById('score').textContent=round.score_awarded+' points';
            status.textContent=round.outcome.toUpperCase()+' · Your prediction: '+round.prediction.toUpperCase()+' · '+round.score_awarded+' points';
            if(round.revealed_shoe)verifyShoe(round);
        }else{
            document.getElementById('playerTotal').textContent='Total: —';
            document.getElementById('bankerTotal').textContent='Total: —';
            document.getElementById('score').textContent='0 points';
            document.getElementById('integrity').textContent='The server shuffles and deals. The complete shoe is revealed only after settlement.';
            document.getElementById('integrity').className='notice';
            status.textContent='Choose your prediction before cards are dealt.';
        }
    }
    async function verifyShoe(value){
        try{
            const digest=await crypto.subtle.digest('SHA-256',new TextEncoder().encode(JSON.stringify(value.revealed_shoe)));
            const hash=Array.from(new Uint8Array(digest)).map(byte=>byte.toString(16).padStart(2,'0')).join('');
            const valid=hash===value.shoe_commitment;
            const integrity=document.getElementById('integrity');
            integrity.textContent=valid?'Eight-deck shoe commitment verified in this browser.':'WARNING: revealed shoe does not match its commitment.';
            integrity.className='notice '+(valid?'success':'error');
        }catch(error){document.getElementById('integrity').textContent='Shoe verification is unavailable in this browser.';}
    }
    async function load(){
        const response=await fetch('/baccarat-royale/rounds/current',{headers:{'Accept':'application/json'}});
        const json=await response.json();round=json.data;renderHistory(json.history||[]);
        if(round){selected=round.prediction;render();}else{render();}
    }
    async function openRound(){
        start.disabled=true;
        try{
            const response=await fetch('/baccarat-royale/rounds',{method:'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf}});
            const json=await response.json();
            if(!response.ok)throw new Error(json.message||Object.values(json.errors||{}).flat().join(' ')||'Could not open a round.');
            round=json.data;selected=null;render();
        }catch(error){status.textContent=error.message;start.disabled=false;}
    }
    async function submit(){
        if(!round||!selected)return;
        lock.disabled=true;
        try{
            const response=await fetch('/baccarat-royale/rounds/'+round.id+'/prediction',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({prediction:selected,idempotency_key:crypto.randomUUID(),state_version:round.state_version})});
            const json=await response.json();
            if(!response.ok)throw new Error(json.message||Object.values(json.errors||{}).flat().join(' ')||'Prediction could not be locked.');
            round=json.data;render();await load();
        }catch(error){status.textContent=error.message;lock.disabled=false;}
    }
    choices.forEach(button=>button.addEventListener('click',()=>{if(round&&round.status==='prediction_open'){selected=button.dataset.value;render();}}));
    start.addEventListener('click',openRound);lock.addEventListener('click',submit);
    load().catch(error=>{status.textContent=error.message;});
})();
</script>
</body>
</html>
