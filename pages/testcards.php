<?php
// SAMPLE VALUES (replace with real DB values)
$totalRooms = 12;
$totalRoomTypes = 5;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Rooms Overview</title>

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

    <style>
    :root {
        --primary-green: #09573dff;
        --dark-green: #059669;
        --light-green: #d1fae5;
        --success-green: #22c55e;
        --dark-color: #1f2937;
        --light-bg: #f9fafb;
        --border-color: #e5e7eb;
        --warning-color: #f59e0b;
        --danger-color: #ef4444;
    }

    body {
        background-color: var(--light-bg);
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        margin-top: 20px;
        margin-left:10px;
    }

    /* ================== HEADER STYLE ================== */
    .date-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem;
        background: #fff;
        border-radius: 0.5rem;
        flex-wrap: nowrap;
        overflow-x: auto;
        white-space: nowrap;
        position: relative;
        margin-top: 20px;
        margin-left:10px;
    }
    
    .date-container::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: linear-gradient(90deg, var(--primary-green), var(--dark-green), #f97c7cff);
        border-radius: 16px 16px 0 0;
    }

    .date-container h2 {
        font-size: 1.25rem;
        font-weight: 600;
        margin-bottom: 0.3rem;
    }

    .date-container p {
        font-size: 0.9rem;
        color: #6c757d;
    }

    /* ======================== STATS CARDS ======================== */
    .stats-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: white;
        border-radius: 0.75rem;
        padding: 1.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        border-left: 4px solid var(--primary-green);
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 6px rgba(16, 185, 129, 0.2);
    }

    .stat-card.total { border-left-color: var(--primary-green); }
    .stat-card.active { border-left-color: var(--success-green); }
    .stat-card.archived { border-left-color: #6b7280; }

    .stat-card .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        margin-bottom: 0.75rem;
    }

    .stat-card.total .stat-icon {
        background: rgba(16, 185, 129, 0.1);
        color: var(--primary-green);
    }

    .stat-card.active .stat-icon {
        background: rgba(34, 197, 94, 0.1);
        color: var(--success-green);
    }

    .stat-card.archived .stat-icon {
        background: rgba(107, 114, 128, 0.1);
        color: #6b7280;
    }

    .stat-card .stat-value {
        font-size: 2rem;
        font-weight: 700;
        color: var(--dark-color);
        line-height: 1;
        margin-bottom: 0.25rem;
    }

    .stat-card .stat-label {
        color: #6b7280;
        font-size: 0.875rem;
        font-weight: 500;
    }

    /* ======================== MAIN CARD ======================== */
    .main-card {
        background: white;
        border-radius: 1rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        overflow: hidden;
    }

    .card-header-custom {
        background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
        padding: 1.5rem;
        border-bottom: 1px solid var(--border-color);
    }

    .card-header-custom h4 {
        margin: 0;
        font-weight: 600;
        color: var(--dark-color);
    }

    /* ======================== SEARCH BAR ======================== */
    .search-bar {
        padding: 1.5rem;
        background: white;
        border-bottom: 1px solid var(--border-color);
    }

    .search-box {
        position: relative;
    }

    .search-box input {
        padding-left: 2.5rem;
        border-radius: 0.5rem;
        border: 1px solid var(--border-color);
        transition: all 0.2s;
    }

    .search-box input:focus {
        border-color: var(--primary-green);
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
    }

    .search-box i {
        position: absolute;
        left: 0.875rem;
        top: 50%;
        transform: translateY(-50%);
        color: #9ca3af;
    }

    /* ======================== TABLE ======================== */
    .table-custom {
        margin: 0;
    }

    .table-custom thead {
        background: var(--light-green);
        border-bottom: 2px solid var(--primary-green);
    }

    .table-custom thead th {
        font-weight: 600;
        color: var(--dark-green);
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.05em;
        padding: 1rem;
        border: none;
    }

    .table-custom tbody tr {
        border-bottom: 1px solid var(--border-color);
        transition: background-color 0.2s;
        cursor: pointer;
    }

    .table-custom tbody tr:hover {
        background-color: #f0fdf4;
    }

    .table-custom tbody td {
        padding: 1rem;
        vertical-align: middle;
    }

    .curriculum-name {
        font-weight: 600;
        color: var(--dark-color);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .curriculum-name i {
        color: var(--primary-green);
    }

    /* ======================== STATUS BADGES ======================== */
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        padding: 0.375rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.025em;
        cursor: pointer;
    }

    .status-badge i {
        font-size: 0.625rem;
    }

    .status-active {
        background: rgba(34, 197, 94, 0.1);
        color: #15803d;
    }

    .status-archived {
        background: rgba(107, 114, 128, 0.1);
        color: #374151;
    }

    /* ======================== ACTION BUTTONS ======================== */
    .action-buttons {
        display: flex;
        gap: 0.5rem;
    }

    .btn-action {
        padding: 0.5rem 0.75rem;
        border-radius: 0.5rem;
        border: none;
        cursor: pointer;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        font-size: 0.875rem;
        font-weight: 500;
        text-decoration: none;
    }

    .btn-action:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .btn-edit {
        background: rgba(16, 185, 129, 0.1);
        color: var(--dark-green);
    }

    .btn-edit:hover {
        background: rgba(16, 185, 129, 0.2);
        color: var(--dark-green);
    }

    /* ======================== BUTTONS ======================== */
    .btn-primary {
        background: var(--primary-green) !important;
        border: none;
    }

    .btn-primary:hover {
        background: var(--dark-green) !important;
        transform: translateY(-1px);
    }

    .btn-success {
        background: var(--success-green) !important;
        border: none;
    }

    .btn-success:hover {
        background: var(--dark-green) !important;
    }

    /* ======================== MODALS ======================== */
    .modal-header.bg-success {
        background: linear-gradient(135deg, var(--success-green) 0%, var(--primary-green) 100%) !important;
    }

    .modal-header.bg-warning {
        background: linear-gradient(135deg, var(--primary-green) 0%, var(--success-green) 100%) !important;
        color: white !important;
    }

    .modal-header.bg-warning .btn-close {
        filter: brightness(0) invert(1);
    }

    .modal-header.bg-primary {
        background: linear-gradient(135deg, var(--primary-green) 0%, var(--dark-green) 100%) !important;
        color: white !important;
    }

    .modal-header.bg-primary .btn-close {
        filter: brightness(0) invert(1);
    }

    /* ======================== ALERTS ======================== */
    .alert {
        border-radius: 0.75rem;
        border: none;
        padding: 1rem 1.25rem;
    }

    /* ======================== EMPTY STATE ======================== */
    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
    }

    .empty-state i {
        font-size: 4rem;
        color: #d1d5db;
        margin-bottom: 1rem;
    }

    .empty-state h5 {
        color: var(--dark-color);
        margin-bottom: 0.5rem;
    }

    .empty-state p {
        color: #6b7280;
    }

    /* ======================== FORM CONTROLS ======================== */
    .form-control:focus, .form-select:focus {
        border-color: var(--primary-green);
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
    }
    </style>
</head>

<body>

<div class="stats-container">

    <!-- Rooms -->
    <a href="rooms.php" class="stat-link">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-door-open-fill"></i>
            </div>
            <div class="stat-value"><?= $totalRooms ?></div>
            <div class="stat-label">Total Rooms</div>
        </div>
    </a>

    <!-- Room Types -->
    <a href="roomtypes.php" class="stat-link">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-grid-fill"></i>
            </div>
            <div class="stat-value"><?= $totalRoomTypes ?></div>
            <div class="stat-label">Room Types</div>
        </div>
    </a>

</div>

</body>
</html>
