<?php
require_once 'config/config.php';
requireRole(['admin']);

require_once 'models/Customer.php';

$database = new Database();
$db = $database->getConnection();

$customer = new Customer($db);

$message = '';
$message_type = '';

// Handle form submission
if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $customer->nama_customer = sanitizeInput($_POST['nama_customer']);
                $customer->alamat = sanitizeInput($_POST['alamat']);
                $customer->telepon = sanitizeInput($_POST['telepon']);
                $customer->email = sanitizeInput($_POST['email']);

                if ($customer->create()) {
                    $message = 'customer berhasil ditambahkan!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal menambahkan customer!';
                    $message_type = 'error';
                }
                break;

            case 'update':
                $customer->id = sanitizeInput($_POST['id']);
                $customer->nama_customer = sanitizeInput($_POST['nama_customer']);
                $customer->alamat = sanitizeInput($_POST['alamat']);
                $customer->telepon = sanitizeInput($_POST['telepon']);
                $customer->email = sanitizeInput($_POST['email']);

                if ($customer->update()) {
                    $message = 'customer berhasil diperbarui!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal memperbarui customer!';
                    $message_type = 'error';
                }
                break;

            case 'delete':
                $customer->id = sanitizeInput($_POST['id']);
                if ($customer->delete()) {
                    $message = 'customer berhasil dihapus!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal menghapus customer!';
                    $message_type = 'error';
                }
                break;
        }
    }
}

// Get all customer
$stmt = $customer->readAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>customer - <?php echo APP_NAME; ?></title>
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
                    <h1>customer</h1>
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

                <!-- Data customer Table -->
                <div class="table-container">
                    <div class="table-header">
                        <h3 class="table-title">Daftar customer</h3>
                        <button type="button" class="btn btn-primary btn-sm" onclick="openModal()">+ Tambah Customer</button>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama customer</th>
                                <th>Alamat</th>
                                <th>Telepon</th>
                                <th>Email</th>
                                <th>Tanggal Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td><?php echo $row['nama_customer']; ?></td>
                                <td><?php echo $row['alamat'] ?: '-'; ?></td>
                                <td><?php echo $row['telepon'] ?: '-'; ?></td>
                                <td><?php echo $row['email'] ?: '-'; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <div class="table-actions">
                                        <button onclick="openModal('edit', <?php echo htmlspecialchars(json_encode($row)); ?>)" 
                                                class="btn btn-warning btn-sm">Edit</button>
                                        <button onclick="deletecustomer(<?php echo $row['id']; ?>)" 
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
            <h2 id="modalTitle">Tambah Customer</h2>
            <button type="button" class="crud-modal-close" onclick="closeModal()" aria-label="Tutup">&times;</button>
        </div>
        <form method="POST" id="crudForm">
            <input type="hidden" name="action" id="form_action" value="create">
            <input type="hidden" name="id" id="form_id" value="">
            <div class="crud-modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nama_customer">Nama Customer</label>
                        <input type="text" id="nama_customer" name="nama_customer" required>
                    </div>
                    <div class="form-group">
                        <label for="telepon">Telepon</label>
                        <input type="text" id="telepon" name="telepon">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email">
                    </div>
                </div>

                <div class="form-group">
                    <label for="alamat">Alamat</label>
                    <textarea id="alamat" name="alamat" rows="3"></textarea>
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
                document.getElementById('modalTitle').textContent = 'Edit Customer';
                document.getElementById('form_action').value = 'update';
                document.getElementById('form_id').value = data.id;
                document.getElementById('nama_customer').value = data.nama_customer;
                document.getElementById('telepon').value = data.telepon || '';
                document.getElementById('email').value = data.email || '';
                document.getElementById('alamat').value = data.alamat || '';
                document.getElementById('modalSubmitBtn').textContent = 'Update';
            } else {
                document.getElementById('modalTitle').textContent = 'Tambah Customer';
                document.getElementById('form_action').value = 'create';
                document.getElementById('form_id').value = '';
                document.getElementById('modalSubmitBtn').textContent = 'Simpan';
            }

            document.getElementById('crudModal').showModal();
        }

        function closeModal() {
            document.getElementById('crudModal').close();
        }

        function deletecustomer(id) {
            if (confirm('Apakah Anda yakin ingin menghapus customer ini?')) {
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
