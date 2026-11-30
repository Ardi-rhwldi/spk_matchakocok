<?php
// Script generator data dummy penjualan CSV untuk Demo Sidang
// Periode: Juli 2026 hingga November 2026 (2026-07-10 s/d 2026-11-29)
// Target: Tepat 700 cup terjual (campuran semua menu minuman matcha)

srand(2026113007);

$menus = [
    ['name' => 'Original Matcha',  'price' => 10000, 'weight' => 24],
    ['name' => 'Matcha Latte',     'price' => 12000, 'weight' => 25],
    ['name' => 'Blueberry Matcha', 'price' => 13000, 'weight' => 16],
    ['name' => 'Caramel Matcha',   'price' => 13000, 'weight' => 18],
    ['name' => 'Sea Salt Matcha',  'price' => 15000, 'weight' => 17],
];

function pickWeightedMenu(array $menus, array $excludeNames = []): array {
    $pool = [];
    foreach ($menus as $m) {
        if (in_array($m['name'], $excludeNames, true)) continue;
        for ($i = 0; $i < $m['weight']; $i++) {
            $pool[] = $m;
        }
    }
    return $pool[array_rand($pool)];
}

$targetCups = 700;
$currentCups = 0;
$transactions = [];

// Buat transaksi sampai total cup tepat 700 cup
while ($currentCups < $targetCups) {
    $remaining = $targetCups - $currentCups;

    if ($remaining === 1) {
        $m = pickWeightedMenu($menus);
        $transactions[] = [
            ['name' => $m['name'], 'qty' => 1, 'price' => $m['price']]
        ];
        $currentCups += 1;
    } elseif ($remaining === 2) {
        // Buat 1 transaksi dengan 2 menu berbeda (1 cup + 1 cup)
        $m1 = pickWeightedMenu($menus);
        $m2 = pickWeightedMenu($menus, [$m1['name']]);
        $transactions[] = [
            ['name' => $m1['name'], 'qty' => 1, 'price' => $m1['price']],
            ['name' => $m2['name'], 'qty' => 1, 'price' => $m2['price']],
        ];
        $currentCups += 2;
    } else {
        // Random apakah transaksi beli 1 jenis menu atau 2 jenis menu (bundling pair)
        $r = rand(1, 100);
        if ($r <= 35) {
            // 1 jenis menu (qty 1 atau 2)
            $m1 = pickWeightedMenu($menus);
            $qty = (rand(1, 100) <= 75) ? 1 : 2;
            if ($qty > $remaining) $qty = $remaining;
            $transactions[] = [
                ['name' => $m1['name'], 'qty' => $qty, 'price' => $m1['price']]
            ];
            $currentCups += $qty;
        } else {
            // 2 jenis menu berbeda dalam 1 struk (agar C2 Frekuensi Dibeli Bersamaan kaya data)
            $m1 = pickWeightedMenu($menus);
            $m2 = pickWeightedMenu($menus, [$m1['name']]);
            $q1 = 1;
            $q2 = (rand(1, 100) <= 80 || $remaining < 3) ? 1 : 2;
            $transactions[] = [
                ['name' => $m1['name'], 'qty' => $q1, 'price' => $m1['price']],
                ['name' => $m2['name'], 'qty' => $q2, 'price' => $m2['price']],
            ];
            $currentCups += ($q1 + $q2);
        }
    }
}

$totalTrx = count($transactions);
$startTs = strtotime('2026-07-10');
$endTs   = strtotime('2026-11-29');

$outputFile = __DIR__ . '/dummy_sidang_juli_nov_700cup.csv';
$fp = fopen($outputFile, 'w');

// Header CSV sesuai panduan Impor Data Penjualan
fputcsv($fp, ['invoice_no', 'tanggal', 'produk', 'qty', 'harga_satuan']);

$totalRows = 0;
$totalOmzet = 0;

foreach ($transactions as $idx => $items) {
    $i = $idx + 1;
    $progress = ($totalTrx > 1) ? ($idx / ($totalTrx - 1)) : 0;
    $currentTs = (int)round($startTs + ($progress * ($endTs - $startTs)));
    $dateStr = date('Y-m-d', $currentTs);
    $dateCode = date('Ymd', $currentTs);

    $invoiceNo = sprintf('TRX-%s-S%03d', $dateCode, $i);

    foreach ($items as $item) {
        fputcsv($fp, [$invoiceNo, $dateStr, $item['name'], $item['qty'], $item['price']]);
        $totalRows++;
        $totalOmzet += ($item['qty'] * $item['price']);
    }
}

fclose($fp);

echo "File CSV Sidang berhasil dibuat: $outputFile\n";
echo "Total Transaksi (Struk) : $totalTrx transaksi\n";
echo "Total Cup Terjual       : $currentCups cup\n";
echo "Total Baris CSV         : $totalRows baris item\n";
echo "Total Omzet             : Rp " . number_format($totalOmzet, 0, ',', '.') . "\n";
