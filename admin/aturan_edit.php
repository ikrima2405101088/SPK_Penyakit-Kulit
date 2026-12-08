<?php
require '../config.php';

$kategori_heading = [
    'tampilan' => 'Gejala Tampilan Kulit',
    'sensasi'  => 'Gejala yang Dirasakan',
    'lokasi'   => 'Lokasi Munculnya Gejala',
    'umum'   => 'Gejala Umum',
];

$rule_id = $_GET['id'] ?? '';
if (!preg_match('/^[0-9a-fA-F-]{36}$/', $rule_id)) {
    header('Location: aturan.php?status=gagal');
    exit;
}

$old = null;
$pesan_gagal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $disease_id = trim($_POST['disease_id'] ?? '');
    $rule_code  = trim($_POST['rule_code'] ?? '');
    $cf_raw     = trim($_POST['cf_value'] ?? '0.70');
    $gejala     = array_values(array_filter(
        (array) ($_POST['gejala'] ?? []),
        function ($g) {
            return is_string($g) && preg_match('/^[0-9a-fA-F-]{36}$/', $g);
        }
    ));

    $old = [
        'disease_id' => $disease_id,
        'rule_code'  => $rule_code,
        'cf_value'   => $cf_raw !== '' ? $cf_raw : '0.70',
        'gejala'     => $gejala,
    ];

    $cf_value = is_numeric($old['cf_value']) ? (float) $old['cf_value'] : -1.0;
    if ($cf_value < 0 || $cf_value > 1) {
        $cf_value = -1.0;
    }

    $penyakit_valid = false;
    if (preg_match('/^[0-9a-fA-F-]{36}$/', $disease_id)) {
        $stmt = $koneksi->prepare('SELECT COUNT(*) FROM diseases WHERE id = ?');
        $stmt->execute([$disease_id]);
        $penyakit_valid = (int) $stmt->fetchColumn() > 0;
    }

    $gejala_valid = false;
    if (count($gejala) > 0) {
        $ph = implode(', ', array_fill(0, count($gejala), '?'));
        $stmt = $koneksi->prepare("SELECT COUNT(*) FROM symptoms WHERE id IN ($ph)");
        $stmt->execute($gejala);
        $gejala_valid = (int) $stmt->fetchColumn() === count($gejala);
    }

    if ($penyakit_valid && $rule_code !== '' && $cf_value >= 0 && $gejala_valid) {
        try {
            $koneksi->beginTransaction();

            $stmt = $koneksi->prepare('UPDATE rules SET disease_id = ?, rule_code = ?, cf_value = ? WHERE id = ?');
            $stmt->execute([$disease_id, $rule_code, $cf_value, $rule_id]);

            $stmt = $koneksi->prepare('DELETE FROM rule_conditions WHERE rule_id = ?');
            $stmt->execute([$rule_id]);

            $stmt = $koneksi->prepare('INSERT INTO rule_conditions (rule_id, symptom_id) VALUES (?, ?)');
            foreach ($gejala as $symptom_id) {
                $stmt->execute([$rule_id, $symptom_id]);
            }

            $koneksi->commit();
            header('Location: aturan.php?status=sukses');
            exit;
        } catch (PDOException $e) {
            if ($koneksi->inTransaction()) {
                $koneksi->rollBack();
            }
            $pesan_gagal = 'Terjadi kesalahan / kode aturan sudah dipakai.';
        }
    } else {
        $pesan_gagal = 'Lengkapi form: pilih penyakit, isi kode aturan dengan CF 0.00-1.00, dan centang minimal satu gejala.';
    }
}

$stmt = $koneksi->prepare(
    'SELECT r.*, d.code AS disease_code, d.name AS disease_name
     FROM rules r
     JOIN diseases d ON d.id = r.disease_id
     WHERE r.id = ?'
);
$stmt->execute([$rule_id]);
$rule = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$rule) {
    header('Location: aturan.php?status=gagal');
    exit;
}

$stmt = $koneksi->prepare('SELECT symptom_id FROM rule_conditions WHERE rule_id = ?');
$stmt->execute([$rule_id]);
$gejala_terpilih = $stmt->fetchAll(PDO::FETCH_COLUMN);

if ($old === null) {
    $old = [
        'disease_id' => $rule['disease_id'],
        'rule_code'  => $rule['rule_code'],
        'cf_value'   => number_format((float) $rule['cf_value'], 2, '.', ''),
        'gejala'     => is_array($gejala_terpilih) ? $gejala_terpilih : [],
    ];
}

$base = '../';
$page_title = 'Edit Aturan ' . $rule['rule_code'] . ' — Admin';
require '../includes/header.php';

$diseases = $koneksi->query('SELECT id, code, name FROM diseases ORDER BY code')->fetchAll(PDO::FETCH_ASSOC);
$symptoms = $koneksi->query('SELECT id, code, name, category FROM symptoms ORDER BY category, code')->fetchAll(PDO::FETCH_ASSOC);

$gejala_per_kategori = [];
foreach ($symptoms as $s) {
    $gejala_per_kategori[$s['category']][] = $s;
}
?>

<div class="flex flex-wrap gap-2 mb-6">
  <a href="index.php" class="text-sm font-medium px-4 py-2 rounded-lg bg-white shadow text-gray-600 hover:text-rose-700">Penyakit</a>
  <a href="gejala.php" class="text-sm font-medium px-4 py-2 rounded-lg bg-white shadow text-gray-600 hover:text-rose-700">Gejala</a>
  <a href="aturan.php" class="text-sm font-medium px-4 py-2 rounded-lg bg-rose-600 text-white">Aturan</a>
</div>

<?php if ($pesan_gagal !== ''): ?>
  <div class="bg-red-100 border border-red-200 text-red-800 px-4 py-3 rounded-lg mb-4"><?= htmlspecialchars($pesan_gagal) ?></div>
<?php endif; ?>

<h2 class="text-2xl font-bold text-gray-800 mb-1">Edit Aturan <?= htmlspecialchars($rule['rule_code']) ?></h2>
<p class="text-sm text-gray-500 mb-6">
  Saat ini mengarah ke:
  <span class="bg-rose-100 text-rose-800 text-xs font-semibold px-2 py-0.5 rounded-lg mx-1"><?= htmlspecialchars($rule['disease_code']) ?></span>
  <?= htmlspecialchars($rule['disease_name']) ?>
</p>

<form method="POST" action="aturan_edit.php?id=<?= htmlspecialchars($rule_id) ?>" class="bg-white rounded-xl shadow p-6 mb-6">
  <input type="hidden" name="action" value="update">

  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
    <div class="sm:col-span-2">
      <label for="penyakit" class="block text-sm font-medium text-gray-700 mb-1">Penyakit</label>
      <select id="penyakit" name="disease_id" required
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-rose-500">
        <option value="">-- Pilih Penyakit --</option>
        <?php foreach ($diseases as $d): ?>
          <option value="<?= htmlspecialchars($d['id']) ?>" <?= $old['disease_id'] === $d['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($d['code']) ?> — <?= htmlspecialchars($d['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="cf" class="block text-sm font-medium text-gray-700 mb-1">Certainty Factor</label>
      <input type="number" id="cf" name="cf_value" step="0.01" min="0" max="1"
             value="<?= htmlspecialchars($old['cf_value']) ?>"
             class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500">
      <p class="text-xs text-gray-400 mt-1">Certainty Factor dari pakar (0.00–1.00)</p>
    </div>
  </div>

  <div class="mb-5">
    <label for="rule_code" class="block text-sm font-medium text-gray-700 mb-1">Kode Aturan</label>
    <input type="text" id="rule_code" name="rule_code" maxlength="10" required placeholder="R6"
           value="<?= htmlspecialchars($old['rule_code']) ?>"
           class="w-full sm:w-1/3 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500">
    <p class="text-xs text-gray-400 mt-1">Kode unik aturan</p>
  </div>

  <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide mb-3">Kondisi Gejala (IF)</h3>
  <?php foreach ($kategori_heading as $kategori => $heading): ?>
    <?php if (empty($gejala_per_kategori[$kategori])) continue; ?>
    <div class="mb-5">
      <h4 class="text-xs font-semibold text-gray-500 mb-2"><?= htmlspecialchars($heading) ?></h4>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
        <?php foreach ($gejala_per_kategori[$kategori] as $g): ?>
          <label for="g_<?= htmlspecialchars($g['id']) ?>"
                 class="flex items-center gap-3 border border-gray-200 rounded-lg px-3 py-2 hover:bg-rose-50 hover:border-rose-300 cursor-pointer">
            <input type="checkbox" name="gejala[]" value="<?= htmlspecialchars($g['id']) ?>"
                   id="g_<?= htmlspecialchars($g['id']) ?>"
                   <?= in_array($g['id'], $old['gejala'], true) ? 'checked' : '' ?>
                   class="h-4 w-4 accent-rose-600 cursor-pointer">
            <span class="bg-rose-100 text-rose-800 text-xs font-semibold px-2 py-0.5 rounded-lg"><?= htmlspecialchars($g['code']) ?></span>
            <span class="text-sm text-gray-700"><?= htmlspecialchars($g['name']) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>

  <div class="bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 rounded-lg mb-5">
    Aturan berbentuk IF (SEMUA gejala terpenuhi) THEN penyakit. Perubahan kondisi akan menggantikan kondisi lama.
  </div>

  <div class="flex gap-2">
    <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg">Simpan Perubahan</button>
    <a href="aturan.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 text-sm font-medium px-5 py-2.5 rounded-lg">Batal</a>
  </div>
</form>

<?php require '../includes/footer.php'; ?>