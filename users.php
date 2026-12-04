<?php
require_once 'config/config.php';
requireRole(['admin']);

require_once 'models/User.php';

$database = new Database();
$db = $database->getConnection();

$user = new User($db);

$message = '';
$message_type = '';

// Handle form submission
if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $user->username = sanitizeInput($_POST['username']);
                $user->password = $_POST['password'];
                $user->nama_lengkap = sanitizeInput($_POST['nama_lengkap']);
                $user->email = sanitizeInput($_POST['email']);
                $user->role = sanitizeInput($_POST['role']);

                if ($user->create()) {
                    $message = 'User berhasil ditambahkan!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal menambahkan user!';
                    $message_type = 'error';
                }
                break;

            case 'update':
                $user->id = sanitizeInput($_POST['id']);
                $user->username = sanitizeInput($_POST['username']);
                $user->nama_lengkap = sanitizeInput($_POST['nama_lengkap']);
                $user->email = sanitizeInput($_POST['email']);
                $user->role = sanitizeInput($_POST['role']);

                if ($user->update()) {
                    $message = 'User berhasil diperbarui!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal memperbarui user!';
                    $message_type = 'error';
                }
                break;

            case 'delete':
                $user->id = sanitizeInput($_POST['id']);
                if ($user->delete()) {
                    $message = 'User berhasil dihapus!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal menghapus user!';
                    $message_type = 'error';
                }
                break;

            case 'change_password':
                $user->id = sanitizeInput($_POST['id']);
                $new_password = $_POST['new_password'];
                
                if ($user->changePassword($new_password)) {
                    $message = 'Password berhasil diubah!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal mengubah password!';
                    $message_type = 'error';
                }
                break;
        }
    }
}

// Get all users
$stmt = $user->readAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen User - <?php echo APP_NAME; ?></title>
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
                    <h1>Manajemen User</h1>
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

                <!-- Data User Table -->
                <div class="table-container">
                    <div class="table-header">
                        <h3 class="table-title">Daftar User</h3>
                        <button type="button" class="btn btn-primary btn-sm" onclick="openModal()">+ Tambah User</button>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Tanggal Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td><?php echo $row['username']; ?></td>
                                <td><?php echo $row['nama_lengkap']; ?></td>
                                <td><?php echo $row['email'] ?: '-'; ?></td>
                                <td>
                                    <span class="badge <?php 
                                        echo $row['role'] === 'admin' ? 'badge-danger' : 
                                            ($row['role'] === 'kasir' ? 'badge-success' : 'badge-warning'); 
                                    ?>">
                                        <?php echo ucfirst($row['role']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <div class="table-actions">
                                        <button onclick="openModal('edit', <?php echo htmlspecialchars(json_encode($row)); ?>)" 
                                                class="btn btn-warning btn-sm">Edit</button>
                                        <button onclick="changePassword(<?php echo $row['id']; ?>, '<?php echo $row['username']; ?>')" 
                                                class="btn btn-info btn-sm">Password</button>
                                        <?php if ($row['id'] != $_SESSION['user_id']): ?>
                                        <button onclick="deleteUser(<?php echo $row['id']; ?>)" 
                                                class="btn btn-danger btn-sm">Hapus</button>
                                        <?php endif; ?>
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
            <h2 id="modalTitle">Tambah User</h2>
            <button type="button" class="crud-modal-close" onclick="closeModal()" aria-label="Tutup">&times;</button>
        </div>
        <form method="POST" id="crudForm">
            <input type="hidden" name="action" id="form_action" value="create">
            <input type="hidden" name="id" id="form_id" value="">
            <div class="crud-modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="form-group" id="passwordGroup">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="nama_lengkap">Nama Lengkap</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="role">Role</label>
                        <select id="role" name="role" required>
                            <option value="">Pilih Role</option>
                            <option value="admin">Admin</option>
                            <option value="kasir">Kasir</option>
                            <option value="gudang">Gudang</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="crud-modal-footer">
                <button type="button" onclick="closeModal()" class="btn btn-secondary">Batal</button>
                <button type="submit" id="modalSubmitBtn" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </dialog>

    <!-- Change Password Modal -->
    <dialog id="passwordModal" class="crud-modal crud-modal-sm">
        <div class="crud-modal-header">
            <h2>Ubah Password</h2>
            <button type="button" class="crud-modal-close" onclick="closePasswordModal()" aria-label="Tutup">&times;</button>
        </div>
        <div class="crud-modal-body">
            <form method="POST" id="passwordForm">
                <input type="hidden" name="action" value="change_password">
                <input type="hidden" name="id" id="password_user_id">
                
                <div class="form-group">
                    <label>Username:</label>
                    <input type="text" id="password_username" readonly style="background: #f8f9fa;">
                </div>
                
                <div class="form-group">
                    <label for="new_password">Password Baru</label>
                    <input type="password" id="new_password" name="new_password" required>
                </div>

                <div class="crud-modal-footer">
                    <button type="button" onclick="closePasswordModal()" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Ubah Password</button>
                </div>
            </form>
        </div>
    </dialog>

    <script>
        function openModal(mode, data) {
            const form = document.getElementById('crudForm');
            const passwordGroup = document.getElementById('passwordGroup');
            const passwordInput = document.getElementById('password');

            form.reset();

            if (mode === 'edit' && data) {
                document.getElementById('modalTitle').textContent = 'Edit User';
                document.getElementById('form_action').value = 'update';
                document.getElementById('form_id').value = data.id;
                document.getElementById('username').value = data.username;
                document.getElementById('nama_lengkap').value = data.nama_lengkap;
                document.getElementById('email').value = data.email || '';
                document.getElementById('role').value = data.role;
                passwordGroup.style.display = 'none';
                passwordInput.required = false;
                document.getElementById('modalSubmitBtn').textContent = 'Update';
            } else {
                document.getElementById('modalTitle').textContent = 'Tambah User';
                document.getElementById('form_action').value = 'create';
                document.getElementById('form_id').value = '';
                passwordGroup.style.display = '';
                passwordInput.required = true;
                document.getElementById('modalSubmitBtn').textContent = 'Simpan';
            }

            document.getElementById('crudModal').showModal();
        }

        function closeModal() {
            document.getElementById('crudModal').close();
        }

        function changePassword(id, username) {
            document.getElementById('password_user_id').value = id;
            document.getElementById('password_username').value = username;
            document.getElementById('new_password').value = '';
            document.getElementById('passwordModal').showModal();
        }

        function closePasswordModal() {
            document.getElementById('passwordModal').close();
        }

        function deleteUser(id) {
            if (confirm('Apakah Anda yakin ingin menghapus user ini?')) {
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
