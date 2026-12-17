<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$result = $conn->query("SELECT * FROM users ORDER BY id DESC");
?>

<div style="display: flex; justify-content: space-between; align-items: center;">
  <h2>Manajemen Pengguna</h2>
  <a href="create.php" class="btn btn-primary">+ Tambah Pengguna</a>
</div>

<table class="table">
  <thead style="background: var(--surface-2);">
    <tr>
      <th>No</th>
      <th>Nama</th>
      <th>Username</th>
      <th>Kontak</th>
      <th>Status</th>
      <th>Aksi</th>
    </tr>
  </thead>
  <tbody>
    <?php $no = 1; while($u = $result->fetch_assoc()): ?>
      <tr>
        <td><?= $no++ ?></td>
        <td><?= htmlspecialchars($u['nama']) ?></td>
        <td><?= htmlspecialchars($u['username']) ?></td>
        <td>
          <?= htmlspecialchars($u['email'] ?? '-') ?><br>
          <small><?= htmlspecialchars($u['telepon'] ?? '-') ?></small>
        </td>
        <td>
          <?php if ($u['is_active']): ?>
            <span style="background: rgba(74,222,128,.14); color: var(--ok); padding:3px 10px; border-radius:10px; font-size:12px;">Aktif</span>
          <?php else: ?>
            <span style="background: rgba(248,113,113,.16); color: var(--bad); padding:3px 10px; border-radius:10px; font-size:12px;">Nonaktif</span>
          <?php endif; ?>
        </td>
        <td style="text-align: center;">
          <a href="edit.php?id=<?= (int)$u['id'] ?>" style="color: var(--accent-link); text-decoration: none; margin-right: 10px;">Edit</a>
          <?php if ($u['id'] != $_SESSION['user_id']): ?>
            <a href="delete.php?id=<?= (int)$u['id'] ?>" onclick="return confirm('Yakin hapus user ini?');" style="color:red; text-decoration: none;">Hapus</a>
          <?php else: ?>
            <small style="color: var(--text-muted);">(Anda)</small>
          <?php endif; ?>
        </td>
      </tr>
    <?php endwhile; ?>
  </tbody>
</table>

<?php require_once '../includes/footer.php'; ?>
