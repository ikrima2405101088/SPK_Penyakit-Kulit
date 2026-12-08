<?php
$page_title = 'Beranda — Sistem Pakar Identifikasi Masalah Kulit';
require 'config.php';
require 'includes/header.php';

$diseases = $koneksi->query('SELECT * FROM diseases ORDER BY code')->fetchAll(PDO::FETCH_ASSOC);

$rule_rows = $koneksi->query(
    'SELECT d.code AS disease_code, s.code AS symptom_code, s.name AS symptom_name
     FROM rules r
     JOIN diseases d ON d.id = r.disease_id
     JOIN rule_conditions rc ON rc.rule_id = r.id
     JOIN symptoms s ON s.id = rc.symptom_id
     ORDER BY d.code, s.code'
)->fetchAll(PDO::FETCH_ASSOC);

$gejala_penyakit = [];
foreach ($rule_rows as $baris) {
    $gejala_penyakit[$baris['disease_code']][$baris['symptom_code']] = $baris['symptom_name'];
}

$symptoms = $koneksi->query('SELECT * FROM symptoms ORDER BY code')->fetchAll(PDO::FETCH_ASSOC);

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

<div class="bg-rose-100 border border-rose-200 rounded-xl shadow p-8 mb-6">
  <h1 class="text-3xl font-bold text-rose-900 mb-3">Sistem Pakar Identifikasi Masalah Kulit</h1>
  <p class="text-gray-700 leading-relaxed mb-4">
    Sistem ini membantu mengidentifikasi kemungkinan masalah kulit berdasarkan gejala yang    dialami pengguna, dengan metode Forward Chaining dan Certainty Factor (CF) sebagai ukuran
    tingkat keyakinan diagnosis.
  </p>
  <p class="font-semibold text-rose-900 mb-2">Tujuan Sistem</p>
  <ul class="list-disc list-inside text-gray-700 space-y-1 mb-6">
    <li>Membantu mengidentifikasi masalah atau penyakit kulit yang umum.</li>
    <li>Diagnosis berdasarkan gejala yang dipilih pengguna.</li>
    <li>Informasi penyebab penyakit.</li>
    <li>Rekomendasi penanganan awal.</li>
    <li>Menjelaskan alasan diagnosis melalui jejak inferensi.</li>
  </ul>
  <a href="diagnosis.php" class="inline-block bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg">
    Mulai Diagnosis
  </a>
</div>

<div class="bg-amber-100 border border-amber-200 text-amber-800 px-4 py-3 rounded-lg mb-6">
  Basis pengetahuan ini contoh pembelajaran, bukan pengganti pemeriksaan dokter.
</div>

<h2 class="text-xl font-bold text-gray-800 mb-4">Penyakit yang Dikenali</h2>
<div class="bg-white rounded-xl shadow overflow-hidden mb-6">
  <table class="min-w-full divide-y divide-gray-200">
    <thead class="bg-gray-50">
      <tr>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-16">Kode</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Nama Penyakit</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Gejala</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Penanganan</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-gray-100">
      <?php if (count($diseases) === 0): ?>
        <tr><td colspan="4" class="px-4 py-6 text-center text-gray-400">Belum ada data penyakit.</td></tr>
      <?php endif; ?>
      <?php foreach ($diseases as $d): ?>
        <?php $gejala_list = isset($gejala_penyakit[$d['code']]) ? $gejala_penyakit[$d['code']] : []; ?>
        <tr class="hover:bg-gray-50 align-top">
          <td class="px-4 py-3 text-sm font-medium text-gray-500"><?= htmlspecialchars($d['code']) ?></td>
          <td class="px-4 py-3 text-sm font-medium text-gray-800"><?= htmlspecialchars($d['name']) ?></td>
          <td class="px-4 py-3">
            <?php if (count($gejala_list) === 0): ?>
              <span class="text-sm text-gray-400">-</span>
            <?php else: ?>
              <div class="flex flex-wrap gap-1.5 max-w-xs">
                <?php foreach ($gejala_list as $kode_gejala => $nama_gejala): ?>
                  <span class="inline-flex items-center gap-1 bg-gray-100 text-gray-700 text-xs px-2 py-0.5 rounded-lg">
                    <span class="font-semibold"><?= htmlspecialchars($kode_gejala) ?></span>
                    <?= htmlspecialchars($nama_gejala) ?>
                  </span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </td>
          <td class="px-4 py-3 text-sm text-gray-600">
            <?= htmlspecialchars(mb_strimwidth((string) $d['treatment'], 0, 100, '...')) ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<h2 class="text-xl font-bold text-gray-800 mb-4">Daftar Gejala</h2>
<?php foreach ($kategori_heading as $kategori => $heading): ?>
  <?php if (empty($gejala_per_kategori[$kategori])) continue; ?>
  <div class="bg-white rounded-xl shadow p-6 mb-4">
    <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide mb-3"><?= htmlspecialchars($heading) ?></h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
      <?php foreach ($gejala_per_kategori[$kategori] as $g): ?>
        <div class="flex items-center gap-2">
          <span class="bg-rose-100 text-rose-800 text-xs font-semibold px-2 py-0.5 rounded-lg"><?= htmlspecialchars($g['code']) ?></span>
          <span class="text-sm text-gray-700"><?= htmlspecialchars($g['name']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endforeach; ?>

<?php require 'includes/footer.php'; ?>