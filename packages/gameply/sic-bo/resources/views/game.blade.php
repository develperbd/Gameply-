<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Sic Bo · Gameply</title>
<style>
:root{color-scheme:dark;--gold:#e7c67d;--muted:#a9b7c6;--line:#384b5d}*{box-sizing:border-box}
body{margin:0;min-height:100vh;background:radial-gradient(ellipse at 50% -12%,#344f6b,#101d2b 50%,#070d14);color:#f6f2e9;font:15px/1.5 Inter,system-ui,sans-serif}
.shell{max-width:1080px;margin:auto;padding:24px 16px 42px}.top{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px}.brand{display:flex;align-items:center;gap:12px}.mark{width:44px;height:44px;border:1px solid #ba9653;border-radius:13px;display:grid;place-items:center;color:var(--gold);font-size:23px}.brand h1{font:23px Georgia,serif;letter-spacing:.14em;margin:0}.brand small{display:block;color:var(--muted);font-size:10px;letter-spacing:.16em;text-transform:uppercase}.badge{border:1px solid #735b34;color:var(--gold);padding:7px 12px;border-radius:30px;font-size:10px;letter-spacing:.12em;text-transform:uppercase}
.table{border:1px solid #9e7c49;border-radius:22px;padding:26px 18px;background:radial-gradient(ellipse at 50% 45%,#17614d,#0b4b39 52%,#062e23);box-shadow:0 22px 65px #0008,inset 0 0 0 7px #49371f,inset 0 0 0 9px #c6a15d33}.eyebrow{text-align:center;color:#ecd9ae;font:12px Georgia,serif;letter-spacing:.2em;text-transform:uppercase}
.dice{display:flex;justify-content:center;gap:18px;flex-wrap:wrap;min-height:118px;align-items:center;margin:18px auto}.die{width:76px;height:76px;border-radius:17px;background:linear-gradient(145deg,#fffefa,#ddd9ce);color:#18222d;border:2px solid #d5c9aa;box-shadow:0 10px 18px #0007;display:grid;place-items:center;font-size:38px;font-weight:900;position:relative}.die:before{content:'';position:absolute;inset:6px;border:1px solid #d4d0c5;border-radius:11px}.die.red{color:#bd3945}.die.blank{background:repeating-linear-gradient(45deg,#1a3550,#1a3550 6px,#2c4b68 6px,#2c4b68 12px);color:#f5e6c2;border-color:#e2d0a2}.sum{text-align:center;color:#f0dca9;font:26px Georgia,serif;min-height:36px}
.controls{display:flex;justify-content:center;gap:12px;flex-wrap:wrap;margin:14px auto}.button{border:1px solid #c9a867;border-radius:10px;padding:12px 24px;background:linear-gradient(125deg,#f0d995,#b17d38);color:#1a1720;font-weight:800;cursor:pointer;min-width:160px}.button:disabled{opacity:.42;cursor:not-allowed}.button:focus-visible,select:focus-visible,input:focus-visible{outline:3px solid white;outline-offset:3px}
.predictor{display:flex;justify-content:center;align-items:center;gap:10px;flex-wrap:wrap;margin:16px auto}.predictor select,.predictor input{background:#102332;border:1px solid #668076;border-radius:9px;color:#f7f0dd;padding:11px 12px;min-width:170px}.status{text-align:center;color:#e6eee9;min-height:24px;font-size:13px}.notice{max-width:760px;margin:10px auto 0;text-align:center;border:1px solid #5c786d;background:#092c24aa;border-radius:10px;padding:10px 13px;color:#d1e6db;font-size:12px}.notice.success{border-color:#b99a57;color:#f3dfa9}.notice.error{border-color:#a74c55;color:#ffc3c8}
.lower{display:grid;grid-template-columns:1.1fr .9fr;gap:16px;margin-top:18px}.panel{background:linear-gradient(145deg,#172638ed,#0d1724f2);border:1px solid var(--line);border-radius:16px;padding:18px}.panel h3{font-size:14px;margin:0 0 10px}.score{font:25px Georgia,serif;color:var(--gold)}.muted{color:var(--muted);font-size:12px}.history{display:flex;gap:8px;flex-wrap:wrap}.history-item{border:1px solid #34495d;border-radius:9px;padding:8px 10px;background:#0d1a27;font-size:11px}.probabilities{display:grid;grid-template-columns:repeat(3,1fr);gap:7px;margin-top:10px}.prob{border:1px solid #30465a;border-radius:8px;padding:8px;background:#0b1824;text-align:center}.prob b{display:block;color:var(--gold);font-size:15px}.prob span{font-size:10px;color:var(--muted)}
.rules{margin-top:18px;border-top:1px solid #304253;padding-top:14px;color:#d4dfeb;font-size:12px}.rules summary{cursor:pointer;color:var(--gold);font-weight:700}.rules p{color:var(--muted);line-height:1.7}.footer{text-align:center;color:#7e90a3;font-size:11px;margin-top:20px}
@media(max-width:700px){.shell{padding:16px 9px 28px}.brand h1{font-size:18px}.table{padding:17px 8px}.lower{grid-template-columns:1fr}.die{width:64px;height:64px;font-size:31px}.dice{gap:10px}.predictor select,.predictor input{min-width:140px;flex:1}}
@media(prefers-reduced-motion:reduce){*,*:before,*:after{transition:none!important;scroll-behavior:auto!important}}
</style>
</head>
<body>
<main class="shell">
<header class="top"><div class="brand"><div class="mark">⚄</div><div><h1>SIC BO</h1><small>Three-dice probability table</small></div></div><div class="badge">Free practice · No cash play</div></header>
<section class="table" aria-label="Sic Bo prediction table">
<div class="eyebrow">Three dice · one prediction · transparent result</div>
<div class="dice" id="dice" aria-live="polite"><div class="die blank">?</div><div class="die blank">?</div><div class="die blank">?</div></div>
<div class="sum" id="sum">Create a round to begin</div>
<div class="controls"><button class="button" id="deal">Create new round</button></div>
<div class="predictor">
<select id="predictionType" aria-label="Prediction type">
<option value="big">Big · 11–17, not triple</option>
<option value="small">Small · 4–10, not triple</option>
<option value="exact_total">Exact total</option>
<option value="any_triple">Any triple</option>
<option value="specific_triple">Specific triple</option>
<option value="specific_pair">Specific pair</option>
</select>
<select id="predictionValue" aria-label="Prediction value" hidden></select>
<button class="button" id="submit" disabled>Lock prediction</button>
</div>
<div class="status" id="status" aria-live="polite">Choose a prediction after creating a round.</div>
<div class="notice" id="integrity">Dice remain hidden until your prediction is locked. A SHA-256 commitment is already created.</div>
</section>
<section class="lower">
<div class="panel"><h3>Round result</h3><div class="score" id="score">0 practice points</div><p class="muted" id="outcome">No completed prediction yet.</p><p class="muted" id="commitment">Commitment: —</p><h3>Exact probability counts · 216 outcomes</h3><div class="probabilities" id="probabilities"><div class="prob"><b>105</b><span>Big</span></div><div class="prob"><b>105</b><span>Small</span></div><div class="prob"><b>6</b><span>Any Triple</span></div><div class="prob"><b>1</b><span>Specific Triple</span></div><div class="prob"><b>15</b><span>Specific Pair</span></div><div class="prob"><b>27</b><span>Exact 10</span></div></div><p class="muted">Probability facts describe equally likely outcomes; past results do not change future dice probabilities.</p></div>
<div class="panel"><h3>Recent predictions</h3><div class="history" id="history"><span class="muted">No completed rounds yet.</span></div><p class="muted">Practice points are not money, wallet balances, or redeemable rewards.</p></div>
</section>
<details class="rules"><summary>Rules and scoring</summary>
<p>Big is a sum of 11–17 excluding triples. Small is 4–10 excluding triples. Exact Total selects 4–17. Any Triple means all dice match. Specific Triple chooses one face. Specific Pair means exactly two dice show the chosen face; triples do not count as pairs.</p>
<p>Correct prediction scores: Big/Small 10, Exact Total 25, Any Triple 40, Specific Triple 50, Specific Pair 20. Incorrect predictions score zero. These are fixed educational points, not payouts or odds multipliers.</p>
</details>
<div class="footer">Free probability education and practice. No deposits, wagers, cash prizes, withdrawals or redeemable balances.</div>
</main>
<script>
(() => {
const csrf=document.querySelector('meta[name="csrf-token"]').content,deal=document.getElementById('deal'),submit=document.getElementById('submit'),type=document.getElementById('predictionType'),value=document.getElementById('predictionValue'),diceElement=document.getElementById('dice'),status=document.getElementById('status');let round=null;
function updateValue(){const t=type.value;value.replaceChildren();value.hidden=!['exact_total','specific_triple','specific_pair'].includes(t);if(t==='exact_total'){for(let i=4;i<=17;i++)value.add(new Option(String(i),String(i)));}else if(value.hidden===false){for(let i=1;i<=6;i++)value.add(new Option(String(i),String(i)));}}
function renderDice(dice){diceElement.replaceChildren();dice.forEach((die,i)=>{const el=document.createElement('div');el.className='die '+([1,4].includes(die)?'red':'');el.textContent=String(die);el.setAttribute('aria-label','Die '+(i+1)+': '+die);diceElement.appendChild(el);});}
function renderHistory(items){const target=document.getElementById('history');target.replaceChildren();if(!items.length){const el=document.createElement('span');el.className='muted';el.textContent='No completed predictions yet.';target.appendChild(el);return;}items.forEach(item=>{const el=document.createElement('div');el.className='history-item';el.textContent=item.prediction_type.replaceAll('_',' ').toUpperCase()+' · '+(item.matched?'MATCH':'MISS')+' · '+item.score_awarded+' pts';target.appendChild(el);});}
function render(){if(!round)return;document.getElementById('commitment').textContent='Commitment: '+round.commitment;if(round.status==='prediction_open'){diceElement.replaceChildren();for(let i=0;i<3;i++){const die=document.createElement('div');die.className='die blank';die.textContent='?';diceElement.appendChild(die);}document.getElementById('sum').textContent='Three dice committed · hidden';submit.disabled=false;deal.disabled=true;status.textContent='Select one prediction and lock it. Your choice cannot be changed.';}else{renderDice(round.dice);document.getElementById('sum').textContent='Total: '+round.dice_sum;document.getElementById('score').textContent=round.score_awarded+' practice points';document.getElementById('outcome').textContent=round.matched?'Prediction matched. Well done.':'Prediction did not match this roll.';submit.disabled=true;deal.disabled=false;status.textContent=round.matched?'Correct prediction · '+round.score_awarded+' points':'No match · 0 points';verify(round);}}
async function verify(r){try{const payload='gameply.sic-bo.v1|'+r.uuid+'|'+r.nonce+'|'+r.dice.join(',');const digest=await crypto.subtle.digest('SHA-256',new TextEncoder().encode(payload));const hash=Array.from(new Uint8Array(digest)).map(b=>b.toString(16).padStart(2,'0')).join('');const valid=hash===r.commitment,notice=document.getElementById('integrity');notice.textContent=valid?'Dice commitment verified in this browser.':'WARNING: dice result does not match its commitment.';notice.className='notice '+(valid?'success':'error');}catch(e){document.getElementById('integrity').textContent='Commitment verification unavailable in this browser.';}}
async function load(){const response=await fetch('/sic-bo/rounds/current',{headers:{'Accept':'application/json'}});const json=await response.json();if(!response.ok)throw new Error(json.message||'Could not load current round.');round=json.data;renderHistory(json.history||[]);if(round)render();}
async function start(){deal.disabled=true;try{const response=await fetch('/sic-bo/rounds',{method:'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf}});const json=await response.json();if(!response.ok)throw new Error(json.message||Object.values(json.errors||{}).flat().join(' ')||'Could not create round.');round=json.data;document.getElementById('score').textContent='0 practice points';document.getElementById('outcome').textContent='Choose one prediction.';document.getElementById('integrity').textContent='Dice remain hidden until your prediction is locked.';document.getElementById('integrity').className='notice';render();}catch(error){status.textContent=error.message;deal.disabled=false;}}
async function predict(){if(!round)return;submit.disabled=true;try{const selected=type.value,requires=['exact_total','specific_triple','specific_pair'].includes(selected);const payload={prediction_type:selected,prediction_value:requires?Number(value.value):null,idempotency_key:crypto.randomUUID(),state_version:round.state_version};const response=await fetch('/sic-bo/rounds/'+round.id+'/prediction',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(payload)});const json=await response.json();if(!response.ok)throw new Error(json.message||Object.values(json.errors||{}).flat().join(' ')||'Could not lock prediction.');round=json.data;render();await load();}catch(error){status.textContent=error.message;submit.disabled=false;}}
type.addEventListener('change',updateValue);deal.addEventListener('click',start);submit.addEventListener('click',predict);updateValue();load().catch(error=>{status.textContent=error.message;});
})();
</script>
</body>
</html>