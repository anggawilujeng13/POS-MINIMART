<?php
require_once 'config/config.php';
requireRole(['admin']);

require_once 'models/KategoriBarang.php';

$database = new Database();
$db = $database->getConnection();

$kategori = new KategoriBarang($db);

$message = '';
$message_type = '';

// Handle form submission
if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $kategori->nama_kategori = sanitizeInput($_POST['nama_kategori']);
                $kategori->deskripsi = sanitizeInput($_POST['deskripsi']);

                if ($kategori->create()) {
                    $message = 'Kategori barang berhasil ditambahkan!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal menambahkan kategori barang!';
                    $message_type = 'error';
                }
                break;

            case 'update':
                $kategori->id = sanitizeInput($_POST['id']);
                $kategori->nama_kategori = sanitizeInput($_POST['nama_kategori']);
                $kategori->deskripsi = sanitizeInput($_POST['deskripsi']);

                if ($kategori->update()) {
                    $message = 'Kategori barang berhasil diperbarui!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal memperbarui kategori barang!';
                    $message_type = 'error';
                }
                break;

            case 'delete':
                $kategori->id = sanitizeInput($_POST['id']);
                if ($kategori->delete()) {
                    $message = 'Kategori barang berhasil dihapus!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal menghapus kategori barang!';
                    $message_type = 'error';
                }
                break;
        }
    }
}

// Get all kategori
$stmt = $kategori->readAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori barang - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
</head>
<body>
    <div class="main-container">
        <!-- Sidebar -->
        <?php 
        $role = $_SESSION['user_role'];
        require_once 'sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Navigation -->
            <header class="top-nav">
                <div class="top-nav-left">
                    <button type="button" class="menu-toggle" onclick="toggleSidebar()" aria-label="Buka menu">&#9776;</button>
                    <h1>Kategori barang</h1>
                </div>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?php echo $_SESSION['nama_lengkap']; ?></div>
                        <div class="user-role"><?php echo ucfirst($_SESSION['user_role']); ?></div>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <div class="content">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <!-- Data Kategori Table -->
                <div class="table-container">
                    <div class="table-header">
                        <h3 class="table-title">Daftar Kategori barang</h3>
                        <button type="button" class="btn btn-primary btn-sm" onclick="openModal()">+ Tambah Kategori</button>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama Kategori</th>
                                <th>Deskripsi</th>
                                <th>Tanggal Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td><?php echo $row['nama_kategori']; ?></td>
                                <td><?php echo $row['deskripsi'] ?: '-'; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <div class="table-actions">
                                        <button onclick="openModal('edit', <?php echo htmlspecialchars(json_encode($row)); ?>)" 
                                                class="btn btn-warning btn-sm">Edit</button>
                                        <button onclick="deleteKategori(<?php echo $row['id']; ?>)" 
                                                class="btn btn-danger btn-sm">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- CRUD Modal -->
    <dialog id="crudModal" class="crud-modal">
        <div class="crud-modal-header">
            <h2 id="modalTitle">Tambah Kategori</h2>
            <button type="button" class="crud-modal-close" onclick="closeModal()" aria-label="Tutup">&times;</button>
        </div>
        <form method="POST" id="crudForm">
            <input type="hidden" name="action" id="form_action" value="create">
            <input type="hidden" name="id" id="form_id" value="">
            <div class="crud-modal-body">
                <div class="form-group">
                    <label for="nama_kategori">Nama Kategori</label>
                    <input type="text" id="nama_kategori" name="nama_kategori" required>
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3"></textarea>
                </div>
            </div>
            <div class="crud-modal-footer">
                <button type="button" onclick="closeModal()" class="btn btn-secondary">Batal</button>
                <button type="submit" id="modalSubmitBtn" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </dialog>

    <script>
        function openModal(mode, data) {
            const form = document.getElementById('crudForm');
            form.reset();

            if (mode === 'edit' && data) {
                document.getElementById('modalTitle').textContent = 'Edit Kategori';
                document.getElementById('form_action').value = 'update';
                document.getElementById('form_id').value = data.id;
                document.getElementById('nama_kategori').value = data.nama_kategori;
                document.getElementById('deskripsi').value = data.deskripsi || '';
                document.getElementById('modalSubmitBtn').textContent = 'Update';
            } else {
                document.getElementById('modalTitle').textContent = 'Tambah Kategori';
                document.getElementById('form_action').value = 'create';
                document.getElementById('form_id').value = '';
                document.getElementById('modalSubmitBtn').textContent = 'Simpan';
            }

            document.getElementById('crudModal').showModal();
        }

        function closeModal() {
            document.getElementById('crudModal').close();
        }

        function deleteKategori(id) {
            if (confirm('Apakah Anda yakin ingin menghapus kategori ini?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
