<!doctype html>
<html lang="lv">
<head>
  <meta charset="utf-8" />
  <title>Burbuļkārtošana JS vs PHP</title>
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

<h1>Burbuļkārtošana (JS vs PHP)</h1>

<label>Ievadi skaitļus (ar komatu):</label><br>
<input type="text" id="sequence" size="50"><br><br>

<button id="runPhp">Sakārtot ar PHP</button>
<button id="runJs">Sakārtot ar JS</button>
<button id="showSteps">Parādīt soļus</button>

<h2>Rezultāts PHP:</h2>
<pre id="resultPhp"></pre>

<h2>Rezultāts JS:</h2>
<pre id="resultJs"></pre>

<h2>Soļi:</h2>
<div id="searchSteps"></div>

<hr>

<h2>Последний результат из базы данных</h2>
<pre id="dbResult"></pre>

<h2>Разница в быстродействии</h2>
<pre id="diffResult"></pre>

<button id="loadDb">Загрузить данные из БД</button>

<script>
let lastInsertId = null;
let lastSteps = null;

function bubbleSortJs(numbers) {
  const steps = [];
  let arr = numbers.slice();
  const start = performance.now();

  for (let i = 0; i < arr.length; i++) {
    let swapped = false;
    steps.push(`🔁 Iterācija ${i + 1}`);

    for (let j = 0; j < arr.length - i - 1; j++) {
      steps.push(`🔍 Salīdzinu ${arr[j]} un ${arr[j + 1]}`);
      if (arr[j] > arr[j + 1]) {
        [arr[j], arr[j + 1]] = [arr[j + 1], arr[j]];
        swapped = true;
        steps.push(`✅ Apmainu → ${arr.join(", ")}`);
      }
    }
    if (!swapped) break;
  }

  const duration = performance.now() - start;
  return { sorted: arr, duration, steps };
}

const seqInput = document.getElementById('sequence');
const resultPhp = document.getElementById('resultPhp');
const resultJs = document.getElementById('resultJs');
const searchSteps = document.getElementById('searchSteps');
const dbResult = document.getElementById('dbResult');
const diffResult = document.getElementById('diffResult');

// PHP
document.getElementById('runPhp').addEventListener('click', async () => {
  const numbers = seqInput.value
    .split(',')
    .map(x => Number(x.trim()))
    .filter(x => !isNaN(x));

  const response = await fetch('apiburbul.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ numbers })
  });

  const data = await response.json();
  resultPhp.textContent = JSON.stringify(data, null, 2);

  lastInsertId = data.id;
});

// JS
document.getElementById('runJs').addEventListener('click', async () => {
  const numbers = seqInput.value
    .split(',')
    .map(x => Number(x.trim()))
    .filter(x => !isNaN(x));

  const res = bubbleSortJs(numbers);

  resultJs.textContent =
    `Sakārtots masīvs: ${res.sorted.join(", ")}\n` +
    `JS time: ${res.duration.toFixed(5)} ms`;

  lastSteps = res.steps;

  if (!lastInsertId) return;

  await fetch('apiburbul.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      update_js: true,
      id: lastInsertId,
      js_time: res.duration
    })
  });
});

// Steps
document.getElementById('showSteps').addEventListener('click', () => {
  searchSteps.innerHTML = '';
  if (!lastSteps) return;

  lastSteps.forEach(step => {
    const div = document.createElement('div');
    div.className = 'step';
    div.textContent = step;
    searchSteps.appendChild(div);
  });
});

// Load DB
document.getElementById('loadDb').addEventListener('click', async () => {
  const response = await fetch('apiburbul.php?last=1');
  const data = await response.json();

  if (!data || data.error) {
    dbResult.textContent = 'Нет данных';
    return;
  }

  dbResult.textContent =
    `PHP time: ${data.php_time} ms\n` +
    `JS time: ${data.js_time} ms\n` +
    `Date: ${data.created_at}`;

  const diff = Math.abs(data.php_time - data.js_time).toFixed(5);
  const faster = data.php_time < data.js_time ? 'PHP' : 'JS';
  diffResult.textContent = `${faster} быстрее на ${diff} ms`;
});
</script>

</body>
</html>
