<?php
require_once '../../includes/header.php';
require_once '../../config/database.php';

$brands = $conn->query("
    SELECT b.*, 
           (SELECT COUNT(*) FROM brand_test_templates WHERE brand_id = b.id AND is_active=1) AS jml_tes
    FROM brand_presets b
    ORDER BY b.brand_label
");
?>

<div class="page-header">
    <h2>Preset Diagnosa per Merek</h2>
</div>

<div class="card" style="background: var(--glass); border-left:5px solid #0ea5e9;">
    <strong>ℹ️ Info:</strong> Setiap merek HP punya template tes yang berbeda. 
    Saat petugas membuka wizard diagnostik, sistem akan otomatis memuat template sesuai merek perangkat.
</div>

<table class="table">
    <thead>
        <tr>
            <th>Ikon</th>
            <th>Merek</th>
            <th>Kode</th>
            <th>Jumlah Tes</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($b = $brands->fetch_assoc()): ?>
            <tr>
                <td style="font-size:24px;"><?= $b['icon'] ?></td>
                <td><strong><?= htmlspecialchars($b['brand_label']) ?></strong></td>
                <td><code><?= htmlspecialchars($b['brand_key']) ?></code></td>
                <td>
                    <span class="badge badge-info"><?= $b['jml_tes'] ?> tes</span>
                </td>
                <td>
                    <?php if ($b['is_active']): ?>
                        <span class="badge badge-success">Aktif</span>
                    <?php else: ?>
                        <span class="badge badge-secondary">Nonaktif</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="manage.php?id=<?= $b['id'] ?>" class="btn btn-primary btn-sm">Kelola Tes</a>
                    <a href="toggle_brand.php?id=<?= $b['id'] ?>" class="btn btn-warning btn-sm"
                       onclick="return confirm('Ubah status merek ini?');">
                        <?= $b['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                    </a>
                </td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<?php require_once '../../includes/footer.php'; ?>