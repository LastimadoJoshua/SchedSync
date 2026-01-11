<?php
// expects: $curriculum = $conn->query("
//      SELECT c.curriculum_id, c.description, c.year_effective, c.archived,
//             p.program_name, p.duration
//      FROM curriculum c
//      LEFT JOIN program p ON p.program_id = c.program_id
//      WHERE c.archived = 1
//      ORDER BY p.program_name, c.year_effective DESC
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
        cursor: pointer;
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
        cursor: default;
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

    .btn-delete {
        background: rgba(239, 68, 68, 0.15);
        color: #dc2626;
        border: none;
        border-radius: 0.5rem;
        padding: 0.45rem 0.85rem;
        font-size: 0.85rem;
        font-weight: 500;
        transition: 0.2s ease;
    }
    .btn-delete:hover {
        background: rgba(239, 68, 68, 0.25);
        transform: translateY(-1px);
        box-shadow: 0 1px 4px rgba(239, 68, 68, 0.3);
    }

    .bulk-actions {
        display: flex;
        gap: 0.75rem;
        margin-bottom: 1rem;
        padding: 0 1rem;
    }
    .btn-bulk {
        padding: 0.6rem 1.2rem;
        border-radius: 0.5rem;
        font-size: 0.9rem;
        font-weight: 500;
        border: none;
        transition: 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }
    .btn-restore-all {
        background: rgba(16, 185, 129, 0.15);
        color: var(--dark-green);
    }
    .btn-restore-all:hover {
        background: rgba(16, 185, 129, 0.25);
        transform: translateY(-1px);
        box-shadow: 0 2px 6px rgba(16, 185, 129, 0.3);
    }
    .btn-delete-all {
        background: rgba(239, 68, 68, 0.15);
        color: #dc2626;
    }
    .btn-delete-all:hover {
        background: rgba(239, 68, 68, 0.25);
        transform: translateY(-1px);
        box-shadow: 0 2px 6px rgba(239, 68, 68, 0.3);
    }

    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
    }
    .empty-state i {
        font-size: 3.5rem;
        color: #d1d5db;
        margin-bottom: 1rem;
    }

    .curriculum-name {
        font-weight: 600;
        color: var(--dark-color);
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }
    .curriculum-name i {
        color: var(--primary-green);
    }

    .action-buttons {
        display: flex;
        gap: 0.5rem;
    }
</style>

<div class="main-card">
    <div class="card-header-custom">
        <h4 class="m-0 d-flex align-items-center">
            <i class="bi bi-archive me-2"></i> Archived Curriculum
        </h4>
    </div>

    <?php if ($curriculum->num_rows > 0): ?>
    <div class="bulk-actions">
        <form method="POST" action="restore_all.php" style="display:inline-block;">
            <input type="hidden" name="table" value="curriculum">
            <button type="submit" class="btn-bulk btn-restore-all" onclick="return confirm('Are you sure you want to restore all archived curriculum?');">
                <i class="bi bi-arrow-counterclockwise"></i> Restore All
            </button>
        </form>

        <form method="POST" action="delete_all.php" style="display:inline-block;">
            <input type="hidden" name="table" value="curriculum">
            <button type="submit" class="btn-bulk btn-delete-all" onclick="return confirm('⚠️ WARNING: This will permanently delete all archived curriculum. This action cannot be undone. Are you sure?');">
                <i class="bi bi-trash3-fill"></i> Delete All Permanently
            </button>
        </form>
    </div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th>Program</th>
                    <th>Description</th>
                    <th>Year Effective</th>
                    <th>Status</th>
                    <th style="width: 180px;">Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($curriculum->num_rows > 0): ?>
                <?php while ($row = $curriculum->fetch_assoc()): ?>
                <tr>
                    <td>
                        <div class="curriculum-name">
                            <i class="bi bi-book-half"></i>
                            <?= htmlspecialchars($row['program_name']); ?>
                        </div>
                    </td>

                    <td><?= htmlspecialchars($row['description']); ?></td>

                    <td><?= htmlspecialchars($row['year_effective']); ?></td>

                    <td>
                        <span class="status-badge status-archived">
                            <i class="bi bi-archive-fill"></i> Archived
                        </span>
                    </td>

                    <td>
                        <div class="action-buttons">
                            <form method="POST" action="restore.php" style="display:inline-block;">
                                <input type="hidden" name="table" value="curriculum">
                                <input type="hidden" name="column" value="curriculum_id">
                                <input type="hidden" name="id" value="<?= $row['curriculum_id']; ?>">

                                <button class="btn-restore" title="Restore">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </button>
                            </form>

                            <form method="POST" action="delete_permanent.php" style="display:inline-block;">
                                <input type="hidden" name="table" value="curriculum">
                                <input type="hidden" name="column" value="curriculum_id">
                                <input type="hidden" name="id" value="<?= $row['curriculum_id']; ?>">

                                <button class="btn-delete" title="Delete Permanently" onclick="return confirm('⚠️ WARNING: This will permanently delete this curriculum. This action cannot be undone. Are you sure?');">
                                    <i class="bi bi-trash3-fill"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>

            <?php else: ?>
                <tr>
                    <td colspan="5">
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <h5 class="mt-2">No archived curriculum found</h5>
                            <p class="text-muted">Curriculum you archive will appear here.</p>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>