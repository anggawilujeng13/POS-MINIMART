<?php
require_once 'config/config.php';
requireLogin();

// Include models
require_once 'models/User.php';
require_once 'models/Barang.php';
require_once 'models/Penjualan.php';
require_once 'models/Pembelian.php';

$database = new Database();
$db = $database->getConnection();

// Get dashboard data based on user role
$role = $_SESSION['user_role'];
$stats = [];

if ($role === 'admin' || $role === 'kasir') {
    // Get penjualan stats
    $penjualan = new Penjualan($db);
    $total_penjualan_hari = $penjualan->getTotalPenjualanHari();
    $total_penjualan_bulan = $penjualan->getTotalPenjualanBulan();
    $total_transaksi_hari = $penjualan->getTotalTransaksiHari();
}

if ($role === 'admin' || $role === 'gudang') {
    // Get barang stats
    $barang = new Barang($db);
    $total_barang = $barang->getTotalbarang();
    $barang_expired = $barang->getbarangExpired();
    $stok_minimum = $barang->getStokMinimum();
    
    // Get pembelian stats
    $pembelian = new Pembelian($db);
    $total_pembelian_bulan = $pembelian->getTotalPembelianBulan();
}

// Get recent activities
$recent_penjualan = [];
$recent_pembelian = [];

if ($role === 'admin' || $role === 'kasir') {
    $stmt = $penjualan->readRecent(5);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $recent_penjualan[] = $row;
    }
}

if ($role === 'admin' || $role === 'gudang') {
    $stmt = $pembelian->readRecent(5);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $recent_pembelian[] = $row;
    }
}

// Data grafik dashboard (admin & kasir)
$sales_7_labels = [];
$sales_7_values = [];
$top_produk = [];
$penjualan_per_kategori = [];

if ($role === 'admin' || $role === 'kasir') {
    $sales_7_map = $penjualan->getPenjualan7Hari();
    $nama_hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    for ($i = 6; $i >= 0; $i--) {
        $tanggal = (new DateTime())->modify("-{$i} day");
        $key = $tanggal->format('Y-m-d');
        $sales_7_labels[] = $nama_hari[(int) $tanggal->format('w')] . ', ' . $tanggal->format('d/m');
        $sales_7_values[] = $sales_7_map[$key] ?? 0;
    }

    $top_produk = $penjualan->getTopProduk(5);
    $penjualan_per_kategori = $penjualan->getPenjualanPerKategori();
}

$chart_data = [
    'salesLabels' => $sales_7_labels,
    'salesValues' => $sales_7_values,
    'topLabels' => array_map(function ($row) { return $row['nama_barang']; }, $top_produk),
    'topValues' => array_map(function ($row) { return (int) $row['total_terjual']; }, $top_produk),
    'topTotals' => array_map(function ($row) { return (float) $row['total_penjualan']; }, $top_produk),
    'categoryLabels' => array_map(function ($row) { return $row['nama_kategori']; }, $penjualan_per_kategori),
    'categoryValues' => array_map(function ($row) { return (float) $row['total_penjualan']; }, $penjualan_per_kategori),
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
</head>
<body>
    <div class="main-container">
        <!-- Sidebar -->
        <?php 
        require_once 'sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Navigation -->
            <header class="top-nav">
                <div class="top-nav-left">
                    <button type="button" class="menu-toggle" onclick="toggleSidebar()" aria-label="Buka menu">&#9776;</button>
                    <h1>Dashboard</h1>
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
                <!-- Welcome Message -->
                <div class="alert alert-info">
                    Selamat datang, <strong><?php echo $_SESSION['nama_lengkap']; ?></strong>! 
                    Anda login sebagai <strong><?php echo ucfirst($_SESSION['user_role']); ?></strong>.
                </div>

                <!-- Dashboard Cards -->
                <div class="dashboard-grid">
                    <?php if ($role === 'admin' || $role === 'kasir'): ?>
                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon primary">
                                <i>💰</i>
                            </div>
                            <div class="card-title">Penjualan Hari Ini</div>
                        </div>
                        <div class="card-value"><?php echo formatCurrency($total_penjualan_hari ?? 0); ?></div>
                        <div class="card-subtitle">Total pendapatan hari ini</div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon success">
                                <i>📊</i>
                            </div>
                            <div class="card-title">Transaksi Hari Ini</div>
                        </div>
                        <div class="card-value"><?php echo $total_transaksi_hari ?? 0; ?></div>
                        <div class="card-subtitle">Jumlah transaksi hari ini</div>
                    </div>
                    <?php endif; ?>

                    <?php if ($role === 'admin' || $role === 'gudang'): ?>
                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon warning">
                                <i>💊</i>
                            </div>
                            <div class="card-title">Total barang</div>
                        </div>
                        <div class="card-value"><?php echo $total_barang ?? 0; ?></div>
                        <div class="card-subtitle">Jumlah jenis barang</div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon danger">
                                <i>⚠️</i>
                            </div>
                            <div class="card-title">Stok Minimum</div>
                        </div>
                        <div class="card-value"><?php echo $stok_minimum ?? 0; ?></div>
                        <div class="card-subtitle">barang dengan stok minimum</div>
                    </div>
                    <?php endif; ?>

                    <?php if ($role === 'admin'): ?>
                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon info">
                                <i>📈</i>
                            </div>
                            <div class="card-title">Penjualan Bulan Ini</div>
                        </div>
                        <div class="card-value"><?php echo formatCurrency($total_penjualan_bulan ?? 0); ?></div>
                        <div class="card-subtitle">Total pendapatan bulan ini</div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon primary">
                                <i>📦</i>
                            </div>
                            <div class="card-title">Pembelian Bulan Ini</div>
                        </div>
                        <div class="card-value"><?php echo formatCurrency($total_pembelian_bulan ?? 0); ?></div>
                        <div class="card-subtitle">Total pembelian bulan ini</div>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($role === 'admin' || $role === 'kasir'): ?>
                <!-- Dashboard Charts -->
                <div class="dashboard-charts-grid">
                    <div class="chart-card chart-card-wide">
                        <div class="chart-header">
                            <h3 class="chart-title">Grafik Penjualan 7 Hari Terakhir</h3>
                            <span class="chart-subtitle">Total pendapatan per hari</span>
                        </div>
                        <div class="chart-body">
                            <?php if (array_sum($sales_7_values) > 0): ?>
                                <canvas id="sales7Chart"></canvas>
                            <?php else: ?>
                                <div class="chart-empty">Belum ada data penjualan dalam 7 hari terakhir.</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="chart-card">
                        <div class="chart-header">
                            <h3 class="chart-title">Top 5 Produk Terlaris</h3>
                            <span class="chart-subtitle">Berdasarkan jumlah terjual</span>
                        </div>
                        <div class="chart-body">
                            <?php if (!empty($top_produk) && array_sum($chart_data['topValues']) > 0): ?>
                                <canvas id="topProdukChart"></canvas>
                            <?php else: ?>
                                <div class="chart-empty">Belum ada data produk terjual.</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="chart-card">
                        <div class="chart-header">
                            <h3 class="chart-title">Penjualan per Kategori</h3>
                            <span class="chart-subtitle">Berdasarkan total omzet</span>
                        </div>
                        <div class="chart-body">
                            <?php if (!empty($penjualan_per_kategori) && array_sum($chart_data['categoryValues']) > 0): ?>
                                <canvas id="penjualanKategoriChart"></canvas>
                            <?php else: ?>
                                <div class="chart-empty">Belum ada data penjualan per kategori.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Recent Activities -->
                <div class="dashboard-tables-grid">
                    <?php if ($role === 'admin' || $role === 'kasir'): ?>
                    <div class="table-container">
                        <div class="table-header">
                            <h3 class="table-title">Penjualan Terbaru</h3>
                        </div>
                        <div style="padding: 0;">
                            <?php if (empty($recent_penjualan)): ?>
                                <p style="padding: 20px; text-align: center; color: #666;">Tidak ada data penjualan</p>
                            <?php else: ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>No. Transaksi</th>
                                            <th>Total</th>
                                            <th>Waktu</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_penjualan as $row): ?>
                                        <tr>
                                            <td><?php echo $row['no_transaksi']; ?></td>
                                            <td><?php echo formatCurrency($row['total_harga']); ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal_penjualan'])); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($role === 'admin' || $role === 'gudang'): ?>
                    <div class="table-container">
                        <div class="table-header">
                            <h3 class="table-title">Pembelian Terbaru</h3>
                        </div>
                        <div style="padding: 0;">
                            <?php if (empty($recent_pembelian)): ?>
                                <p style="padding: 20px; text-align: center; color: #666;">Tidak ada data pembelian</p>
                            <?php else: ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>No. Faktur</th>
                                            <th>Total</th>
                                            <th>Tanggal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_pembelian as $row): ?>
                                        <tr>
                                            <td><?php echo $row['no_faktur']; ?></td>
                                            <td><?php echo formatCurrency($row['total_harga']); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($row['tanggal_pembelian'])); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <?php if ($role === 'admin' || $role === 'kasir'): ?>
    <script src="assets/js/chart.umd.min.js"></script>
    <script>
    (function () {
        const chartData = <?php echo json_encode($chart_data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const rootStyle = getComputedStyle(document.documentElement);
        const cssVar = function (name, fallback) {
            const value = (rootStyle.getPropertyValue(name) || '').trim();
            return value || fallback;
        };
        const palette = [
            cssVar('--color-primary', '#667eea'),
            cssVar('--color-secondary', '#764ba2'),
            cssVar('--color-success', '#27ae60'),
            cssVar('--color-warning', '#f39c12'),
            cssVar('--color-info', '#3498db'),
            cssVar('--color-danger', '#e74c3c')
        ];

        function hexToRgba(hex, alpha) {
            let value = (hex || '').replace('#', '');
            if (value.length === 3) {
                value = value.split('').map(function (c) { return c + c; }).join('');
            }
            if (value.length !== 6) {
                return 'rgba(102, 126, 234, ' + alpha + ')';
            }
            const r = parseInt(value.substring(0, 2), 16);
            const g = parseInt(value.substring(2, 4), 16);
            const b = parseInt(value.substring(4, 6), 16);
            return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + alpha + ')';
        }

        function formatCurrency(value) {
            return 'Rp ' + Number(value).toLocaleString('id-ID');
        }

        function formatNumber(value) {
            return Number(value).toLocaleString('id-ID');
        }

        Chart.defaults.font.family = "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif";
        Chart.defaults.color = '#555';

        const salesEl = document.getElementById('sales7Chart');
        if (salesEl) {
            new Chart(salesEl, {
                type: 'line',
                data: {
                    labels: chartData.salesLabels,
                    datasets: [{
                        label: 'Pendapatan',
                        data: chartData.salesValues,
                        borderColor: palette[0],
                        backgroundColor: hexToRgba(palette[0], 0.15),
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2.5,
                        pointBackgroundColor: palette[0],
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return ' ' + formatCurrency(context.parsed.y);
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                maxTicksLimit: 6,
                                callback: function (value) {
                                    return formatCurrency(value);
                                }
                            },
                            grid: { color: 'rgba(0, 0, 0, 0.06)' }
                        }
                    }
                }
            });
        }

        const topEl = document.getElementById('topProdukChart');
        if (topEl) {
            new Chart(topEl, {
                type: 'pie',
                data: {
                    labels: chartData.topLabels,
                    datasets: [{
                        data: chartData.topValues,
                        backgroundColor: palette,
                        borderColor: '#ffffff',
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 12,
                                padding: 12,
                                usePointStyle: true,
                                pointStyle: 'circle'
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    const total = chartData.topTotals[context.dataIndex] || 0;
                                    return ' ' + context.label + ': ' + formatNumber(context.parsed) +
                                        ' unit (' + formatCurrency(total) + ')';
                                }
                            }
                        }
                    }
                }
            });
        }

        const categoryEl = document.getElementById('penjualanKategoriChart');
        if (categoryEl) {
            new Chart(categoryEl, {
                type: 'pie',
                data: {
                    labels: chartData.categoryLabels,
                    datasets: [{
                        data: chartData.categoryValues,
                        backgroundColor: palette,
                        borderColor: '#ffffff',
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 12,
                                padding: 12,
                                usePointStyle: true,
                                pointStyle: 'circle'
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return ' ' + context.label + ': ' + formatCurrency(context.parsed);
                                }
                            }
                        }
                    }
                }
            });
        }
    })();
    </script>
    <?php endif; ?>
</body>
</html>
