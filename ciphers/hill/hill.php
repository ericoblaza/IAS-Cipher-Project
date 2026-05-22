<?php


require_once __DIR__ . '/../../common/layout.php';

// cleanAZ: Keep only uppercase letters A–Z (remove spaces and symbols).
function cleanAZ(string $s): string {
  return preg_replace('/[^A-Z]/', '', strtoupper($s)) ?? '';
}

// mod26: Turn any number into 0–25 so it maps to a letter.
function mod26(int $x): int {
  $r = $x % 26;
  return $r < 0 ? $r + 26 : $r;
}

// invMod26: Find the number that multiplies with a to give 1 mod 26 (needed for decrypt).
function invMod26(int $a): ?int {
  $a = mod26($a);
  $t = 0;
  $newT = 1;
  $r = 26;
  $newR = $a;
  while ($newR !== 0) {
    $q = intdiv($r, $newR);
    [$t, $newT] = [$newT, $t - $q * $newT];
    [$r, $newR] = [$newR, $r - $q * $newR];
  }
  if ($r !== 1) {
    return null;
  }
  return mod26($t);
}

// keyToMatrix2: Turn 4 letters (e.g. HILL) into a 2×2 number matrix K.
function keyToMatrix2(string $key): array {
  $k = cleanAZ($key);
  if (strlen($k) !== 4) {
    throw new RuntimeException('Key must be exactly 4 letters (A–Z), e.g. HILL.');
  }
  $v = [];
  for ($i = 0; $i < 4; $i++) {
    $v[] = ord($k[$i]) - 65;
  }
  return [[$v[0], $v[1]], [$v[2], $v[3]]];
}

// det2Mod26: Determinant of a 2×2 matrix, reduced to 0–25.
function det2Mod26(array $K): int {
  $a = (int)$K[0][0];
  $b = (int)$K[0][1];
  $c = (int)$K[1][0];
  $d = (int)$K[1][1];
  return mod26($a * $d - $b * $c);
}

// keyInvertibleStatus: Whether det has an inverse mod 26 (required for decrypt).
function keyInvertibleStatus(array $K): array {
  $det = det2Mod26($K);
  $invertible = invMod26($det) !== null;
  $reason = '';
  if (!$invertible) {
    if ($det === 0) {
      $reason = 'det = 0 (same letter pattern in all four cells often does this).';
    } elseif ($det % 2 === 0) {
      $reason = 'det = ' . $det . ' is even, so it shares factor 2 with 26 — no inverse.';
    } elseif ($det % 13 === 0) {
      $reason = 'det = ' . $det . ' is divisible by 13 — no inverse mod 26.';
    } else {
      $reason = 'det has no inverse mod 26.';
    }
  }
  return ['det' => $det, 'invertible' => $invertible, 'reason' => $reason];
}

// hillKeyPreview: 2×2 letter/number grid + invertibility (shown after submit when key is 4 letters).
function hillKeyPreview(string $key): ?array {
  $letters = cleanAZ($key);
  if (strlen($letters) !== 4) {
    return null;
  }
  $K = keyToMatrix2($key);
  $status = keyInvertibleStatus($K);
  $ch = str_split($letters);
  return [
    'letters' => $letters,
    'matrix' => $K,
    'cells' => [
      ['letter' => $ch[0], 'num' => $K[0][0]],
      ['letter' => $ch[1], 'num' => $K[0][1]],
      ['letter' => $ch[2], 'num' => $K[1][0]],
      ['letter' => $ch[3], 'num' => $K[1][1]],
    ],
    'det' => $status['det'],
    'invertible' => $status['invertible'],
    'reason' => $status['reason'],
  ];
}

// invMatrix2Mod26: Build K⁻¹ for decrypt, or error if the key cannot be inverted mod 26.
function invMatrix2Mod26(array $K): array {
  $a = (int)$K[0][0];
  $b = (int)$K[0][1];
  $c = (int)$K[1][0];
  $d = (int)$K[1][1];
  $det = $a * $d - $b * $c;
  $detInv = invMod26($det);
  if ($detInv === null) {
    throw new RuntimeException('Key is not invertible mod 26 (det has no inverse). Choose a different key.');
  }
  return [
    [mod26($d * $detInv), mod26((-$b) * $detInv)],
    [mod26((-$c) * $detInv), mod26($a * $detInv)],
  ];
}

// hill2: Clean text, pad with X if odd, then multiply K by each letter pair mod 26.
function hill2(string $text, array $K): array {
  $clean = cleanAZ($text);
  if ($clean === '') {
    throw new RuntimeException('Text must contain at least one A–Z letter.');
  }

  $pad = 0;
  if ((strlen($clean) % 2) === 1) {
    $clean .= 'X';
    $pad = 1;
  }

  $out = '';
  for ($i = 0; $i < strlen($clean); $i += 2) {
    $x0 = ord($clean[$i]) - 65;
    $x1 = ord($clean[$i + 1]) - 65;
    $y0 = mod26((int)$K[0][0] * $x0 + (int)$K[0][1] * $x1);
    $y1 = mod26((int)$K[1][0] * $x0 + (int)$K[1][1] * $x1);
    $out .= chr($y0 + 65) . chr($y1 + 65);
  }

  return ['clean' => $clean, 'pad' => $pad, 'result' => $out];
}

$mode = (($_POST['mode'] ?? 'encrypt') === 'decrypt') ? 'decrypt' : 'encrypt';
$text = (string)($_POST['text'] ?? '');
$key  = (string)($_POST['key'] ?? '');

$error = '';
$output = null;
$keyPreview = null;

// On submit: build K from key, use K⁻¹ if decrypt, then run hill2 on the text.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $keyPreview = hillKeyPreview($key);
  try {
    $K = keyToMatrix2($key);
    if ($mode === 'decrypt') {
      $K = invMatrix2Mod26($K);
    }
    $output = hill2($text, $K);
  } catch (Throwable $t) {
    $error = $t->getMessage();
  }
}

render_header('Hill Cipher');
?>

<div class="grid">
  <div class="col-12">
    <div class="card">
      <b>Hill cipher (mod 26)</b>
      <div class="muted">Study version: <b>2×2 only</b>, key is <b>4 letters</b> (A–Z). Input is cleaned to A–Z; plaintext pads with X if needed.</div>
    </div>
  </div>

  <div class="col-6">
    <form method="post" class="card">
      <div class="row" style="justify-content:space-between">
        <div class="row">
          <label style="margin:0">
            <span class="muted">Mode</span>
            <select name="mode" style="width:auto;min-width:150px">
              <option value="encrypt" <?= $mode==='encrypt'?'selected':'' ?>>Encrypt</option>
              <option value="decrypt" <?= $mode==='decrypt'?'selected':'' ?>>Decrypt</option>
            </select>
          </label>
        </div>
        <a class="pill" href="../../index.php">Back</a>
      </div>

      <label for="text">Text (A–Z)</label>
      <textarea id="text" name="text" placeholder="Example: ATTACKATDAWN"><?= h($text) ?></textarea>

      <label for="key">Key (4 letters)</label>
      <input id="key" name="key" value="<?= h($key) ?>" placeholder="Example: HILL" />

      <div style="height:12px"></div>
      <button class="btn primary" type="submit"><?= $mode==='encrypt'?'Encrypt':'Decrypt' ?></button>
      <div class="muted" style="margin-top:10px">
        Example keys: <span class="kbd">HILL</span> (decrypt OK), <span class="kbd">BEES</span> (not invertible)
      </div>
    </form>
  </div>

  <div class="col-6">
    <div class="card">
      <b>Output</b>
      <div style="height:10px"></div>

      <?php if ($keyPreview !== null): ?>
        <div class="msg" style="margin-bottom:12px">
          <b>Key matrix (2×2, four boxes)</b>
          <div class="muted" style="margin:6px 0 10px">Letters → numbers (A=0 … Z=25). Decrypt needs <b>invertible</b> det mod 26.</div>
          <div class="hill-matrix">
            <?php foreach ([0, 1] as $row): ?>
              <div class="hill-matrix-row">
                <?php foreach ([0, 1] as $col): ?>
                  <?php $i = $row * 2 + $col; $cell = $keyPreview['cells'][$i]; ?>
                  <div class="hill-matrix-cell">
                    <span class="hill-matrix-letter"><?= h($cell['letter']) ?></span>
                    <span class="hill-matrix-num"><?= (int)$cell['num'] ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endforeach; ?>
          </div>
          <div style="height:10px"></div>
          <div class="muted">det mod 26 = <span class="kbd"><?= (int)$keyPreview['det'] ?></span>
            <?php if ($keyPreview['invertible']): ?>
              — <span style="color:var(--ok)">invertible ✓</span> (decrypt allowed)
            <?php else: ?>
              — <span style="color:var(--bad)">not invertible ✗</span> (decrypt blocked)
            <?php endif; ?>
          </div>
          <?php if (!$keyPreview['invertible']): ?>
            <div class="muted" style="margin-top:6px"><?= h($keyPreview['reason']) ?></div>
          <?php endif; ?>
        </div>
      <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $key !== ''): ?>
        <div class="msg" style="margin-bottom:12px">
          <div class="muted">Enter exactly <b>4 letters</b> for the key to see the 2×2 matrix and invertibility check.</div>
        </div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div class="msg bad"><b>Error</b><div class="muted"><?= h($error) ?></div></div>
      <?php elseif ($output !== null): ?>
        <div class="msg ok">
          <div class="muted">Cleaned input (after removing non-letters)</div>
          <pre><?= h($output['clean']) ?></pre>
          <div style="height:10px"></div>
          <div class="muted">Result</div>
          <pre><?= h($output['result']) ?></pre>
          <div style="height:10px"></div>
          <div class="muted">Padding added: <?= (int)$output['pad'] ?> X</div>
          <?php if ($mode === 'encrypt' && $keyPreview !== null && !$keyPreview['invertible']): ?>
            <div style="height:10px"></div>
            <div class="muted" style="color:var(--bad)">Warning: this key cannot decrypt. Pick another 4-letter key before sharing ciphertext.</div>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <div class="msg"><div class="muted">Submit the form to see results.</div></div>
      <?php endif; ?>

      <div style="height:12px"></div>
      <div class="msg">
        <b>Key rules</b>
        <div class="muted">
          Submit the form to fill the <b>four boxes</b> (2×2 matrix) from your key.
          <b>det mod 26</b> must be odd and not divisible by 13 (e.g. HILL → 15 ✓, BEES ✗).
          Encrypt may still run with a bad key; decrypt will fail until you change the key.
        </div>
      </div>
    </div>
  </div>
</div>

<style>
  .hill-matrix{display:inline-grid;gap:8px;margin:4px 0}
  .hill-matrix-row{display:flex;gap:8px}
  .hill-matrix-cell{min-width:72px;padding:10px 12px;border-radius:12px;border:1px solid var(--border);background:rgba(0,0,0,.3);text-align:center}
  .hill-matrix-letter{display:block;font-size:20px;font-weight:700}
  .hill-matrix-num{display:block;font-size:12px;color:var(--muted);margin-top:4px}
</style>

<?php render_footer(); ?>

