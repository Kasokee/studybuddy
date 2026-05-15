<?php
require_once dirname(__DIR__, 2) . '/app/helpers/bootstrap.php';

// Already logged in → go to dashboard
if (Auth::check()) Auth::redirectToDashboard();

// No pending registration in session → back to register
if (empty($_SESSION['pending_registration'])) {
    Auth::redirect(BASE_URL . '/auth/register.php');
}

$reg   = &$_SESSION['pending_registration'];
$error = '';

// ── Constants ────────────────────────────────────────────────────
const MAX_ATTEMPTS = 5;

// ── Handle OTP submit ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'verify';

    // ── Resend OTP ───────────────────────────────────────────────
    if ($action === 'resend') {
        // Rate-limit resend: only allow every 60 seconds
        $lastSent = $reg['last_resend'] ?? 0;
        if (time() - $lastSent < 60) {
            $wait  = 60 - (time() - $lastSent);
            $error = "Please wait {$wait} seconds before requesting a new code.";
        } else {
            $newOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $reg['otp']         = $newOtp;
            $reg['otp_expiry']  = time() + 600;
            $reg['attempts']    = 0;
            $reg['last_resend'] = time();

            $mailResult = Mailer::sendOtp($reg['email'], $reg['name'], $newOtp);
            if ($mailResult['success']) {
                setFlash('success', 'A new verification code has been sent to ' . $reg['email']);
            } else {
                $error = 'Could not resend email. Please try again in a moment.';
            }
        }

    // ── Verify OTP ───────────────────────────────────────────────
    } elseif ($action === 'verify') {
        // Collect the 6 individual digit inputs and join them
        $digits = '';
        for ($i = 1; $i <= 6; $i++) {
            $digits .= preg_replace('/\D/', '', $_POST["d{$i}"] ?? '');
        }
        // Also accept a single "otp" field (fallback for JS-disabled)
        if (strlen($digits) < 6) {
            $digits = preg_replace('/\D/', '', $_POST['otp'] ?? '');
        }

        if (strlen($digits) !== 6) {
            $error = 'Please enter all 6 digits of your verification code.';
        } elseif ($reg['attempts'] >= MAX_ATTEMPTS) {
            unset($_SESSION['pending_registration']);
            setFlash('error', 'Too many failed attempts. Please register again.');
            Auth::redirect(BASE_URL . '/auth/register.php');
        } elseif (time() > $reg['otp_expiry']) {
            $error = 'Your verification code has expired. Please request a new one.';
        } elseif (!hash_equals($reg['otp'], $digits)) {
            $reg['attempts']++;
            $remaining = MAX_ATTEMPTS - $reg['attempts'];
            $error     = $remaining > 0
                ? "Incorrect code. {$remaining} attempt" . ($remaining === 1 ? '' : 's') . " remaining."
                : 'Too many failed attempts. Please request a new code.';
        } else {
            // ── OTP is correct — create the account ──────────────
            $userModel  = new UserModel();
            $tutorModel = new TutorModel();
            $db         = Database::getInstance();

            $db->beginTransaction();
            try {
                $userId = $userModel->create(
                    $reg['name'], $reg['email'],
                    $reg['password'], $reg['role']
                );

                if ($reg['role'] === 'tutor' && !empty($reg['subject'])) {
                    $tutorModel->create($userId, $reg['subject'], $reg['bio'] ?? '');
                }

                $db->commit();

                // Capture reg data before clearing session (ref will become invalid)
                $regRole = $reg['role'];
                $regName = $reg['name'];

                // Clear OTP session data — account is now created
                unset($_SESSION['pending_registration']);

                // Fetch full user row (includes account_status)
                $newUser = $userModel->findById($userId);

                // Log the user in
                Auth::login([
                    'id'             => $userId,
                    'name'           => $regName,
                    'role'           => $regRole,
                    'account_status' => $newUser['account_status'] ?? 'approved',
                ]);

                // Route by role
                if ($regRole === 'tutor') {
                    Auth::redirect(BASE_URL . '/auth/account_status.php');
                } else {
                    Auth::redirectToDashboard();
                }

            } catch (Exception $e) {
                $db->rollback();
                $error = 'Account creation failed. Please try again.';
                error_log('OTP account creation error: ' . $e->getMessage());
            }
        }
    }
}

// Mask email for display: j***@example.com
function maskEmail(string $email): string
{
    [$local, $domain] = explode('@', $email, 2);
    $visible = substr($local, 0, 1);
    $stars   = str_repeat('*', max(3, strlen($local) - 1));
    return $visible . $stars . '@' . $domain;
}

$maskedEmail  = maskEmail($reg['email']);
$expiresIn    = max(0, $reg['otp_expiry'] - time());
$attemptsLeft = MAX_ATTEMPTS - ($reg['attempts'] ?? 0);
$firstName    = explode(' ', $reg['name'])[0];

$pageTitle = 'Verification';
$authWidth = '460px';
require VIEW_PATH . '/layouts/auth.php';

// Render any flash set during this request
renderFlash();
?>

  <div style="text-align:center;margin-bottom:24px">
    <div style="width:72px;height:72px;background:var(--primary-light);border-radius:50%;
                display:flex;align-items:center;justify-content:center;
                font-size:32px;margin:0 auto 16px">
      <i class="fa fa-envelope" aria-hidden="true"></i>
    </div>
    <h2 class="auth-title" style="margin-bottom:6px">Check your email</h2>
    <p style="font-size:13.5px;color:var(--text-2);line-height:1.6">
      Hi <strong><?= e($firstName) ?></strong>! We sent a 6-digit code to<br>
      <strong style="color:var(--text)"><?= e($maskedEmail) ?></strong>
    </p>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-danger">⚠️ <?= e($error) ?></div>
  <?php endif; ?>

  <!-- ── OTP Form ──────────────────────────────────────────────── -->
  <form method="POST" id="otpForm" autocomplete="off">
    <input type="hidden" name="action" value="verify">

    <!-- 6 individual digit boxes -->
    <div id="digitBoxes"
         style="display:flex;justify-content:center;gap:10px;margin-bottom:8px">
      <?php for ($i = 1; $i <= 6; $i++): ?>
      <input
        type="text"
        name="d<?= $i ?>"
        id="d<?= $i ?>"
        maxlength="1"
        inputmode="numeric"
        pattern="[0-9]"
        class="form-control"
        style="width:48px;height:56px;text-align:center;font-size:22px;
               font-weight:700;padding:0;border-radius:10px;flex-shrink:0"
        autocomplete="one-time-code"
      >
      <?php endfor; ?>
    </div>

    <!-- Fallback single input (hidden, filled by JS) -->
    <input type="hidden" name="otp" id="otpHidden">

    <!-- Expiry countdown -->
    <p style="text-align:center;font-size:12px;color:var(--text-3);margin-bottom:20px">
      Code expires in <span id="timer" style="font-weight:700;color:var(--primary)"><?= gmdate('i:s', $expiresIn) ?></span>
      &nbsp;·&nbsp;
      <?= $attemptsLeft ?> attempt<?= $attemptsLeft !== 1 ? 's' : '' ?> remaining
    </p>

    <button type="submit" class="btn btn-primary"
            style="width:100%;justify-content:center;padding:12px;font-size:14px">
      <i class="fa fa-check" aria-hidden="true"></i> Verify Email & Create Account
    </button>
  </form>

  <!-- ── Resend form ───────────────────────────────────────────── -->
  <form method="POST" id="resendForm" style="margin-top:16px;text-align:center">
    <input type="hidden" name="action" value="resend">
    <span style="font-size:13px;color:var(--text-2)">Didn't receive it?</span>
    <button type="submit" id="resendBtn" class="btn btn-ghost btn-sm"
            style="margin-left:6px" <?= (time() - ($reg['last_resend'] ?? 0)) < 60 ? 'disabled' : '' ?>>
      Resend Code
    </button>
  </form>

  <div style="text-align:center;margin-top:16px">
    <a href="<?= url('auth/register.php') ?>"
       style="font-size:12px;color:var(--text-3)">
      ← Use a different email
    </a>
  </div>

<?php require VIEW_PATH . '/layouts/auth_end.php'; ?>

<script>
// ── Digit box auto-focus & navigation ───────────────────────────
const boxes  = Array.from({length: 6}, (_, i) => document.getElementById('d' + (i + 1)));
const hidden = document.getElementById('otpHidden');

boxes.forEach((box, idx) => {
  box.addEventListener('input', e => {
    // Strip non-digits
    box.value = box.value.replace(/\D/g, '').slice(-1);
    // Auto-advance
    if (box.value && idx < 5) boxes[idx + 1].focus();
    syncHidden();
  });

  box.addEventListener('keydown', e => {
    if (e.key === 'Backspace' && !box.value && idx > 0) {
      boxes[idx - 1].focus();
    }
    // Left/Right arrow navigation
    if (e.key === 'ArrowLeft'  && idx > 0) { e.preventDefault(); boxes[idx - 1].focus(); }
    if (e.key === 'ArrowRight' && idx < 5) { e.preventDefault(); boxes[idx + 1].focus(); }
  });

  // Handle paste (e.g. paste "483920" into first box)
  box.addEventListener('paste', e => {
    e.preventDefault();
    const pasted = (e.clipboardData || window.clipboardData)
      .getData('text').replace(/\D/g, '').slice(0, 6);
    pasted.split('').forEach((ch, i) => { if (boxes[i]) boxes[i].value = ch; });
    if (pasted.length === 6) {
      boxes[5].focus();
      syncHidden();
      // Auto-submit if fully filled
      document.getElementById('otpForm').submit();
    }
  });
});

function syncHidden() {
  hidden.value = boxes.map(b => b.value).join('');
}

// Auto-focus first empty box
(boxes.find(b => !b.value) || boxes[5]).focus();

// ── Countdown timer ─────────────────────────────────────────────
let seconds = <?= $expiresIn ?>;
const timerEl   = document.getElementById('timer');
const resendBtn = document.getElementById('resendBtn');

const countdown = setInterval(() => {
  seconds--;
  if (seconds <= 0) {
    clearInterval(countdown);
    timerEl.textContent = '00:00';
    timerEl.style.color = 'var(--danger)';
    resendBtn.disabled  = false;
    return;
  }
  const m = String(Math.floor(seconds / 60)).padStart(2, '0');
  const s = String(seconds % 60).padStart(2, '0');
  timerEl.textContent = m + ':' + s;

  // Enable resend after 60 s
  if (seconds <= <?= $expiresIn - 60 ?>) {
    resendBtn.disabled = false;
  }
}, 1000);
</script>