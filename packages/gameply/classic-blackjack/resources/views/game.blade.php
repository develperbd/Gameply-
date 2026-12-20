<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Classic Blackjack · Gameply</title>
    <style>
        :root{color-scheme:dark;--gold:#e8c77b;--gold2:#936a32;--felt:#0c513f;--felt2:#073d31;--ink:#071018;--panel:#111d2a;--muted:#a4b4c6;--line:#31465a}
        *{box-sizing:border-box}body{margin:0;min-height:100vh;background:radial-gradient(ellipse at 50% -20%,#2a455b 0,#0c1925 48%,#060c12 100%);color:#f5f1e8;font:15px/1.5 Inter,ui-sans-serif,system-ui,-apple-system,Segoe UI,sans-serif}
        .shell{max-width:1120px;margin:auto;padding:26px 18px 48px}.top{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:22px}.brand{display:flex;align-items:center;gap:12px}.mark{width:44px;height:44px;border:1px solid #b89553;border-radius:50%;display:grid;place-items:center;color:var(--gold);font-size:22px}.brand h1{font:22px Georgia,serif;letter-spacing:.1em;margin:0}.brand small{display:block;color:var(--muted);font-size:10px;letter-spacing:.17em;text-transform:uppercase}.badge{border:1px solid #6c5732;color:var(--gold);padding:7px 12px;border-radius:30px;font-size:10px;letter-spacing:.13em;text-transform:uppercase}
        .table{border:1px solid #8d7142;border-radius:24px;padding:24px;background:radial-gradient(ellipse at 50% 45%,#17634e 0,#0b4c3a 45%,#073326 100%);box-shadow:0 24px 70px #0008,inset 0 0 0 7px #4d3a22,inset 0 0 0 9px #c5a15d33}
        .area{padding:12px 12px 22px;text-align:center}.area h2{font:13px Georgia,serif;letter-spacing:.2em;text-transform:uppercase;color:#e6d3a4;margin:0 0 13px}.cards{display:flex;justify-content:center;align-items:center;gap:12px;min-height:128px;flex-wrap:wrap}
        .playing-card{position:relative;width:78px;height:112px;border-radius:9px;background:linear-gradient(145deg,#fffefa,#e8e5dc);color:#171b20;box-shadow:0 8px 16px #0006;border:1px solid #d4d0c5;display:flex;flex-direction:column;justify-content:space-between;padding:8px 9px;font-family:Georgia,serif}
        .playing-card.red{color:#b02e3b}.playing-card.black{color:#17202b}.playing-card .rank{font-size:19px;font-weight:bold;line-height:1}.playing-card .suit{font-size:25px;align-self:center}.playing-card .corner-bottom{transform:rotate(180deg);align-self:flex-end}.playing-card.back{background:repeating-linear-gradient(45deg,#17334b,#17334b 5px,#244d68 5px,#244d68 10px);border:4px solid #e7dfc7;display:grid;place-items:center;color:#e8c77b;font-size:27px}
        .total{font:14px Georgia,serif;color:#f0dfb5;margin-top:10px}.total strong{font-size:18px;color:white}.divider{height:1px;background:linear-gradient(90deg,transparent,#c5a15d99,transparent);margin:4px 0}
        .controls{display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin:22px auto 8px}.button{border:1px solid #c9a867;border-radius:10px;padding:12px 20px;background:linear-gradient(125deg,#f0d995,#b17d38);color:#1a1720;font-weight:800;cursor:pointer;min-width:125px}.button.secondary{background:#172b37;color:#f1e2bd;border-color:#607b7a}.button:disabled{opacity:.4;cursor:not-allowed}.button:focus-visible{outline:3px solid white;outline-offset:3px}
        .status{margin:14px auto 0;text-align:center;color:#d8e7df;font-size:13px;min-height:24px}.notice{max-width:700px;margin:12px auto 0;text-align:center;border:1px solid #5c786d;background:#092c24aa;border-radius:10px;padding:10px 13px;color:#d1e6db;font-size:12px}.notice.success{border-color:#b99a57;color:#f3dfa9}.notice.error{border-color:#a74c55;color:#ffc3c8}
        .lower{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:20px}.panel{background:linear-gradient(145deg,#172638ed,#0d1724f2);border:1px solid var(--line);border-radius:16px;padding:18px}.panel h3{font-size:14px;margin:0 0 12px}.score{font:24px Georgia,serif;color:var(--gold)}.muted{color:var(--muted);font-size:12px}.history{display:flex;gap:8px;flex-wrap:wrap}.history-item{border:1px solid #34495d;border-radius:9px;padding:8px 10px;background:#0d1a27;font-size:11px}.rules{margin-top:18px;border-top:1px solid #304253;padding-top:14px;color:#d4dfeb;font-size:12px}.rules summary{cursor:pointer;color:var(--gold);font-weight:700}.rules p{color:var(--muted);line-height:1.7}.footer{text-align:center;color:#7e90a3;font-size:11px;margin-top:20px}
        @media(max-width:650px){.shell{padding:18px 10px 32px}.top{align-items:flex-start}.brand h1{font-size:18px}.table{padding:15px 8px;border-radius:18px}.playing-card{width:65px;height:96px}.cards{gap:7px;min-height:108px}.lower{grid-template-columns:1fr}.button{min-width:105px;padding:11px 14px}}
        @media(prefers-reduced-motion:reduce){*,*:before,*:after{transition:none!important;scroll-behavior:auto!important}}
    </style>
</head>
<body>
<main class="shell">
    <header class="top">
        <div class="brand"><div class="mark">♠</div><div><h1>CLASSIC BLACKJACK</h1><small>One player · Dealer · Single deck</small></div></div>
        <div class="badge">Practice table · No cash play</div>
    </header>
    <section class="table" aria-label="Blackjack table">
        <div class="area">
            <h2>Dealer</h2>
            <div class="cards" id="dealerCards" aria-live="polite"><span class="muted">Waiting for a new hand</span></div>
            <div class="total" id="dealerTotal">Dealer total: —</div>
        </div>
        <div class="divider"></div>
        <div class="area">
            <h2>Your hand</h2>
            <div class="cards" id="playerCards" aria-live="polite"><span class="muted">Deal a hand to begin</span></div>
            <div class="total" id="playerTotal">Your total: —</div>
        </div>
        <div class="controls">
            <button class="button" id="deal">Deal new hand</button>
            <button class="button secondary" id="hit" disabled>Hit</button>
            <button class="button secondary" id="stand" disabled>Stand</button>
            <button class="button secondary" id="double" disabled>Double challenge</button>
        </div>
        <div class="status" id="handStatus" aria-live="polite">Ready when you are. Start a practice hand.</div>
        <div class="notice" id="integrity">Cards are dealt and evaluated on the server. Dealer's hidden card and deck order stay private until settlement.</div>
    </section>
    <section class="lower">
        <div class="panel">
            <h3>Practice score</h3>
            <div class="score" id="score">0 points</div>
            <p class="muted">Score units are for entertainment only. They are not money, a balance, or redeemable rewards.</p>
            <p class="muted" id="commitment">Deck commitment: —</p>
        </div>
        <div class="panel">
            <h3>Recent hands</h3>
            <div class="history" id="history"><span class="muted">No completed hands yet.</span></div>
        </div>
    </section>
    <details class="rules">
        <summary>Rules and scoring</summary>
        <p>Number cards count at face value; J, Q and K count as 10. Aces count as 11 unless that would bust, then they count as 1. Dealer stands on all 17 totals, including soft 17. A natural Blackjack is an initial two-card 21. Hit draws one card, Stand ends your turn, and Double Challenge is available only on your first decision and draws exactly one card before the dealer plays.</p>
        <p>Standard win: 100 practice points. Natural Blackjack: 150. Double Challenge win: 200. Push, loss, or bust: 0. These are non-transferable entertainment scores with no monetary value. Split, insurance, and side bets are not part of this version.</p>
    </details>
    <div class="footer">Classic Blackjack is a free entertainment game. No deposits, wagers, cash prizes, withdrawals or redeemable balances.</div>
</main>
<script>
(() => {
    const csrf=document.querySelector('meta[name="csrf-token"]').content;
    const dealerCards=document.getElementById('dealerCards');
    const playerCards=document.getElementById('playerCards');
    const hit=document.getElementById('hit'), stand=document.getElementById('stand'), double=document.getElementById('double');
    const deal=document.getElementById('deal'), status=document.getElementById('handStatus');
    const symbols={clubs:'♣',diamonds:'♦',hearts:'♥',spades:'♠'};
    const redSuit=suit=>suit==='hearts'||suit==='diamonds';
    let hand=null;

    function cardElement(card){
        const element=document.createElement('div');
        element.className='playing-card '+(redSuit(card.suit)?'red':'black');
        element.setAttribute('aria-label',card.rank+' of '+card.suit);
        const top=document.createElement('span');top.className='rank';top.textContent=card.rank;
        const suit=document.createElement('span');suit.className='suit';suit.textContent=symbols[card.suit];
        const bottom=document.createElement('span');bottom.className='rank corner-bottom';bottom.textContent=card.rank;
        element.append(top,suit,bottom);
        return element;
    }

    function renderCards(container,cards,hidden=false){
        container.replaceChildren();
        cards.forEach(card=>container.appendChild(cardElement(card)));
        if(hidden){const back=document.createElement('div');back.className='playing-card back';back.textContent='♛';back.setAttribute('aria-label','Dealer hidden card');container.appendChild(back);}
        if(cards.length===0&&!hidden){const empty=document.createElement('span');empty.className='muted';empty.textContent='No cards';container.appendChild(empty);}
    }

    function renderHistory(items){
        const list=document.getElementById('history');list.replaceChildren();
        if(!items.length){const empty=document.createElement('span');empty.className='muted';empty.textContent='No completed hands yet.';list.appendChild(empty);return;}
        items.forEach(item=>{const entry=document.createElement('div');entry.className='history-item';entry.textContent=item.result+' · '+item.score_awarded+' pts';entry.title=item.uuid;list.appendChild(entry);});
    }

    function render(){
        if(!hand){hit.disabled=true;stand.disabled=true;double.disabled=true;deal.disabled=false;return;}
        const active=hand.status==='player_turn';
        renderCards(playerCards,hand.player_cards);
        renderCards(dealerCards,hand.dealer_cards,hand.dealer_hole_hidden);
        document.getElementById('playerTotal').innerHTML='Your total: <strong>'+hand.player_value.total+'</strong>'+(hand.player_value.soft?' · soft':'');
        document.getElementById('dealerTotal').innerHTML=hand.dealer_value?'Dealer total: <strong>'+hand.dealer_value.total+'</strong>'+(hand.dealer_value.soft?' · soft':''):'Dealer upcard shown';
        hit.disabled=!active;stand.disabled=!active;double.disabled=!active||hand.player_cards.length!==2;
        deal.disabled=active;
        document.getElementById('score').textContent=hand.score_awarded+' points';
        document.getElementById('commitment').textContent='Deck commitment: '+hand.deck_commitment;
        if(hand.status==='settled'){status.textContent=hand.result.toUpperCase()+' · '+hand.score_awarded+' practice points';}
        else{status.textContent='Your turn · Choose hit, stand, or double challenge.';}
        if(hand.status==='settled'&&hand.revealed_deck){verifyDeck(hand);}
    }

    async function verifyDeck(value){
        try{
            const digest=await crypto.subtle.digest('SHA-256',new TextEncoder().encode(JSON.stringify(value.revealed_deck)));
            const hash=Array.from(new Uint8Array(digest)).map(byte=>byte.toString(16).padStart(2,'0')).join('');
            const valid=hash===value.deck_commitment;
            document.getElementById('integrity').textContent=valid?'Deck order commitment verified in this browser.':'WARNING: revealed deck does not match its commitment.';
            document.getElementById('integrity').className='notice '+(valid?'success':'error');
        }catch(error){document.getElementById('integrity').textContent='Deck verification is unavailable in this browser.';}
    }

    async function load(){
        const response=await fetch('/classic-blackjack/hands/current',{headers:{'Accept':'application/json'}});
        const json=await response.json();
        hand=json.data;
        renderHistory(json.history||[]);
        if(hand===null){status.textContent='Ready when you are. Start a practice hand.';render();return;}
        render();
    }

    async function startHand(){
        deal.disabled=true;
        try{
            const response=await fetch('/classic-blackjack/hands',{method:'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf}});
            const json=await response.json();
            if(!response.ok)throw new Error(json.message||Object.values(json.errors||{}).flat().join(' ')||'Could not start a hand.');
            hand=json.data;status.textContent='Hand dealt.';render();await load();
        }catch(error){status.textContent=error.message;deal.disabled=false;}
    }

    async function act(action){
        if(!hand)return;
        hit.disabled=true;stand.disabled=true;double.disabled=true;
        try{
            const response=await fetch('/classic-blackjack/hands/'+hand.id+'/actions',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({action,idempotency_key:crypto.randomUUID(),state_version:hand.state_version})});
            const json=await response.json();
            if(!response.ok)throw new Error(json.message||Object.values(json.errors||{}).flat().join(' ')||'Action could not be applied.');
            hand=json.data;render();await load();
        }catch(error){status.textContent=error.message;render();}
    }

    deal.addEventListener('click',startHand);
    hit.addEventListener('click',()=>act('hit'));
    stand.addEventListener('click',()=>act('stand'));
    double.addEventListener('click',()=>act('double'));
    load().catch(error=>{status.textContent=error.message;});
})();
</script>
</body>
</html>
