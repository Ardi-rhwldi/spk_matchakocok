<?php
// app/views/layouts/sidebar.php
if (!defined('APP_NAME')) exit;
$currentRoute = $currentRoute ?? 'dashboard';
$userRole = $_SESSION['user']['peran'] ?? 'admin';
$isPemilik = ($userRole === 'pemilik');

// Determine page label for breadcrumb
$pageLabels = [
    'dashboard'        => 'Dashboard',
    'master'           => 'Data Master',
    'products'         => 'Menu & Topping',
    'materials'        => 'Bahan Baku & Stok',
    'recipes'          => 'Resep & HPP Menu',
    'transactions'     => 'Riwayat Penjualan',
    'import'           => 'Impor Data Penjualan',
    'bundles'          => 'Alternatif Paket',
    'bundles_create'   => 'Alternatif Paket',
    'bundles_edit'     => 'Alternatif Paket',
    'bundles_generate' => 'Alternatif Paket',
    'criteria'         => 'Kriteria & Bobot',
    'electre'          => 'Perhitungan ELECTRE',
    'electre_steps'    => 'Perhitungan ELECTRE',
    'reports'          => 'Laporan Keputusan',
    'simulation'       => 'Simulasi Proyeksi Laba',
    'users'            => 'Manajemen Pengguna',
    'profile'          => 'Profil Akun',
];
$GLOBALS['_sidebar_bc_label'] = $pageLabels[$currentRoute] ?? ucfirst($currentRoute);

$isBundleActive = in_array($currentRoute, ['bundles', 'bundles_create', 'bundles_edit', 'bundles_generate']);
$isElectreActive = in_array($currentRoute, ['electre', 'electre_steps']);
$userName = $_SESSION['user']['nama'] ?? 'Pengguna';
$words = preg_split('/\s+/', trim($userName));
$userInitials = count($words) >= 2
    ? strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1))
    : strtoupper(substr($userName, 0, 2));
?>
<aside class="app-sidebar">
    <!-- Brand -->
    <div class="sidebar-brand">
        <div class="brand-icon-squircle">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#3d5e3f" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M11 20A7 7 0 0 1 4 13C4 7 11 3 20 3C20 12 16 20 11 20Z"></path>
                <path d="M11 20C11 14 15 10 20 3"></path>
            </svg>
        </div>
        <div class="brand-text">
            <div class="brand-name">matcha kocok</div>
            <div class="brand-sub">Decision Support System</div>
        </div>
    </div>

    <!-- Navigation -->
    <div class="sidebar-nav">
        <div class="menu-section-label">RUANG KERJA</div>
        <ul class="sidebar-menu">
            <li class="<?= $currentRoute === 'dashboard' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/?page=dashboard">
                    <i class="bi bi-grid"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <li class="menu-section">Data Master</li>
            <li class="<?= $currentRoute === 'products' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/?page=products">
                    <i class="bi bi-cup-hot"></i>
                    <span>Menu &amp; Topping</span>
                </a>
            </li>
            <li class="<?= $currentRoute === 'materials' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/?page=materials">
                    <i class="bi bi-box-seam"></i>
                    <span>Bahan Baku &amp; Stok</span>
                </a>
            </li>
            <li class="<?= $currentRoute === 'recipes' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/?page=recipes">
                    <i class="bi bi-journal-text"></i>
                    <span>Resep &amp; HPP Menu</span>
                </a>
            </li>
            <li class="<?= $currentRoute === 'transactions' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/?page=transactions">
                    <i class="bi bi-clock-history"></i>
                    <span>Riwayat Penjualan</span>
                </a>
            </li>
            <li class="<?= $currentRoute === 'import' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/?page=import">
                    <i class="bi bi-upload"></i>
                    <span>Impor Data Penjualan</span>
                </a>
            </li>

            <li class="menu-section">SPK &amp; Keputusan</li>
            <li class="<?= $isBundleActive ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/?page=bundles">
                    <i class="bi bi-box"></i>
                    <span>Alternatif Paket</span>
                </a>
            </li>
            <li class="<?= $currentRoute === 'criteria' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/?page=criteria">
                    <i class="bi bi-sliders"></i>
                    <span>Kriteria &amp; Bobot</span>
                </a>
            </li>
            <li class="<?= $isElectreActive ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/?page=electre">
                    <i class="bi bi-calculator"></i>
                    <span>Perhitungan ELECTRE</span>
                </a>
            </li>

            <li class="menu-section">Laporan</li>
            <li class="<?= $currentRoute === 'reports' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/?page=reports">
                    <i class="bi bi-file-earmark-bar-graph"></i>
                    <span>Laporan Keputusan</span>
                </a>
            </li>
            <li class="<?= $currentRoute === 'simulation' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/?page=simulation">
                    <i class="bi bi-graph-up"></i>
                    <span>Simulasi Proyeksi Laba</span>
                </a>
            </li>

            <?php if ($isPemilik): ?>
            <li class="menu-section">Sistem</li>
            <li class="<?= $currentRoute === 'users' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/?page=users">
                    <i class="bi bi-people"></i>
                    <span>Manajemen Pengguna</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </div>

    <!-- Sidebar footer matching Figma -->
    <div class="sidebar-footer-figma">
        <div class="sidebar-location">
            <div class="loc-brand">Matcha Kocok Cidahu</div>
            <div class="loc-sub">Kabupaten Sukabumi</div>
        </div>
        
        <div class="sidebar-user-card">
            <div class="sidebar-avatar">
                <?= htmlspecialchars($userInitials) ?>
            </div>
            <div class="sidebar-user-details">
                <div class="sidebar-user-name"><?= htmlspecialchars($userName) ?></div>
                <div class="sidebar-user-role"><?= htmlspecialchars(ucfirst($userRole)) ?></div>
            </div>
        </div>

        <a href="<?= BASE_URL ?>/?action=logout" class="sidebar-logout-link">
            <i class="bi bi-box-arrow-right"></i>
            <span>Keluar akun</span>
        </a>
    </div>
</aside>
