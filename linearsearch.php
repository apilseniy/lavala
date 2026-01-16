<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8" />
  <title>Линейный поиск: PHP vs JS</title>
</head>
<body>

<h1>Линейный поиск: PHP vs JS</h1>

<label>Последовательность чисел (через запятую):</label><br>
<input type="text" id="sequence" size="50"><br><br>

<label>Искомое число:</label><br>
<input type="text" id="target"><br><br>

<button id="runPhp">Запустить поиск на PHP</button>
<button id="runJs">Запустить поиск на JS</button>
<button id="showAnalysis">Показать анализ JS</button>

<h2>Результат PHP:</h2>
<pre id="resultPhp"></pre>

<h2>Результат JS:</h2>
<pre id="resultJs"></pre>

<h2>Последний результат из БД</h2>
<pre id="dbResult"></pre>

<h2>Разница в быстродействии</h2>
<pre id="diffResult"></pre>

<button id="loadDb">Загрузить данные из БД</button>

<script>
let lastInsertId = null;
let lastJsResult = null;

// ===== ЛИНЕЙНЫЙ ПОИСК JS =====
function linearSearchJs(numbers, target, repeats = 1) {
  let index = -1;
  const steps = [];
  const start = performance.now();

  for (let r = 0; r < repeats; r++) {
    index = -1;
    steps.push(`🔁 Iterācija ${r + 1}`);
    for (let i = 0; i < numbers.length; i++) {
      steps.push(`🔍 Salīdzinu ${numbers[i]} ar ${target}`);
      if (numbers[i] === target) {
        index = i;
        steps.push(`✅ Atrasts pie indeksa ${i}`);
        break;
      }
    }
  }

  const durationMs = performance.now() - start;
  return { index, duration_ms: durationMs, steps };
}

// ===== PHP =====
document.getElementById('runPhp').addEventListener('click', async () => {
  const numbers = document.getElementById('sequence').value
    .split(',').map(Number);
  const target = Number(document.getElementById('target').value);

  const response = await fetch('api.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ numbers, target })
  });

  const data = await response.json();
  lastInsertId = data.id;

  document.getElementById('resultPhp').textContent =
    `Index: ${data.index}\nPHP time: ${data.php_time} ms`;
});

// ===== JS =====
document.getElementById('runJs').addEventListener('click', async () => {
  if (!lastInsertId) {
    alert('Сначала запусти PHP!');
    return;
  }

  const numbers = document.getElementById('sequence').value
    .split(',').map(Number);
  const target = Number(document.getElementById('target').value);

  lastJsResult = linearSearchJs(numbers, target, 1);

  document.getElementById('resultJs').textContent =
    `Index: ${lastJsResult.index}\nJS time: ${lastJsResult.duration_ms.toFixed(5)} ms`;

  // 🔹 UPDATE js_time
  await fetch('api.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      update_js: true,
      id: lastInsertId,
      js_time: lastJsResult.duration_ms
    })
  });
});

// ===== АНАЛИЗ =====
document.getElementById('showAnalysis').addEventListener('click', () => {
  if (!lastJsResult) return;
  document.getElementById('resultJs').textContent +=
    '\n\n' + lastJsResult.steps.join('\n');
});

// ===== ЗАГРУЗКА ИЗ БД =====
document.getElementById('loadDb').addEventListener('click', async () => {
  const response = await fetch('api.php?last=1');
  const data = await response.json();

  document.getElementById('dbResult').textContent =
    `PHP time: ${data.php_time} ms\nJS time: ${data.js_time} ms`;

  const diff = Math.abs(data.php_time - data.js_time).toFixed(5);
  const faster = data.php_time < data.js_time ? 'PHP' : 'JS';

  document.getElementById('diffResult').textContent =
    `${faster} быстрее на ${diff} ms`;
});
</script>

</body>
</html>
