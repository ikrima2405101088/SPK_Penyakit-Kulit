<?php
require 'config.php';
require 'includes/inference.php';

$page_title = 'Detail Hasil Diagnosis — Sistem Pakar Identifikasi Masalah Kulit';
require 'includes/header.php';

$id = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';

if (!preg_match('/^[0-9a-fA-F-]{36}$/', $id)) {
    die('Data konsultasi tidak ditemukan.');
}

$stmt = $koneksi->prepare('SELECT * FROM consultations WHERE id = ?');
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    die('Data konsultasi tidak ditemukan.');
}

$hasil = json_decode((string) $row['trace'], true);

if (!is_array($hasil)) {
    $stmt = $koneksi->prepare(
        'SELECT s.code
         FROM consultation_symptoms cs
         JOIN symptoms s ON s.id = cs.symptom_id
         WHERE cs.consultation_id = ? AND cs.is_selected = TRUE
         ORDER BY s.code'
    );
    $stmt->execute([$id]);
    $hasil = jalankan_inferensi($koneksi, $stmt->fetchAll(PDO::FETCH_COLUMN));
}

$tanggal = date('d-m-Y H:i', strtotime($row['created_at']));
?>

<div class="mb-6">
  <h2 class="text-2xl font-bold text-gray-800">Hasil Diagnosis</h2>
  <p class="text-sm text-gray-500 mt-1">Tanggal konsultasi: <?= htmlspecialchars($tanggal) ?></p>
</div>

<div class="bg-amber-100 border border-amber-200 text-amber-800 px-4 py-3 rounded-lg mb-6">
  Hasil ini merupakan KANDIDAT berdasarkan aturan sistem pakar, bukan diagnosis medis.
  Konsultasikan dengan dokter atau dokter spesialis kulit.
</div>

<div class="bg-white rounded-xl shadow p-6 mb-6">
  <h3 class="text-lg font-semibold text-gray-800 mb-4">Fakta Awal (Gejala Terpilih)</h3>
  <?php if (empty($hasil['facts'])): ?>
    <p class="text-sm text-gray-400">Tidak ada gejala tercatat.</p>
  <?php else: ?>
    <div class="flex flex-wrap gap-2">
      <?php foreach ($hasil['facts'] as $fact): ?>
        <span class="inline-flex items-center gap-1.5 bg-rose-100 text-rose-800 text-sm px-3 py-1 rounded-lg">
          <span class="font-semibold"><?= htmlspecialchars($fact['code']) ?></span>
          <?= htmlspecialchars($fact['name']) ?>
        </span>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<div class="bg-white rounded-xl shadow overflow-hidden mb-6">
  <h3 class="text-lg font-semibold text-gray-800 px-6 pt-6 pb-4">Proses Forward Chaining (Jejak Inferensi)</h3>
  <?php $rules_evaluated = isset($hasil['rules_evaluated']) ? $hasil['rules_evaluated'] : []; ?>
  <?php if (count($rules_evaluated) === 0): ?>
    <p class="px-6 pb-6 text-sm text-gray-400">Tidak ada aturan yang dievaluasi.</p>
  <?php else: ?>
    <table class="min-w-full divide-y divide-gray-200">
      <thead class="bg-gray-50">
        <tr>
          <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-20">Rule</th>
          <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Kandidat Penyakit</th>
          <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Kondisi</th>
          <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-24">Kecocokan</th>
          <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-20">CF</th>
          <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-36">Status</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100">
        <?php foreach ($rules_evaluated as $rule): ?>
          <tr class="hover:bg-gray-50 align-top">
            <td class="px-4 py-3 text-sm font-semibold text-gray-700"><?= htmlspecialchars($rule['rule_code']) ?></td>
            <td class="px-4 py-3 text-sm">
              <span class="inline-block bg-gray-100 text-gray-600 text-xs font-semibold px-2 py-0.5 rounded-lg mr-1"><?= htmlspecialchars($rule['disease_code']) ?></span>
              <span class="font-medium text-gray-800"><?= htmlspecialchars($rule['disease_name']) ?></span>
            </td>
            <td class="px-4 py-3">
              <div class="flex flex-wrap gap-1.5">
                <?php foreach ($rule['conditions'] as $c): ?>
                  <?php if ($c['selected']): ?>
                    <span class="inline-flex items-center gap-1 bg-rose-50 border border-rose-200 text-rose-800 text-xs px-2 py-0.5 rounded-lg">
                      <span class="font-bold text-rose-600">&#10003;</span>
                      <span class="font-semibold"><?= htmlspecialchars($c['code']) ?></span>
                      <?= htmlspecialchars($c['name']) ?>
                    </span>
                  <?php else: ?>
                    <span class="inline-flex items-center gap-1 bg-red-50 border border-red-200 text-red-700 text-xs px-2 py-0.5 rounded-lg">
                      <span class="font-bold text-red-500">&#10007;</span>
                      <span class="font-semibold"><?= htmlspecialchars($c['code']) ?></span>
                      <?= htmlspecialchars($c['name']) ?>
                    </span>
                  <?php endif; ?>
                <?php endforeach; ?>
              </div>
            </td>
            <td class="px-4 py-3 text-sm text-gray-600"><?= (int) $rule['matched'] ?>/<?= (int) $rule['total'] ?></td>
            <td class="px-4 py-3 text-sm text-gray-600"><?= htmlspecialchars(number_format((float) $rule['cf_value'], 2, ',', '.')) ?></td>
            <td class="px-4 py-3">
              <?php if ($rule['met']): ?>
                <span class="inline-block bg-rose-100 text-rose-800 text-xs font-semibold px-2 py-0.5 rounded-lg">Terpenuhi</span>
              <?php else: ?>
                <span class="inline-block bg-gray-100 text-gray-500 text-xs font-medium px-2 py-0.5 rounded-lg">Tidak Terpenuhi</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="bg-white rounded-xl shadow p-6 mb-6">
  <h3 class="text-lg font-semibold text-gray-800 mb-4">Kesimpulan — Kandidat Penyakit</h3>
  <?php if (empty($hasil['has_diagnosis'])): ?>
    <div class="bg-yellow-100 border border-yellow-200 text-yellow-800 px-4 py-3 rounded-lg">
      Tidak ada penyakit yang cocok dengan kombinasi gejala yang dipilih. Periksa kembali gejala
      atau konsultasikan dengan dokter.
    </div>
  <?php else: ?>
    <div class="space-y-4">
      <?php $rank = 1; foreach ($hasil['sorted_diagnoses'] as $diag): ?>
        <div class="border border-gray-200 rounded-xl p-5">
          <div class="flex items-start gap-3">
            <span class="flex-shrink-0 h-7 w-7 bg-gray-100 text-gray-700 text-sm font-bold rounded-full flex items-center justify-center"><?= $rank ?></span>
            <div class="flex-1 min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <h4 class="text-base font-bold text-gray-800"><?= htmlspecialchars($diag['name']) ?></h4>
                <span class="bg-gray-100 text-gray-600 text-xs font-semibold px-2 py-0.5 rounded-lg"><?= htmlspecialchars($diag['code']) ?></span>
                <?php if ($rank === 1): ?>
                  <span class="bg-rose-600 text-white text-xs font-semibold px-2 py-0.5 rounded-lg">Kandidat Utama</span>
                <?php endif; ?>
              </div>

              <div class="mt-3">
                <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
                  <span>Keyakinan (CF)</span>
                  <span><?= htmlspecialchars(number_format((float) $diag['percent'], 2, ',', '.')) ?>%</span>
                </div>
                <div class="bg-gray-200 rounded-full h-2.5 w-full">
                  <div class="bg-rose-600 h-2.5 rounded-full" style="width: <?= htmlspecialchars(number_format((float) $diag['percent'], 2, '.', '')) ?>%;"></div>
                </div>
              </div>

              <div class="flex flex-wrap items-center gap-1.5 mt-3">
                <span class="bg-rose-100 text-rose-800 text-xs font-semibold px-2 py-0.5 rounded-lg"><?= htmlspecialchars($diag['label']) ?></span>
                <?php foreach ($diag['fired_rule_codes'] as $rule_code): ?>
                  <span class="bg-gray-100 text-gray-600 text-xs px-2 py-0.5 rounded-lg"><?= htmlspecialchars($rule_code) ?></span>
                <?php endforeach; ?>
              </div>

              <?php $cf_trace = isset($diag['cf_trace']) ? $diag['cf_trace'] : []; ?>
              <?php if (count($cf_trace) > 1): ?>
                <p class="text-xs text-gray-500 mt-2">
                  Perhitungan CF: <?= implode(' &rarr; ', array_map('htmlspecialchars', $cf_trace)) ?>
                </p>
              <?php endif; ?>

              <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <p class="text-sm font-semibold text-gray-700 mb-1">Gejala yang mendukung:</p>
                  <ul class="list-disc list-inside text-sm text-gray-600 space-y-0.5">
                    <?php foreach ($diag['supporting_symptoms'] as $supp): ?>
                      <li><span class="font-semibold"><?= htmlspecialchars($supp['code']) ?></span> <?= htmlspecialchars($supp['name']) ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
                <div>
                  <p class="text-sm font-semibold text-gray-700 mb-1">Penyebab:</p>
                  <p class="text-sm text-gray-600 leading-relaxed"><?= htmlspecialchars((string) $diag['causes']) ?></p>
                </div>
              </div>

              <div class="mt-4">
                <p class="text-sm font-semibold text-gray-700 mb-1">Rekomendasi Penanganan Awal:</p>
                <?php $langkah = array_values(array_filter(array_map('trim', explode('. ', (string) $diag['treatment'])), function ($v) { return $v !== ''; })); ?>
                <?php if (count($langkah) > 1): ?>
                  <ul class="list-disc list-inside text-sm text-gray-600 space-y-0.5">
                    <?php foreach ($langkah as $langkah_item): ?>
                      <li><?= htmlspecialchars($langkah_item) ?></li>
                    <?php endforeach; ?>
                  </ul>
                <?php else: ?>
                  <p class="text-sm text-gray-600 leading-relaxed"><?= htmlspecialchars((string) $diag['treatment']) ?></p>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      <?php $rank++; endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<div class="flex gap-3">
  <a href="riwayat.php" class="bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg">
    Lihat Semua Riwayat
  </a>
  <a href="diagnosis.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 text-sm font-medium px-5 py-2.5 rounded-lg">
    Diagnosis Ulang
  </a>
</div>

<?php require 'includes/footer.php'; ?>