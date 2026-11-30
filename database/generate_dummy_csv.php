<?php
// Script generator data dummy penjualan CSV (550 Transaksi, campuran menu & topping)
srand(20261130);

$menus = [
    ['name' => 'Original Matcha',  'price' => 10000, 'weight' => 25],
    ['name' => 'Matcha Latte',     'price' => 12000, 'weight' => 24],
    ['name' => 'Blueberry Matcha', 'price' => 13000, 'weight' => 16],
    ['name' => 'Caramel Matcha',   'price' => 13000, 'weight' => 18],
    ['name' => 'Sea Salt Matcha',  'price' => 15000, 'weight' => 17],
];

$toppings = [
    ['name' => 'Topping Oreo',     'price' => 3000],
    ['name' => 'Topping Keju',     'price' => 3000],
    ['name' => 'Topping Caramel',  'price' => 3000],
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

$outputFile = __DIR__ . '/dummy_penjualan_550_trx.csv';
$fp = fopen($outputFile, 'w');

// Header sesuai panduan Impor Data Penjualan
fputcsv($fp, ['invoice_no', 'tanggal', 'produk', 'qty', 'harga_satuan']);

$startTs = strtotime('2026-02-15');
$endTs   = strtotime('2026-07-08');
$totalTrx = 550;
$totalRows = 0;

for ($i = 1; $i <= $totalTrx; $i++) {
    // Distribusi tanggal berurutan dari Feb s/d Juli 2026
    $progress = ($i - 1) / ($totalTrx - 1);
    $currentTs = (int)round($startTs + ($progress * ($endTs - $startTs)));
    $dateStr = date('Y-m-d', $currentTs);
    $dateCode = date('Ymd', $currentTs);

    $invoiceNo = sprintf('INV-%s-%04d', $dateCode, $i);

    // 70% transaksi membeli 2-3 jenis menu (mendukung analisis bundling C2), 30% membeli 1 jenis menu
    $r = rand(1, 100);
    if ($r <= 30) {
        $numDrinks = 1;
    } elseif ($r <= 85) {
        $numDrinks = 2;
    } else {
        $numDrinks = 3;
    }

    $chosenNames = [];
    for ($d = 0; $d < $numDrinks; $d++) {
        $menu = pickWeightedMenu($menus, $chosenNames);
        $chosenNames[] = $menu['name'];
        $qty = (rand(1, 100) <= 80) ? 1 : 2;
        fputcsv($fp, [$invoiceNo, $dateStr, $menu['name'], $qty, $menu['price']]);
        $totalRows++;
    }

    // 25% transaksi menambahkan topping
    if (rand(1, 100) <= 25) {
        $top = $toppings[array_rand($toppings)];
        fputcsv($fp, [$invoiceNo, $dateStr, $top['name'], 1, $top['price']]);
        $totalRows++;
    }
}

fclose($fp);
echo "Berhasil membuat $outputFile dengan $totalTrx transaksi ($totalRows baris item).\n";
