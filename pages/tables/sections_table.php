<?php
// FETCH ARCHIVED SECTIONS
// Run this query before including this file:
//
// $sections = $conn->query("
//     SELECT s.section_id, s.section_name, s.section_code,
//            s.year_level, s.status, s.archived,
//            p.program_name
//     FROM section s
//     LEFT JOIN program p ON p.program_id = s.program_id
//     WHERE s.archived = 1
//     ORDER BY p.program_name, s.year_level, s.section_name
// ");
?>
<style>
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
        transition: background-color 0.2s ease;
    }
    .table-custom tbody tr:hover {
        background-color: #f0fdf4;
    }

    .status-badge {
        padding: 0.4rem 0.75rem;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 600;
        display: inline-flex;
        gap: 0.4rem;
        align-items: center;
    }
    .status-archived {
        background: rgba(107,114,128,0.1);
        color: #374151;
    }

    .btn-restore {
        background: rgba(16, 185, 129, 0.15);
        color: var(--dark-green);
        border: none;
        border-radius: 0.5rem;
        padding: 0.45rem 0.85rem;
        font-size: 0.85rem;
        font-weight: 500;
        transition: 0.2s ease;
    }
    .btn-restore:hover {
        background: rgba(16,185,129,0.25);
        transform: translateY(-1px);
        box-shadow: 0 1px 4px rgba(16,185,129,0.3);
    }

    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
    }
    .empty-state i {
        font-size: 3rem;
        color: #d1d5db;
        margin-bottom: 1rem;
    }

    .section-name {
        font-weight: 600;
        color: var(--dark-color);
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }
    .section-name i {
        color: var(--primary-green);
    }
</style>

<div class="main-card">
    <div class="card-header-custom">
        <h4 class="m-0 d-flex align-items-center">
            <i class="bi bi-archive me-2"></i> Archived Sections
        </h4>
    </div>

    <div class="table-responsive">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th>Section Name</th>
                    <th>Section Code</th>
                    <th>Program</th>
                    <th>Year Level</th>
                    <th>Status</th>
                    <th style="width:130px;">Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($sections->num_rows > 0): ?>
                <?php while($row = $sections->fetch_assoc()): ?>
                <tr>
                    <td>
                        <div class="section-name">
                            <i class="bi bi-people-fill"></i>
                            <?= htmlspecialchars($row['section_name']) ?>
                        </div>
                    </td>

                    <td><?= htmlspecialchars($row['section_code']) ?></td>

                    <td><?= htmlspecialchars($row['program_name']) ?></td>

                    <td><?= htmlspecialchars($row['year_level']) ?></td>

                    <td>
                        <span class="status-badge status-archived">
                            <i class="bi bi-archive-fill"></i> Archived
                        </span>
                    </td>

                    <td>
                        <form method="POST" action="restore.php">
                            <input type="hidden" name="table" value="section">
                            <input type="hidden" name="column" value="section_id">
                            <input type="hidden" name="id" value="<?= $row['section_id'] ?>">

                            <button class="btn-restore">
                                <i class="bi bi-arrow-counterclockwise"></i> Restore
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <h5>No archived sections found</h5>
                            <p class="text-muted">Sections you archive will appear here.</p>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>
