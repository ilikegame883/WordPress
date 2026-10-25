/* Safety-only replacement; calculation/storage behavior otherwise retained from the legacy tool. */
(function(){
function escapeText(value){ return String(value).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];}); }

var STORAGE_KEY = 'nalkkul_ddays';
var countdownTimer = null;
var selectedDday = null;

function getDdays(){
  try{return JSON.parse(localStorage.getItem(STORAGE_KEY))||[];}catch(e){return[];}
}
function saveDdays(list){localStorage.setItem(STORAGE_KEY, JSON.stringify(list));}

function renderList(){
  var list = getDdays();
  var container = document.getElementById('dc-list');
  var card = document.getElementById('dc-list-card');
  if(!list.length){card.style.display='none';return;}
  card.style.display='block';
  container.innerHTML = '';
  var today = new Date(); today.setHours(0,0,0,0);
  list.forEach(function(item, idx){
    var target = new Date(item.date); target.setHours(0,0,0,0);
    var diff = Math.round((target - today) / 86400000);
    var label = diff > 0 ? 'D-'+diff : (diff === 0 ? 'D-Day' : 'D+'+Math.abs(diff));
    var div = document.createElement('div');
    div.className = 'tg-dday-item';
    div.style.cursor = 'pointer';
    div.innerHTML = '<div><span class="dday-name">'+escapeText(item.name)+'</span><br><span style="font-size:.8em;color:#999">'+escapeText(item.date)+'</span></div><div style="display:flex;align-items:center;gap:10px"><span class="dday-value">'+label+'</span><button class="dday-delete" data-idx="'+idx+'">&#10005;</button></div>';
    div.addEventListener('click', function(e){
      if(e.target.classList.contains('dday-delete')) return;
      showDetail(item, diff);
    });
    container.appendChild(div);
  });
  container.querySelectorAll('.dday-delete').forEach(function(btn){
    btn.addEventListener('click', function(e){
      e.stopPropagation();
      var i = parseInt(this.getAttribute('data-idx'));
      var l = getDdays(); l.splice(i,1); saveDdays(l); renderList();
      if(getDdays().length===0){document.getElementById('dc-result').style.display='none';}
    });
  });
}

function showDetail(item, diff){
  selectedDday = item;
  document.getElementById('dc-event-name').textContent = item.name;
  var label = diff > 0 ? 'D-'+diff : (diff === 0 ? 'D-Day!' : 'D+'+Math.abs(diff));
  document.getElementById('dc-dday-value').textContent = label;

  var absDiff = Math.abs(diff);
  var weeks = Math.floor(absDiff / 7);
  var months = Math.round(absDiff / 30 * 10) / 10;
  var tbody = document.getElementById('dc-detail');
  tbody.innerHTML = '';
  var details = [['일', absDiff+'일'],['주', weeks+'주 '+absDiff%7+'일'],['개월 (약)', months+'개월']];
  details.forEach(function(d){
    var tr=document.createElement('tr');
    tr.innerHTML='<td>'+d[0]+'</td><td>'+d[1]+'</td>';
    tbody.appendChild(tr);
  });

  document.getElementById('dc-result').style.display='block';
  startCountdown(item.date);
}

function startCountdown(dateStr){
  if(countdownTimer) clearInterval(countdownTimer);
  function update(){
    var now = new Date();
    var target = new Date(dateStr+'T00:00:00');
    var diff = target - now;
    if(diff < 0) diff = now - target;
    var totalHours = Math.floor(diff / 3600000);
    var mins = Math.floor((diff % 3600000) / 60000);
    var secs = Math.floor((diff % 60000) / 1000);
    document.getElementById('dc-hours').textContent = totalHours.toLocaleString();
    document.getElementById('dc-mins').textContent = mins;
    document.getElementById('dc-secs').textContent = secs;
  }
  update();
  countdownTimer = setInterval(update, 1000);
}

window.addDday = function(){
  var name = document.getElementById('dc-name').value.trim();
  var date = document.getElementById('dc-date').value;
  if(!date){alert('날짜를 선택해 주세요.');return;}
  if(!name) name = date;
  var list = getDdays();
  list.push({name:name, date:date});
  saveDdays(list);
  document.getElementById('dc-name').value = '';
  document.getElementById('dc-date').value = '';
  renderList();
  // Auto show detail of newly added
  var today = new Date(); today.setHours(0,0,0,0);
  var target = new Date(date); target.setHours(0,0,0,0);
  var diff = Math.round((target - today) / 86400000);
  showDetail({name:name, date:date}, diff);
};

// Init on load
renderList();
})();
