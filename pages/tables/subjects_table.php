<?php
// expects: $subjects = $conn->query("
//      SELECT s.subject_id, s.subject_code, s.subject_name, s.units,
//             s.lec_hours, s.lab_hours, s.year_level,
//             s.semester, s.archived,
//             c.description AS curriculum_name,
//             p.program_name
//      FROM subjects s
//      LEFT JOIN curriculum c ON c.curriculum_id = s.curriculum_id
//      LEFT JOIN program p ON p.program_id = c.program_id
//      WHERE s.archived = 1
//      ORDER BY p.program_name, c.description, s.year_level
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
        font-size: 3.2rem;
        color: #d1d5db;
        margin-bottom: 1rem;
    }

    .subject-name {
        font-weight: 600;
        color: var(--dark-color);
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }
    .subject-name i {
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
            <i class="bi bi-archive me-2"></i> Archived Subjects
        </h4>
    </div>

    <?php if ($subjects->num_rows > 0): ?>
    <div class="bulk-actions">
        <form method="POST" action="restore_all.php" style="display:inline-block;">
            <input type="hidden" name="table" value="subjects">
            <button type="submit" class="btn-bulk btn-restore-all" onclick="return confirm('Are you sure you want to restore all archived subjects?');">
                <i class="bi bi-arrow-counterclockwise"></i> Restore All
            </button>
        </form>

        <form method="POST" action="delete_all.php" style="display:inline-block;">
            <input type="hidden" name="table" value="subjects">
            <button type="submit" class="btn-bulk btn-delete-all" onclick="return confirm('⚠️ WARNING: This will permanently delete all archived subjects. This action cannot be undone. Are you sure?');">
                <i class="bi bi-trash3-fill"></i> Delete All Permanently
            </button>
        </form>
    </div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th>Subject Code</th>
                    <th>Subject Title</th>
                    <th>Program</th>
                    <th>Curriculum</th>
                    <th>Units</th>
                    <th>Year</th>
                    <th>Semester</th>
                    <th>Status</th>
                    <th style="width: 180px;">Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($subjects->num_rows > 0): ?>
                <?php while($row = $subjects->fetch_assoc()): ?>
                <tr>
                    <td>
                        <div class="subject-name">
                            <i class="bi bi-journal-text"></i>
                            <?= htmlspecialchars($row['subject_code']) ?>
                        </div>
                    </td>

                    <td><?= htmlspecialchars($row['subject_name']) ?></td>

                    <td><?= htmlspecialchars($row['program_name']) ?></td>

                    <td><?= htmlspecialchars($row['curriculum_name']) ?></td>

                    <td><?= htmlspecialchars($row['units']) ?></td>

                    <td><?= htmlspecialchars($row['year_level']) ?></td>

                    <td><?= htmlspecialchars($row['semester']) ?></td>

                    <td>
                        <span class="status-badge status-archived">
                            <i class="bi bi-archive-fill"></i> Archived
                        </span>
                    </td>

                    <td>
                        <div class="action-buttons">
                            <form method="POST" action="restore.php" style="display:inline-block;">
                                <input type="hidden" name="table" value="subjects">
                                <input type="hidden" name="column" value="subject_id">
                                <input type="hidden" name="id" value="<?= $row['subject_id'] ?>">

                                <button class="btn-restore" title="Restore">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </button>
                            </form>

                            <form method="POST" action="delete_permanent.php" style="display:inline-block;">
                                <input type="hidden" name="table" value="subjects">
                                <input type="hidden" name="column" value="subject_id">
                                <input type="hidden" name="id" value="<?= $row['subject_id'] ?>">

                                <button class="btn-delete" title="Delete Permanently" onclick="return confirm('⚠️ WARNING: This will permanently delete this subject. This action cannot be undone. Are you sure?');">
                                    <i class="bi bi-trash3-fill"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>

            <?php else: ?>
                <tr>
                    <td colspan="9">
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <h5>No archived subjects found</h5>
                            <p class="text-muted">Subjects you archive will appear here.</p>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>