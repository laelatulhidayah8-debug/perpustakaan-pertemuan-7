<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - ' : '' ?>Sistem Anggota Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; }
        .navbar-brand { font-weight: 600; }
        .card-stat { border: none; border-radius: 14px; color: #fff; }
        .card-stat .stat-number { font-size: 1.8rem; font-weight: 700; }
        .table thead th { white-space: nowrap; font-size: 0.85rem; text-transform: uppercase; letter-spacing: .03em; }
        .foto-thumb { width: 42px; height: 42px; object-fit: cover; border-radius: 50%; border: 1px solid #dee2e6; }
        .foto-placeholder { width: 42px; height: 42px; border-radius: 50%; background: #e9ecef; display: flex; align-items: center; justify-content: center; color: #adb5bd; font-size: 1.1rem; }
        .badge-status-aktif { background-color: #198754; }
        .badge-status-nonaktif { background-color: #6c757d; }
        .badge-jk-laki { background-color: #0d6efd; }
        .badge-jk-perempuan { background-color: #d63384; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php"><i class="bi bi-book-half"></i> Perpustakaan &mdash; Anggota</a>
    </div>
</nav>
<div class="container-fluid px-4 pb-5">
<?php $flash = getFlash(); ?>
<?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> alert-dismissible fade show" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
