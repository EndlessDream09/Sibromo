<?php
require_once __DIR__ . '/_module_helpers.php';

$active_page = 'analitik';

$period = $_GET['periode'] ?? 'harian';
$source_filter = $_GET['sumber'] ?? 'semua';

if (!in_array($source_filter, ['semua', 'ecommerce', 'pos'], true)) {
    $source_filter = 'semua';
}

$source_labels = [
    'semua' => 'Semua sumber',
    'ecommerce' => 'E-commerce',
    'pos' => 'POS Kasir'
];
$source_label = $source_labels[$source_filter];
$source_condition = '1=1';
if ($source_filter === 'ecommerce') {
    $source_condition = "snapshot_alamat NOT LIKE 'Transaksi POS Kasir | %'";
} elseif ($source_filter === 'pos') {
    $source_condition = "snapshot_alamat LIKE 'Transaksi POS Kasir | %'";
}
$source_condition_p = str_replace('snapshot_alamat', 'p.snapshot_alamat', $source_condition);

$allowed_periods = [
    'harian',
    'mingguan',
    'bulanan',
    'tahunan'
];

if (!in_array($period, $allowed_periods, true)) {
    $period = 'harian';
}

$today = date('Y-m-d');

switch ($period) {
    case 'mingguan':
        $period_start = date('Y-m-d', strtotime('monday this week'));
        $period_end = date('Y-m-d', strtotime('sunday this week'));
        $period_label = 'Mingguan';
        break;

    case 'bulanan':
        $period_start = date('Y-m-01');
        $period_end = date('Y-m-t');
        $period_label = 'Bulanan';
        break;

    case 'tahunan':
        $period_start = date('Y-01-01');
        $period_end = date('Y-12-31');
        $period_label = 'Tahunan';
        break;

    default:
        $period_start = $today;
        $period_end = $today;
        $period_label = 'Harian';
        break;
}

$sales = $koneksi->query("
    SELECT 
        COUNT(*) AS orders,
        COALESCE(SUM(grand_total), 0) AS revenue
    FROM pesanan
        WHERE status_pesanan <> 'dibatalkan'
            AND $source_condition
")->fetch_assoc();

$customers = (int) $koneksi->query("
    SELECT COUNT(*) AS total
    FROM pelanggan
")->fetch_assoc()['total'];

$products = (int) $koneksi->query("
    SELECT COUNT(*) AS total
    FROM produk
    WHERE is_deleted = 0
")->fetch_assoc()['total'];

$best_products = $koneksi->query("
    SELECT
        d.nama_produk_snapshot,
        SUM(d.qty) AS total_qty,
        SUM(d.qty * d.harga_snapshot) AS total_sales
    FROM detail_pesanan d
    INNER JOIN pesanan p
        ON p.id_pesanan = d.id_pesanan
    WHERE p.status_pesanan <> 'dibatalkan'
            AND $source_condition_p
    GROUP BY d.id_produk, d.nama_produk_snapshot
    ORDER BY total_qty DESC
    LIMIT 8
")->fetch_all(MYSQLI_ASSOC);

$sales_status = $koneksi->query("
    SELECT
        status_pesanan,
        COUNT(*) AS total
    FROM pesanan
    WHERE $source_condition
    GROUP BY status_pesanan
    ORDER BY total DESC
")->fetch_all(MYSQLI_ASSOC);

$daily_sales = $koneksi->query("
    SELECT
        DATE(waktu_pesanan) AS tanggal,
        COUNT(*) AS total_order,
        COALESCE(SUM(grand_total), 0) AS total_sales
    FROM pesanan
    WHERE status_pesanan <> 'dibatalkan'
            AND $source_condition
    GROUP BY DATE(waktu_pesanan)
    ORDER BY tanggal DESC
    LIMIT 7
")->fetch_all(MYSQLI_ASSOC);

$chart_daily = array_reverse($daily_sales);

$chart_dates = [];
$chart_sales = [];
$chart_orders = [];

foreach ($chart_daily as $day) {
    $chart_dates[] = date('d M', strtotime($day['tanggal']));
    $chart_sales[] = (float) $day['total_sales'];
    $chart_orders[] = (int) $day['total_order'];
}

$chart_products = [];
$chart_product_qty = [];

foreach ($best_products as $product) {
    $chart_products[] = $product['nama_produk_snapshot'];
    $chart_product_qty[] = (int) $product['total_qty'];
}

$financial_query = $koneksi->prepare("
    SELECT
        id_pesanan,
        waktu_pesanan,
        id_pelanggan,
        status_pesanan,
                grand_total,
                snapshot_alamat
    FROM pesanan
    WHERE status_pesanan <> 'dibatalkan'
      AND DATE(waktu_pesanan) BETWEEN ? AND ?
            AND $source_condition
    ORDER BY waktu_pesanan DESC
");

$financial_query->bind_param(
    'ss',
    $period_start,
    $period_end
);

$financial_query->execute();

$financial_report = $financial_query
    ->get_result()
    ->fetch_all(MYSQLI_ASSOC);

$financial_total_orders = count($financial_report);

$financial_total_sales = 0;

foreach ($financial_report as $finance) {
    $financial_total_sales += (float) $finance['grand_total'];
}

$financial_average = $financial_total_orders > 0
    ? $financial_total_sales / $financial_total_orders
    : 0;

if (isset($_GET['export']) && $_GET['export'] === 'xls') {

    $export_date = date('Y-m-d');

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');

    header(
        'Content-Disposition: attachment; filename="laporan-keuangan-sibromo-' .
        $period .
        '-' .
        $export_date .
        '.xls"'
    );

    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF";
    ?>

    <!DOCTYPE html>
    <html lang="id">

    <head>

        <meta charset="UTF-8">

        <title>
            Laporan Keuangan SIBROMO
        </title>

        <style>

            body {
                font-family: Arial, Helvetica, sans-serif;
                font-size: 11pt;
                color: #222222;
            }

            table {
                width: 100%;
                border-collapse: collapse;
            }

            th,
            td {
                border: 1px solid #222222;
                padding: 8px 10px;
                vertical-align: middle;
            }

            .title {
                font-size: 18pt;
                font-weight: bold;
                text-align: center;
                padding: 12px;
                border: 0;
            }

            .subtitle {
                text-align: center;
                padding: 5px;
                border: 0;
            }

            .header {
                background: #70ad47;
                color: #ffffff;
                font-weight: bold;
                text-align: center;
            }

            .total {
                background: #e2f0d9;
                font-weight: bold;
            }

            .currency {
                text-align: right;
                white-space: nowrap;
            }

            .number {
                text-align: center;
            }

            .status {
                text-align: center;
            }

        </style>

    </head>

    <body>

        <table>

            <tr>
                <td colspan="7" class="title">
                    LAPORAN KEUANGAN SIBROMO
                </td>
            </tr>

            <tr>
                <td colspan="7" class="subtitle">
                    Sistem Informasi Kopi Bromo
                </td>
            </tr>

            <tr>
                <td colspan="7" class="subtitle">
                    Periode <?= $period_label ?>
                    :
                    <?= date('d-m-Y', strtotime($period_start)) ?>
                    s/d
                    <?= date('d-m-Y', strtotime($period_end)) ?>
                    · Sumber: <?= htmlspecialchars($source_label, ENT_QUOTES, 'UTF-8') ?>
                </td>
            </tr>

            <tr>
                <td colspan="7" class="subtitle">
                    Dicetak:
                    <?= date('d-m-Y H:i') ?>
                </td>
            </tr>

            <tr>
                <td colspan="7"></td>
            </tr>

            <tr class="header">

                <th>No.</th>

                <th>ID Pesanan</th>

                <th>Waktu</th>

                <th>ID Pelanggan</th>

                <th>Sumber</th>

                <th>Status</th>

                <th>Total</th>

            </tr>

            <?php if ($financial_report): ?>

                <?php foreach ($financial_report as $index => $finance): ?>

                    <tr>

                        <td class="number">
                            <?= $index + 1 ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $finance['id_pesanan'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td>
                            <?= date(
                                'd-m-Y H:i',
                                strtotime($finance['waktu_pesanan'])
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                (string) $finance['id_pelanggan'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td>
                            <?= strpos($finance['snapshot_alamat'], 'Transaksi POS Kasir | ') === 0 ? 'POS Kasir' : 'E-commerce' ?>
                        </td>

                        <td class="status">
                            <?= htmlspecialchars(
                                admin_status_label(
                                    $finance['status_pesanan']
                                ),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td class="currency">
                            Rp<?= number_format(
                                (float) $finance['grand_total'],
                                0,
                                ',',
                                '.'
                            ) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>

                    <td
                        colspan="7"
                        class="number"
                    >
                        Tidak ada transaksi pada periode ini.
                    </td>

                </tr>

            <?php endif; ?>

            <tr class="total">

                <td colspan="5">
                    TOTAL
                </td>

                <td class="number">
                    <?= $financial_total_orders ?>
                    transaksi
                </td>

                <td class="currency">
                    Rp<?= number_format(
                        $financial_total_sales,
                        0,
                        ',',
                        '.'
                    ) ?>
                </td>

            </tr>

        </table>

        <br>
        <br>

        <table>

            <tr class="header">

                <th colspan="2">
                    RINGKASAN KEUANGAN
                </th>

            </tr>

            <tr>

                <td>
                    Periode
                </td>

                <td>
                    <?= $period_label ?>
                </td>

            </tr>

            <tr>

                <td>
                    Total Transaksi
                </td>

                <td class="number">
                    <?= $financial_total_orders ?>
                </td>

            </tr>

            <tr>

                <td>
                    Total Penjualan
                </td>

                <td class="currency">
                    Rp<?= number_format(
                        $financial_total_sales,
                        0,
                        ',',
                        '.'
                    ) ?>
                </td>

            </tr>

            <tr>

                <td>
                    Rata-rata Transaksi
                </td>

                <td class="currency">
                    Rp<?= number_format(
                        $financial_average,
                        0,
                        ',',
                        '.'
                    ) ?>
                </td>

            </tr>

        </table>

    </body>

    </html>

    <?php

    exit;
}

?>
<!doctype html>

<html lang="id">

<head>

    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>
        Analitik | Dashboard Admin SIBROMO
    </title>

    <link
        rel="stylesheet"
        href="../assets/style.css"
    >

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>

        .analytics-chart-grid {
            display: grid;
            grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr);
            gap: 14px;
            margin-bottom: 14px;
        }

        .analytics-chart-panel {
            background: #fffdfb;
            border: 1px solid #eadfd7;
            border-radius: 12px;
            padding: 16px;
            min-width: 0;
        }

        .analytics-chart-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 14px;
        }

        .analytics-chart-header .eyebrow {
            display: block;
            margin-bottom: 5px;
        }

        .analytics-chart-header h2 {
            margin: 0;
        }

        .analytics-chart-header p {
            margin: 5px 0 0;
            color: #8a7c73;
            font-size: 12px;
        }

        .chart-container {
            position: relative;
            width: 100%;
            height: 300px;
        }

        .chart-container.chart-small {
            height: 300px;
        }

        .chart-empty {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #8a7c73;
            font-size: 13px;
            border: 1px dashed #e5d8cf;
            border-radius: 8px;
        }

        .analytics-status-list {
            display: flex;
            flex-direction: column;
        }

        .analytics-status-list > div {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #eee3dc;
        }

        .analytics-status-list > div:last-child {
            border-bottom: 0;
        }

        .analytics-status-list span {
            color: #6f625b;
            font-size: 13px;
        }

        .analytics-status-list strong {
            color: #382d28;
            font-size: 13px;
        }

        .analytics-summary {
            margin-bottom: 14px;
        }

        .module-table-panel {
            min-width: 0;
        }

        .financial-section {
            margin-top: 14px;
        }

        .financial-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 15px;
        }

        .financial-header > div {
            min-width: 0;
        }

        .financial-header h2 {
            margin-bottom: 5px;
        }

        .financial-header p {
            margin: 0;
            color: #8a7c73;
            font-size: 12px;
        }

        .financial-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .financial-actions form {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .financial-filter {
            height: 38px;
            padding: 0 12px;
            border: 1px solid #ded3cc;
            border-radius: 8px;
            background: #fffdfb;
            color: #4f433d;
            font-family: inherit;
            font-size: 12px;
            cursor: pointer;
            outline: none;
        }

        .financial-filter:focus {
            border-color: #8b5e3c;
        }

        .financial-export {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 38px;
            padding: 0 14px;
            border-radius: 8px;
            background: #70ad47;
            color: #ffffff;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            transition: .2s ease;
        }

        .financial-export:hover {
            background: #5f983a;
            color: #ffffff;
            transform: translateY(-1px);
        }

        .financial-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 14px;
        }

        .financial-summary-card {
            background: #fffdfb;
            border: 1px solid #eadfd7;
            border-radius: 10px;
            padding: 14px;
        }

        .financial-summary-card span {
            display: block;
            color: #8a7c73;
            font-size: 11px;
            margin-bottom: 6px;
        }

        .financial-summary-card strong {
            display: block;
            color: #382d28;
            font-size: 18px;
        }

        .financial-table-wrap {
            overflow-x: auto;
        }

        .financial-table {
            width: 100%;
            min-width: 700px;
            border-collapse: collapse;
        }

        .financial-table th,
        .financial-table td {
            border: 1px solid #ded3cc;
            padding: 11px 12px;
            text-align: left;
        }

        .financial-table thead th {
            background: #70ad47;
            color: #ffffff;
            font-size: 12px;
            font-weight: 700;
        }

        .financial-table tbody td {
            background: #fffdfb;
            color: #5f5149;
            font-size: 12px;
        }

        .financial-table tbody tr:hover td {
            background: #f8f4ef;
        }

        .financial-table .text-center {
            text-align: center;
        }

        .financial-table .text-right {
            text-align: right;
        }

        .financial-table tfoot td {
            background: #e2f0d9;
            border: 1px solid #a9c59a;
            color: #33472a;
            font-weight: 700;
            font-size: 12px;
        }

        .financial-empty {
            text-align: center !important;
            padding: 25px !important;
            color: #8a7c73 !important;
        }

        .transaction-count {
            display: inline-flex;
            align-items: center;
            margin-top: 8px;
            padding: 4px 8px;
            border-radius: 20px;
            background: #f4ebe4;
            color: #79543b;
            font-size: 10px;
            font-weight: 600;
        }

        @media (max-width: 1024px) {

            .analytics-chart-grid {
                grid-template-columns: 1fr;
            }

            .chart-container {
                height: 280px;
            }

        }

        @media (max-width: 700px) {

            .financial-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .financial-actions {
                width: 100%;
            }

            .financial-actions form {
                flex: 1;
                flex-wrap: wrap;
            }

            .financial-filter {
                flex: 1;
            }

            .financial-export {
                flex: 1;
            }

            .financial-summary {
                grid-template-columns: 1fr;
            }

        }

        @media (max-width: 640px) {

            .analytics-chart-panel {
                padding: 13px;
                border-radius: 10px;
            }

            .analytics-chart-header {
                margin-bottom: 10px;
            }

            .analytics-chart-header h2 {
                font-size: 18px;
            }

            .analytics-chart-header p {
                font-size: 11px;
            }

            .chart-container,
            .chart-container.chart-small {
                height: 240px;
            }

        }

    </style>

</head>

<body class="admin-body">

<div class="admin-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="admin-main module-main">

        <header class="admin-topbar">

            <button
                class="menu-toggle"
                type="button"
                data-sidebar-open
                aria-label="Buka menu"
            >
                ☰
            </button>

            <div>

                <span class="eyebrow">
                    Data dan insight
                </span>

                <h1>
                    Analitik &amp; statistik
                </h1>

                <p>
                    Ringkasan performa berdasarkan data operasional SIBROMO.
                    Sumber aktif: <?= admin_e($source_label) ?>.
                </p>

            </div>

        </header>

        <div class="notice module-notice">
            Laporan pengunjung belum tersedia karena database saat ini belum memiliki tabel pencatatan visitor.
        </div>

        <section class="analytics-summary">

            <div>

                <span>
                    Total penjualan
                </span>

                <strong>
                    <?= admin_rupiah(
                        (float) $sales['revenue']
                    ) ?>
                </strong>

                <small>
                    <?= (int) $sales['orders'] ?>
                    pesanan selesai/proses
                </small>

            </div>

            <div>

                <span>
                    Total pelanggan
                </span>

                <strong>
                    <?= $customers ?>
                </strong>

                <small>
                    Data pelanggan terdaftar
                </small>

            </div>

            <div>

                <span>
                    Produk aktif
                </span>

                <strong>
                    <?= $products ?>
                </strong>

                <small>
                    Produk di katalog
                </small>

            </div>

            <div>

                <span>
                    Rata-rata pesanan
                </span>

                <strong>

                    <?= $sales['orders']
                        ? admin_rupiah(
                            (float) $sales['revenue'] /
                            (int) $sales['orders']
                        )
                        : 'Rp0'
                    ?>

                </strong>

                <small>
                    Nilai per pesanan
                </small>

            </div>

        </section>

        <section class="analytics-chart-grid">

            <div class="analytics-chart-panel">

                <div class="analytics-chart-header">

                    <div>

                        <span class="eyebrow">
                            Tren waktu
                        </span>

                        <h2>
                            Tren penjualan
                        </h2>

                        <p>
                            Pergerakan nilai penjualan selama 7 hari terakhir.
                        </p>

                    </div>

                </div>

                <div class="chart-container">

                    <?php if ($chart_daily): ?>

                        <canvas id="salesLineChart"></canvas>

                    <?php else: ?>

                        <div class="chart-empty">
                            Belum ada data penjualan untuk ditampilkan.
                        </div>

                    <?php endif; ?>

                </div>

            </div>

            <div class="analytics-chart-panel">

                <div class="analytics-chart-header">

                    <div>

                        <span class="eyebrow">
                            Produk
                        </span>

                        <h2>
                            Produk terlaris
                        </h2>

                        <p>
                            Jumlah item yang terjual.
                        </p>

                    </div>

                </div>

                <div class="chart-container chart-small">

                    <?php if ($best_products): ?>

                        <canvas id="productBarChart"></canvas>

                    <?php else: ?>

                        <div class="chart-empty">
                            Belum ada data produk terjual.
                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </section>

        <section class="analytics-grid">

            <div class="panel module-table-panel">

                <div class="module-heading">

                    <div>

                        <span class="eyebrow">
                            Konversi produk
                        </span>

                        <h2>
                            Laporan produk terlaris
                        </h2>

                    </div>

                </div>

                <div class="table-wrap">

                    <table class="module-table">

                        <thead>

                            <tr>
                                <th>Peringkat</th>
                                <th>Produk</th>
                                <th>Terjual</th>
                                <th>Nilai penjualan</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $best_products
                                as $index => $product
                            ): ?>

                                <tr>

                                    <td>

                                        <span class="rank-number">
                                            <?= $index + 1 ?>
                                        </span>

                                    </td>

                                    <td>

                                        <strong>
                                            <?= admin_e(
                                                $product[
                                                    'nama_produk_snapshot'
                                                ]
                                            ) ?>
                                        </strong>

                                    </td>

                                    <td>
                                        <?= (int) $product['total_qty'] ?>
                                        item
                                    </td>

                                    <td>

                                        <?= admin_rupiah(
                                            (float)
                                            $product['total_sales']
                                        ) ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            <?php if (!$best_products): ?>

                                <tr>

                                    <td
                                        colspan="4"
                                        class="empty-state"
                                    >
                                        Belum ada detail penjualan.
                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

            <div class="panel module-table-panel">

                <div class="module-heading">

                    <div>

                        <span class="eyebrow">
                            Distribusi transaksi
                        </span>

                        <h2>
                            Status penjualan
                        </h2>

                    </div>

                </div>

                <div class="analytics-status-list">

                    <?php foreach (
                        $sales_status
                        as $status
                    ): ?>

                        <div>

                            <span>

                                <?= admin_e(
                                    admin_status_label(
                                        $status['status_pesanan']
                                    )
                                ) ?>

                            </span>

                            <strong>
                                <?= (int) $status['total'] ?>
                            </strong>

                        </div>

                    <?php endforeach; ?>

                    <?php if (!$sales_status): ?>

                        <p class="muted">
                            Belum ada data pesanan.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </section>

        <section class="panel module-table-panel">

            <div class="module-heading">

                <div>

                    <span class="eyebrow">
                        Tren waktu
                    </span>

                    <h2>
                        Laporan penjualan harian
                    </h2>

                </div>

            </div>

            <div class="table-wrap">

                <table class="module-table">

                    <thead>

                        <tr>
                            <th>Tanggal</th>
                            <th>Total pesanan</th>
                            <th>Penjualan</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($daily_sales as $day): ?>

                            <tr>

                                <td>
                                    <?= date(
                                        'd M Y',
                                        strtotime(
                                            $day['tanggal']
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <?= (int)
                                        $day['total_order'] ?>
                                </td>

                                <td>

                                    <strong>

                                        <?= admin_rupiah(
                                            (float)
                                            $day['total_sales']
                                        ) ?>

                                    </strong>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (!$daily_sales): ?>

                            <tr>

                                <td
                                    colspan="3"
                                    class="empty-state"
                                >
                                    Belum ada data penjualan harian.
                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <section class="financial-section">

            <div class="panel module-table-panel">

                <div class="financial-header">

                    <div>

                        <span class="eyebrow">
                            Keuangan
                        </span>

                        <h2>
                            Laporan transaksi
                        </h2>

                        <p>
                            Menampilkan transaksi sesuai periode dan sumber yang dipilih.
                        </p>

                        <span class="transaction-count">

                            <?= $financial_total_orders ?>
                            transaksi
                            &nbsp;•&nbsp;
                            <?= $period_label ?>
                            &nbsp;•&nbsp;
                            <?= admin_e($source_label) ?>

                        </span>

                    </div>

                    <div class="financial-actions">

                        <form
                            method="get"
                            action="analitik.php"
                            id="periodForm"
                        >

                            <select
                                name="periode"
                                class="financial-filter"
                                onchange="this.form.submit()"
                            >

                                <option
                                    value="harian"
                                    <?= $period === 'harian'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    Harian
                                </option>

                                <option
                                    value="mingguan"
                                    <?= $period === 'mingguan'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    Mingguan
                                </option>

                                <option
                                    value="bulanan"
                                    <?= $period === 'bulanan'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    Bulanan
                                </option>

                                <option
                                    value="tahunan"
                                    <?= $period === 'tahunan'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    Tahunan
                                </option>

                            </select>

                            <select
                                name="sumber"
                                class="financial-filter"
                                aria-label="Filter sumber penjualan"
                                onchange="this.form.submit()"
                            >
                                <option value="semua" <?= $source_filter === 'semua' ? 'selected' : '' ?>>Semua sumber</option>
                                <option value="ecommerce" <?= $source_filter === 'ecommerce' ? 'selected' : '' ?>>E-commerce</option>
                                <option value="pos" <?= $source_filter === 'pos' ? 'selected' : '' ?>>POS Kasir</option>
                            </select>

                        </form>

                        <a
                            href="analitik.php?periode=<?= urlencode(
                                $period
                            ) ?>&sumber=<?= urlencode($source_filter) ?>&export=xls"
                            class="financial-export"
                        >
                            Export Excel (.xls)
                        </a>

                    </div>

                </div>

                <div class="financial-summary">

                    <div class="financial-summary-card">

                        <span>
                            Total transaksi
                        </span>

                        <strong>
                            <?= $financial_total_orders ?>
                        </strong>

                    </div>

                    <div class="financial-summary-card">

                        <span>
                            Total penjualan
                        </span>

                        <strong>
                            <?= admin_rupiah(
                                $financial_total_sales
                            ) ?>
                        </strong>

                    </div>

                    <div class="financial-summary-card">

                        <span>
                            Rata-rata transaksi
                        </span>

                        <strong>
                            <?= admin_rupiah(
                                $financial_average
                            ) ?>
                        </strong>

                    </div>

                </div>

                <div class="financial-table-wrap">

                    <table class="financial-table">

                        <thead>

                            <tr>

                                <th>
                                    No.
                                </th>

                                <th>
                                    ID Pesanan
                                </th>

                                <th>
                                    Waktu
                                </th>

                                <th>
                                    ID Pelanggan
                                </th>

                                <th>
                                    Sumber
                                </th>

                                <th>
                                    Status
                                </th>

                                <th>
                                    Total
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php if ($financial_report): ?>

                                <?php foreach (
                                    $financial_report
                                    as $index => $finance
                                ): ?>

                                    <tr>

                                        <td class="text-center">

                                            <?= $index + 1 ?>

                                        </td>

                                        <td>

                                            <strong>

                                                <?= admin_e(
                                                    $finance[
                                                        'id_pesanan'
                                                    ]
                                                ) ?>

                                            </strong>

                                        </td>

                                        <td>

                                            <?= date(
                                                'd M Y H:i',
                                                strtotime(
                                                    $finance[
                                                        'waktu_pesanan'
                                                    ]
                                                )
                                            ) ?>

                                        </td>

                                        <td>

                                            <?= admin_e(
                                                (string)
                                                $finance[
                                                    'id_pelanggan'
                                                ]
                                            ) ?>

                                        </td>

                                        <td>
                                            <?= strpos($finance['snapshot_alamat'], 'Transaksi POS Kasir | ') === 0 ? 'POS Kasir' : 'E-commerce' ?>
                                        </td>

                                        <td class="text-center">

                                            <?= admin_e(
                                                admin_status_label(
                                                    $finance[
                                                        'status_pesanan'
                                                    ]
                                                )
                                            ) ?>

                                        </td>

                                        <td class="text-right">

                                            <strong>

                                                <?= admin_rupiah(
                                                    (float)
                                                    $finance[
                                                        'grand_total'
                                                    ]
                                                ) ?>

                                            </strong>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>

                                    <td
                                        colspan="7"
                                        class="financial-empty"
                                    >
                                        Tidak ada transaksi pada periode
                                        <?= strtolower(
                                            $period_label
                                        ) ?> ini.
                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                        <tfoot>

                            <tr>

                                <td colspan="5">
                                    TOTAL
                                </td>

                                <td class="text-center">

                                    <?= $financial_total_orders ?>
                                    transaksi

                                </td>

                                <td class="text-right">

                                    <?= admin_rupiah(
                                        $financial_total_sales
                                    ) ?>

                                </td>

                            </tr>

                        </tfoot>

                    </table>

                </div>

            </div>

        </section>

    </main>

</div>

<script>

document
    .querySelectorAll('[data-sidebar-open]')
    .forEach(function (button) {

        button.addEventListener(
            'click',
            function () {

                document.body.classList.add(
                    'sidebar-open'
                );

            }
        );

    });

document
    .querySelectorAll('[data-sidebar-close]')
    .forEach(function (button) {

        button.addEventListener(
            'click',
            function () {

                document.body.classList.remove(
                    'sidebar-open'
                );

            }
        );

    });

const chartDates =
    <?= json_encode(
        $chart_dates,
        JSON_UNESCAPED_UNICODE
    ) ?>;

const chartSales =
    <?= json_encode($chart_sales) ?>;

const chartOrders =
    <?= json_encode($chart_orders) ?>;

const chartProducts =
    <?= json_encode(
        $chart_products,
        JSON_UNESCAPED_UNICODE
    ) ?>;

const chartProductQty =
    <?= json_encode($chart_product_qty) ?>;

function formatRupiah(value) {

    return new Intl.NumberFormat(
        'id-ID',
        {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        }
    ).format(value);

}

const lineCanvas =
    document.getElementById(
        'salesLineChart'
    );

if (lineCanvas) {

    new Chart(
        lineCanvas,
        {

            type: 'line',

            data: {

                labels: chartDates,

                datasets: [

                    {

                        label: 'Penjualan',

                        data: chartSales,

                        borderColor: '#8b5e3c',

                        backgroundColor:
                            'rgba(139, 94, 60, 0.10)',

                        borderWidth: 2,

                        pointRadius: 4,

                        pointHoverRadius: 6,

                        pointBackgroundColor:
                            '#8b5e3c',

                        pointBorderColor:
                            '#ffffff',

                        pointBorderWidth: 2,

                        tension: 0.35,

                        fill: true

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

                            label:
                                function (context) {

                                    return 'Penjualan: ' +
                                        formatRupiah(
                                            context.parsed.y
                                        );

                                },

                            afterLabel:
                                function (context) {

                                    const index =
                                        context.dataIndex;

                                    return 'Pesanan: ' +
                                        chartOrders[
                                            index
                                        ];

                                }

                        }

                    }

                },

                scales: {

                    x: {

                        grid: {

                            display: false

                        },

                        ticks: {

                            color: '#8a7c73',

                            font: {

                                size: 11

                            }

                        }

                    },

                    y: {

                        beginAtZero: true,

                        grid: {

                            color:
                                'rgba(100, 80, 70, 0.08)'

                        },

                        ticks: {

                            color: '#8a7c73',

                            font: {

                                size: 11

                            },

                            callback:
                                function (value) {

                                    return 'Rp' +
                                        Number(value)
                                            .toLocaleString(
                                                'id-ID'
                                            );

                                }

                        }

                    }

                }

            }

        }
    );

}

const barCanvas =
    document.getElementById(
        'productBarChart'
    );

if (barCanvas) {

    new Chart(
        barCanvas,
        {

            type: 'bar',

            data: {

                labels: chartProducts,

                datasets: [

                    {

                        label: 'Terjual',

                        data: chartProductQty,

                        backgroundColor:
                            'rgba(139, 94, 60, 0.78)',

                        borderColor:
                            '#8b5e3c',

                        borderWidth: 1,

                        borderRadius: 5,

                        maxBarThickness: 34

                    }

                ]

            },

            options: {

                indexAxis: 'y',

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {

                        display: false

                    },

                    tooltip: {

                        callbacks: {

                            label:
                                function (context) {

                                    return 'Terjual: ' +
                                        context.parsed.x +
                                        ' item';

                                }

                        }

                    }

                },

                scales: {

                    x: {

                        beginAtZero: true,

                        ticks: {

                            precision: 0,

                            color: '#8a7c73',

                            font: {

                                size: 11

                            }

                        },

                        grid: {

                            color:
                                'rgba(100, 80, 70, 0.08)'

                        }

                    },

                    y: {

                        grid: {

                            display: false

                        },

                        ticks: {

                            color: '#5f5149',

                            font: {

                                size: 10

                            },

                            callback:
                                function (value) {

                                    const label =
                                        this.getLabelForValue(
                                            value
                                        );

                                    if (
                                        label.length > 20
                                    ) {

                                        return label.substring(
                                            0,
                                            20
                                        ) + '...';

                                    }

                                    return label;

                                }

                        }

                    }

                }

            }

        }
    );

}

</script>

</body>

</html>