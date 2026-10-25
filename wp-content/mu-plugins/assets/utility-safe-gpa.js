/* Safety-only replacement; calculation/storage behavior otherwise retained from the legacy tool. */
(function(){
function escapeText(value){ return String(value).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];}); }

var gradeLabels = {'4.5':'A+','4.0':'A0','3.5':'B+','3.0':'B0','2.5':'C+','2.0':'C0','1.5':'D+','1.0':'D0','0':'F','P':'P','NP':'NP'};

window.addSubject = function(){
  var container = document.getElementById('gc-subjects');
  var row = document.createElement('div');
  row.className = 'tg-subject-row';
  row.innerHTML = '<input type="text" class="subj-name" placeholder="과목명">'
    +'<select class="subj-credit"><option value="3">3학점</option><option value="2">2학점</option><option value="1">1학점</option></select>'
    +'<select class="subj-grade"><option value="4.5">A+</option><option value="4.0">A0</option><option value="3.5">B+</option><option value="3.0">B0</option><option value="2.5">C+</option><option value="2.0">C0</option><option value="1.5">D+</option><option value="1.0">D0</option><option value="0">F</option><option value="P">P</option><option value="NP">NP</option></select>'
    +'<button class="tg-remove-row" onclick="removeSubject(this)">&#10005;</button>';
  container.appendChild(row);
};

window.removeSubject = function(btn){
  var rows = document.querySelectorAll('#gc-subjects .tg-subject-row');
  if(rows.length <= 1){alert('최소 1개 과목이 필요합니다.');return;}
  btn.parentElement.remove();
};

window.calcGPA = function(){
  var rows = document.querySelectorAll('#gc-subjects .tg-subject-row');
  var totalPoints = 0, totalCredits = 0, allCredits = 0;
  var subjects = [];
  rows.forEach(function(row){
    var name = row.querySelector('.subj-name').value.trim() || '과목';
    var credit = parseInt(row.querySelector('.subj-credit').value);
    var gradeVal = row.querySelector('.subj-grade').value;
    allCredits += credit;
    if(gradeVal === 'P' || gradeVal === 'NP'){
      subjects.push({name:name, credit:credit, grade:gradeVal, points:'-', isPNP:true});
      return;
    }
    var grade = parseFloat(gradeVal);
    totalPoints += credit * grade;
    totalCredits += credit;
    subjects.push({name:name, credit:credit, grade:gradeLabels[gradeVal], points:(credit*grade).toFixed(1), isPNP:false});
  });

  var gpa = totalCredits > 0 ? (totalPoints / totalCredits) : 0;
  document.getElementById('gc-gpa').textContent = gpa.toFixed(2);
  document.getElementById('gc-credits').textContent = allCredits + '학점';

  var tbody = document.getElementById('gc-detail');
  tbody.innerHTML = '';
  subjects.forEach(function(s){
    var tr = document.createElement('tr');
    tr.innerHTML = '<td>'+escapeText(s.name)+'</td><td>'+s.credit+'</td><td>'+s.grade+'</td><td>'+s.points+'</td>';
    tbody.appendChild(tr);
  });
  // Total row
  var tr = document.createElement('tr');
  tr.style.fontWeight = '700';
  tr.style.background = '#ebf5fb';
  tr.innerHTML = '<td>합계</td><td>'+allCredits+'</td><td>-</td><td>'+totalPoints.toFixed(1)+'</td>';
  tbody.appendChild(tr);

  document.getElementById('gc-result').style.display='block';
};
})();
