<?php
require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';
Auth::require('admin');

$userModel  = new UserModel();
$tutorModel = new TutorModel();

// Handle approve / reject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = intval($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($userId && in_array($action, ['approve', 'reject'], true)) {
        $newStatus = $action === 'approve' ? 'approved' : 'rejected';
        $user      = $userModel->findById($userId);

        if ($user && $user['role'] === 'tutor') {
            $userModel->updateAccountStatus($userId, $newStatus);
            $name = $user['name'];

            if ($action === 'approve') {
                setFlash('success', "<i class='fa fa-check' aria-hidden='true'></i> {$name}'s tutor account has been approved. They can now log in.");
            } else {
                setFlash('error', "<i class='fa fa-times' aria-hidden='true'></i> {$name}'s tutor application has been rejected.");
            }
        } else {
            setFlash('error', 'User not found or not a tutor.');
        }
    }

    Auth::redirect(BASE_URL . '/pages/admin/applications.php');
}

// Filter by status tab
$filter     = $_GET['status'] ?? 'pending';
$validFilters = ['pending', 'approved', 'rejected', 'all'];
if (!in_array($filter, $validFilters, true)) $filter = 'pending';

$statusArg  = $filter === 'all' ? null : $filter;
$applicants = $userModel->getAll('tutor', $statusArg);

$counts = [
    'pending'  => $userModel->countPendingTutors(),
    'approved' => 0,
    'rejected' => 0,
    'all'      => 0,
];
// Compute other counts
foreach ($userModel->getAll('tutor') as $u) {
    $counts[$u['account_status']] = ($counts[$u['account_status']] ?? 0) + 1;
    $counts['all']++;
}

$pageTitle = 'Tutor Applications';
$activeNav = 'applications';
require VIEW_PATH . '/layouts/main.php';
?>

<?php renderFlash(); ?>

<div class="flex-between mb-3">
    <div>
        <div class="card-title" style="font-size:16px">Tutor Applications</div>
        <div class="text-muted text-sm">Review and manage tutor account approval requests</div>
    </div>
    <div class="actions">
        <?php
        $tabs = ['pending' => '<i class="fa fa-hourglass-end" aria-hidden="true"></i> Pending', 'approved' => '<i class="fa fa-check" aria-hidden="true"></i> Approved', 'rejected' => '<i class="fa fa-times" aria-hidden="true"></i> Rejected', 'all' => 'All'];
        foreach ($tabs as $val => $label):
        ?>
            <a href="?status=<?= $val ?>"
                class="btn btn-sm <?= $filter === $val ? 'btn-primary' : 'btn-ghost' ?>">
                <?= $label ?>
                <?php if ($counts[$val] > 0 && $val === 'pending'): ?>
                    <span style="background:var(--warn);color:#fff;border-radius:10px;
                       padding:1px 7px;font-size:10px;margin-left:4px">
                        <?= $counts[$val] ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($filter === 'pending' && empty($applicants)): ?>
    <div class="card">
        <div class="empty">
            <div class="empty-icon"><i class="fa fa-check-circle" style="color:green;" aria-hidden="true"></i></div>
            <h3>No pending applications</h3>
            <p>All tutor applications have been reviewed. Check back later.</p>
        </div>
    </div>
<?php elseif (empty($applicants)): ?>
    <div class="card">
        <div class="empty">
            <div class="empty-icon"><i class="fa fa-inbox" aria-hidden="true"></i></div>
            <h3>No applications found</h3>
        </div>
    </div>
<?php else: ?>
    <div style="display:flex;flex-direction:column;gap:16px">
        <?php foreach ($applicants as $t): ?>
            <div class="card" style="padding:24px">
                <div style="display:flex;align-items:flex-start;gap:16px;flex-wrap:wrap">

                    <!-- Avatar + info -->
                    <div class="avatar green" style="width:52px;height:52px;font-size:20px;flex-shrink:0">
                        <?= initials($t['name']) ?>
                    </div>

                    <div style="flex:1;min-width:200px">
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px;flex-wrap:wrap">
                            <div class="fw-600" style="font-size:15px"><?= e($t['name']) ?></div>
                            <?php
                            $statusClasses = ['pending' => 'pending', 'approved' => 'approved', 'rejected' => 'cancelled'];
                            $statusLabels  = ['pending' => '<i class="fa fa-hourglass-end" aria-hidden="true"></i> Pending', 'approved' => '<i class="fa fa-check" aria-hidden="true"></i> Approved', 'rejected' => '<i class="fa fa-times" aria-hidden="true"></i> Rejected'];
                            ?>
                            <span class="badge <?= $statusClasses[$t['account_status']] ?? 'pending' ?>">
                                <?= $statusLabels[$t['account_status']] ?? $t['account_status'] ?>
                            </span>
                        </div>

                        <div style="font-size:13px;color:var(--text-2);margin-bottom:6px">
                            <i class="fa fa-envelope" aria-hidden="true"></i> <?= e($t['email']) ?>
                            &nbsp;·&nbsp;
                            <i class="fa fa-book" aria-hidden="true"></i> <?= e($t['subject'] ?? 'No subject listed') ?>
                            &nbsp;·&nbsp;
                            <i class="fa fa-calendar" aria-hidden="true"></i> Applied <?= fDate($t['created_at']) ?>
                        </div>

                        <?php if (!empty($t['bio'])): ?>
                            <div style="font-size:13px;color:var(--text-2);background:var(--surface-2);
                      border-radius:var(--radius-sm);padding:10px 14px;margin-top:8px;
                      line-height:1.6;border-left:3px solid var(--primary)">
                                <?= e(truncate($t['bio'], 200)) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Actions -->
                    <div style="display:flex;flex-direction:column;gap:8px;min-width:120px">
                        <?php if ($t['account_status'] === 'pending'): ?>
                            <form method="POST">
                                <input type="hidden" name="user_id" value="<?= $t['id'] ?>">
                                <input type="hidden" name="action" value="approve">
                                <button class="btn btn-success" style="width:100%;justify-content:center">
                                    ✓ Approve
                                </button>
                            </form>
                            <form method="POST">
                                <input type="hidden" name="user_id" value="<?= $t['id'] ?>">
                                <input type="hidden" name="action" value="reject">
                                <button class="btn btn-danger" style="width:100%;justify-content:center"
                                    onclick="return confirm('Reject <?= e($t['name']) ?>\'s application?')">
                                    <i class="fa fa-times" aria-hidden="true"></i> Reject
                                </button>
                            </form>

                        <?php elseif ($t['account_status'] === 'approved'): ?>
                            <form method="POST">
                                <input type="hidden" name="user_id" value="<?= $t['id'] ?>">
                                <input type="hidden" name="action" value="reject">
                                <button class="btn btn-ghost btn-sm" style="width:100%;justify-content:center"
                                    onclick="return confirm('Revoke access for <?= e($t['name']) ?>?')">
                                    Revoke Access
                                </button>
                            </form>

                        <?php elseif ($t['account_status'] === 'rejected'): ?>
                            <form method="POST">
                                <input type="hidden" name="user_id" value="<?= $t['id'] ?>">
                                <input type="hidden" name="action" value="approve">
                                <button class="btn btn-success btn-sm" style="width:100%;justify-content:center">
                                    <i class="fa fa-check" aria-hidden="true"></i> Approve Instead
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require VIEW_PATH . '/layouts/main_end.php'; ?>