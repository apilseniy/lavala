<!doctype html>
<html lang="lv">
<head>
  <meta charset="utf-8" />
  <title>Atspoles kārtošana JS vs PHP</title>
  <style>
    .step {
      padding: 4px;
      margin: 2px 0;
      border-bottom: 1px solid #ccc;
      font-family: monospace;
    }
  </style>
</head>
<body>

<h1>Atspoles kārtošana (JS vs PHP)</h1>

<label>Ievadi skaitļus (ar komatu):</label><br>
<input id="sequence" size="50"><br><br>

<button id="runPhp">Sakārtot ar PHP</button>
<button id="runJs">Sakārtot ar JS</button>
<button id="showSteps">Parādīt soļus</button>
<button id="loadDb">Загрузить данные из БД</button>

<h2>Rezultāts PHP</h2>
<pre id="resultPhp"></pre>

<h2>Rezultāts JS</h2>
<pre id="resultJs"></pre>

<h2>Soļi</h2>
<div id="searchSteps"></div>

<h2>DB</h2>
<pre id="dbResult"></pre>

<h2>Разница</h2>
<pre id="diffResult"></pre>

<script>
const seqInput   = document.getElementById('sequence');
const resultPhp  = document.getElementById('resultPhp');
const resultJs   = document.getElementById('resultJs');
const searchSteps= document.getElementById('searchSteps');
const dbResult   = document.getElementById('dbResult');
const diffResult = document.getElementById('diffResult');

let lastInsertId = null;
let lastSteps    = null;

/* ===== JS: SHAKER SORT ===== */
function shakerSortJs(arr) {
  const steps = [];
  const a = arr.slice();
  let left = 0;
  let right = a.length - 1;

  const start = performance.now();

  while (left < right) {
    for (let i = left; i < right; i++) {
      if (a[i] > a[i + 1]) {
        [a[i], a[i + 1]] = [a[i + 1], a[i]];
        steps.push(a.join(', '));
      }
    }
    right--;

    for (let i = right; i > left; i--) {
      if (a[i] < a[i - 1]) {
        [a[i], a[i - 1]] = [a[i - 1], a[i]];
        steps.push(a.join(', '));
      }
    }
    left++;
  }

  return {
    sorted: a,
    steps,
    duration: performance.now() - start
  };
}

/* ===== PHP ===== */
runPhp.onclick = async () => {
  const numbers = seqInput.value.split(',').map(Number);

  const res = await fetch('apiatspole.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ numbers })
  });

  const data = await res.json();
  lastInsertId = data.id;

  resultPhp.textContent =
    `Sorted: ${data.sorted.join(', ')}\nPHP time: ${data.php_time.toFixed(5)} ms`;

  resultJs.textContent = '';
  searchSteps.innerHTML = '';
};

/* ===== JS ===== */
runJs.onclick = async () => {
  if (!lastInsertId) {
    alert('Сначала запусти PHP');
    return;
  }

  const numbers = seqInput.value.split(',').map(Number);
  const res = shakerSortJs(numbers);

  resultJs.textContent =
    `Sorted: ${res.sorted.join(', ')}\nJS time: ${res.duration.toFixed(5)} ms`;

  lastSteps = res.steps;

  await fetch('apiatspole.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      update_js: true,
      id: lastInsertId,
      js_time: res.duration
    })
  });
};

/* ===== STEPS ===== */
showSteps.onclick = () => {
  searchSteps.innerHTML = '';
  if (!lastSteps) return;

  lastSteps.forEach(step => {
    const d = document.createElement('div');
    d.className = 'step';
    d.textContent = step;
    searchSteps.appendChild(d);
  });
};

/* ===== DB ===== */
loadDb.onclick = async () => {
  const res = await fetch('apiatspole.php?last=1');
  const data = await res.json();

  dbResult.textContent =
    `PHP: ${data.php_time} ms\nJS: ${data.js_time} ms`;

  const diff = Math.abs(data.php_time - data.js_time).toFixed(5);
  diffResult.textContent =
    (data.php_time < data.js_time ? 'PHP' : 'JS') +
    ` быстрее на ${diff} ms`;
};
</script>

</body>
</html>
