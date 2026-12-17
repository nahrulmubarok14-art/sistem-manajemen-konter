<?php
require_once '../../includes/header.php';
require_once '../../config/database.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM brand_presets WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$brand = $stmt->get_result()->fetch_assoc();

if (!$brand) {
    echo "<script>alert('Merek tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}

// Ambil semua tes
$stmtT = $conn->prepare("SELECT * FROM brand_test_templates WHERE brand_id = ? ORDER BY kategori DESC, urutan ASC, id ASC");
$stmtT->bind_param("i", $id);
$stmtT->execute();
$tests = $stmtT->get_result();

$otomatis = [];
$manual = [];
while ($t = $tests->fetch_assoc()) {
    if ($t['kategori'] === 'otomatis') $otomatis[] = $t;
    else $manual[] = $t;
}
?>

<div class="page-header">
    <h2><?= $brand['icon'] ?> Template Tes: <?= htmlspecialchars($brand['brand_label']) ?></h2>
    <a href="index.php" class="btn btn-secondary">⬅ Kembali</a>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">

    <!-- TES OTOMATIS -->
    <div class="card">
        <h3 style="margin-top:0;">🔵 Tes Otomatis (<?= count($otomatis) ?>)</h3>
        <p style="color: var(--text-muted); font-size:13px;">Tes yang bisa dijalankan sistem atau diverifikasi cepat</p>
        
        <table class="table" style="margin-top:12px;">
            <thead>
                <tr>
                    <th>Nama Tes</th>
                    <th style="width:60px;">Bobot</th>
                    <th style="width:80px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($otomatis)): ?>
                    <tr><td colspan="3" style="text-align:center; color: var(--text-muted);">Belum ada tes otomatis</td></tr>
                <?php else: foreach ($otomatis as $t): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($t['nama_tes']) ?></strong>
                            <?php if ($t['keterangan']): ?>
                                <br><small style="color: var(--text-muted);"><?= htmlspecialchars($t['keterangan']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:center;"><?= $t['bobot'] ?></td>
                        <td>
                            <a href="delete_test.php?id=<?= $t['id'] ?>&brand=<?= $id ?>" 
                               onclick="return confirm('Hapus tes ini?');" 
                               class="btn btn-danger btn-sm">Hapus</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- TES MANUAL -->
    <div class="card">
        <h3 style="margin-top:0;">🟠 Tes Manual (<?= count($manual) ?>)</h3>
        <p style="color: var(--text-muted); font-size:13px;">Tes yang membutuhkan pemeriksaan petugas</p>
        
        <table class="table" style="margin-top:12px;">
            <thead>
                <tr>
                    <th>Nama Tes</th>
                    <th style="width:60px;">Bobot</th>
                    <th style="width:80px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($manual)): ?>
                    <tr><td colspan="3" style="text-align:center; color: var(--text-muted);">Belum ada tes manual</td></tr>
                <?php else: foreach ($manual as $t): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($t['nama_tes']) ?></strong>
                            <?php if ($t['keterangan']): ?>
                                <br><small style="color: var(--text-muted);"><?= htmlspecialchars($t['keterangan']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:center;"><?= $t['bobot'] ?></td>
                        <td>
                            <a href="delete_test.php?id=<?= $t['id'] ?>&brand=<?= $id ?>" 
                               onclick="return confirm('Hapus tes ini?');" 
                               class="btn btn-danger btn-sm">Hapus</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

</div>

<!-- FORM TAMBAH TES -->
<div class="card" style="margin-top:20px;">
    <h3 style="margin-top:0;">➕ Tambah Tes Baru</h3>
    
    <form action="store_test.php" method="POST">
        <input type="hidden" name="brand_id" value="<?= $id ?>">
        
        <div style="display:grid; grid-template-columns:2fr 1fr 1fr; gap:15px;">
            <div class="form-group">
                <label>Nama Tes</label>
                <input type="text" name="nama_tes" required class="form-control" 
                       placeholder="cth: Knox Warranty Status">
            </div>
            <div class="form-group">
                <label>Kategori</label>
                <select name="kategori" required class="form-control">
                    <option value="manual">Manual</option>
                    <option value="otomatis">Otomatis</option>
                </select>
            </div>
            <div class="form-group">
                <label>Bobot (1-5)</label>
                <input type="number" name="bobot" min="1" max="5" value="3" required class="form-control">
            </div>
        </div>
        
        <div class="form-group">
            <label>Keterangan / Panduan</label>
            <textarea name="keterangan" rows="2" class="form-control" 
                      placeholder="Cara cek / info tambahan..."></textarea>
        </div>
        
        <button type="submit" class="btn btn-primary">Simpan Tes</button>
    </form>
</div>

<?php require_once '../../includes/footer.php'; ?>