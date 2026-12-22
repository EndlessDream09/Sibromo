<?php
date_default_timezone_set('Asia/Jakarta');
session_start();
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../assets/icons.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$active_page = 'dashboard';

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah(float $value): string
{
    return 'Rp' . number_format($value, 0, ',', '.');
}

function number_id(float $value): string
{
    return number_format($value, 0, ',', '.');
}

function status_label(string $status): string
{
    return ucfirst(str_replace('_', ' ', $status));
}

function count_table(mysqli $koneksi, string $table, string $condition = '1=1'): int
{
    $allowed_tables = [
        'pesanan',
        'pelanggan',
        'produk',
        'retur_pesanan'
    ];

    if (!in_array($table, $allowed_tables, true)) {
        return 0;
    }

    $result = $koneksi->query(
        "SELECT COUNT(*) AS total FROM `$table` WHERE $condition"
    );

    if (!$result) {
        return 0;
    }

    return (int) $result->fetch_assoc()['total'];
}

$today = date('Y-m-d');
$month_start = date('Y-m-01');
$previous_month_start = date('Y-m-01', strtotime('-1 month'));
$previous_month_end = date('Y-m-t', strtotime('-1 month'));
$source_filter = $_GET['sumber'] ?? 'semua';
if (!in_array($source_filter, ['semua', 'ecommerce', 'pos'], true)) {
    $source_filter = 'semua';
}
$source_condition = '1=1';
if ($source_filter === 'ecommerce') {
    $source_condition = "snapshot_alamat NOT LIKE 'Transaksi POS Kasir | %'";
} elseif ($source_filter === 'pos') {
    $source_condition = "snapshot_alamat LIKE 'Transaksi POS Kasir | %'";
}
$source_condition_p = str_replace('snapshot_alamat', 'p.snapshot_alamat', $source_condition);

$total_orders = count_table(
    $koneksi,
    'pesanan',
    "status_pesanan <> 'dibatalkan' AND $source_condition"
);

$total_customers = count_table(
    $koneksi,
    'pelanggan'
);

$total_products = count_table(
    $koneksi,
    'produk',
    "is_deleted = 0"
);

$total_returns = count_table(
    $koneksi,
    'retur_pesanan'
);

$total_orders_all = count_table(
    $koneksi,
    'pesanan',
    "snapshot_alamat NOT LIKE 'Transaksi POS Kasir | %'"
);

$total_cashier_transactions = count_table(
    $koneksi,
    'pesanan',
    "snapshot_alamat LIKE 'Transaksi POS Kasir | %'"
);

/* =========================
   TOTAL PENJUALAN
   ========================= */

$sales_result = $koneksi->query(" 
    SELECT COALESCE(SUM(grand_total), 0) AS total_penjualan
    FROM pesanan
    WHERE status_pesanan <> 'dibatalkan'
            AND $source_condition
");

$total_sales = 0;

if ($sales_result) {
    $total_sales = (float) $sales_result->fetch_assoc()['total_penjualan'];
}

/* =========================
   PENJUALAN BULAN INI
   ========================= */

$current_month_result = $koneksi->query("
    SELECT COALESCE(SUM(grand_total), 0) AS total
    FROM pesanan
    WHERE status_pesanan <> 'dibatalkan'
    AND DATE(waktu_pesanan) >= '$month_start'
    AND DATE(waktu_pesanan) <= '$today'
    AND $source_condition
");

$current_month_sales = 0;

if ($current_month_result) {
    $current_month_sales = (float) $current_month_result->fetch_assoc()['total'];
}

/* =========================
   PENJUALAN BULAN LALU
   ========================= */

$previous_month_result = $koneksi->query("
    SELECT COALESCE(SUM(grand_total), 0) AS total
    FROM pesanan
    WHERE status_pesanan <> 'dibatalkan'
    AND DATE(waktu_pesanan) BETWEEN '$previous_month_start' AND '$previous_month_end'
    AND $source_condition
");

$previous_month_sales = 0;

if ($previous_month_result) {
    $previous_month_sales = (float) $previous_month_result->fetch_assoc()['total'];
}

/* =========================
   PERSENTASE PERUBAHAN PENJUALAN
   ========================= */

$sales_growth = 0;

if ($previous_month_sales > 0) {
    $sales_growth = (($current_month_sales - $previous_month_sales) / $previous_month_sales) * 100;
}

/* =========================
   PERTUMBUHAN PELANGGAN
   ========================= */

$current_customer_result = $koneksi->query("
    SELECT COUNT(*) AS total
    FROM pelanggan
    WHERE tanggal_daftar >= '$month_start'
    AND DATE(tanggal_daftar) <= '$today'
");

$current_month_customers = 0;

if ($current_customer_result) {
    $current_month_customers = (int) $current_customer_result->fetch_assoc()['total'];
}

$previous_customer_result = $koneksi->query("
    SELECT COUNT(*) AS total
    FROM pelanggan
    WHERE DATE(tanggal_daftar) BETWEEN '$previous_month_start' AND '$previous_month_end'
");

$previous_month_customers = 0;

if ($previous_customer_result) {
    $previous_month_customers = (int) $previous_customer_result->fetch_assoc()['total'];
}

$customer_growth = 0;

if ($previous_month_customers > 0) {
    $customer_growth = (
        ($current_month_customers - $previous_month_customers)
        / $previous_month_customers
    ) * 100;
}

/* =========================
   STATUS PESANAN
   ========================= */

$status_counts = [
    'pending' => 0,
    'menunggu_verifikasi' => 0,
    'dibayar' => 0,
    'diproses' => 0,
    'dikirim' => 0,
    'selesai' => 0,
    'dibatalkan' => 0
];

$status_result = $koneksi->query("
    SELECT status_pesanan, COUNT(*) AS total
    FROM pesanan
    WHERE $source_condition
    GROUP BY status_pesanan
");

if ($status_result) {
    while ($row = $status_result->fetch_assoc()) {
        $status = $row['status_pesanan'];

        if (isset($status_counts[$status])) {
            $status_counts[$status] = (int) $row['total'];
        }
    }
}

$active_order_count =
    $status_counts['pending'] +
    $status_counts['menunggu_verifikasi'] +
    $status_counts['dibayar'] +
    $status_counts['diproses'];

$shipping_order_count = $status_counts['dikirim'];
$completed_order_count = $status_counts['selesai'];
$cancelled_order_count = $status_counts['dibatalkan'];

/* =========================
   DATA CHART 7 HARI
   ========================= */

$chart_labels = [];
$chart_values = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));

    $chart_labels[] = date('D', strtotime($date));

    $daily_query = $koneksi->query("
        SELECT COALESCE(SUM(grand_total), 0) AS total
        FROM pesanan
        WHERE DATE(waktu_pesanan) = '$date'
        AND status_pesanan <> 'dibatalkan'
                AND $source_condition
    ");

    $daily_total = 0;

    if ($daily_query) {
        $daily_total = (float) $daily_query->fetch_assoc()['total'];
    }

    $chart_values[] = $daily_total;
}

/* =========================
   DATA CHART 30 HARI
   ========================= */

$chart_30_labels = [];
$chart_30_values = [];

for ($i = 29; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));

    $chart_30_labels[] = date('d M', strtotime($date));

    $daily_query = $koneksi->query("
        SELECT COALESCE(SUM(grand_total), 0) AS total
        FROM pesanan
        WHERE DATE(waktu_pesanan) = '$date'
        AND status_pesanan <> 'dibatalkan'
        AND $source_condition
    ");

    $daily_total = 0;

    if ($daily_query) {
        $daily_total = (float) $daily_query->fetch_assoc()['total'];
    }

    $chart_30_values[] = $daily_total;
}

/* =========================
   DATA CHART 12 BULAN
   ========================= */

$chart_year_labels = [];
$chart_year_values = [];

for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));

    $chart_year_labels[] = date(
        'M Y',
        strtotime($month . '-01')
    );

    $year_month_query = $koneksi->query("
        SELECT COALESCE(SUM(grand_total), 0) AS total
        FROM pesanan
        WHERE DATE_FORMAT(waktu_pesanan, '%Y-%m') = '$month'
        AND status_pesanan <> 'dibatalkan'
        AND $source_condition
    ");

    $monthly_total = 0;

    if ($year_month_query) {
        $monthly_total = (float) $year_month_query->fetch_assoc()['total'];
    }

    $chart_year_values[] = $monthly_total;
}

/* =========================
   PESANAN TERBARU
   ========================= */

$recent_orders = $koneksi->query("
    SELECT
        p.id_pesanan,
        p.grand_total,
        p.status_pesanan,
        p.waktu_pesanan,
        pl.nama_lengkap
    FROM pesanan p
    INNER JOIN pelanggan pl
        ON pl.id_pelanggan = p.id_pelanggan
    WHERE $source_condition_p
    ORDER BY p.waktu_pesanan DESC
    LIMIT 8
");

$today_label = date('d M Y');
?>

<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Dashboard Admin | SIBROMO</title>

    <link rel="stylesheet" href="../assets/style.css?v=20260929">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="admin-body">

<div class="admin-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="admin-main">

        <header class="admin-topbar">

            <button
                class="menu-toggle"
                type="button"
                data-sidebar-open
                aria-label="Buka menu">
                ☰
            </button>

            <div>
                <span class="eyebrow">Selamat datang kembali</span>

                <h1>
                    Halo,
                    <?= e($_SESSION['admin_nama'] ?? 'Admin') ?>.
                </h1>

                <p>
                    Pantau operasional SIBROMO hari ini.
                </p>
            </div>

            <div class="topbar-actions">

                <button
                    class="icon-button"
                    type="button"
                    aria-label="Notifikasi">
                    <?= sibromo_icon('bell') ?>
                    <i></i>
                </button>

                <span class="topbar-date">
                    <?= date('l, d M Y') ?>
                </span>

            </div>

        </header>

        <section class="dashboard-heading">

            <div>

                <span class="eyebrow">
                    Ringkasan bisnis
                </span>

                <h2>
                    Dashboard overview
                </h2>

            </div>

            <a
                class="btn btn-primary dashboard-action"
                href="pesanan.php">
                + Pesanan baru
            </a>

        </section>

        <section
            class="metric-grid"
            aria-label="Ringkasan metrik">

            <article class="metric-card">

                <div class="metric-icon peach">
                    <?= sibromo_icon('receipt') ?>
                </div>

                <div>

                    <span>Total pesanan</span>

                    <strong>
                        <?= number_id($total_orders) ?>
                    </strong>

                    <small class="trend neutral">
                        <?= number_id($active_order_count) ?>
                        <em>pesanan aktif</em>
                    </small>

                </div>

            </article>

            <article class="metric-card">

                <div class="metric-icon sage">
                    <?= sibromo_icon('user') ?>
                </div>

                <div>

                    <span>Pelanggan</span>

                    <strong>
                        <?= number_id($total_customers) ?>
                    </strong>

                    <small class="<?= $customer_growth >= 0 ? 'trend up' : 'trend down' ?>">

                        <?= $customer_growth >= 0 ? '+' : '' ?>
                        <?= number_format($customer_growth, 1, ',', '.') ?>%

                        <em>
                            dari bulan lalu
                        </em>

                    </small>

                </div>

            </article>

            <article class="metric-card">

                <div class="metric-icon gold">
                    <?= sibromo_icon('chart') ?>
                </div>

                <div>

                    <span>Total penjualan</span>

                    <strong>
                        <?= rupiah($total_sales) ?>
                    </strong>

                    <small class="<?= $sales_growth >= 0 ? 'trend up' : 'trend down' ?>">

                        <?= $sales_growth >= 0 ? '+' : '' ?>
                        <?= number_format($sales_growth, 1, ',', '.') ?>%

                        <em>
                            dari bulan lalu
                        </em>

                    </small>

                </div>

            </article>

            <article class="metric-card">

                <div class="metric-icon rose">
                    <?= sibromo_icon('return') ?>
                </div>

                <div>

                    <span>Pengembalian</span>

                    <strong>
                        <?= number_id($total_returns) ?>
                    </strong>

                    <small class="trend neutral">

                        <?= number_id($total_products) ?>

                        <em>
                            produk aktif
                        </em>

                    </small>

                </div>

            </article>

        </section>

        <section class="dashboard-grid">

            <article class="panel sales-panel">

                <div class="panel-heading">

                    <div>

                        <span class="eyebrow">
                            Performa penjualan
                        </span>

                        <h3>
                            Penjualan
                        </h3>

                    </div>

                    <div class="topbar-actions">
                        <select
                            id="salesSource"
                            aria-label="Filter sumber penjualan">
                            <option value="semua" <?= $source_filter === 'semua' ? 'selected' : '' ?>>Semua sumber</option>
                            <option value="ecommerce" <?= $source_filter === 'ecommerce' ? 'selected' : '' ?>>E-commerce</option>
                            <option value="pos" <?= $source_filter === 'pos' ? 'selected' : '' ?>>POS Kasir</option>
                        </select>

                        <select
                            id="salesPeriod"
                            aria-label="Pilih periode penjualan">
                            <option value="7">7 hari terakhir</option>
                            <option value="30">30 hari terakhir</option>
                            <option value="year">12 bulan terakhir</option>
                        </select>
                    </div>

                </div>

                <div class="sales-summary">

                    <strong id="chartTotal">
                        <?= rupiah(array_sum($chart_values)) ?>
                    </strong>

                    <span>
                        Total pada periode
                    </span>

                </div>

                <div class="chart-container">

                    <canvas id="salesChart"></canvas>

                </div>

            </article>

            <article class="panel status-panel">

                <div class="panel-heading">

                    <div>

                        <span class="eyebrow">
                            Pesanan masuk
                        </span>

                        <h3>
                            Status pesanan
                        </h3>

                    </div>

                    <a
                        class="text-link"
                        href="pesanan.php">
                        Lihat semua
                    </a>

                </div>

                <div class="status-list">

                    <div>

                        <span class="status-dot pending"></span>

                        <span>
                            Menunggu diproses
                        </span>

                        <strong>
                            <?= number_id($active_order_count) ?>
                        </strong>

                    </div>

                    <div>

                        <span class="status-dot progress"></span>

                        <span>
                            Sedang dikirim
                        </span>

                        <strong>
                            <?= number_id($shipping_order_count) ?>
                        </strong>

                    </div>

                    <div>

                        <span class="status-dot done"></span>

                        <span>
                            Selesai
                        </span>

                        <strong>
                            <?= number_id($completed_order_count) ?>
                        </strong>

                    </div>

                    <div>

                        <span class="status-dot cancel"></span>

                        <span>
                            Dibatalkan
                        </span>

                        <strong>
                            <?= number_id($cancelled_order_count) ?>
                        </strong>

                    </div>

                </div>

                <div class="status-total">

                    <span>
                        Transaksi E-commerce (semua waktu)
                    </span>

                    <strong>
                        <?= number_id($total_orders_all) ?>
                    </strong>

                </div>

                <div class="status-total">

                    <span>
                        Transaksi POS Kasir (semua waktu)
                    </span>

                    <strong>
                        <?= number_id($total_cashier_transactions) ?>
                    </strong>

                </div>

            </article>

        </section>

        <section class="panel recent-panel">

            <div class="panel-heading">

                <div>

                    <span class="eyebrow">
                        Aktivitas terbaru
                    </span>

                    <h3>
                        Pesanan terbaru
                    </h3>

                </div>

                <a
                    class="text-link"
                    href="pesanan.php">
                    Lihat semua
                </a>

            </div>

            <div class="table-wrap">

                <table>

                    <thead>

                        <tr>

                            <th>ID Pesanan</th>

                            <th>Pelanggan</th>

                            <th>Waktu</th>

                            <th>Total</th>

                            <th>Status</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if (!$recent_orders || $recent_orders->num_rows === 0): ?>

                        <tr>

                            <td
                                colspan="5"
                                class="empty-state">

                                Belum ada pesanan di database.

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php while ($order = $recent_orders->fetch_assoc()): ?>

                            <tr>

                                <td>

                                    <strong>
                                        <?= e($order['id_pesanan']) ?>
                                    </strong>

                                </td>

                                <td>
                                    <?= e($order['nama_lengkap']) ?>
                                </td>

                                <td>

                                    <?= date(
                                        'd M Y, H:i',
                                        strtotime($order['waktu_pesanan'])
                                    ) ?>

                                </td>

                                <td>

                                    <strong>
                                        <?= rupiah(
                                            (float) $order['grand_total']
                                        ) ?>
                                    </strong>

                                </td>

                                <td>

                                    <span
                                        class="order-status status-<?= e($order['status_pesanan']) ?>">

                                        <?= e(
                                            status_label(
                                                $order['status_pesanan']
                                            )
                                        ) ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

<script>

document
    .querySelectorAll('[data-sidebar-open]')
    .forEach(function (button) {

        button.addEventListener('click', function () {

            document.body.classList.add('sidebar-open');

        });

    });

document
    .querySelectorAll('[data-sidebar-close]')
    .forEach(function (button) {

        button.addEventListener('click', function () {

            document.body.classList.remove('sidebar-open');

        });

    });

const chartData = {

    seven: {
        labels: <?= json_encode($chart_labels) ?>,
        values: <?= json_encode($chart_values) ?>
    },

    thirty: {
        labels: <?= json_encode($chart_30_labels) ?>,
        values: <?= json_encode($chart_30_values) ?>
    },

    year: {
        labels: <?= json_encode($chart_year_labels) ?>,
        values: <?= json_encode($chart_year_values) ?>
    }

};

const chartCanvas = document.getElementById('salesChart');

const chartTotal = document.getElementById('chartTotal');

const salesPeriod = document.getElementById('salesPeriod');
const salesSource = document.getElementById('salesSource');

salesSource.addEventListener(
    'change',
    function () {
        window.location.href = 'dashboard.php?sumber=' + encodeURIComponent(this.value);
    }
);

function formatRupiah(value) {

    return 'Rp' + Number(value).toLocaleString(
        'id-ID',
        {
            maximumFractionDigits: 0
        }
    );

}

function updateChartTotal(values) {

    const total = values.reduce(
        function (sum, value) {
            return sum + Number(value);
        },
        0
    );

    chartTotal.textContent = formatRupiah(total);

}

const salesChart = new Chart(
    chartCanvas,
    {

        type: 'bar',

        data: {

            labels: chartData.seven.labels,

            datasets: [

                {

                    label: 'Penjualan',

                    data: chartData.seven.values,

                    borderWidth: 0,

                    borderRadius: 8,

                    borderSkipped: false

                }

            ]

        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

            interaction: {

                intersect: false,

                mode: 'index'

            },

            plugins: {

                legend: {

                    display: false

                },

                tooltip: {

                    callbacks: {

                        label: function(context) {

                            return ' ' + formatRupiah(
                                context.raw
                            );

                        }

                    }

                }

            },

            scales: {

                y: {

                    beginAtZero: true,

                    ticks: {

                        callback: function(value) {

                            if (value >= 1000000) {

                                return 'Rp' +
                                    (value / 1000000)
                                    .toLocaleString('id-ID')
                                    + ' jt';

                            }

                            if (value >= 1000) {

                                return 'Rp' +
                                    (value / 1000)
                                    .toLocaleString('id-ID')
                                    + ' rb';

                            }

                            return 'Rp' +
                                Number(value)
                                .toLocaleString('id-ID');

                        }

                    },

                    grid: {

                        drawBorder: false

                    }

                },

                x: {

                    grid: {

                        display: false

                    }

                }

            }

        }

    }
);

salesPeriod.addEventListener(
    'change',
    function () {

        let selectedData;

        if (this.value === '30') {

            selectedData = chartData.thirty;

        } else if (this.value === 'year') {

            selectedData = chartData.year;

        } else {

            selectedData = chartData.seven;

        }

        salesChart.data.labels = selectedData.labels;

        salesChart.data.datasets[0].data =
            selectedData.values;

        salesChart.update();

        updateChartTotal(
            selectedData.values
        );

    }
);

updateChartTotal(
    chartData.seven.values
);

</script>

</body>
</html>
```
