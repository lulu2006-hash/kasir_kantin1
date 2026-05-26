<?php
// ============================================
// logout.php - Keluar dari Sistem
// Kantin Gracia POS System
// ============================================

session_start();
$_SESSION = [];
session_destroy();
header("Location: login.php");
exit;
?>