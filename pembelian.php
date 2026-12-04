<?php
require_once 'config/config.php';
requireRole(['admin', 'gudang']);

require_once 'models/Pembelian.php';
require_once 'models/Vendor.php';
require_once 'models/Barang.php';

$database = new Database();
$db = $database->getConnection();

$pembelian = new Pembelian($db);
$vendor = new Vendor($db);
$barang = new Barang($db);

$message = '';
$message_type = '';

// Handle form submission
if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                try {
                    $db->beginTransaction();
                    
                    // Create pembelian record
                    $pembelian->no_faktur = $pembelian->generateNoFaktur();
                    $pembelian->vendor_id = sanitizeInput($_POST['vendor_id']);
                    $pembelian->user_id = $_SESSION['user_id'];
                    $pembelian->total_harga = sanitizeInput($_POST['total_harga']);
                    $pembelian->tanggal_pembelian = sanitizeInput($_POST['tanggal_pembelian']);
                    $pembelian->status = 'pending';
                    
                    $pembelian_id = $pembelian->create();
                    
                    if (!$pembelian_id) {
                        throw new Exception('Gagal membuat pembelian');
                    }
                    
                    // Process detail pembelian
                    $items = json_decode($_POST['items'], true);
                    foreach ($items as $item) {
                        // Insert detail pembelian
                        $detail_query = "INSERT INTO detail_pembelian (pembelian_id, barang_id, jumlah, harga_satuan, subtotal) 
                                         VALUES (:pembelian_id, :barang_id, :jumlah, :harga_satuan, :subtotal)";
                        $detail_stmt = $db->prepare($detail_query);
                        $detail_stmt->bindParam(':pembelian_id', $pembelian_id);
                        $detail_stmt->bindParam(':barang_id', $item['id']);
                        $detail_stmt->bindParam(':jumlah', $item['quantity']);
                        $detail_stmt->bindParam(':harga_satuan', $item['price']);
                        $detail_stmt->bindParam(':subtotal', $item['subtotal']);
                        
                        if (!$detail_stmt->execute()) {
                            throw new Exception('Gagal menyimpan detail pembelian');
                        }
                    }
                    
                    $db->commit();
                    $message = 'Pembelian berhasil ditambahkan!';
                    $message_type = 'success';
                    
                } catch (Exception $e) {
                    $db->rollBack();
                    $message = 'Error: ' . $e->getMessage();
                    $message_type = 'error';
                }
                break;
                
            case 'complete':
                $pembelian_id = sanitizeInput($_POST['id']);
                
                try {
                    $db->beginTransaction();
                    
                    // Update status to completed
                    $pembelian->updateStatus($pembelian_id, 'completed');
                    
                    // Update stock
                    $detail_stmt = $pembelian->getDetailPembelian($pembelian_id);
                    while ($row = $detail_stmt->fetch(PDO::FETCH_ASSOC)) {
                        $barang->updateStok($row['barang_id'], $row['jumlah']);
                    }
                    
                    $db->commit();
                    $message = 'Pembelian berhasil diselesaikan!';
                    $message_type = 'success';
                    
                } catch (Exception $e) {
                    $db->rollBack();
                    $message = 'Error: ' . $e->getMessage();
                    $message_type = 'error';
                }
                break;
        }
    }
}

// Get all pembelian
$stmt = $pembelian->readAll();

// Get all vendor for dropdown
$vendor_stmt = $vendor->readAll();

// Get detail pembelian untuk modal detail
$detail_query = "SELECT dp.pembelian_id, dp.jumlah, dp.harga_satuan, dp.subtotal,
                        b.kode_barang, b.nama_barang,
                        p.no_faktur, p.total_harga, p.tanggal_pembelian, p.status,
                        v.nama_vendor
                 FROM detail_pembelian dp
                 LEFT JOIN barang b ON dp.barang_id = b.id
                 LEFT JOIN pembelian p ON dp.pembelian_id = p.id
                 LEFT JOIN vendor v ON p.vendor_id = v.id
                 ORDER BY dp.pembelian_id, dp.id";
$detail_stmt = $db->prepare($detail_query);
$detail_stmt->execute();

$detail_data = [];
while ($detail = $detail_stmt->fetch(PDO::FETCH_ASSOC)) {
    $pid = $detail['pembelian_id'];
    if (!isset($detail_data[$pid])) {
        $detail_data[$pid] = [
            'no_faktur' => $detail['no_faktur'],
            'nama_vendor' => $detail['nama_vendor'],
            'total_harga' => $detail['total_harga'],
            'tanggal_pembelian' => $detail['tanggal_pembelian'],
            'status' => $detail['status'],
            'items' => []
        ];
    }
    $detail_data[$pid]['items'][] = [
        'kode_barang' => $detail['kode_barang'],
        'nama_barang' => $detail['nama_barang'],
        'jumlah' => $detail['jumlah'],
        'harga_satuan' => $detail['harga_satuan'],
        'subtotal' => $detail['subtotal']
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembelian - <?php echo APP_NAME; ?></title>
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
                    <h1>Pembelian barang</h1>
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

                <!-- Data Pembelian Table -->
                <div class="table-container">
                    <div class="table-header">
                        <h3 class="table-title">Daftar Pembelian</h3>
                        <button type="button" class="btn btn-primary btn-sm" onclick="openModal()">+ Tambah Pembelian</button>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No. Faktur</th>
                                <th>vendor</th>
                                <th>Total Harga</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td><?php echo $row['no_faktur']; ?></td>
                                <td><?php echo $row['nama_vendor']; ?></td>
                                <td><?php echo formatCurrency($row['total_harga']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($row['tanggal_pembelian'])); ?></td>
                                <td>
                                    <span class="badge <?php echo $row['status'] === 'completed' ? 'badge-success' : 'badge-warning'; ?>">
                                        <?php echo ucfirst($row['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <?php if ($row['status'] === 'pending'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="complete">
                                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" class="btn btn-success btn-sm" 
                                                        onclick="return confirm('Konfirmasi penerimaan barang?')">
                                                    Terima
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <button onclick="viewDetail(<?php echo $row['id']; ?>)" 
                                                class="btn btn-info btn-sm">Detail</button>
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
    <dialog id="crudModal" class="crud-modal crud-modal-lg">
        <div class="crud-modal-header">
            <h2 id="modalTitle">Tambah Pembelian Baru</h2>
            <button type="button" class="crud-modal-close" onclick="closeModal()" aria-label="Tutup">&times;</button>
        </div>
        <form method="POST" id="crudForm">
            <input type="hidden" name="action" id="form_action" value="create">
            <input type="hidden" name="id" id="form_id" value="">
            <input type="hidden" name="items" id="itemsInput">
            <input type="hidden" name="total_harga" id="totalHargaInput">
            <div class="crud-modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="vendor_id">Vendor</label>
                        <select id="vendor_id" name="vendor_id" required>
                            <option value="">Pilih vendor</option>
                            <?php while ($row = $vendor_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                                <option value="<?php echo $row['id']; ?>"><?php echo $row['nama_vendor']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="tanggal_pembelian">Tanggal Pembelian</label>
                        <input type="date" id="tanggal_pembelian" name="tanggal_pembelian" 
                               value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>

                <!-- Items Section -->
                <div class="form-group">
                    <label>Items Pembelian</label>
                    <div id="itemsContainer">
                        <div class="item-row pembelian-item-row">
                            <div class="item-field item-field-product">
                                <label>Barang</label>
                                <select class="barang-select" onchange="loadbarangInfo(this)">
                                    <option value="">Pilih barang</option>
                                    <?php 
                                    $barang_stmt = $barang->readAll();
                                    while ($row = $barang_stmt->fetch(PDO::FETCH_ASSOC)): 
                                    ?>
                                        <option value="<?php echo $row['id']; ?>" 
                                                data-harga="<?php echo $row['harga_beli']; ?>"
                                                data-nama="<?php echo $row['nama_barang']; ?>">
                                            <?php echo $row['nama_barang']; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="item-field">
                                <label>Jumlah</label>
                                <input type="number" class="quantity-input" placeholder="Jumlah" min="1" onchange="calculateSubtotal(this)">
                            </div>
                            <div class="item-field">
                                <label>Harga Beli</label>
                                <input type="number" class="price-input" placeholder="Harga" min="0" step="100" onchange="calculateSubtotal(this)">
                            </div>
                            <div class="item-field">
                                <label>Subtotal</label>
                                <input type="number" class="subtotal-input" placeholder="Subtotal" readonly>
                            </div>
                            <div class="item-field item-field-action">
                                <button type="button" onclick="removeItem(this)" class="btn btn-danger btn-sm">Hapus</button>
                            </div>
                        </div>
                    </div>
                    <button type="button" onclick="addItem()" class="btn btn-success btn-sm">Tambah Item</button>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Total Harga:</label>
                        <input type="text" id="totalDisplay" value="Rp 0" readonly style="font-weight: bold; font-size: 16px;">
                    </div>
                </div>
            </div>
            <div class="crud-modal-footer">
                <button type="button" onclick="closeModal()" class="btn btn-secondary">Batal</button>
                <button type="submit" id="modalSubmitBtn" class="btn btn-primary">Simpan Pembelian</button>
            </div>
        </form>
    </dialog>

    <!-- Detail Pembelian Modal -->
    <dialog id="detailModal" class="crud-modal crud-modal-lg">
        <div class="crud-modal-header">
            <h2>Detail Pembelian</h2>
            <button type="button" class="crud-modal-close" onclick="closeDetailModal()" aria-label="Tutup">&times;</button>
        </div>
        <div class="crud-modal-body">
            <div id="detailInfo"></div>
            <div class="table-container" style="box-shadow: none; margin: 15px 0 0;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Barang</th>
                            <th>Jumlah</th>
                            <th>Harga Satuan</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody id="detailItems"></tbody>
                </table>
            </div>
            <div class="crud-modal-footer">
                <button type="button" onclick="closeDetailModal()" class="btn btn-secondary">Tutup</button>
            </div>
        </div>
    </dialog>

    <script>
        let itemCount = 1;
        const pembelianDetails = <?php echo json_encode($detail_data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

        function openModal() {
            const form = document.getElementById('crudForm');
            form.reset();
            document.getElementById('modalTitle').textContent = 'Tambah Pembelian Baru';
            document.getElementById('form_action').value = 'create';
            document.getElementById('form_id').value = '';
            document.getElementById('modalSubmitBtn').textContent = 'Simpan Pembelian';
            const rows = document.querySelectorAll('#itemsContainer .item-row');
            rows.forEach((row, idx) => {
                if (idx > 0) {
                    row.remove();
                }
            });
            calculateTotal();
            document.getElementById('crudModal').showModal();
        }

        function closeModal() {
            document.getElementById('crudModal').close();
        }

        function addItem() {
            const container = document.getElementById('itemsContainer');
            const newItem = document.createElement('div');
            newItem.className = 'item-row pembelian-item-row';
            
            newItem.innerHTML = `
                <div class="item-field item-field-product">
                    <label>Barang</label>
                    <select class="barang-select" onchange="loadbarangInfo(this)">
                        ${document.querySelector('.barang-select').innerHTML}
                    </select>
                </div>
                <div class="item-field">
                    <label>Jumlah</label>
                    <input type="number" class="quantity-input" placeholder="Jumlah" min="1" onchange="calculateSubtotal(this)">
                </div>
                <div class="item-field">
                    <label>Harga Beli</label>
                    <input type="number" class="price-input" placeholder="Harga" min="0" step="100" onchange="calculateSubtotal(this)">
                </div>
                <div class="item-field">
                    <label>Subtotal</label>
                    <input type="number" class="subtotal-input" placeholder="Subtotal" readonly>
                </div>
                <div class="item-field item-field-action">
                    <button type="button" onclick="removeItem(this)" class="btn btn-danger btn-sm">Hapus</button>
                </div>
            `;
            
            container.appendChild(newItem);
            itemCount++;
        }

        function removeItem(button) {
            if (document.querySelectorAll('.item-row').length > 1) {
                button.closest('.item-row').remove();
                calculateTotal();
            } else {
                alert('Minimal harus ada 1 item');
            }
        }

        function loadbarangInfo(select) {
            const option = select.options[select.selectedIndex];
            if (option.value) {
                const row = select.closest('.item-row');
                const priceInput = row.querySelector('.price-input');
                priceInput.value = option.dataset.harga;
                calculateSubtotal(select);
            }
        }

        function calculateSubtotal(element) {
            const row = element.closest('.item-row');
            const quantity = parseFloat(row.querySelector('.quantity-input').value) || 0;
            const price = parseFloat(row.querySelector('.price-input').value) || 0;
            const subtotal = quantity * price;
            
            row.querySelector('.subtotal-input').value = subtotal;
            calculateTotal();
        }

        function calculateTotal() {
            let total = 0;
            const items = [];
            
            document.querySelectorAll('.item-row').forEach(row => {
                const select = row.querySelector('.barang-select');
                const quantity = parseFloat(row.querySelector('.quantity-input').value) || 0;
                const price = parseFloat(row.querySelector('.price-input').value) || 0;
                const subtotal = quantity * price;
                
                if (select.value && quantity > 0 && price > 0) {
                    total += subtotal;
                    items.push({
                        id: select.value,
                        quantity: quantity,
                        price: price,
                        subtotal: subtotal
                    });
                }
            });
            
            document.getElementById('totalDisplay').value = 'Rp ' + total.toLocaleString('id-ID');
            document.getElementById('totalHargaInput').value = total;
            document.getElementById('itemsInput').value = JSON.stringify(items);
        }

        function formatRupiah(value) {
            return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
        }

        function formatDate(value) {
            if (!value) return '-';
            const date = new Date(String(value).replace(' ', 'T'));
            if (isNaN(date.getTime())) return value;
            return date.toLocaleDateString('id-ID');
        }

        function viewDetail(id) {
            const data = pembelianDetails[id];
            if (!data) return;

            const status = data.status ? data.status.charAt(0).toUpperCase() + data.status.slice(1) : '-';
            document.getElementById('detailInfo').innerHTML = `
                <div class="form-row">
                    <div><strong>No. Faktur</strong><br>${data.no_faktur || '-'}</div>
                    <div><strong>Vendor</strong><br>${data.nama_vendor || '-'}</div>
                    <div><strong>Tanggal</strong><br>${formatDate(data.tanggal_pembelian)}</div>
                    <div><strong>Status</strong><br>${status}</div>
                    <div><strong>Total</strong><br>${formatRupiah(data.total_harga)}</div>
                </div>
            `;

            const tbody = document.getElementById('detailItems');
            if (!data.items || data.items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;color:#666;">Tidak ada item</td></tr>';
            } else {
                tbody.innerHTML = data.items.map(item => `
                    <tr>
                        <td>${item.kode_barang || '-'}</td>
                        <td>${item.nama_barang || '-'}</td>
                        <td>${item.jumlah}</td>
                        <td>${formatRupiah(item.harga_satuan)}</td>
                        <td>${formatRupiah(item.subtotal)}</td>
                    </tr>
                `).join('');
            }

            document.getElementById('detailModal').showModal();
        }

        function closeDetailModal() {
            document.getElementById('detailModal').close();
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            calculateTotal();
            <?php if (isset($_GET['id'])): ?>
            viewDetail(<?php echo (int) $_GET['id']; ?>);
            <?php endif; ?>
        });
    </script>
</body>
</html>
