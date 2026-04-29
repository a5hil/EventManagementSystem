<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/db.php';

$current_admin_id = $_SESSION['user_id'];
$success = '';
$error   = '';

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    if ($del_id === $current_admin_id) {
        $error = "You cannot delete your own account.";
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $del_id);
        if ($stmt->execute()) {
            $stmt->close();
            header("Location: view_users.php?deleted=1");
            exit();
        } else {
            $error = "Failed to delete user.";
        }
        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user_id'])) {
    $edit_id   = (int)$_POST['edit_user_id'];
    $edit_name = trim($_POST['name'] ?? '');
    $edit_email= trim($_POST['email'] ?? '');
    $edit_role = $_POST['role'] ?? 'user';
    $new_pass  = trim($_POST['new_password'] ?? '');

    if (empty($edit_name) || empty($edit_email)) {
        $error = "Name and email are required.";
    } elseif (!filter_var($edit_email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address.";
    } elseif ($edit_id === $current_admin_id && $edit_role !== 'admin') {
        $error = "You cannot change your own role.";
    } else {
        $chk = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $chk->bind_param("si", $edit_email, $edit_id);
        $chk->execute();
        $chk->store_result();

        if ($chk->num_rows > 0) {
            $error = "That email is already in use by another user.";
        } else {
            if (!empty($new_pass)) {
                $hashed = password_hash($new_pass, PASSWORD_BCRYPT);
                $stmt = $conn->prepare("UPDATE users SET name=?, email=?, role=?, password=? WHERE user_id=?");
                $stmt->bind_param("ssssi", $edit_name, $edit_email, $edit_role, $hashed, $edit_id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET name=?, email=?, role=? WHERE user_id=?");
                $stmt->bind_param("sssi", $edit_name, $edit_email, $edit_role, $edit_id);
            }
            if ($stmt->execute()) {
                $stmt->close();
                $chk->close();
                header("Location: view_users.php?updated=1");
                exit();
            } else {
                $error = "Failed to update user: " . $conn->error;
            }
            $stmt->close();
        }
        $chk->close();
    }
}

if (isset($_GET['updated'])) $success = "User updated successfully.";
if (isset($_GET['deleted'])) $success = "User deleted successfully.";

$edit_user = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT user_id, name, email, role FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $_GET['edit']);
    $stmt->execute();
    $edit_user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$users = [];
$result = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) $users[] = $row;
}
?>

<?php require_once '../includes/header.php'; ?>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-4 mb-4" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i><?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-4 mb-4" role="alert">
        <i class="fa-solid fa-circle-exclamation me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">

    <?php if ($edit_user): ?>
    <div class="col-12">
        <div class="dashboard-card border-0 shadow-sm">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold m-0"><i class="fa-solid fa-user-pen me-2 text-primary"></i>Edit User</h5>
                <a href="view_users.php" class="btn btn-sm btn-light rounded-pill px-3">
                    <i class="fa-solid fa-xmark me-1"></i> Cancel
                </a>
            </div>
            <form method="POST" action="view_users.php" autocomplete="off">
                <input type="hidden" name="edit_user_id" value="<?= $edit_user['user_id'] ?>">

                <div style="position:absolute; left:-9999px; width:1px; height:1px; overflow:hidden;" aria-hidden="true">
                    <input type="text"     name="_dummy_name"  tabindex="-1" autocomplete="username">
                    <input type="email"    name="_dummy_email" tabindex="-1" autocomplete="email">
                    <input type="password" name="_dummy_pass"  tabindex="-1" autocomplete="current-password">
                </div>

                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label text-muted fw-semibold" style="font-size:0.85rem;">Full Name</label>
                        <input type="text" name="name" class="form-control rounded-3" required
                               autocomplete="off" readonly onfocus="this.removeAttribute('readonly')"
                               value="<?= htmlspecialchars($edit_user['name']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-muted fw-semibold" style="font-size:0.85rem;">Email Address</label>
                        <input type="text" name="email" class="form-control rounded-3" required
                               autocomplete="off" readonly onfocus="this.removeAttribute('readonly')"
                               value="<?= htmlspecialchars($edit_user['email']) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label text-muted fw-semibold" style="font-size:0.85rem;">Role</label>
                        <select name="role" class="form-select rounded-3" <?= $edit_user['user_id'] === $current_admin_id ? 'disabled' : '' ?>>
                            <option value="user"  <?= $edit_user['role'] === 'user'  ? 'selected' : '' ?>>User</option>
                            <option value="admin" <?= $edit_user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                        </select>
                        <?php if ($edit_user['user_id'] === $current_admin_id): ?>
                            <input type="hidden" name="role" value="admin">
                        <?php endif; ?>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-muted fw-semibold" style="font-size:0.85rem;">New Password <span class="text-muted fw-normal">(leave blank to keep current)</span></label>
                        <input type="password" name="new_password" class="form-control rounded-3"
                               placeholder="••••••••" autocomplete="new-password">
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary rounded-pill w-100">Save</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="col-12">
        <div class="dashboard-card p-0 overflow-hidden mt-2">
            <div class="p-4 border-bottom border-light d-flex justify-content-between align-items-center flex-wrap gap-3">
                <h5 class="fw-bold m-0">Registered Users</h5>

                <div class="d-flex gap-3 align-items-center flex-wrap">
                    <div class="search-bar" style="width: 250px;">
                        <i class="fa-solid fa-search" style="font-size: 0.85rem;"></i>
                        <input type="text" id="userSearchInput" placeholder="Search users..." style="background: var(--app-bg); box-shadow: none;">
                    </div>
                    <select id="roleFilterSelect" class="form-select rounded-pill border-0 text-muted shadow-sm bg-light ps-3" style="width: auto; font-size: 0.85rem;">
                        <option value="all">All Roles</option>
                        <option value="admin">Admin</option>
                        <option value="user">User</option>
                    </select>
                    <select id="usrDateFilterSelect" class="form-select rounded-pill border-0 text-muted shadow-sm bg-light ps-3" style="width: auto; font-size: 0.85rem;">
                        <option value="all">All Time</option>
                        <option value="today">Today</option>
                        <option value="this_week">This Week</option>
                        <option value="this_month">This Month</option>
                        <option value="last_month">Last Month</option>
                        <option value="last_3_months">Last 3 Months</option>
                        <option value="this_year">This Year</option>
                    </select>
                    <div style="width: 1px; height: 28px; background: var(--border-color);"></div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted fw-semibold" style="font-size: 0.82rem; white-space: nowrap;">From:</span>
                        <input type="date" id="usrDateFrom" class="form-control form-control-sm rounded-pill border-0 shadow-sm bg-light text-muted px-3" style="font-size: 0.82rem; cursor: pointer; min-width: 130px;">
                        <span class="text-muted fw-semibold" style="font-size: 0.82rem; white-space: nowrap;">To:</span>
                        <input type="date" id="usrDateTo" class="form-control form-control-sm rounded-pill border-0 shadow-sm bg-light text-muted px-3" style="font-size: 0.82rem; cursor: pointer; min-width: 130px;">
                        <button id="usrClearDate" class="btn btn-sm text-muted" style="background: transparent; border: none; padding: 2px 5px;" title="Clear date range"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: var(--card-alt-bg);">
                        <tr>
                            <th class="ps-4 fw-semibold border-0 py-3">User ID <i class="fa-solid fa-sort ms-1"></i></th>
                            <th class="fw-semibold border-0 py-3">Name <i class="fa-solid fa-sort ms-1"></i></th>
                            <th class="fw-semibold border-0 py-3">Email <i class="fa-solid fa-sort ms-1"></i></th>
                            <th class="fw-semibold border-0 py-3">Role <i class="fa-solid fa-sort ms-1"></i></th>
                            <th class="fw-semibold border-0 py-3">Joined Date <i class="fa-solid fa-sort ms-1"></i></th>
                            <th class="pe-4 text-end fw-semibold border-0 py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="usersTableBody">
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <div class="text-muted"><i class="fa-solid fa-users fa-2x mb-3"></i></div>
                                    <h6 class="fw-bold">No users found.</h6>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                                <tr class="user-row" data-role="<?= strtolower($user['role']) ?>" data-date="<?= date('Y-m-d', strtotime($user['created_at'])) ?>">
                                    <td class="ps-4">
                                        <span class="text-muted fw-medium" style="font-size: 0.85rem;">USR-<?= str_pad($user['user_id'], 4, '0', STR_PAD_LEFT) ?></span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="rounded-circle d-flex align-items-center justify-content-center me-3 fw-bold"
                                                 style="width: 36px; height: 36px; background-color: var(--primary-light); color: var(--primary-color); font-size: 0.85rem; flex-shrink: 0;">
                                                <?= strtoupper(substr($user['name'], 0, 1)) ?>
                                            </div>
                                            <span class="fw-bold text-main"><?= htmlspecialchars($user['name']) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="text-muted" style="font-size: 0.85rem;"><?= htmlspecialchars($user['email']) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($user['role'] === 'admin'): ?>
                                            <span class="status-pill status-cancelled">Admin</span>
                                        <?php else: ?>
                                            <span class="status-pill status-pending">User</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="text-muted" style="font-size: 0.85rem;"><?= date('M d, Y', strtotime($user['created_at'])) ?></span>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <a href="view_users.php?edit=<?= $user['user_id'] ?>"
                                           class="text-primary me-3 text-decoration-none" title="Edit User">
                                            <i class="fa-solid fa-pen"></i>
                                        </a>
                                        <?php if ($user['user_id'] !== $current_admin_id): ?>
                                            <a href="view_users.php?delete=<?= $user['user_id'] ?>"
                                               class="text-danger text-decoration-none" title="Delete User"
                                               onclick="return confirm('Delete <?= addslashes(htmlspecialchars($user['name'])) ?>? All their bookings and payments will also be removed.')">
                                                <i class="fa-solid fa-trash"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted" title="Cannot delete your own account" style="cursor: default;">
                                                <i class="fa-solid fa-trash opacity-25"></i>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/view_users.js"></script>

<?php require_once '../includes/footer.php'; ?>
