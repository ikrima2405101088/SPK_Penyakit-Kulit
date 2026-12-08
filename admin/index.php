<?php
require '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $aksi = $_POST['action'];

    if ($aksi === 'tambah' || $aksi === 'update') {
        $code        = trim($_POST['code'] ?? '');
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $causes      = trim($_POST['causes'] ?? '');
        $treatment   = trim($_POST['treatment'] ?? '');

        if ($code === '' || $name === '') {
            header('Location: index.php?status=gagal');
            exit;
        }

        try {
            if ($aksi === 'tambah') {
                $stmt = $koneksi->prepare(
                    'INSERT INTO diseases (code, name, description, causes, treatment) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$code, $name, $description, $causes, $treatment]);
            } else {
                $id = $_POST['id'] ?? '';
                if (!preg_match('/^[0-9a-fA-F-]{36}$/', $id)) {
                    header('Location: index.php?status=gagal');
                    exit;
                }
                $stmt = $koneksi->prepare(
                    'UPDATE diseases SET code = ?, name = ?, description = ?, causes = ?, treatment = ? WHERE id = ?'
                );
                $stmt->execute([$code, $name, $description, $causes, $treatment, $id]);
            }
            header('Location: index.php?status=sukses');
            exit;
        } catch (PDOException $e) {
            header('Location: index.php?status=gagal');
            exit;
        }
    }

    if ($aksi === 'hapus') {
        $id = $_POST['id'] ?? '';
        if (preg_match('/^[0-9a-fA-F-]{36}$/', $id)) {
            try {
                $stmt = $koneksi->prepare('DELETE FROM diseases WHERE id = ?');
                $stmt->execute([$id]);
                header('Location: index.php?status=hapus');
                exit;
            } catch (PDOException $e) {
                header('Location: index.php?status=gagal');
                exit;
            }
        }
        header('Location: index.php?status=gagal');
        exit;
    }
}

$edit_row = null;
if (isset($_GET['edit']) && preg_match('/^[0-9a-fA-F-]{36}$/', $_GET['edit'])) {
    $stmt = $koneksi->prepare('SELECT * FROM diseases WHERE id = ?');
    $stmt->execute([$_GET['edit']]);
    $edit_row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$edit_row) {
        header('Location: index.php');
        exit;
    }
}

$base = '../';
$page_title = 'Kelola Penyakit — Admin';
require '../includes/header.php';

$rows = $koneksi->query(
    'SELECT d.*, (SELECT COUNT(*) FROM rules r WHERE r.disease_id = d.id) AS jumlah_aturan
     FROM diseases d
     ORDER BY d.code'
)->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="flex flex-wrap gap-2 mb-6">
  <a href="index.php" class="text-sm font-medium px-4 py-2 rounded-lg bg-rose-600 text-white">Penyakit</a>
  <a href="gejala.php" class="text-sm font-medium px-4 py-2 rounded-lg bg-white shadow text-gray-600 hover:text-rose-700">Gejala</a>
  <a href="aturan.php" class="text-sm font-medium px-4 py-2 rounded-lg bg-white shadow text-gray-600 hover:text-rose-700">Aturan</a>
</div>

<?php if (isset($_GET['status'])): ?>
  <?php if ($_GET['status'] === 'sukses'): ?>
    <div class="bg-rose-100 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg mb-4">Data penyakit berhasil disimpan.</div>
  <?php elseif ($_GET['status'] === 'hapus'): ?>
    <div class="bg-rose-100 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg mb-4">Data penyakit dihapus.</div>
  <?php else: ?>
    <div class="bg-red-100 border border-red-200 text-red-800 px-4 py-3 rounded-lg mb-4">Terjadi kesalahan / kode sudah dipakai.</div>
  <?php endif; ?>
<?php endif; ?>

<h2 class="text-2xl font-bold text-gray-800 mb-6">Kelola Penyakit</h2>

<form method="POST" action="index.php" class="bg-white rounded-xl shadow p-6 mb-6">
  <h3 class="text-lg font-bold text-gray-800 mb-5"><?= $edit_row ? 'Edit Penyakit' : 'Tambah Penyakit' ?></h3>
  <input type="hidden" name="action" value="<?= $edit_row ? 'update' : 'tambah' ?>">
  <?php if ($edit_row): ?>
    <input type="hidden" name="id" value="<?= htmlspecialchars($edit_row['id']) ?>">
  <?php endif; ?>

  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
    <div>
      <label for="kode" class="block text-sm font-medium text-gray-700 mb-1">Kode</label>
      <input type="text" id="kode" name="code" maxlength="10" required placeholder="P06"
             value="<?= htmlspecialchars($edit_row['code'] ?? '') ?>"
             class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500">
    </div>
    <div class="sm:col-span-2">
      <label for="nama" class="block text-sm font-medium text-gray-700 mb-1">Nama Penyakit</label>
      <input type="text" id="nama" name="name" required placeholder="Contoh: Layu Fusarium"
             value="<?= htmlspecialchars($edit_row['name'] ?? '') ?>"
             class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500">
    </div>
  </div>

  <div class="mb-4">
    <label for="deskripsi" class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
    <textarea id="deskripsi" name="description" rows="2"
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500"><?= htmlspecialchars($edit_row['description'] ?? '') ?></textarea>
  </div>

  <div class="mb-4">
    <label for="penyebab" class="block text-sm font-medium text-gray-700 mb-1">Penyebab</label>
    <textarea id="penyebab" name="causes" rows="2"
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500"><?= htmlspecialchars($edit_row['causes'] ?? '') ?></textarea>
  </div>

  <div class="mb-5">
    <label for="penanganan" class="block text-sm font-medium text-gray-700 mb-1">Penanganan</label>
    <textarea id="penanganan" name="treatment" rows="2"
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500"><?= htmlspecialchars($edit_row['treatment'] ?? '') ?></textarea>
  </div>

  <div class="flex gap-2">
    <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg">Simpan</button>
    <?php if ($edit_row): ?>
      <a href="index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 text-sm font-medium px-5 py-2.5 rounded-lg">Batal</a>
    <?php endif; ?>
  </div>
</form>

<div class="bg-white rounded-xl shadow overflow-hidden">
  <table class="min-w-full divide-y divide-gray-200">
    <thead class="bg-gray-50">
      <tr>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-16">Kode</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Nama</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Deskripsi</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-32">Jumlah Aturan</th>
        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-36">Aksi</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-gray-100">
      <?php if (count($rows) === 0): ?>
        <tr><td colspan="5" class="px-4 py-6 text-center text-gray-400">Belum ada data penyakit.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $row): ?>
        <?php
        $deskripsi = trim((string) ($row['description'] ?? ''));
        if (mb_strlen($deskripsi) > 80) {
            $deskripsi = mb_substr($deskripsi, 0, 80) . '...';
        }
        ?>
        <tr class="hover:bg-gray-50">
          <td class="px-4 py-3">
            <span class="bg-rose-100 text-rose-800 text-xs font-semibold px-2 py-0.5 rounded-lg"><?= htmlspecialchars($row['code']) ?></span>
          </td>
          <td class="px-4 py-3 text-sm font-medium text-gray-800"><?= htmlspecialchars($row['name']) ?></td>
          <td class="px-4 py-3 text-sm text-gray-600"><?= htmlspecialchars($deskripsi) ?></td>
          <td class="px-4 py-3 text-sm text-gray-600"><?= (int) $row['jumlah_aturan'] ?> aturan</td>
          <td class="px-4 py-3">
            <div class="flex gap-2">
              <a href="index.php?edit=<?= htmlspecialchars($row['id']) ?>"
                 class="bg-amber-500 hover:bg-amber-600 text-white text-xs font-medium px-3 py-1.5 rounded-lg">Edit</a>
              <form method="POST" action="index.php" class="inline">
                <input type="hidden" name="action" value="hapus">
                <input type="hidden" name="id" value="<?= htmlspecialchars($row['id']) ?>">
                <button type="submit" onclick="return confirm('Yakin hapus penyakit ini? Semua aturan terkait ikut terhapus.')"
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