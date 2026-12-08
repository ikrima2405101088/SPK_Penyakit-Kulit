<?php
require 'config.php';

if (isset($_GET['hapus'])) {
    $hapus = $_GET['hapus'];
    if (is_string($hapus) && preg_match('/^[0-9a-fA-F-]{36}$/', $hapus)) {
        $stmt = $koneksi->prepare('DELETE FROM consultations WHERE id = ?');
        $stmt->execute([$hapus]);
    }
    header('Location: riwayat.php?status=hapus');
    exit;
}

$page_title = 'Riwayat Konsultasi — Sistem Pakar Identifikasi Masalah Kulit';
require 'includes/header.php';

$rows = $koneksi->query(
    'SELECT c.id, c.created_at,
       (SELECT COUNT(*) FROM consultation_symptoms cs WHERE cs.consultation_id = c.id AND cs.is_selected = TRUE) AS jumlah_gejala,
       (SELECT d.name FROM diagnosis_results dr JOIN diseases d ON d.id = dr.disease_id WHERE dr.consultation_id = c.id ORDER BY dr.confidence_score DESC LIMIT 1) AS diag_teratas,
       (SELECT dr.confidence_score FROM diagnosis_results dr WHERE dr.consultation_id = c.id ORDER BY dr.confidence_score DESC LIMIT 1) AS cf_teratas
     FROM consultations c
     ORDER BY c.created_at DESC'
)->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="flex items-center justify-between mb-6">
  <h2 class="text-2xl font-bold text-gray-800">Riwayat Konsultasi</h2>
  <a href="diagnosis.php" class="bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
    + Konsultasi Baru
  </a>
</div>

<?php if (isset($_GET['status']) && $_GET['status'] === 'hapus'): ?>
  <div class="bg-rose-100 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg mb-4">
    Data riwayat dihapus.
  </div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow overflow-hidden">
  <table class="min-w-full divide-y divide-gray-200">
    <thead class="bg-gray-50">
      <tr>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-16">No</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Waktu</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Jumlah Gejala</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Diagnosis Teratas</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-40">Aksi</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-gray-100">
      <?php if (count($rows) === 0): ?>
        <tr><td colspan="5" class="px-4 py-6 text-center text-gray-400">Belum ada riwayat konsultasi.</td></tr>
      <?php endif; ?>
      <?php $no = 1; foreach ($rows as $row): ?>
        <tr class="hover:bg-gray-50">
          <td class="px-4 py-3 text-sm text-gray-500"><?= $no++ ?></td>
          <td class="px-4 py-3 text-sm text-gray-600"><?= htmlspecialchars(date('d-m-Y H:i', strtotime($row['created_at']))) ?></td>
          <td class="px-4 py-3 text-sm text-gray-600"><?= (int) $row['jumlah_gejala'] ?></td>
          <td class="px-4 py-3 text-sm">
            <?php if ($row['diag_teratas'] !== null && $row['diag_teratas'] !== false): ?>
              <span class="font-medium text-gray-800"><?= htmlspecialchars($row['diag_teratas']) ?></span>
              <span class="inline-block bg-rose-100 text-rose-800 text-xs font-semibold px-2 py-0.5 rounded-lg ml-1">
                CF <?= htmlspecialchars(number_format((float) $row['cf_teratas'] * 100, 2, ',', '.')) ?>%
              </span>
            <?php else: ?>
              <span class="inline-block bg-gray-100 text-gray-500 text-xs font-medium px-2 py-0.5 rounded-lg">Tidak ada kandidat</span>
            <?php endif; ?>
          </td>
          <td class="px-4 py-3">
            <div class="flex gap-2">
              <a href="riwayat_detail.php?id=<?= htmlspecialchars($row['id']) ?>"
                 class="bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium px-3 py-1.5 rounded-lg">Detail</a>
              <a href="riwayat.php?hapus=<?= htmlspecialchars($row['id']) ?>"
                 class="bg-red-600 hover:bg-red-700 text-white text-xs font-medium px-3 py-1.5 rounded-lg"
                 onclick="return confirm('Yakin hapus data riwayat ini?')">Hapus</a>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require 'includes/footer.php'; ?>