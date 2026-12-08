<?php
require '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hapus') {
    $id = $_POST['id'] ?? '';
    if (preg_match('/^[0-9a-fA-F-]{36}$/', $id)) {
        try {
            $stmt = $koneksi->prepare('DELETE FROM rules WHERE id = ?');
            $stmt->execute([$id]);
            header('Location: aturan.php?status=hapus');
            exit;
        } catch (PDOException $e) {
            header('Location: aturan.php?status=gagal');
            exit;
        }
    }
    header('Location: aturan.php?status=gagal');
    exit;
}

$base = '../';
$page_title = 'Kelola Aturan — Admin';
require '../includes/header.php';

$rows = $koneksi->query(
    'SELECT r.id, r.rule_code, r.cf_value,
            d.code AS disease_code,
            d.name AS disease_name
     FROM rules r
     JOIN diseases d ON d.id = r.disease_id
     ORDER BY r.rule_code'
)->fetchAll(PDO::FETCH_ASSOC);

$kondisi_rows = $koneksi->query(
    'SELECT rc.rule_id, s.code, s.name
     FROM rule_conditions rc
     JOIN symptoms s ON s.id = rc.symptom_id
     ORDER BY s.code'
)->fetchAll(PDO::FETCH_ASSOC);

$kondisi_per_rule = [];
foreach ($kondisi_rows as $k) {
    $kondisi_per_rule[$k['rule_id']][] = $k;
}
?>

<div class="flex flex-wrap gap-2 mb-6">
  <a href="index.php" class="text-sm font-medium px-4 py-2 rounded-lg bg-white shadow text-gray-600 hover:text-rose-700">Penyakit</a>
  <a href="gejala.php" class="text-sm font-medium px-4 py-2 rounded-lg bg-white shadow text-gray-600 hover:text-rose-700">Gejala</a>
  <a href="aturan.php" class="text-sm font-medium px-4 py-2 rounded-lg bg-rose-600 text-white">Aturan</a>
</div>

<?php if (isset($_GET['status'])): ?>
  <?php if ($_GET['status'] === 'sukses'): ?>
    <div class="bg-rose-100 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg mb-4">Data aturan berhasil disimpan.</div>
  <?php elseif ($_GET['status'] === 'hapus'): ?>
    <div class="bg-rose-100 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg mb-4">Data aturan dihapus.</div>
  <?php else: ?>
    <div class="bg-red-100 border border-red-200 text-red-800 px-4 py-3 rounded-lg mb-4">Terjadi kesalahan.</div>
  <?php endif; ?>
<?php endif; ?>

<div class="flex items-center justify-between mb-6">
  <h2 class="text-2xl font-bold text-gray-800">Kelola Aturan</h2>
  <a href="aturan_tambah.php" class="bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium px-4 py-2 rounded-lg">+ Tambah Aturan</a>
</div>

<div class="bg-white rounded-xl shadow overflow-hidden">
  <table class="min-w-full divide-y divide-gray-200">
    <thead class="bg-gray-50">
      <tr>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-20">Rule</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Penyakit</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-36">CF</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Kondisi (IF)</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-36">Aksi</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-gray-100">
      <?php if (count($rows) === 0): ?>
        <tr><td colspan="5" class="px-4 py-6 text-center text-gray-400">Belum ada aturan.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $row): ?>
        <?php $cf = (float) $row['cf_value']; ?>
        <tr class="hover:bg-gray-50">
          <td class="px-4 py-3">
            <span class="bg-blue-100 text-blue-800 text-xs font-semibold px-2 py-0.5 rounded-lg"><?= htmlspecialchars($row['rule_code']) ?></span>
          </td>
          <td class="px-4 py-3 text-sm">
            <span class="bg-rose-100 text-rose-800 text-xs font-semibold px-2 py-0.5 rounded-lg mr-1"><?= htmlspecialchars($row['disease_code']) ?></span>
            <span class="text-gray-800 font-medium"><?= htmlspecialchars($row['disease_name']) ?></span>
          </td>
          <td class="px-4 py-3 text-sm text-gray-600">
            <?= number_format($cf * 100, 0, ',', '.') ?>% <span class="text-xs text-gray-400">(<?= number_format($cf, 2, '.', '') ?>)</span>
          </td>
          <td class="px-4 py-3">
            <div class="flex flex-wrap gap-1.5">
              <?php foreach ($kondisi_per_rule[$row['id']] ?? [] as $k): ?>
                <span class="bg-gray-100 text-gray-700 text-xs px-2 py-0.5 rounded-lg"><?= htmlspecialchars($k['code']) ?> <?= htmlspecialchars($k['name']) ?></span>
              <?php endforeach; ?>
            </div>
          </td>
          <td class="px-4 py-3">
            <div class="flex gap-2">
              <a href="aturan_edit.php?id=<?= htmlspecialchars($row['id']) ?>"
                 class="bg-amber-500 hover:bg-amber-600 text-white text-xs font-medium px-3 py-1.5 rounded-lg">Edit</a>
              <form method="POST" action="aturan.php" class="inline">
                <input type="hidden" name="action" value="hapus">
                <input type="hidden" name="id" value="<?= htmlspecialchars($row['id']) ?>">
                <button type="submit" onclick="return confirm('Yakin hapus aturan ini? Semua kondisi gejala terkait ikut terhapus.')"
                        class="bg-red-600 hover:bg-red-700 text-white text-xs font-medium px-3 py-1.5 rounded-lg">Hapus</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require '../includes/footer.php'; ?>