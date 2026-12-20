<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Lucky Wheel Manager · Gameply</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#101b29;color:#edf2f5;font:14px/1.5 Inter,system-ui,sans-serif}.shell{max-width:1050px;margin:auto;padding:25px 16px}.top{display:flex;justify-content:space-between;align-items:center;gap:10px}.top h1{font:24px Georgia,serif;letter-spacing:.1em}.sub{color:#9fb1c1;font-size:12px}.panel{background:#172638;border:1px solid #354b60;border-radius:15px;padding:18px;margin-top:18px}.panel h2{font-size:16px;margin:0 0 14px}.form{display:grid;grid-template-columns:1.2fr 1fr .8fr .8fr .8fr auto;gap:8px}.field{background:#0d1a27;border:1px solid #405a70;border-radius:8px;color:#fff;padding:10px;min-width:0}.button{border:0;border-radius:8px;background:linear-gradient(120deg,#f0d995,#b17d38);color:#211b16;font-weight:800;padding:10px 16px;cursor:pointer}.button:disabled{opacity:.5}.table{width:100%;border-collapse:collapse}.table th,.table td{padding:10px 8px;text-align:left;border-bottom:1px solid #304457;font-size:12px}.color{display:inline-block;width:18px;height:18px;border-radius:5px;vertical-align:middle}.status{min-height:24px;color:#e8d49e;margin-top:10px}.hint{color:#9fb1c1;font-size:12px}@media(max-width:760px){.form{grid-template-columns:1fr 1fr}.table th:nth-child(2),.table td:nth-child(2){display:none}.table{display:block;overflow:auto}}
</style>
</head>
<body>
<main class="shell">
<header class="top"><div><h1>LUCKY WHEEL MANAGER</h1><div class="sub">Segment configuration · changes affect future spins only</div></div><a href="/lucky-wheel" style="color:#e7c67d">Open player wheel</a></header>
<section class="panel"><h2>Create segment</h2>
<form class="form" id="createForm">
<input class="field" name="segment_key" placeholder="stable-key" pattern="[a-z0-9][a-z0-9-]{1,39}" required>
<input class="field" name="label" placeholder="Label" maxlength="60" required>
<input class="field" name="weight" type="number" min="1" max="100000" placeholder="Weight" required>
<input class="field" name="practice_score" type="number" min="0" max="1000" placeholder="Points" required>
<input class="field" name="color" type="color" value="#D9A441" required>
<input class="field" name="sort_order" type="number" min="1" max="1000" placeholder="Order" required>
<button class="button" type="submit">Add segment</button>
</form>
<p class="hint">Keep 8–24 active segments and total active weight at or below 1,000,000. Practice points have no monetary or redemption value.</p>
<div class="status" id="status" aria-live="polite"></div>
</section>
<section class="panel"><h2>Current segments</h2>
<table class="table"><thead><tr><th>Segment</th><th>Key</th><th>Weight</th><th>Points</th><th>Color</th><th>Order</th><th>Active</th><th>Action</th></tr></thead>
<tbody id="rows">
@foreach($segments as $segment)
<tr data-id="{{ $segment->id }}">
<td><input class="field label" value="{{ $segment->label }}" maxlength="60"></td>
<td>{{ $segment->segment_key }}</td>
<td><input class="field weight" type="number" min="1" max="100000" value="{{ $segment->weight }}" style="width:80px"></td>
<td><input class="field score" type="number" min="0" max="1000" value="{{ $segment->practice_score }}" style="width:80px"></td>
<td><input class="field color" type="color" value="{{ $segment->color }}"></td>
<td><input class="field order" type="number" min="1" max="1000" value="{{ $segment->sort_order }}" style="width:70px"></td>
<td><input class="active" type="checkbox" @checked($segment->is_active)></td>
<td><button class="button save">Save</button></td>
</tr>
@endforeach
</tbody></table>
</section>
</main>
<script>
(() => {
const csrf=document.querySelector('meta[name="csrf-token"]').content,status=document.getElementById('status');
async function request(url,method,data){const response=await fetch(url,{method,headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(data)});const json=await response.json();if(!response.ok)throw new Error(json.message||Object.values(json.errors||{}).flat().join(' ')||'Could not save segment.');return json;}
document.getElementById('createForm').addEventListener('submit',async event=>{event.preventDefault();const form=new FormData(event.currentTarget);const data=Object.fromEntries(form.entries());['weight','practice_score','sort_order'].forEach(k=>data[k]=Number(data[k]));data.is_active=true;try{await request('/lucky-wheel/manage/segments','POST',data);status.textContent='Segment created. Reload the page to see it.';event.currentTarget.reset();}catch(error){status.textContent=error.message;}});
document.getElementById('rows').addEventListener('click',async event=>{const row=event.target.closest('tr');if(!row)return;const id=row.dataset.id;try{if(event.target.classList.contains('save')){const data={label:row.querySelector('.label').value,weight:Number(row.querySelector('.weight').value),practice_score:Number(row.querySelector('.score').value),color:row.querySelector('.color').value,sort_order:Number(row.querySelector('.order').value),is_active:row.querySelector('.active').checked};await request('/lucky-wheel/manage/segments/'+id,'PUT',data);status.textContent='Segment updated. Existing spin snapshots are unchanged.';} }catch(error){status.textContent=error.message;}});
document.getElementById('rows').addEventListener('change',async event=>{if(!event.target.classList.contains('active'))return;const row=event.target.closest('tr');try{await request('/lucky-wheel/manage/segments/'+row.dataset.id+'/status','PATCH',{is_active:event.target.checked});status.textContent='Segment status updated.';}catch(error){event.target.checked=!event.target.checked;status.textContent=error.message;}});
})();
</script>
</body>
</html>