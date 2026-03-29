<?php
require_once dirname(__DIR__, 2) . '/app/helpers/bootstrap.php';

// Already logged in → route to dashboard or status page
if (Auth::check()) Auth::redirectToDashboard();

$error   = '';
$msgCode = $_GET['msg'] ?? '';
$email   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Please fill in all fields.';
    } else {
        $userModel = new UserModel();
        $user      = $userModel->findByEmail($email);

        if ($user && password_verify($password, $user['password'])) {
            Auth::login($user);

            // Tutors with non-approved status go to the status page
            if ($user['role'] === 'tutor' && $user['account_status'] !== 'approved') {
                Auth::redirect(BASE_URL . '/auth/account_status.php');
            }

            Auth::redirectToDashboard();
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$pageTitle = 'Sign In';
require VIEW_PATH . '/layouts/auth.php';
?>

  <h2 class="auth-title">Welcome back</h2>
  <p class="auth-sub">Sign in to your account to continue</p>

  <?php if ($error): ?>
    <div class="alert alert-danger">⚠️ <?= e($error) ?></div>
  <?php endif; ?>

  <?php
  $infoMessages = [
    'registered'     => ['success', 'Account created! Please log in.'],
    'login_required' => ['info',    'Please log in to continue.'],
    'unauthorized'   => ['danger',  'You do not have permission to access that page.'],
    'logged_out'     => ['info',    'You have been signed out. See you soon!'],
  ];
  if (isset($infoMessages[$msgCode])):
    [$type, $msg] = $infoMessages[$msgCode];
  ?>
    <div class="alert alert-<?= $type ?>"><?= $type === 'success' ? '✅' : 'ℹ️' ?> <?= e($msg) ?></div>
  <?php endif; ?>

  <form method="POST" novalidate>
    <div class="form-group">
      <label for="email">Email Address</label>
      <input id="email" type="email" name="email" class="form-control"
             placeholder="you@example.com" value="<?= e($email) ?>" required autofocus>
    </div>
    <div class="form-group">
      <label for="password">Password</label>
      <input id="password" type="password" name="password" class="form-control"
             placeholder="••••••••" required>
    </div>
    <button type="submit" class="btn btn-primary"
            style="width:100%;justify-content:center;padding:11px">
      Sign In →
    </button>
  </form>

  <div class="auth-footer">
    No account? <a href="<?= url('auth/register.php') ?>">Create one</a>
  </div>

<?php require VIEW_PATH . '/layouts/auth_end.php'; ?>