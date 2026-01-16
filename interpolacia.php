<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8" />
  <title>Интерполяционный поиск: PHP vs JS</title>
  <style>
    .step { padding: 4px; border-bottom: 1px solid #ccc; }
    .highlight { background: #ffff99; font-weight: bold; }
  </style>
</head>
<body>

<h1>Интерполяционный поиск: PHP vs JS</h1>

<label>Массив (по возрастанию):</label><br>
<input id="sequence" size="50"><br><br>

<label>Искомое число:</label><br>
<input id="targetInput"><br><br>

<button id="runPhp">Запустить PHP</button>
<button id="runJs">Запустить JS</button>
<button id="showSteps">Показать шаги</button>

<h2>PHP</h2>
<pre id="resultPhp"></pre>

<h2>JS</h2>
<pre id="resultJs"></pre>

<h2>Разница</h2>
<pre id="diffResult"></pre>

<h2>Шаги</h2>
<div id="searchSteps"></div>

<h2>Последний результат из БД</h2>
<pre id="dbResult"></pre>

<button id="loadDb">Загрузить из БД</button>

<script>
const seqInput = document.getElementById('sequence');
const targetInput = document.getElementById('targetInput');
const resultPhp = document.getElementById('resultPhp');
const resultJs = document.getElementById('resultJs');
const diffResult = document.getElementById('diffResult');
const searchSteps = document.getElementById('searchSteps');
const dbResult = document.getElementById('dbResult');

let lastInsertId = null;
let lastPhpTime = null;

// ===== JS: ИНТЕРПОЛЯЦИОННЫЙ ПОИСК =====
function interpolationSearchJs(arr, target, repeats = 100) {
  const start = performance.now();
  let index = -1;

  for (let r = 0; r < repeats; r++) {
    let low = 0;
    let high = arr.length - 1;

    while (
      low <= high &&
      arr[low] !== arr[high] &&
      target >= arr[low] &&
      target <= arr[high]
    ) {
      const pos = low + Math.floor(
        ((target - arr[low]) * (high - low)) /
        (arr[high] - arr[low])
      );

      if (arr[pos] === target) {
        index = pos;
        break;
      }

      if (arr[pos] < target) low = pos + 1;
      else high = pos - 1;
    }
  }

  return {
    index,
    duration_ms: performance.now() - start
  };
}

// ===== PHP =====
runPhp.onclick = async () => {
  const numbers = seqInput.value.split(',').map(Number);
  const target = Number(targetInput.value);

  const res = await fetch('apiinter.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ numbers, target })
  });

  const data = await res.json();
  lastInsertId = data.id;
  lastPhpTime = data.php_time;

  resultPhp.textContent =
    `Index: ${data.index}\nPHP time: ${data.php_time.toFixed(5)} ms`;

  resultJs.textContent = '';
  diffResult.textContent = '';
};

// ===== JS =====
runJs.onclick = async () => {
  if (!lastInsertId) {
    alert('Сначала запусти PHP');
    return;
  }

  const numbers = seqInput.value.split(',').map(Number);
  const target = Number(targetInput.value);

  const res = interpolationSearchJs(numbers, target);

  resultJs.textContent =
    `Index: ${res.index}\nJS time: ${res.duration_ms.toFixed(5)} ms`;

  await fetch('apiinter.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      update_js: true,
      id: lastInsertId,
      js_time: res.duration_ms
    })
  });
};

// ===== ШАГИ =====
showSteps.onclick = () => {
  const nums = seqInput.value.split(',').map(Number);
  const target = Number(targetInput.value);
  let low = 0;
  let high = nums.length - 1;

  function step() {
    searchSteps.innerHTML = '';

    if (low > high || nums[low] === nums[high]) return;

    const pos = low + Math.floor(
      ((target - nums[low]) * (high - low)) /
      (nums[high] - nums[low])
    );

    nums.forEach((v, i) => {
      const d = document.createElement('div');
      d.className = 'step' + (i === pos ? ' highlight' : '');
      d.textContent = `Индекс ${i}: ${v}`;
      searchSteps.appendChild(d);
    });

    if (nums[pos] === target) return;

    setTimeout(() => {
      if (nums[pos] < target) low = pos + 1;
      else high = pos - 1;
      step();
    }, 400);
  }

  step();
};

// ===== БД (ТОЛЬКО ПРОСМОТР) =====
loadDb.onclick = async () => {
  const res = await fetch('apiinter.php?last=1');
  const data = await res.json();

  if (!data || data.php_time == null || data.js_time == null) {
    dbResult.textContent = 'Недостаточно данных в БД';
    diffResult.textContent = '';
    return;
  }

  const phpTime = Number(data.php_time);
  const jsTime  = Number(data.js_time);

  dbResult.textContent =
    `PHP time: ${phpTime.toFixed(5)} ms\n` +
    `JS time: ${jsTime.toFixed(5)} ms`;

  const diff = Math.abs(phpTime - jsTime).toFixed(5);
  const faster = phpTime < jsTime ? 'PHP' : 'JS';

  diffResult.textContent =
    `${faster} быстрее на ${diff} ms`;
};
</script>
</body>
</html>
