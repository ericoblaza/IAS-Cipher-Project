<?php

require_once __DIR__ . '/../../common/layout.php';

// cleanAZ: Keep only uppercase letters A–Z.
function cleanAZ(string $s): string {
  return preg_replace('/[^A-Z]/', '', strtoupper($s)) ?? '';
}

// mod26: Wrap integers into 0–25.
function mod26(int $x): int {
  $r = $x % 26;
  return $r < 0 ? $r + 26 : $r;
}

// vigenere: Encrypt or decrypt with repeating keyword (mod 26).
function vigenere(string $text, string $key, bool $encrypt): array {
  $clean = cleanAZ($text);
  $k = cleanAZ($key);
  if ($clean === '') {
    throw new RuntimeException('Text must contain at least one A–Z letter.');
  }
  if ($k === '') {
    throw new RuntimeException('Key must contain at least one A–Z letter.');
  }

  $keyLen = strlen($k);
  $out = '';
  $shifts = [];

  for ($i = 0; $i < strlen($clean); $i++) {
    $p = ord($clean[$i]) - 65;
    $shift = ord($k[$i % $keyLen]) - 65;
    $shifts[] = $k[$i % $keyLen] . '=' . $shift;
    $c = $encrypt ? mod26($p + $shift) : mod26($p - $shift);
    $out .= chr($c + 65);
  }

  return [
    'clean' => $clean,
    'key' => $k,
    'result' => $out,
    'shifts' => $shifts,
  ];
}

$mode = (($_POST['mode'] ?? 'encrypt') === 'decrypt') ? 'decrypt' : 'encrypt';
$text = (string)($_POST['text'] ?? '');
$key  = (string)($_POST['key'] ?? '');

$error = '';
$output = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    $output = vigenere($text, $key, $mode === 'encrypt');
  } catch (Throwable $t) {
    $error = $t->getMessage();
  }
}

render_header('Vigenère Cipher');
?>

<div class="grid">
  <div class="col-12">
    <div class="card">
      <b>Vigenère cipher (mod 26)</b>
      <div class="muted">Polyalphabetic substitution: each letter shifts by the matching key letter. The keyword repeats for the whole message (A=0 … Z=25).</div>
    </div>
  </div>

  <div class="col-6">
    <form method="post" class="card">
      <div class="row" style="justify-content:space-between">
        <div class="row">
          <label style="margin:0">
            <span class="muted">Mode</span>
            <select name="mode" style="width:auto;min-width:150px">
              <option value="encrypt" <?= $mode === 'encrypt' ? 'selected' : '' ?>>Encrypt</option>
              <option value="decrypt" <?= $mode === 'decrypt' ? 'selected' : '' ?>>Decrypt</option>
            </select>
          </label>
        </div>
        <a class="pill" href="../../index.php">Back</a>
      </div>

      <label for="text">Text (A–Z)</label>
      <textarea id="text" name="text" placeholder="Example: ATTACKATDAWN"><?= h($text) ?></textarea>

      <label for="key">Keyword (A–Z, repeats)</label>
      <input id="key" name="key" value="<?= h($key) ?>" placeholder="Example: LEMON" />

      <div style="height:12px"></div>
      <button class="btn primary" type="submit"><?= $mode === 'encrypt' ? 'Encrypt' : 'Decrypt' ?></button>
      <div class="muted" style="margin-top:10px">
        Example: text <span class="kbd">ATTACKATDAWN</span>, key <span class="kbd">LEMON</span>
      </div>
    </form>
  </div>

  <div class="col-6">
    <div class="card">
      <b>Output</b>
      <div style="height:10px"></div>

      <?php if ($error !== ''): ?>
        <div class="msg bad"><b>Error</b><div class="muted"><?= h($error) ?></div></div>
      <?php elseif ($output !== null): ?>
        <div class="msg ok">
          <div class="muted">Cleaned input</div>
          <pre><?= h($output['clean']) ?></pre>
          <div style="height:10px"></div>
          <div class="muted">Cleaned keyword (repeating)</div>
          <pre><?= h($output['key']) ?></pre>
          <div style="height:10px"></div>
          <div class="muted">Result</div>
          <pre><?= h($output['result']) ?></pre>
        </div>

        <?php
          $preview = array_slice($output['shifts'], 0, 12);
          $stream = implode(' ', $preview);
          if (count($output['shifts']) > 12) {
            $stream .= ' …';
          }
        ?>
        <div style="height:12px"></div>
        <div class="msg">
          <b>Key stream (first letters)</b>
          <div class="muted" style="margin-top:6px">Each position uses one key letter and its shift value.</div>
          <pre style="margin-top:8px"><?= h($stream) ?></pre>
        </div>
      <?php else: ?>
        <div class="msg"><div class="muted">Submit the form to see results.</div></div>
      <?php endif; ?>

      <div style="height:12px"></div>
      <div class="msg">
        <b>How it works</b>
        <div class="muted">
          Encrypt: (plain + key) mod 26. Decrypt: (cipher − key) mod 26.
          Unlike Hill, any keyword with letters works — no matrix or determinant.
        </div>
      </div>
    </div>
  </div>
</div>

<?php render_footer(); ?>
