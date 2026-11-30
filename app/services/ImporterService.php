<?php
// app/services/ImporterService.php
require_once __DIR__ . '/../config/database.php';

class ImporterService {
    private PDO $db;

    public function __construct(?PDO $db = null) {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Impor data transaksi dari file CSV
     * Format kolom CSV yang didukung:
     * invoice_no, tanggal, product_id/product_name, qty, harga_satuan, subtotal
     *
     * @param string $filePath Path file CSV
     * @return array [success, imported_trx, imported_details, skipped_rows, errors, summary]
     */
    public function importCsv(string $filePath): array {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            throw new InvalidArgumentException("File CSV tidak ditemukan atau tidak dapat dibaca.");
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new RuntimeException("Gagal membuka file CSV.");
        }

        // Ambil header
        $header = fgetcsv($handle, 1000, ",");
        if (!$header) {
            fclose($handle);
            throw new InvalidArgumentException("Format file CSV kosong.");
        }

        // Normalisasi header (lowercase, trim)
        $header = array_map(function($h) {
            return strtolower(trim(str_replace(['"', "'", "\xEF\xBB\xBF"], '', $h)));
        }, $header);

        // Petakan indeks kolom
        $colMap = [
            'invoice_no' => array_search('invoice_no', $header) !== false ? array_search('invoice_no', $header) : (array_search('invoice', $header) !== false ? array_search('invoice', $header) : 0),
            'tanggal' => array_search('tanggal', $header) !== false ? array_search('tanggal', $header) : (array_search('date', $header) !== false ? array_search('date', $header) : 1),
            'product' => array_search('product_id', $header) !== false ? array_search('product_id', $header) : (array_search('produk', $header) !== false ? array_search('produk', $header) : (array_search('menu', $header) !== false ? array_search('menu', $header) : 2)),
            'qty' => array_search('qty', $header) !== false ? array_search('qty', $header) : (array_search('jumlah', $header) !== false ? array_search('jumlah', $header) : 3),
            'harga' => array_search('harga_satuan', $header) !== false ? array_search('harga_satuan', $header) : (array_search('harga', $header) !== false ? array_search('harga', $header) : 4),
        ];

        // Cache produk untuk pencocokan cepat (beserta HPP kalkulasi resep)
        $stmtP = $this->db->query("
            SELECT p.product_id as id, p.product_name as nama_produk, p.price as harga, p.hpp_manual,
                   COALESCE((
                       SELECT SUM(r.quantity * rm.price_per_unit)
                       FROM recipes r
                       JOIN raw_materials rm ON r.material_id = rm.material_id
                       WHERE r.product_id = p.product_id
                   ), p.hpp_manual, 0) as hpp_calculated
            FROM products p
        ");
        $productsById = [];
        $productsByName = [];
        while ($p = $stmtP->fetch()) {
            $productsById[$p['id']] = $p;
            $productsByName[strtolower(trim($p['nama_produk']))] = $p;
        }

        $rowNum = 1;
        $importedTrx = 0;
        $importedDetails = 0;
        $skippedRows = 0;
        $errors = [];

        // Ambil invoice yang sudah ada di database untuk validasi duplikasi (FR-2.6)
        $invRows = $this->db->query("SELECT transaction_id as id, transaction_code as invoice_no FROM transactions")->fetchAll();
        $invoiceMap = [];
        foreach ($invRows as $r) {
            $invoiceMap[$r['invoice_no']] = (int)$r['id'];
        }

        $this->db->beginTransaction();

        try {
            $stmtInsertTrx = $this->db->prepare("
                INSERT INTO transactions (transaction_code, user_id, payment_method, subtotal, total, payment_amount, change_amount, transaction_date)
                VALUES (?, 1, 'cash', ?, ?, ?, 0, ?)
            ");
            $stmtInsertDet = $this->db->prepare("
                INSERT INTO transaction_details (transaction_id, product_id, product_name, quantity, price, subtotal, production_cost)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmtUpdateTrx = $this->db->prepare("
                UPDATE transactions
                SET subtotal = subtotal + ?, total = total + ?, payment_amount = payment_amount + ?
                WHERE transaction_id = ?
            ");

            while (($data = fgetcsv($handle, 1000, ",")) !== false) {
                $rowNum++;
                if (count($data) < 3 || empty(trim($data[0] ?? ''))) {
                    continue; // Skip baris kosong
                }

                $invoiceNo = trim($data[$colMap['invoice_no']] ?? '');
                $rawDate = trim($data[$colMap['tanggal']] ?? '');
                $rawProduct = trim($data[$colMap['product']] ?? '');
                $qty = isset($colMap['qty']) && isset($data[$colMap['qty']]) ? (int)$data[$colMap['qty']] : 1;
                $rawHarga = isset($colMap['harga']) && isset($data[$colMap['harga']]) ? (float)$data[$colMap['harga']] : null;

                // 1. Validasi Tanggal (FR-2.6)
                $dateObj = DateTime::createFromFormat('Y-m-d', $rawDate) ?: DateTime::createFromFormat('d/m/Y', $rawDate);
                if (!$dateObj) {
                    $errors[] = "Baris $rowNum: Format tanggal '$rawDate' tidak valid (gunakan format YYYY-MM-DD atau DD/MM/YYYY).";
                    $skippedRows++;
                    continue;
                }
                $tanggal = $dateObj->format('Y-m-d');

                // 2. Validasi Produk Dikenal (FR-2.6)
                $matchedProduct = null;
                if (is_numeric($rawProduct) && isset($productsById[(int)$rawProduct])) {
                    $matchedProduct = $productsById[(int)$rawProduct];
                } else if (isset($productsByName[strtolower($rawProduct)])) {
                    $matchedProduct = $productsByName[strtolower($rawProduct)];
                } else {
                    // Cari partial match
                    foreach ($productsByName as $nameKey => $prodObj) {
                        if (str_contains($nameKey, strtolower($rawProduct)) || str_contains(strtolower($rawProduct), $nameKey)) {
                            $matchedProduct = $prodObj;
                            break;
                        }
                    }
                }

                if (!$matchedProduct) {
                    $errors[] = "Baris $rowNum: Menu/Produk '$rawProduct' tidak dikenal dalam master produk.";
                    $skippedRows++;
                    continue;
                }

                $prodId = (int)$matchedProduct['id'];
                $prodName = $matchedProduct['nama_produk'];
                $hargaSatuan = ($rawHarga !== null && $rawHarga > 0) ? $rawHarga : (float)$matchedProduct['harga'];
                $subtotal = $hargaSatuan * $qty;
                $hppSatuan = (float)($matchedProduct['hpp_calculated'] ?? $matchedProduct['hpp_manual'] ?? 0);

                // Buat atau hubungkan ke transaksi
                if (!isset($invoiceMap[$invoiceNo])) {
                    $stmtInsertTrx->execute([$invoiceNo, $subtotal, $subtotal, $subtotal, $tanggal . ' 12:00:00']);
                    $trxId = (int)$this->db->lastInsertId();
                    $invoiceMap[$invoiceNo] = $trxId;
                    $importedTrx++;
                } else {
                    $trxId = $invoiceMap[$invoiceNo];
                    $stmtUpdateTrx->execute([$subtotal, $subtotal, $subtotal, $trxId]);
                }

                // Masukkan detail
                $stmtInsertDet->execute([$trxId, $prodId, $prodName, $qty, $hargaSatuan, $subtotal, $hppSatuan * $qty]);
                $importedDetails++;
            }

            $this->db->commit();
            fclose($handle);

            return [
                'success' => true,
                'imported_trx' => $importedTrx,
                'imported_details' => $importedDetails,
                'skipped_rows' => $skippedRows,
                'errors' => $errors,
                'summary' => "Berhasil mengimpor $importedTrx transaksi baru ($importedDetails detail item). Baris dilewati: $skippedRows."
            ];

        } catch (Exception $e) {
            $this->db->rollBack();
            fclose($handle);
            throw $e;
        }
    }
}

