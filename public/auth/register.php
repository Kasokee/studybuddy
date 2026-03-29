<?php
require_once dirname(__DIR__, 2) . '/app/helpers/bootstrap.php';

// Already logged in → go to dashboard
if (Auth::check()) Auth::redirectToDashboard();

$error  = '';
$fields = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = [
        'name'    => trim($_POST['name']    ?? ''),
        'email'   => trim($_POST['email']   ?? ''),
        'password'=> $_POST['password']     ?? '',
        'confirm' => $_POST['confirm']      ?? '',
        'role'    => $_POST['role']         ?? 'student',
        'subject' => trim($_POST['subject'] ?? ''),
        'bio'     => trim($_POST['bio']     ?? ''),
    ];

    // ── Validation ───────────────────────────────────────────────
    if (!$fields['name'] || !$fields['email'] || !$fields['password'] || !$fields['confirm']) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($fields['password']) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($fields['password'] !== $fields['confirm']) {
        $error = 'Passwords do not match.';
    } elseif (!in_array($fields['role'], ['student', 'tutor'], true)) {
        $error = 'Please select a valid role.';
    } elseif ($fields['role'] === 'tutor' && !$fields['subject']) {
        $error = 'Please enter your subject or specialization.';
    } else {
        $userModel = new UserModel();

        if ($userModel->emailExists($fields['email'])) {
            $error = 'That email address is already registered.';
        } else {
            // ── Generate OTP ─────────────────────────────────────
            $otp       = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $otpExpiry = time() + 600; // 10 minutes

            // ── Store registration data + OTP in session ─────────
            $_SESSION['pending_registration'] = [
                'name'       => $fields['name'],
                'email'      => $fields['email'],
                'password'   => $fields['password'], // hashed later
                'role'       => $fields['role'],
                'subject'    => $fields['subject'],
                'bio'        => $fields['bio'],
                'otp'        => $otp,
                'otp_expiry' => $otpExpiry,
                'attempts'   => 0,
            ];

            // ── Send OTP via Brevo ───────────────────────────────
            $mailResult = Mailer::sendOtp($fields['email'], $fields['name'], $otp);

            // Optional: log the result
            error_log('Mailer result: ' . json_encode($mailResult));

            if ($mailResult['success']) {
                // Redirect to OTP verification page
                Auth::redirect(BASE_URL . '/auth/verify_otp.php');
            } else {
                // Email failed — clear session and show error
                unset($_SESSION['pending_registration']);
                $error = $mailResult['error'] ?? 'Could not send verification email. Please check your email address and try again.';
            }
        }
    }
}

$pageTitle = 'Create Account';
$authWidth = '480px';
require VIEW_PATH . '/layouts/auth.php';
?>

<h2 class="auth-title">Create an account</h2>
<p class="auth-sub">Join <?= APP_NAME ?> as a student or tutor</p>

<?php if ($error): ?>
  <div class="alert alert-danger">⚠️ <?= e($error) ?></div>
<?php endif; ?>

<form method="POST" novalidate>
  <div class="form-group">
    <label for="name">Full Name <span style="color:var(--danger)">*</span></label>
    <input id="name" type="text" name="name" class="form-control"
           placeholder="Juan dela Cruz"
           value="<?= e($fields['name'] ?? '') ?>" required autofocus>
  </div>

  <div class="form-group">
    <label for="reg-email">Email Address <span style="color:var(--danger)">*</span></label>
    <input id="reg-email" type="email" name="email" class="form-control"
           placeholder="you@example.com"
           value="<?= e($fields['email'] ?? '') ?>" required>
    <div class="form-hint">A 6-digit verification code will be sent to this address.</div>
  </div>

  <div class="form-row">
    <div class="form-group">
      <label for="password">Password <span style="color:var(--danger)">*</span></label>
      <input id="password" type="password" name="password" class="form-control"
             placeholder="Min. 6 characters" required>
    </div>
    <div class="form-group">
      <label for="confirm">Confirm Password <span style="color:var(--danger)">*</span></label>
      <input id="confirm" type="password" name="confirm" class="form-control"
             placeholder="Repeat password" required>
    </div>
  </div>

  <div class="form-group">
    <label for="role">I am a… <span style="color:var(--danger)">*</span></label>
    <select id="role" name="role" class="form-control" onchange="toggleTutorFields()">
      <option value="student" <?= ($fields['role'] ?? 'student') === 'student' ? 'selected' : '' ?>>
        🎓 Student – get started right away
      </option>
      <option value="tutor" <?= ($fields['role'] ?? '') === 'tutor' ? 'selected' : '' ?>>
        👨‍🏫 Tutor – requires admin approval
      </option>
    </select>
  </div>

  <div id="tutorNotice"
       style="display:<?= ($fields['role'] ?? '') === 'tutor' ? 'block' : 'none' ?>;
              background:var(--warn-light);border:1px solid #fcd34d;
              border-radius:var(--radius-sm);padding:10px 14px;
              font-size:12.5px;color:#92400e;margin-bottom:16px">
    ⏳ <strong>Heads up:</strong> Tutor accounts require admin approval before you can access your dashboard.
  </div>

  <div id="tutorFields"
       style="display:<?= ($fields['role'] ?? '') === 'tutor' ? 'block' : 'none' ?>">
    <div class="form-group">
      <label for="subject">Subject / Specialization <span style="color:var(--danger)">*</span></label>
      <input id="subject" type="text" name="subject" class="form-control"
             placeholder="e.g. Mathematics, Biology, English"
             value="<?= e($fields['subject'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label for="bio">Short Bio <span class="text-muted">(optional)</span></label>
      <textarea id="bio" name="bio" class="form-control"
                placeholder="Tell students a little about yourself…"><?= e($fields['bio'] ?? '') ?></textarea>
    </div>
  </div>

  <button type="submit" class="btn btn-primary"
          style="width:100%;justify-content:center;padding:12px;font-size:14px">
    Continue — Send Verification Code →
  </button>
</form>

<div class="auth-footer">
  Already have an account? <a href="<?= url('auth/login.php') ?>">Sign in</a>
</div>

<?php require VIEW_PATH . '/layouts/auth_end.php'; ?>

<script>
function toggleTutorFields() {
  const isTutor = document.getElementById('role').value === 'tutor';
  document.getElementById('tutorFields').style.display  = isTutor ? 'block' : 'none';
  document.getElementById('tutorNotice').style.display  = isTutor ? 'block' : 'none';
}
</script>