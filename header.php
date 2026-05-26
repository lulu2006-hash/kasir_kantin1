<?php
// ============================================
// includes/header.php - Navbar & Sidebar
// Kantin Gracia POS System
// ============================================

if (!isset($page_title)) $page_title = 'Dashboard';
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - Kantin Gracia</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-page">

<!-- Sidebar Overlay (Mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- ============ SIDEBAR ============ -->
<aside class="sidebar" id="sidebar">
    <!-- Logo -->
    <div class="sidebar-logo">
        <div class="logo-icon">
            <i class="fas fa-utensils"></i>
        </div>
        <div class="logo-text">
            <h2>Kantin</h2>
            <span>Gracia</span>
        </div>
    </div>

    <!-- User Info -->
    <div class="sidebar-user">
        <div class="user-avatar">
            <i class="fas fa-user-circle"></i>
        </div>
        <div class="user-info">
            <p class="user-name"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Admin') ?></p>
            <span class="user-role">Kasir</span>
        </div>
    </div>

    <!-- Navigation Menu -->
    <nav class="sidebar-nav">
        <p class="nav-label">MENU UTAMA</p>

        <a href="dashboard.php" class="nav-item <?= $current_page === 'dashboard' ? 'active' : '' ?>">
            <i class="fas fa-chart-line"></i>
            <span>Dashboard</span>
        </a>

        <a href="transaksi.php" class="nav-item <?= $current_page === 'transaksi' ? 'active' : '' ?>">
            <i class="fas fa-cash-register"></i>
            <span>Transaksi</span>
        </a>

        <p class="nav-label">MANAJEMEN</p>

        <a href="produk.php" class="nav-item <?= $current_page === 'produk' ? 'active' : '' ?>">
            <i class="fas fa-box-open"></i>
            <span>Produk</span>
        </a>

        <a href="kategori.php" class="nav-item <?= $current_page === 'kategori' ? 'active' : '' ?>">
            <i class="fas fa-tags"></i>
            <span>Kategori</span>
        </a>

        <p class="nav-label">AKUN</p>

        <a href="logout.php" class="nav-item nav-logout" onclick="return confirmLogout()">
            <i class="fas fa-sign-out-alt"></i>
            <span>Keluar</span>
        </a>
    </nav>
</aside>

<!-- ============ MAIN CONTENT ============ -->
<div class="main-wrapper">

    <!-- Top Navbar -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="hamburger" onclick="toggleSidebar()" id="hamburgerBtn">
                <i class="fas fa-bars"></i>
            </button>
            <div class="topbar-title">
                <h1><?= $page_title ?></h1>
                <p>Kantin Gracia &bull; <?= date('l, d F Y') ?></p>
            </div>
        </div>
        <div class="topbar-right">
            <div class="topbar-time" id="topbarTime"></div>
            <div class="topbar-user">
                <i class="fas fa-user-circle"></i>
                <span><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></span>
            </div>
        </div>
    </header>

    <!-- Page Content -->
    <main class="content"></main>