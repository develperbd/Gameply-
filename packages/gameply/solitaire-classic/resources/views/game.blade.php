<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Solitaire Classic · Gameply</title>
    <style>
        :root{color-scheme:dark;--gold:#e8c77b;--ink:#07131a;--panel:#10242a;--muted:#b4c5c1;--line:#45635a;--felt:#0b6046;--red:#c43e50}
        *{box-sizing:border-box}body{margin:0;min-height:100vh;background:radial-gradient(ellipse at 50% -15%,#294b50,#0b1c24 54%,#061015);color:#f7f2e6;font:15px/1.45 Inter,ui-sans-serif,system-ui,-apple-system,Segoe UI,sans-serif}
        button{font:inherit}.shell{max-width:1380px;margin:auto;padding:24px 18px 44px}.top{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:20px}.brand{display:flex;align-items:center;gap:13px}.mark{width:46px;height:46px;border:1px solid #b99554;border-radius:15px;display:grid;place-items:center;color:var(--gold);font-size:27px;background:#182a2d}.brand h1{margin:0;font:24px Georgia,serif;letter-spacing:.11em}.brand small{display:block;color:var(--muted);font-size:10px;letter-spacing:.19em;text-transform:uppercase}.badge{border:1px solid #8c7040;border-radius:30px;padding:7px 13px;color:var(--gold);font-size:10px;letter-spacing:.13em;text-transform:uppercase}
        .toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px}.actions{display:flex;gap:8px;flex-wrap:wrap}.btn{border:1px solid #6d877b;border-radius:10px;padding:10px 14px;background:#142b2e;color:#f6eedc;font-weight:700;cursor:pointer}.btn.primary{background:linear-gradient(130deg,#f0d995,#b17d38);border-color:#e0bf75;color:#1c1b17}.btn:disabled{opacity:.42;cursor:not-allowed}.btn:focus-visible,.card:focus-visible{outline:3px solid white;outline-offset:3px}.mode{display:flex;gap:7px;align-items:center;color:var(--muted);font-size:12px}.mode select{border:1px solid #49645d;border-radius:9px;padding:9px;background:#10242a;color:white}
        .table{border:1px solid #94794a;border-radius:22px;padding:18px 14px 24px;background:radial-gradient(ellipse at 50% 45%,#167254 0,#0c6047 48%,#084331 100%);box-shadow:0 24px 70px #0008,inset 0 0 0 7px #4b3821,inset 0 0 0 9px #c5a15d35;min-height:490px}
        .top-piles{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:clamp(5px,1.2vw,14px);margin:2px 0 22px}.pile-group{grid-column:span 3;display:flex;gap:clamp(5px,1.2vw,14px)}.pile-group.right{grid-column:span 4;justify-content:flex-end}.pile{position:relative;min-width:0;width:clamp(42px,7.1vw,82px);height:clamp(62px,10vw,116px);border:1px dashed #c7d8c055;border-radius:9px;background:#073b2b55;display:flex;align-items:flex-start;justify-content:center}.pile-label{position:absolute;top:100%;font-size:9px;color:#d8e9dc;opacity:.8;margin-top:4px;white-space:nowrap}.stock-button{width:100%;height:100%;display:block;padding:0;border:0;background:transparent;cursor:pointer}.stock-button:disabled{cursor:not-allowed;opacity:.45}.stock-button .playing-card{width:100%;height:100%}
        .tableau{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:clamp(5px,1.2vw,14px);align-items:start}.column{min-width:0;min-height:180px;border-radius:9px;position:relative}.column .pile{width:100%;height:clamp(62px,10vw,116px)}.card-stack{position:relative;min-height:clamp(62px,10vw,116px)}.card{position:relative;margin-bottom:calc(clamp(62px,10vw,116px)*-.68);min-height:clamp(62px,10vw,116px)}.playing-card{position:relative;width:100%;height:clamp(62px,10vw,116px);border-radius:8px;background:linear-gradient(145deg,#fffefa,#e9e5d9);color:#17202b;box-shadow:0 6px 12px #0005;border:1px solid #d3d0c5;display:flex;flex-direction:column;justify-content:space-between;padding:4px 5px;font-family:Georgia,serif;cursor:pointer;user-select:none;text-align:left}.playing-card.red{color:#b02e3b}.playing-card .rank{font-size:clamp(11px,1.4vw,17px);font-weight:bold;line-height:1}.playing-card .suit{font-size:clamp(16px,2.4vw,28px);align-self:center}.playing-card .bottom{transform:rotate(180deg);align-self:flex-end}.playing-card.back{border:3px solid #e6d7b6;background:repeating-linear-gradient(45deg,#1c4661 0 5px,#254f68 5px 10px);box-shadow:inset 0 0 0 3px #c3a86d;cursor:default}.playing-card.selected{outline:3px solid #ffe18b;outline-offset:2px;transform:translateY(-5px);z-index:5}.playing-card.hint{outline:3px solid #8de5d0;outline-offset:2px}.pile.hint-target,.column.hint-target,.stock-button.hint{outline:3px solid #8de5d0;outline-offset:2px}.empty-foundation{font:30px Georgia,serif;color:#d6e4d155;align-self:center}
        .status{min-height:26px;margin:16px 0 0;text-align:center;color:#e2f0e8;font-size:13px}.status.error{color:#ffc2c8}.bottom-panels{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:16px}.panel{background:linear-gradient(145deg,#172b35ed,#0c1a25f2);border:1px solid #314b57;border-radius:15px;padding:15px}.panel h2{font:14px Georgia,serif;letter-spacing:.1em;margin:0 0 9px;color:var(--gold);text-transform:uppercase}.stats{display:flex;gap:20px;flex-wrap:wrap}.stat strong{display:block;font:22px Georgia,serif;color:#fff}.stat span,.muted{color:var(--muted);font-size:11px}.history{display:flex;gap:7px;flex-wrap:wrap}.history-row{display:flex;gap:6px;flex-wrap:wrap}#replayDetails{margin-top:12px;border-top:1px solid #314b57;padding-top:10px}#replayMoves{max-height:190px;overflow:auto;padding-left:20px;color:#d8e5e0;font-size:11px}#replayMoves li{padding:3px 0}.history-item{border:1px solid #3b5660;border-radius:8px;padding:6px 9px;color:#d9e5e0;font-size:10px;background:#0d1a27;cursor:pointer}.rules{margin-top:15px;color:#d5e2dc;font-size:12px}.rules summary{cursor:pointer;color:var(--gold);font-weight:700}.rules p{color:var(--muted);line-height:1.7}.footer{text-align:center;color:#81968f;font-size:10px;margin-top:18px}
        @media(max-width:680px){.shell{padding:15px 8px 28px}.top{align-items:flex-start}.brand h1{font-size:18px}.badge{font-size:8px;padding:6px 8px}.table{padding:13px 7px 18px;border-radius:15px;min-height:380px}.top-piles,.tableau{gap:4px}.pile-group{gap:4px}.pile{width:clamp(34px,11vw,58px);height:clamp(52px,15vw,78px)}.column .pile,.playing-card{height:clamp(52px,15vw,78px)}.card{margin-bottom:calc(clamp(52px,15vw,78px)*-.67);min-height:clamp(52px,15vw,78px)}.card-stack{min-height:clamp(52px,15vw,78px)}.playing-card{border-radius:6px;padding:3px}.playing-card .suit{font-size:16px}.playing-card .rank{font-size:10px}.bottom-panels{grid-template-columns:1fr}.toolbar{align-items:flex-start}.btn{padding:9px 10px;font-size:12px}}
        @media(prefers-reduced-motion:reduce){*,*:before,*:after{transition:none!important;scroll-behavior:auto!important}}
    </style>
</head>
<body data-solitaire-root="{{ url('/solitaire-classic') }}">
<main class="shell">
    <header class="top">
        <div class="brand"><div class="mark">♠</div><div><h1>SOLITAIRE CLASSIC</h1><small>Klondike · Draw 1 / Draw 3</small></div></div>
        <div class="badge">Solo practice · No cash play</div>
    </header>
    <section class="toolbar" aria-label="Game controls">
        <div class="actions">
            <button class="btn primary" id="newGame" type="button">New game</button>
            <button class="btn" id="restart" type="button" disabled>↻ Restart deal</button>
            <button class="btn" id="undo" type="button" disabled>↶ Undo</button>
            <button class="btn" id="hint" type="button" disabled>✦ Hint</button>
            <button class="btn" id="abandon" type="button" disabled>Abandon</button>
        </div>
        <label class="mode">Draw mode
            <select id="drawMode"><option value="draw-one">Draw 1</option><option value="draw-three">Draw 3</option></select>
        </label>
    </section>
    <section class="table" aria-label="Solitaire card table">
        <div class="top-piles">
            <div class="pile-group">
                <div class="pile" id="stockPile"><button class="stock-button" id="draw" type="button" aria-label="Draw from stock"></button><span class="pile-label">STOCK</span></div>
                <div class="pile" id="wastePile"><span class="pile-label">WASTE</span></div>
            </div>
            <div class="pile-group right" id="foundations">
                <div class="pile" data-pile="foundation:clubs" role="group" tabindex="0" aria-label="Clubs foundation. Press Enter or Space to move the selected card here."><span class="empty-foundation">♣</span><span class="pile-label">CLUBS</span></div>
                <div class="pile" data-pile="foundation:diamonds" role="group" tabindex="0" aria-label="Diamonds foundation. Press Enter or Space to move the selected card here."><span class="empty-foundation">♦</span><span class="pile-label">DIAMONDS</span></div>
                <div class="pile" data-pile="foundation:hearts" role="group" tabindex="0" aria-label="Hearts foundation. Press Enter or Space to move the selected card here."><span class="empty-foundation">♥</span><span class="pile-label">HEARTS</span></div>
                <div class="pile" data-pile="foundation:spades" role="group" tabindex="0" aria-label="Spades foundation. Press Enter or Space to move the selected card here."><span class="empty-foundation">♠</span><span class="pile-label">SPADES</span></div>
            </div>
        </div>
        <div class="tableau" id="tableau">
            <div class="column"><div class="pile"></div></div><div class="column"><div class="pile"></div></div><div class="column"><div class="pile"></div></div><div class="column"><div class="pile"></div></div><div class="column"><div class="pile"></div></div><div class="column"><div class="pile"></div></div><div class="column"><div class="pile"></div></div>
        </div>
        <div class="status" id="status" role="status" aria-live="polite">Choose Draw 1 or Draw 3, then start a new game.</div>
    </section>
    <section class="bottom-panels">
        <div class="panel">
            <h2>Game statistics</h2>
            <div class="stats">
                <div class="stat"><strong id="moves">0</strong><span>Moves</span></div>
                <div class="stat"><strong id="timer">00:00</strong><span>Elapsed</span></div>
                <div class="stat"><strong id="stockCount">24</strong><span>Stock cards</span></div>
            </div>
            <p class="muted" id="commitment">Deck commitment: waiting for game</p>
            <p class="muted" id="integrity">The stock order stays private until the game is resolved.</p>
        </div>
        <div class="panel">
            <h2>Recent games</h2>
            <div class="history" id="history"><span class="muted">No completed games yet.</span></div>
            <p class="muted" id="statistics">Personal results are recorded after a win or abandonment.</p>
            <section id="replayDetails" hidden>
                <h2>Completed game review</h2>
                <p class="muted" id="replaySummary"></p>
                <ol id="replayMoves"></ol>
                <button class="btn" id="closeReplay" type="button">Close review</button>
            </section>
        </div>
    </section>
    <details class="rules">
        <summary>How to play</summary>
        <p>Build tableau columns downward in alternating colours. Move a valid face-up sequence together. Only a King can start an empty column. Build each foundation from Ace to King in its own suit. Draw 1 or 3 cards from stock; when stock is empty, select it again to recycle the waste. Use Undo to restore the previous validated state. A win requires all 52 cards in foundations.</p>
    </details>
    <div class="footer">An original Gameply solo card game. No opponent, wagering, deposits, cash prizes, external game APIs or remote game services.</div>
</main>
<script>
(() => {
    const csrf=document.querySelector('meta[name="csrf-token"]').content;
    const root=document.body.dataset.solitaireRoot;
    let lastError=null;
    let allowFoundationReturn=false;
    const suits={clubs:'♣',diamonds:'♦',hearts:'♥',spades:'♠'};
    const $=id=>document.getElementById(id);
    let game=null,selected=null,hintCard=null,startedAt=null,timerHandle=null,busy=false;
    const showStatus=(message,error=false)=>{$('status').textContent=message;$('status').classList.toggle('error',error);};
    const announce=(message,error=false)=>{lastError=error?message:null;showStatus(message,error);};
    const key=()=>{if(crypto.randomUUID)return crypto.randomUUID();const bytes=new Uint8Array(16);crypto.getRandomValues(bytes);return Array.from(bytes,value=>value.toString(16).padStart(2,'0')).join('');};
    async function request(url,method='GET',body=null){
        const response=await fetch(root+url,{method,headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:body?JSON.stringify(body):undefined});
        const data=await response.json().catch(()=>({message:'The server returned an unreadable response.'}));
        if(!response.ok)throw new Error(data.message||Object.values(data.errors||{}).flat().join(' ')||'The request failed.');
        return data;
    }
    function cardNode(card,options={}){
        const button=document.createElement('button');button.type='button';button.className='playing-card'+(['hearts','diamonds'].includes(card.suit)?' red':'');
        button.dataset.cardId=card.id;button.dataset.source=options.source||'';button.setAttribute('aria-label',card.rank_label+' of '+card.suit+', '+(options.source||'card'));
        const rank=document.createElement('span');rank.className='rank';rank.textContent=card.rank_label;
        const suit=document.createElement('span');suit.className='suit';suit.textContent=suits[card.suit];
        const bottom=document.createElement('span');bottom.className='rank bottom';bottom.textContent=card.rank_label;
        button.append(rank,suit,bottom);
        if(selected?.card_id===card.id){button.classList.add('selected');button.setAttribute('aria-pressed','true');}
        else button.setAttribute('aria-pressed','false');
        if(hintCard?.card_id===card.id)button.classList.add('hint');
        return button;
    }
    function backNode(){
        const back=document.createElement('div');back.className='playing-card back';back.setAttribute('aria-label','Face-down card');return back;
    }
    function render(){
        if(!game)return;
        const s=game.state;
        allowFoundationReturn=!!game.allow_foundation_return;
        const draw=$('draw');draw.replaceChildren();
        if(s.stock_count>0){draw.appendChild(backNode());draw.disabled=false;draw.setAttribute('aria-label','Draw from stock');}
        else{draw.textContent=s.waste.length?'↻':'—';draw.disabled=!s.waste.length;draw.setAttribute('aria-label',s.waste.length?'Recycle waste to stock':'Empty stock');}
        $('draw').classList.toggle('hint',hintCard?.type==='draw'||hintCard?.type==='recycle');
        const waste=$('wastePile');waste.classList.toggle('hint-target',hintCard?.source==='waste'&&hintCard?.type==='recycle');waste.querySelectorAll('.playing-card').forEach(n=>n.remove());
        if(s.waste.length){const visible=s.waste.slice(-3);visible.forEach((card,index)=>{const node=cardNode(card,{source:'waste:0'});node.style.position='absolute';node.style.left=(index*8)+'px';node.style.top='0';node.style.width='100%';node.style.zIndex=String(index+1);node.disabled=index!==visible.length-1;waste.appendChild(node);});}
        document.querySelectorAll('[data-pile^="foundation:"]').forEach(pile=>{
            const suit=pile.dataset.pile.split(':')[1],cards=s.foundations[suit]||[];
            pile.querySelectorAll('.playing-card').forEach(n=>n.remove());
            const empty=pile.querySelector('.empty-foundation');if(empty)empty.hidden=cards.length>0;
            pile.classList.toggle('hint-target',hintCard?.destination==='foundation:'+suit);
            if(cards.length){const node=cardNode(cards[cards.length-1],{source:'foundation:'+suit});node.disabled=!allowFoundationReturn;node.style.position='absolute';node.style.inset='0';pile.appendChild(node);}
        });
        const tableau=$('tableau');tableau.replaceChildren();
        s.tableau.forEach((pile,index)=>{
            const column=document.createElement('div');column.className='column';column.dataset.pile='tableau:'+index;column.classList.toggle('hint-target',hintCard?.destination==='tableau:'+index);
            if(!pile.length){const empty=document.createElement('div');empty.className='pile';empty.dataset.pile='tableau:'+index;empty.setAttribute('aria-label','Empty tableau column '+(index+1));empty.setAttribute('role','button');empty.setAttribute('tabindex','0');column.appendChild(empty);}
            pile.forEach((card,cardIndex)=>{
                const wrapper=document.createElement('div');wrapper.className='card';wrapper.style.zIndex=String(cardIndex+1);
                if(card.face_up){const node=cardNode(card,{source:'tableau:'+index});node.style.width='100%';wrapper.appendChild(node);}
                else{const node=backNode();node.style.width='100%';wrapper.appendChild(node);}
                column.appendChild(wrapper);
            });
            tableau.appendChild(column);
        });
        $('moves').textContent=String(game.moves_count);
        $('stockCount').textContent=String(s.stock_count);
        $('commitment').textContent='Deck commitment: '+game.commitment;
        $('undo').disabled=busy||game.moves_count===0||game.status!=='active';
        $('restart').disabled=busy||!game;
        $('hint').disabled=busy||game.status!=='active';
        $('abandon').disabled=busy||game.status!=='active';
        $('drawMode').disabled=!!game&&game.status==='active';
        $('newGame').disabled=busy||!!(game&&game.status==='active');
        if(game.status==='won'){clearInterval(timerHandle);showStatus('Congratulations — all 52 cards are in the foundations. Your deck can now be verified.');$('integrity').textContent='Completed deck and nonce are available for commitment verification.';}
        else if(game.status==='abandoned'){clearInterval(timerHandle);showStatus('Game abandoned. Start a new game whenever you are ready.');}
        else if(selected){showStatus('Selected card. Choose a destination pile or another valid card.');}
        else{showStatus('Select a face-up card to move, or draw from stock.');}
        if(lastError)showStatus(lastError,true);
    }
    function renderHistory(items,stats){
        const history=$('history');history.replaceChildren();
        if(!items.length){const empty=document.createElement('span');empty.className='muted';empty.textContent='No completed games yet.';history.appendChild(empty);}
        items.forEach(item=>{
            const row=document.createElement('div');row.className='history-row';
            const chip=document.createElement('button');chip.type='button';chip.className='history-item';
            chip.textContent=item.status.toUpperCase()+' · '+item.draw_mode.replace('draw-','Draw ')+' · '+item.moves_count+' moves';
            chip.addEventListener('click',async()=>{
                try{
                    const replay=await request('/games/'+item.id+'/replay');
                    const result=replay.verification;
                    announce(result.valid?'Replay verified · '+result.verified_moves+' actions · deck commitment valid.':'Replay verification failed: '+result.reason,!result.valid);
                    $('integrity').textContent=result.valid?'The completed game history and committed deck were verified.':'The completed game history could not be verified.';
                    $('replaySummary').textContent=result.valid?'Verified '+result.verified_moves+' recorded actions · '+replay.data.status+' · '+replay.data.draw_mode+'.':'This game history did not pass verification.';
                    const moveList=$('replayMoves');moveList.replaceChildren();
                    if(replay.data.moves.length===0){const empty=document.createElement('li');empty.textContent='No recorded moves.';moveList.appendChild(empty);}
                    replay.data.moves.forEach(move=>{
                        const item=document.createElement('li');
                        const details=[String(move.sequence),move.action_type,move.source,move.destination,(move.card_ids||[]).join(', '),move.created_at?new Date(move.created_at).toLocaleString():null].filter(Boolean);
                        item.textContent=details.join(' · ');moveList.appendChild(item);
                    });
                    $('replayDetails').hidden=false;
                }catch(error){announce(error.message,true);}
            });
            const restartButton=document.createElement('button');restartButton.type='button';restartButton.className='history-item';restartButton.textContent='↻ Restart deal';
            restartButton.addEventListener('click',()=>restartFromHistory(item));
            row.append(chip,restartButton);history.appendChild(row);
        });
        $('statistics').textContent=stats.map(x=>x.draw_mode.replace('draw-','Draw ')+': '+x.games_won+'/'+x.games_started+' wins · best '+(x.best_seconds??'—')+' sec').join(' | ')||'Personal results are recorded after a win or abandonment.';
    }
    async function load(){
        const data=await request('/games/current');renderHistory(data.history||[],data.statistics||[]);
        if(data.data){lastError=null;game=data.data;selected=null;startedAt=Date.parse(game.started_at);$('drawMode').value=game.draw_mode;render();startTimer();}
        else{game=null;clearInterval(timerHandle);announce('Choose Draw 1 or Draw 3, then start a new game.');}
    }
    function startTimer(){
        clearInterval(timerHandle);
        const update=()=>{const seconds=Math.max(0,Math.floor((Date.now()-startedAt)/1000));$('timer').textContent=String(Math.floor(seconds/60)).padStart(2,'0')+':'+String(seconds%60).padStart(2,'0');};
        update();timerHandle=setInterval(update,1000);
    }
    async function start(){
        if(busy)return;busy=true;selected=null;hintCard=null;
        try{const data=await request('/games','POST',{draw_mode:$('drawMode').value});lastError=null;game=data.data;startedAt=Date.now();render();startTimer();}
        catch(error){announce(error.message,true);}
        finally{busy=false;if(game)render();}
    }
    async function act(action,input={}){
        if(!game||busy||game.status!=='active')return;
        busy=true;hintCard=null;
        try{const data=await request('/games/'+game.id+'/actions','POST',{action,...input,idempotency_key:key(),state_version:game.state_version});lastError=null;game=data.data;selected=null;render();if(game.status==='won')await loadHistoryOnly();}
        catch(error){announce(error.message,true);}
        finally{busy=false;if(game)render();}
    }
    async function restartFromHistory(item){
        if(busy||!confirm('Restart this completed deal from the beginning?'))return;
        busy=true;selected=null;hintCard=null;
        try{
            const data=await request('/games/'+item.id+'/restart','POST',{state_version:item.state_version});
            lastError=null;game=data.data;startedAt=Date.now();render();startTimer();await loadHistoryOnly();
        }catch(error){announce(error.message,true);}
        finally{busy=false;if(game)render();}
    }
    async function restart(){
        if(!game||busy||!confirm('Restart this exact deal from the beginning?'))return;
        busy=true;selected=null;hintCard=null;
        try{const data=await request('/games/'+game.id+'/restart','POST',{state_version:game.state_version});lastError=null;game=data.data;startedAt=Date.now();render();startTimer();await loadHistoryOnly();}
        catch(error){announce(error.message,true);}
        finally{busy=false;if(game)render();}
    }
    async function undo(){
        if(!game||busy)return;busy=true;
        try{const data=await request('/games/'+game.id+'/undo','POST',{idempotency_key:key(),state_version:game.state_version});lastError=null;game=data.data;selected=null;hintCard=null;render();}
        catch(error){announce(error.message,true);}
        finally{busy=false;if(game)render();}
    }
    async function hint(){
        if(!game||busy)return;
        try{const data=await request('/games/'+game.id+'/hint');hintCard=data.hint||null;render();announce(hintCard?'A legal move is highlighted.':'No legal move is available.');}
        catch(error){announce(error.message,true);}
    }
    async function abandon(){
        if(!game||busy||!confirm('Abandon this game?'))return;busy=true;
        try{const data=await request('/games/'+game.id+'/abandon','POST',{state_version:game.state_version});lastError=null;game=data.data;clearInterval(timerHandle);selected=null;render();await loadHistoryOnly();}
        catch(error){announce(error.message,true);}
        finally{busy=false;if(game)render();}
    }
    async function loadHistoryOnly(){const data=await request('/games/current');renderHistory(data.history||[],data.statistics||[]);}
    function onCardClick(event){
        const card=event.target.closest('[data-card-id]');if(!card||!game||busy)return;
        const source=card.dataset.source,cardId=card.dataset.cardId;
        if(selected&&selected.card_id===cardId){selected=null;render();return;}
        if(selected){
            if(selected.source===source){selected=null;render();return;}
            if(source.startsWith('waste:')){announce('Cards cannot be moved onto the waste pile.');return;}
            if(source.startsWith('foundation:')){moveSelectedToPile(card.closest('[data-pile]'));return;}
            act('move',{source:selected.source,destination:source,card_id:selected.card_id});return;
        }
        selected={source,card_id:cardId};render();
    }
    $('newGame').addEventListener('click',start);$('restart').addEventListener('click',restart);
    $('draw').addEventListener('click',()=>{if(!game)return;act('draw');});
    $('undo').addEventListener('click',undo);$('hint').addEventListener('click',hint);$('abandon').addEventListener('click',abandon);$('closeReplay').addEventListener('click',()=>{$('replayDetails').hidden=true;});
    function moveSelectedToPile(pile){
        if(!pile||!selected||selected.source===pile.dataset.pile)return;
        if(selected.source.startsWith('foundation:')&&!pile.dataset.pile.startsWith('tableau:')){announce('A foundation card can only move back to a tableau column.');return;}
        act('move',{source:selected.source,destination:pile.dataset.pile,card_id:selected.card_id});
    }
    function activatePileWithKeyboard(event){
        // Let native button keyboard activation select/move cards. This handler is
        // only for focusable pile surfaces, not the card buttons inside those piles.
        if(event.target.closest('[data-card-id]'))return;
        if(event.key!=='Enter'&&event.key!==' ')return;
        const pile=event.target.closest('[data-pile]');if(!pile)return;
        event.preventDefault();moveSelectedToPile(pile);
    }
    $('tableau').addEventListener('click',event=>{
        const card=event.target.closest('[data-card-id]');
        if(card){onCardClick(event);return;}
        moveSelectedToPile(event.target.closest('[data-pile]'));
    });
    $('tableau').addEventListener('keydown',activatePileWithKeyboard);
    $('wastePile').addEventListener('click',onCardClick);
    $('foundations').addEventListener('click',event=>{
        const card=event.target.closest('[data-card-id]');
        if(card){onCardClick(event);return;}
        moveSelectedToPile(event.target.closest('[data-pile]'));
    });
    $('foundations').addEventListener('keydown',activatePileWithKeyboard);
    document.addEventListener('keydown',event=>{if(event.key==='Escape'&&selected){selected=null;render();}});
    load().catch(error=>announce(error.message,true));
})();
</script>
</body>
</html>
