<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8" />
  <title>Линейный поиск с барьером: PHP vs JS</title>
  <style>
    .step { padding: 4px; border-bottom: 1px solid #ccc; }
    .highlight { background: #ffff99; font-weight: bold; }
  </style>
</head>
<body>

<h1>Линейный поиск с барьером: PHP vs JS</h1>

<label>Последовательность чисел:</label><br>
<input id="sequence" size="50"><br><br>

<label>Искомое число:</label><br>
<input id="targetInput"><br><br>

<button id="runPhp">Запустить PHP</button>
<button id="runJs">Запустить JS</button>
<button id="showSteps">Показать шаги</button>

<h2>Результат PHP</h2>
<pre id="resultPhp"></pre>

<h2>Результат JS</h2>
<pre id="resultJs"></pre>

<h2>Шаги</h2>
<div id="searchSteps"></div>

<h2>Последний результат из БД</h2>
<pre id="dbResult"></pre>

<h2>Разница быстродействия</h2>
<pre id="diffResult"></pre>

<button id="loadDb">Загрузить из БД</button>

<script>
const seqInput = document.getElementById('sequence');
const targetInput = document.getElementById('targetInput');
const resultPhp = document.getElementById('resultPhp');
const resultJs = document.getElementById('resultJs');
const searchSteps = document.getElementById('searchSteps');
const dbResult = document.getElementById('dbResult');
const diffResult = document.getElementById('diffResult');

let lastInsertId = null;
let lastJsResult = null;

// ===== JS: ЛИНЕЙНЫЙ ПОИСК С БАРЬЕРОМ =====
function linearBarrierJs(arr, targetValue, repeats = 100) {
  const start = performance.now();
  let index = -1;

  for (let r = 0; r < repeats; r++) {
    const numbers = arr.slice();
    const n = numbers.length;
    const last = numbers[n - 1];
    numbers[n - 1] = targetValue;

    let i = 0;
    while (numbers[i] !== targetValue) i++;

    numbers[n - 1] = last;
    if (i < n - 1 || last === targetValue) index = i;
  }

  return {
    index,
    duration_ms: performance.now() - start,
    repeats
  };
}

// ===== PHP =====
document.getElementById('runPhp').onclick = async () => {
  const numbers = seqInput.value.split(',').map(Number);
  const targetValue = Number(targetInput.value);

  const res = await fetch('apibar.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ numbers, target: targetValue })
  });

  const data = await res.json();
  lastInsertId = data.id;

  resultPhp.textContent =
    `Index: ${data.index}\nPHP time: ${data.php_time} ms`;
};

// ===== JS =====
document.getElementById('runJs').onclick = async () => {
  if (!lastInsertId) {
    alert('Сначала запусти PHP!');
    return;
  }

  const numbers = seqInput.value.split(',').map(Number);
  const targetValue = Number(targetInput.value);

  lastJsResult = linearBarrierJs(numbers, targetValue);

  resultJs.textContent =
    `Index: ${lastJsResult.index}\nJS time: ${lastJsResult.duration_ms.toFixed(5)} ms`;

  await fetch('apibar.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      update_js: true,
      id: lastInsertId,
      js_time: lastJsResult.duration_ms
    })
  });
};

// ===== ШАГИ =====
document.getElementById('showSteps').onclick = () => {
  const numbers = seqInput.value.split(',').map(Number);
  const targetValue = Number(targetInput.value);
  const n = numbers.length;
  const last = numbers[n - 1];
  numbers[n - 1] = targetValue;

  searchSteps.innerHTML = '';
  let i = 0;

  function step() {
    searchSteps.innerHTML = '';
    numbers.forEach((v, idx) => {
      const d = document.createElement('div');
      d.className = 'step' + (idx === i ? ' highlight' : '');
      d.textContent = `Индекс ${idx}: ${v}`;
      searchSteps.appendChild(d);
    });

    if (numbers[i] !== targetValue) {
      i++;
      setTimeout(step, 200);
    } else {
      numbers[n - 1] = last;
    }
  }
  step();
};

// ===== ЗАГРУЗКА ИЗ БД =====
document.getElementById('loadDb').onclick = async () => {
  const res = await fetch('apibar.php?last=1');
  const data = await res.json();

  dbResult.textContent =
    `PHP time: ${data.php_time} ms\nJS time: ${data.js_time} ms`;

  const diff = Math.abs(data.php_time - data.js_time).toFixed(5);
  diffResult.textContent =
    (data.php_time < data.js_time ? 'PHP' : 'JS') +
    ` быстрее на ${diff} ms`;
};
</script>

</body>
</html>
