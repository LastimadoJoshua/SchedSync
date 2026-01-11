<?php
/*
EXPECTED QUERY:

$users = $conn->query("
    SELECT user_id, firstname, lastname, username, email, role, archived
    FROM users
    WHERE archived = 1
    ORDER BY role, lastname
");
*/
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
        background: rgba(107,114,128,0.15);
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

    .user-name {
        font-weight: 600;
        color: var(--dark-color);
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }
    .user-name i {
        color: var(--primary-green);
    }
</style>

<div class="main-card">
    <div class="card-header-custom">
        <h4 class="m-0 d-flex align-items-center">
            <i class="bi bi-archive me-2"></i> Archived Users
        </h4>
    </div>

    <div class="table-responsive">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th style="width:130px;">Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($users->num_rows > 0): ?>
                <?php while($row = $users->fetch_assoc()): ?>

                <tr>
                    <td>
                        <div class="user-name">
                            <i class="bi bi-person-circle"></i>
                            <?= htmlspecialchars($row['firstname'] . " " . $row['lastname']) ?>
                        </div>
                    </td>

                    <td><?= htmlspecialchars($row['username']) ?></td>

                    <td><?= htmlspecialchars($row['email']) ?></td>

                    <td><?= htmlspecialchars(ucfirst($row['role'])) ?></td>

                    <td>
                        <span class="status-badge status-archived">
                            <i class="bi bi-archive-fill"></i> Archived
                        </span>
                    </td>

                    <td>
                        <form method="POST" action="restore.php">
                            <input type="hidden" name="table" value="users">
                            <input type="hidden" name="column" value="user_id">
                            <input type="hidden" name="id" value="<?= $row['user_id'] ?>">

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
                            <h5>No archived users found</h5>
                            <p class="text-muted">Users you archive will appear here.</p>
                        </div>
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>
