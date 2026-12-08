<?php
require '../config.php';

$kategori_label = [
    'tampilan' => 'Gejala Tampilan Kulit',
    'sensasi'  => 'Gejala yang Dirasakan',
    'lokasi'   => 'Lokasi Munculnya Gejala',
    'umum'   => 'Gejala Umum',
];
$kategori_badge = [
    'tampilan' => 'bg-rose-100 text-rose-800',
    'sensasi'  => 'bg-red-100 text-red-800',
    'lokasi'   => 'bg-amber-100 text-amber-800',
    'umum'   => 'bg-blue-100 text-blue-800',
];
$kategori_valid = ['tampilan', 'sensasi', 'lokasi', 'umum'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $aksi = $_POST['action'];

    if ($aksi === 'tambah' || $aksi === 'update') {
        $code        = trim($_POST['code'] ?? '');
        $name        = trim($_POST['name'] ?? '');
        $category    = $_POST['category'] ?? '';
        $fact_key    = trim($_POST['fact_key'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($code === '' || $name === '' || $fact_key === '' || !in_array($category, $kategori_valid, true)) {
            header('Location: gejala.php?status=gagal');
            exit;
        }

        try {
            if ($aksi === 'tambah') {
                $stmt = $koneksi->prepare(
                    'INSERT INTO symptoms (code, name, category, fact_key, description) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$code, $name, $category, $fact_key, $description]);
            } else {
                $id = $_POST['id'] ?? '';
                if (!preg_match('/^[0-9a-fA-F-]{36}$/', $id)) {
                    header('Location: gejala.php?status=gagal');
                    exit;
                }
                $stmt = $koneksi->prepare(
                    'UPDATE symptoms SET code = ?, name = ?, category = ?, fact_key = ?, description = ? WHERE id = ?'
                );
                $stmt->execute([$code, $name, $category, $fact_key, $description, $id]);
            }
            header('Location: gejala.php?status=sukses');
            exit;
        } catch (PDOException $e) {
            header('Location: gejala.php?status=gagal');
            exit;
        }
    }

    if ($aksi === 'hapus') {
        $id = $_POST['id'] ?? '';
        if (preg_match('/^[0-9a-fA-F-]{36}$/', $id)) {
            try {
                $stmt = $koneksi->prepare('DELETE FROM symptoms WHERE id = ?');
                $stmt->execute([$id]);
                header('Location: gejala.php?status=hapus');
                exit;
            } catch (PDOException $e) {
                header('Location: gejala.php?status=gagal');
                exit;
            }
        }
        header('Location: gejala.php?status=gagal');
        exit;
    }
}

$edit_row = null;
if (isset($_GET['edit']) && preg_match('/^[0-9a-fA-F-]{36}$/', $_GET['edit'])) {
    $stmt = $koneksi->prepare('SELECT * FROM symptoms WHERE id = ?');
    $stmt->execute([$_GET['edit']]);
    $edit_row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$edit_row) {
        header('Location: gejala.php');
        exit;
    }
}

$base = '../';
$page_title = 'Kelola Gejala — Admin';
require '../includes/header.php';

$rows = $koneksi->query(
    'SELECT s.*, (SELECT COUNT(*) FROM rule_conditions rc WHERE rc.symptom_id = s.id) AS dipakai
     FROM symptoms s
     ORDER BY s.code'
)->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="flex flex-wrap gap-2 mb-6">
  <a href="index.php" class="text-sm font-medium px-4 py-2 rounded-lg bg-white shadow text-gray-600 hover:text-rose-700">Penyakit</a>
  <a href="gejala.php" class="text-sm font-medium px-4 py-2 rounded-lg bg-rose-600 text-white">Gejala</a>
  <a href="aturan.php" class="text-sm font-medium px-4 py-2 rounded-lg bg-white shadow text-gray-600 hover:text-rose-700">Aturan</a>
</div>

<?php if (isset($_GET['status'])): ?>
  <?php if ($_GET['status'] === 'sukses'): ?>
    <div class="bg-rose-100 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg mb-4">Data gejala berhasil disimpan.</div>
  <?php elseif ($_GET['status'] === 'hapus'): ?>
    <div class="bg-rose-100 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg mb-4">Data gejala dihapus.</div>
  <?php else: ?>
    <div class="bg-red-100 border border-red-200 text-red-800 px-4 py-3 rounded-lg mb-4">Terjadi kesalahan / kode atau fact_key sudah dipakai.</div>
  <?php endif; ?>
<?php endif; ?>

<div class="bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 rounded-lg mb-6">
  Mengubah fact_key atau menghapus gejala memengaruhi hasil diagnosis.
</div>

<h2 class="text-2xl font-bold text-gray-800 mb-6">Kelola Gejala</h2>

<form method="POST" action="gejala.php" class="bg-white rounded-xl shadow p-6 mb-6">
  <h3 class="text-lg font-bold text-gray-800 mb-5"><?= $edit_row ? 'Edit Gejala' : 'Tambah Gejala' ?></h3>
  <input type="hidden" name="action" value="<?= $edit_row ? 'update' : 'tambah' ?>">
  <?php if ($edit_row): ?>
    <input type="hidden" name="id" value="<?= htmlspecialchars($edit_row['id']) ?>">
  <?php endif; ?>

  <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
    <div>
      <label for="kode" class="block text-sm font-medium text-gray-700 mb-1">Kode</label>
      <input type="text" id="kode" name="code" maxlength="10" required placeholder="G16"
             value="<?= htmlspecialchars($edit_row['code'] ?? '') ?>"
             class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500">
    </div>
    <div>
      <label for="nama" class="block text-sm font-medium text-gray-700 mb-1">Nama Gejala</label>
      <input type="text" id="nama" name="name" required placeholder="Contoh: Kulit terasa panas"
             value="<?= htmlspecialchars($edit_row['name'] ?? '') ?>"
             class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500">
    </div>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
    <div>
      <label for="kategori" class="block text-sm font-medium text-gray-700 mb-1">Kategori</label>
      <select id="kategori" name="category" required
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-rose-500">
        <?php foreach ($kategori_label as $val => $label): ?>
          <option value="<?= htmlspecialchars($val) ?>" <?= ($edit_row['category'] ?? 'umum') === $val ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="factkey" class="block text-sm font-medium text-gray-700 mb-1">Fact Key</label>
      <input type="text" id="factkey" name="fact_key" required placeholder="kulit_kering_bersisik"
             value="<?= htmlspecialchars($edit_row['fact_key'] ?? '') ?>"
             class="w-full font-mono border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500">
      <p class="text-xs text-gray-400 mt-1">Variabel fakta untuk mesin inferensi, mis. kulit_kering_bersisik</p>
    </div>
  </div>

  <div class="mb-5">
    <label for="deskripsi" class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
    <textarea id="deskripsi" name="description" rows="2"
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500"><?= htmlspecialchars($edit_row['description'] ?? '') ?></textarea>
  </div>

  <div class="flex gap-2">
    <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg">Simpan</button>
    <?php if ($edit_row): ?>
      <a href="gejala.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 text-sm font-medium px-5 py-2.5 rounded-lg">Batal</a>
    <?php endif; ?>
  </div>
</form>

<div class="bg-white rounded-xl shadow overflow-hidden">
  <table class="min-w-full divide-y divide-gray-200">
    <thead class="bg-gray-50">
      <tr>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-16">Kode</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Nama</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-56">Kategori</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-44">Fact Key</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-36">Dipakai di Aturan</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-36">Aksi</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-gray-100">
      <?php if (count($rows) === 0): ?>
        <tr><td colspan="6" class="px-4 py-6 text-center text-gray-400">Belum ada data gejala.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $row): ?>
        <tr class="hover:bg-gray-50">
          <td class="px-4 py-3">
            <span class="bg-rose-100 text-rose-800 text-xs font-semibold px-2 py-0.5 rounded-lg"><?= htmlspecialchars($row['code']) ?></span>
          </td>
          <td class="px-4 py-3 text-sm font-medium text-gray-800"><?= htmlspecialchars($row['name']) ?></td>
          <td class="px-4 py-3">
            <span class="text-xs font-semibold px-2 py-0.5 rounded-lg <?= $kategori_badge[$row['category']] ?? 'bg-gray-100 text-gray-700' ?>"><?= htmlspecialchars($kategori_label[$row['category']] ?? $row['category']) ?></span>
          </td>
          <td class="px-4 py-3 font-mono text-xs text-gray-600"><?= htmlspecialchars($row['fact_key']) ?></td>
          <td class="px-4 py-3 text-sm text-gray-600"><?= (int) $row['dipakai'] ?> aturan</td>
          <td class="px-4 py-3">
            <div class="flex gap-2">
              <a href="gejala.php?edit=<?= htmlspecialchars($row['id']) ?>"
                 class="bg-amber-500 hover:bg-amber-600 text-white text-xs font-medium px-3 py-1.5 rounded-lg">Edit</a>
              <form method="POST" action="gejala.php" class="inline">
                <input type="hidden" name="action" value="hapus">
                <input type="hidden" name="id" value="<?= htmlspecialchars($row['id']) ?>">
                <button type="submit" onclick="return confirm('Yakin hapus gejala ini? Gejala ikut terhapus dari semua aturan.')"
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