<?php
$page_title = 'Diagnosis — Sistem Pakar Identifikasi Masalah Kulit';
require 'config.php';
require 'includes/header.php';

$symptoms = $koneksi->query('SELECT * FROM symptoms ORDER BY category, code')->fetchAll(PDO::FETCH_ASSOC);

$kategori_heading = [
    'tampilan' => 'Gejala Tampilan Kulit',
    'sensasi'  => 'Gejala yang Dirasakan',
    'lokasi'   => 'Lokasi Munculnya Gejala',
    'umum'   => 'Gejala Umum',
];

$gejala_per_kategori = [];
foreach ($symptoms as $g) {
    $gejala_per_kategori[$g['category']][] = $g;
}
?>

<?php if (isset($_GET['kosong'])): ?>
  <div class="bg-red-100 border border-red-200 text-red-800 px-4 py-3 rounded-lg mb-4">
    Pilih minimal satu gejala terlebih dahulu.
  </div>
<?php endif; ?>

<form method="POST" action="hasil.php">
  <div class="bg-white rounded-xl shadow p-6 mb-6">
    <h2 class="text-xl font-bold text-gray-800 mb-1">Pilih Gejala</h2>
    <p class="text-sm text-gray-500 mb-5">Centang gejala yang Anda alami pada kulit.</p>

    <?php foreach ($kategori_heading as $kategori => $heading): ?>
      <?php if (empty($gejala_per_kategori[$kategori])) continue; ?>
      <div class="mb-6">
        <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide mb-3"><?= htmlspecialchars($heading) ?></h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
          <?php foreach ($gejala_per_kategori[$kategori] as $g): ?>
            <label for="<?= htmlspecialchars($g['code']) ?>"
                   class="flex items-center gap-3 border border-gray-200 rounded-lg px-3 py-2 hover:bg-rose-50 hover:border-rose-300 cursor-pointer">
              <input type="checkbox" name="gejala[]" value="<?= htmlspecialchars($g['code']) ?>"
                     id="<?= htmlspecialchars($g['code']) ?>"
                     class="h-4 w-4 accent-rose-600 cursor-pointer">
              <span class="bg-rose-100 text-rose-800 text-xs font-semibold px-2 py-0.5 rounded-lg"><?= htmlspecialchars($g['code']) ?></span>
              <span class="text-sm text-gray-700"><?= htmlspecialchars($g['name']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>

    <div class="bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 rounded-lg mb-5">
      Centang gejala yang dialami, minimal satu, lalu klik Mulai Diagnosis.
    </div>

    <button type="submit"
            class="bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg">
      &#128269; Mulai Diagnosis
    </button>
  </div>
</form>

<?php require 'includes/footer.php'; ?>