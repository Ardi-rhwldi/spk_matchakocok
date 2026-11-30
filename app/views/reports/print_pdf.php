<?php
// app/views/reports/print_pdf.php
if (!defined('APP_NAME')) exit;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keputusan SPK ELECTRE - <?= htmlspecialchars($run['nama_analisis']) ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11pt;
            line-height: 1.45;
            color: #111;
            background: #fff;
            padding: 20px;
            max-width: 960px;
            margin: 0 auto;
        }
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f0f5f0;
            border: 1px solid #c8ddc9;
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .btn {
            display: inline-block;
            padding: 8px 16px;
            font-size: 10pt;
            font-weight: bold;
            border-radius: 5px;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .btn-print {
            background: #3a5a3c;
            color: #fff;
        }
        .btn-back {
            background: #fff;
            color: #333;
            border-color: #ccc;
        }
        .kop-surat {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .kop-surat h2 {
            font-size: 15pt;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .kop-surat p {
            font-size: 10pt;
            color: #333;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 16px;
            font-size: 10pt;
        }
        .meta-table td {
            padding: 3px 6px;
        }
        .highlight-box {
            border: 1.5px solid #3a5a3c;
            background: #f7fbf7;
            border-radius: 6px;
            padding: 14px 16px;
            margin-bottom: 18px;
        }
        .highlight-title {
            font-size: 9.5pt;
            font-weight: bold;
            color: #3a5a3c;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .highlight-main {
            font-size: 13pt;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .highlight-sub {
            font-size: 9.5pt;
            color: #333;
            margin-bottom: 8px;
        }
        .highlight-reason {
            font-size: 9.5pt;
            border-top: 1px solid #c8ddc9;
            padding-top: 8px;
            color: #222;
        }
        table.report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
            margin-bottom: 28px;
        }
        table.report-table th,
        table.report-table td {
            border: 1px solid #444;
            padding: 6px 8px;
            vertical-align: top;
        }
        table.report-table th {
            background: #eaeaea;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            font-size: 8.5pt;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .fw-bold { font-weight: bold; }
        .rank-1-row { background: #fdf9ec; }
        .reason-text {
            font-size: 8.5pt;
            color: #444;
            margin-top: 3px;
            font-weight: normal;
        }
        .signature-grid {
            width: 100%;
            margin-top: 36px;
            page-break-inside: avoid;
        }
        .signature-grid td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 10pt;
        }
        .sig-space {
            height: 65px;
        }
        @media print {
            body { padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<div class="toolbar no-print">
    <div>
        <strong>Pratinjau Cetak Laporan PDF</strong>
        <span style="font-size: 9.5pt; color: #555; margin-left: 8px;">Pilih <em>"Save as PDF" / "Simpan sebagai PDF"</em> pada tujuan printer.</span>
    </div>
    <div style="display: flex; gap: 8px;">
        <a href="<?= BASE_URL ?>/?page=reports&run_id=<?= $run['id'] ?>" class="btn btn-back">&larr; Kembali ke Laporan</a>
        <button type="button" onclick="window.print()" class="btn btn-print">Cetak / Simpan PDF</button>
    </div>
</div>

<div class="kop-surat">
    <h2>MATCHA KOCOK CIDAHU</h2>
    <p><strong>Sistem Pendukung Keputusan Pemilihan Paket Promosi Bundling Menu (Metode ELECTRE)</strong></p>
    <p style="font-size: 9pt; color: #555;">Kecamatan Cidahu, Kabupaten Sukabumi, Jawa Barat &bull; STIKOM El Rahma Bogor</p>
</div>

<table class="meta-table">
    <tr>
        <td style="width: 18%;"><strong>Sesi Analisis</strong></td>
        <td style="width: 35%;">: #<?= $run['id'] ?> - <?= htmlspecialchars($run['nama_analisis']) ?></td>
        <td style="width: 20%;"><strong>Periode Data Kasir</strong></td>
        <td>: <?= htmlspecialchars($run['periode_awal']) ?> s.d. <?= htmlspecialchars($run['periode_akhir']) ?></td>
    </tr>
    <tr>
        <td><strong>Tanggal Analisis</strong></td>
        <td>: <?= date('d/m/Y H:i', strtotime($run['tanggal_analisis'])) ?></td>
        <td><strong>Ambang Batas (c / d)</strong></td>
        <td>: c = <?= number_format((float)$run['threshold_c'], 4, ',', '.') ?> &nbsp;|&nbsp; d = <?= number_format((float)$run['threshold_d'], 4, ',', '.') ?></td>
    </tr>
</table>

<?php if ($topRecommendation): ?>
<div class="highlight-box">
    <div class="highlight-title">Rekomendasi Utama Terpilih (Peringkat #1)</div>
    <div class="highlight-main">
        <?= htmlspecialchars($topRecommendation['nama_paket']) ?> (<?= htmlspecialchars($topRecommendation['kode_paket']) ?>)
        &mdash; Harga Promosi: <?= format_rupiah($topRecommendation['harga_promosi']) ?>
    </div>
    <div class="highlight-sub">
        Status Dominasi: <strong><?= htmlspecialchars($topRecommendation['status_dominasi']) ?></strong> &bull;
        Skor Bersih: <strong><?= ($topRecommendation['net_score'] > 0 ? '+' : '') . $topRecommendation['net_score'] ?></strong>
        (Mendominasi <?= $topRecommendation['outranking_count'] ?> paket, Didominasi <?= $topRecommendation['dominated_count'] ?> paket) &bull;
        Margin Keuntungan: <strong><?= format_rupiah($topRecommendation['margin_awal']) ?></strong>
    </div>
    <div class="highlight-reason">
        <strong>Alasan Rekomendasi Sistem:</strong><br>
        <?= htmlspecialchars($topRecommendation['alasan_rekomendasi']) ?>
    </div>
</div>
<?php endif; ?>

<h4 style="margin-bottom: 8px; font-size: 10.5pt; text-transform: uppercase;">Tabel Peringkat Seluruh Alternatif Paket (Total <?= count($results) ?> Alternatif)</h4>

<table class="report-table">
    <thead>
        <tr>
            <th style="width: 55px;">Rank</th>
            <th style="width: 55px;">Kode</th>
            <th>Nama Paket Bundling &amp; Analisis Dominasi</th>
            <th style="width: 85px;">Harga Normal</th>
            <th style="width: 85px;">Harga Promo</th>
            <th style="width: 80px;">HPP Paket</th>
            <th style="width: 85px;">Margin (C1)</th>
            <th style="width: 65px;">Skor Bersih</th>
            <th style="width: 110px;">Status</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($results as $r): ?>
        <tr class="<?= (int)$r['peringkat'] === 1 ? 'rank-1-row' : '' ?>">
            <td class="text-center fw-bold">#<?= $r['peringkat'] ?></td>
            <td class="text-center"><?= htmlspecialchars($r['kode_paket']) ?></td>
            <td class="fw-bold">
                <?= htmlspecialchars($r['nama_paket']) ?>
                <div class="reason-text"><?= htmlspecialchars($r['alasan_rekomendasi']) ?></div>
            </td>
            <td class="text-right"><?= format_rupiah($r['harga_normal']) ?></td>
            <td class="text-right fw-bold"><?= format_rupiah($r['harga_promosi']) ?></td>
            <td class="text-right"><?= format_rupiah($r['hpp_total']) ?></td>
            <td class="text-right fw-bold"><?= format_rupiah($r['margin_awal']) ?></td>
            <td class="text-center fw-bold">
                <?= ($r['net_score'] > 0 ? '+' : '') . $r['net_score'] ?>
                <div class="reason-text">(+<?= $r['outranking_count'] ?> / -<?= $r['dominated_count'] ?>)</div>
            </td>
            <td class="text-center"><?= htmlspecialchars($r['status_dominasi']) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<table class="signature-grid">
    <tr>
        <td>
            Mengetahui,<br>
            <strong>Admin Pengelola Data</strong>
            <div class="sig-space"></div>
            <u>( .................................................. )</u>
        </td>
        <td>
            Cidahu, <?= date('d F Y') ?><br>
            <strong>Pemilik Matcha Kocok Cidahu</strong>
            <div class="sig-space"></div>
            <u>( <?= htmlspecialchars($_SESSION['user']['nama'] ?? 'Ardi Rihwaldi') ?> )</u>
        </td>
    </tr>
</table>

<script>
window.addEventListener('load', function () {
    setTimeout(function () {
        window.print();
    }, 250);
});
</script>
</body>
</html>
