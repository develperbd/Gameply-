<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Caribbean Poker · Gameply</title>
    <style>
        :root{color-scheme:dark;--gold:#e6c47b;--muted:#a9b8c7;--line:#34485b}
        *{box-sizing:border-box}body{margin:0;min-height:100vh;background:radial-gradient(ellipse at 50% -15%,#35506a 0,#101d2a 48%,#070d14 100%);color:#f5f1e8;font:15px/1.5 Inter,ui-sans-serif,system-ui,-apple-system,Segoe UI,sans-serif}
        .shell{max-width:1120px;margin:auto;padding:26px 18px 46px}.top{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:20px}.brand{display:flex;align-items:center;gap:12px}.mark{width:44px;height:44px;border:1px solid #b89553;border-radius:50%;display:grid;place-items:center;color:var(--gold);font-size:22px}.brand h1{font:22px Georgia,serif;letter-spacing:.12em;margin:0}.brand small{display:block;color:var(--muted);font-size:10px;letter-spacing:.17em;text-transform:uppercase}.badge{border:1px solid #6c5732;color:var(--gold);padding:7px 12px;border-radius:30px;font-size:10px;letter-spacing:.13em;text-transform:uppercase}
        .table{border:1px solid #9a7845;border-radius:24px;padding:26px 18px;background:radial-gradient(ellipse at 50% 45%,#17634e 0,#0b4c3a 48%,#073326 100%);box-shadow:0 24px 70px #0008,inset 0 0 0 7px #4d3a22,inset 0 0 0 9px #c5a15d33}
        .hand{padding:14px 8px 18px;text-align:center}.hand h2{font:12px Georgia,serif;letter-spacing:.2em;text-transform:uppercase;color:#e8d6aa;margin:0 0 13px}.cards{display:flex;justify-content:center;align-items:center;gap:10px;flex-wrap:wrap;min-height:132px}
        .card{width:78px;height:112px;border-radius:9px;background:linear-gradient(145deg,#fffefa,#e8e5dc);color:#17202b;border:2px solid #d4d0c5;box-shadow:0 8px 16px #0006;display:flex;flex-direction:column;justify-content:space-between;padding:7px 8px;font-family:Georgia,serif}
        .card.red{color:#b02e3b}.rank{font-size:18px;font-weight:bold;line-height:1}.suit{font-size:26px;align-self:center}.bottom{transform:rotate(180deg);align-self:flex-end}.back{background:repeating-linear-gradient(45deg,#1b3551,#1b3551 5px,#294a68 5px,#294a68 10px);border:3px solid #e4d1a3;color:#f5e7c1;display:grid;place-items:center;font-size:28px}.versus{color:#e9d7ad;font:12px Georgia,serif;letter-spacing:.22em;text-align:center;margin:2px 0}
        .controls{display:flex;justify-content:center;gap:12px;flex-wrap:wrap;margin:12px auto}.button{border:1px solid #c9a867;border-radius:10px;padding:12px 24px;background:linear-gradient(125deg,#f0d995,#b17d38);color:#1a1720;font-weight:800;cursor:pointer;min-width:150px}.button.secondary{background:#172b37;color:#f1e2bd;border-color:#607b7a}.button.fold{background:linear-gradient(125deg,#293d4b,#172532);color:#f2dfb4;border-color:#8c7148}.button:disabled{opacity:.42;cursor:not-allowed}.button:focus-visible{outline:3px solid white;outline-offset:3px}
        .status{text-align:center;color:#e4ede8;font-size:13px;min-height:25px;margin:10px auto}.notice{max-width:760px;margin:10px auto 0;text-align:center;border:1px solid #5c786d;background:#092c24aa;border-radius:10px;padding:10px 13px;color:#d1e6db;font-size:12px}.notice.success{border-color:#b99a57;color:#f3dfa9}.notice.error{border-color:#a74c55;color:#ffc3c8}
        .lower{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:20px}.panel{background:linear-gradient(145deg,#172638ed,#0d1724f2);border:1px solid var(--line);border-radius:16px;padding:18px}.panel h3{font-size:14px;margin:0 0 12px}.score{font:25px Georgia,serif;color:var(--gold)}.muted{color:var(--muted);font-size:12px}.history{display:flex;gap:8px;flex-wrap:wrap}.history-item{border:1px solid #34495d;border-radius:9px;padding:8px 10px;background:#0d1a27;font-size:11px}.rules{margin-top:18px;border-top:1px solid #304253;padding-top:14px;color:#d4dfeb;font-size:12px}.rules summary{cursor:pointer;color:var(--gold);font-weight:700}.rules p{color:var(--muted);line-height:1.7}.footer{text-align:center;color:#7e90a3;font-size:11px;margin-top:20px}
        @media(max-width:650px){.shell{padding:18px 10px 30px}.top{align-items:flex-start}.brand h1{font-size:18px}.table{padding:16px 7px;border-radius:18px}.card{width:58px;height:86px;padding:5px}.rank{font-size:14px}.suit{font-size:20px}.cards{gap:6px;min-height:100px}.lower{grid-template-columns:1fr}.button{min-width:125px}}
        @media(prefers-reduced-motion:reduce){*,*:before,*:after{transition:none!important;scroll-behavior:auto!important}}
    </style>
</head>
<body>
<main class="shell">
    <header class="top">
        <div class="brand"><div class="mark">♠</div><div><h1>CARIBBEAN POKER</h1><small>Five-card dealer challenge</small></div></div>
        <div class="badge">Free practice · No cash play</div>
    </header>
    <section class="table" aria-label="Caribbean Poker table">
        <div class="hand">
            <h2>Dealer hand · one card revealed</h2>
            <div class="cards" id="dealerCards" aria-live="polite"><span class="muted">Dealer cards are dealt with your hand.</span></div>
        </div>
        <div class="versus">VS</div>
        <div class="hand">
            <h2>Your five cards</h2>
            <div class="cards" id="playerCards"><span class="muted">Deal a round to begin.</span></div>
        </div>
        <div class="controls">
            <button class="button" id="deal">Deal new round</button>
            <button class="button" id="continue" disabled>Continue</button>
            <button class="button fold" id="fold" disabled>Fold</button>
        </div>
        <div class="status" id="status" aria-live="polite">See your hand and the dealer's up-card, then choose Continue or Fold.</div>
        <div class="notice" id="integrity">Dealer's hidden cards and the full deck stay secret until your decision is locked.</div>
    </section>
    <section class="lower">
        <div class="panel">
            <h3>Decision result</h3>
            <div class="score" id="score">0 points</div>
            <p class="muted" id="outcome">No completed round yet.</p>
            <p class="muted" id="qualification">Dealer qualification: —</p>
            <p class="muted" id="commitment">Deck commitment: —</p>
            <p class="muted">Practice points are entertainment-only. They are not money, a wallet balance, or redeemable rewards.</p>
        </div>
        <div class="panel">
            <h3>Recent decisions</h3>
            <div class="history" id="history"><span class="muted">No completed rounds yet.</span></div>
        </div>
    </section>
    <details class="rules">
        <summary>Rules and hand rankings</summary>
        <p>The dealer qualifies with any pair or better, or Ace-King high. If the dealer does not qualify, Continue is the correct decision. If the dealer qualifies, your five-card hand is compared with the dealer's hand using standard poker rankings and kickers.</p>
        <p>Rankings from highest to lowest: Royal Flush, Straight Flush, Four of a Kind, Full House, Flush, Straight, Three of a Kind, Two Pair, One Pair, High Card. Aces are high except in A-2-3-4-5. There are no wagers or stakes.</p>
        <p>Practice scores: Continue with dealer not qualified 20; Continue and beat a qualifying dealer 50; Continue and tie 15; Continue and lose 0; Fold when dealer would win 20; otherwise Fold 0.</p>
    </details>
    <div class="footer">Free entertainment and decision practice. No deposits, wagers, cash prizes, withdrawals or redeemable balances.</div>
</main>
<script>
(() => {
    const csrf=document.querySelector('meta[name="csrf-token"]').content;
    const dealerElement=document.getElementById('dealerCards'),playerElement=document.getElementById('playerCards');
    const deal=document.getElementById('deal'),continueButton=document.getElementById('continue'),foldButton=document.getElementById('fold');
    const status=document.getElementById('status'),symbols={clubs:'♣',diamonds:'♦',hearts:'♥',spades:'♠'};
    let round=null;

    function makeCard(card,hidden=false){
        const element=document.createElement('div');
        if(hidden){element.className='card back';element.textContent='♠';element.setAttribute('aria-label','Hidden dealer card');return element;}
        element.className='card '+(['hearts','diamonds'].includes(card.suit)?'red':'black');
        const rank=document.createElement('span');rank.className='rank';rank.textContent=card.rank;
        const suit=document.createElement('span');suit.className='suit';suit.textContent=symbols[card.suit];
        const bottom=document.createElement('span');bottom.className='rank bottom';bottom.textContent=card.rank;
        element.append(rank,suit,bottom);element.setAttribute('aria-label',card.rank+' of '+card.suit);return element;
    }

    function renderHistory(items){
        const list=document.getElementById('history');list.replaceChildren();
        if(!items.length){const empty=document.createElement('span');empty.className='muted';empty.textContent='No completed rounds yet.';list.appendChild(empty);return;}
        items.forEach(item=>{const entry=document.createElement('div');entry.className='history-item';entry.textContent=item.decision.toUpperCase()+' · '+item.outcome.replaceAll('_',' ')+' · '+item.score_awarded+' pts';entry.title=item.uuid;list.appendChild(entry);});
    }

    function render(){
        if(!round){return;}
        dealerElement.replaceChildren();playerElement.replaceChildren();
        if(round.status==='resolved'){
            round.dealer_cards.forEach(card=>dealerElement.appendChild(makeCard(card)));
        }else{
            dealerElement.appendChild(makeCard(round.dealer_up_card));
            for(let index=0;index<4;index++)dealerElement.appendChild(makeCard(null,true));
        }
        round.player_cards.forEach(card=>playerElement.appendChild(makeCard(card)));
        const open=round.status==='decision_open';
        deal.disabled=open;continueButton.disabled=!open;foldButton.disabled=!open;
        document.getElementById('commitment').textContent='Deck commitment: '+round.deck_commitment;
        if(open){
            status.textContent='Your turn: Continue or Fold. The dealer needs a pair or Ace-King high to qualify.';
        }else{
            document.getElementById('score').textContent=round.score_awarded+' points';
            document.getElementById('outcome').textContent=round.outcome.replaceAll('_',' ').toUpperCase()+' · '+round.player_category.replaceAll('_',' ')+' vs '+round.dealer_category.replaceAll('_',' ');
            document.getElementById('qualification').textContent='Dealer qualification: '+(round.dealer_qualifies?'Qualified':'Did not qualify');
            status.textContent=round.outcome.replaceAll('_',' ').toUpperCase()+' · '+round.score_awarded+' practice points';
            verifyDeck(round);
        }
    }

    async function verifyDeck(value){
        try{
            const digest=await crypto.subtle.digest('SHA-256',new TextEncoder().encode(JSON.stringify(value.revealed_deck)));
            const hash=Array.from(new Uint8Array(digest)).map(byte=>byte.toString(16).padStart(2,'0')).join('');
            const valid=hash===value.deck_commitment,notice=document.getElementById('integrity');
            notice.textContent=valid?'Deck commitment verified in this browser.':'WARNING: revealed deck does not match its commitment.';
            notice.className='notice '+(valid?'success':'error');
        }catch(error){document.getElementById('integrity').textContent='Deck verification is unavailable in this browser.';}
    }

    async function load(){
        const response=await fetch('/caribbean-poker/rounds/current',{headers:{'Accept':'application/json'}});
        const json=await response.json();if(!response.ok)throw new Error(json.message||'Could not load current round.');
        round=json.data;renderHistory(json.history||[]);
        if(round){render();}
    }

    async function start(){
        deal.disabled=true;
        try{
            const response=await fetch('/caribbean-poker/rounds',{method:'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf}});
            const json=await response.json();if(!response.ok)throw new Error(json.message||Object.values(json.errors||{}).flat().join(' ')||'Could not deal a round.');
            round=json.data;document.getElementById('score').textContent='0 points';document.getElementById('outcome').textContent='Choose Continue or Fold.';document.getElementById('qualification').textContent='Dealer qualification: hidden until resolution';document.getElementById('integrity').textContent='Dealer hidden cards and the full deck stay secret until your decision is locked.';document.getElementById('integrity').className='notice';render();
        }catch(error){status.textContent=error.message;deal.disabled=false;}
    }

    async function decide(decision){
        if(!round)return;continueButton.disabled=true;foldButton.disabled=true;
        try{
            const response=await fetch('/caribbean-poker/rounds/'+round.id+'/decision',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({decision,idempotency_key:crypto.randomUUID(),state_version:round.state_version})});
            const json=await response.json();if(!response.ok)throw new Error(json.message||Object.values(json.errors||{}).flat().join(' ')||'Could not submit decision.');
            round=json.data;render();await load();
        }catch(error){status.textContent=error.message;continueButton.disabled=false;foldButton.disabled=false;}
    }

    deal.addEventListener('click',start);continueButton.addEventListener('click',()=>decide('continue'));foldButton.addEventListener('click',()=>decide('fold'));
    load().catch(error=>{status.textContent=error.message;});
})();
</script>
</body>
</html>