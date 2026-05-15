<?php
require_once dirname(__DIR__, 2) . '/app/helpers/bootstrap.php';

// Must be logged in
if (!Auth::check()) {
    Auth::redirect(BASE_URL . '/auth/login.php?msg=login_required');
}

// Only tutors need status approval — others go to dashboard
if (Auth::role() !== 'tutor') {
    Auth::redirectToDashboard();
}

// Always re-fetch status from DB so the page reflects latest admin decision
Auth::refreshStatus();
$status = Auth::accountStatus();

// If now approved, redirect to dashboard
if ($status === 'approved') {
    Auth::redirectToDashboard();
}

$user      = Auth::user();
$userName  = $user['name'];
$firstName = explode(' ', $userName)[0];

$pageTitle = 'Account Status';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <style>
        /* ── Status page specific styles ── */
        .status-wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #eef1fe 0%, #f6f7fb 60%, #e6faf3 100%);
            padding: 24px;
        }

        .status-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 48px 40px;
            width: 100%;
            max-width: 500px;
            text-align: center;
            box-shadow: 0 8px 40px rgba(79, 110, 247, .12);
        }

        .status-icon {
            width: 88px;
            height: 88px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            margin: 0 auto 24px;
        }

        .status-icon.pending {
            background: var(--warn-light);
        }

        .status-icon.rejected {
            background: var(--danger-light);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        .status-badge.pending {
            background: var(--warn-light);
            color: #92400e;
        }

        .status-badge.rejected {
            background: var(--danger-light);
            color: #991b1b;
        }

        .status-title {
            font-family: var(--font);
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--text);
        }

        .status-desc {
            font-size: 14px;
            color: var(--text-2);
            line-height: 1.7;
            margin-bottom: 32px;
        }

        .steps {
            background: var(--surface-2);
            border-radius: var(--radius);
            padding: 20px 24px;
            text-align: left;
            margin-bottom: 28px;
        }

        .steps-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--text-3);
            margin-bottom: 14px;
        }

        .step {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 12px;
        }

        .step:last-child {
            margin-bottom: 0;
        }

        .step-dot {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .step-dot.done {
            background: var(--accent);
            color: #fff;
        }

        .step-dot.current {
            background: var(--warn);
            color: #fff;
        }

        .step-dot.waiting {
            background: var(--border);
            color: var(--text-3);
        }

        .step-dot.blocked {
            background: var(--danger-light);
            color: var(--danger);
        }

        .step-text strong {
            display: block;
            font-size: 13px;
            font-weight: 600;
        }

        .step-text span {
            font-size: 12px;
            color: var(--text-2);
        }

        .refresh-hint {
            font-size: 12px;
            color: var(--text-3);
            margin-top: 16px;
        }

        .refresh-hint a {
            color: var(--primary);
        }

        .logo-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-bottom: 32px;
        }

        .logo-bar .logo-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: var(--primary);
            display: grid;
            place-items: center;
            font-size: 16px;
            color: #fff;
        }

        .logo-bar span {
            font-family: var(--font);
            font-weight: 700;
            font-size: 18px;
        }

        .logo-bar span em {
            color: var(--primary);
            font-style: normal;
        }

        /* Auto-refresh countdown */
        #countdown {
            font-weight: 700;
            color: var(--primary);
        }
    </style>
</head>

<body>
    <div class="status-wrap">
        <div class="status-card">

            <div class="logo-bar">
                <div class="logo-icon"><i class="fa fa-book" style="color: white; font-size: 18px;" aria-hidden="true"></i></div>
                <span>Study<em>Buddy</em></span>
            </div>

            <?php if ($status === 'pending'): ?>
                <div class="status-icon pending"><i class="fa fa-hourglass-end" aria-hidden="true"></i></div>
                <div class="status-badge pending"><i class="fa fa-hourglass-end" aria-hidden="true"></i> Under Review</div>
                <div class="status-title">Application Submitted!</div>
                <div class="status-desc">
                    Hi <strong><?= e($firstName) ?></strong>! Your tutor account is currently being reviewed by the admin team.
                    You'll be able to access your dashboard once your account is approved.
                    This usually takes less than 24 hours.
                </div>

                <div class="steps">
                    <div class="steps-title">Application Progress</div>
                    <div class="step">
                        <div class="step-dot done"><i class="fa fa-check" aria-hidden="true"></i></div>
                        <div class="step-text">
                            <strong>Account Created</strong>
                            <span>Your account has been successfully registered.</span>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-dot current">2</div>
                        <div class="step-text">
                            <strong>Admin Review</strong>
                            <span>Your profile and credentials are being reviewed.</span>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-dot waiting">3</div>
                        <div class="step-text">
                            <strong>Access Granted</strong>
                            <span>You'll get full access to your tutor dashboard.</span>
                        </div>
                    </div>
                </div>

                <button onclick="checkStatus()" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px;font-size:14px">
                    <i class="fa fa-refresh" aria-hidden="true"></i> Check Status
                </button>
                <p class="refresh-hint">
                    Auto-checking in <span id="countdown">30</span>s &nbsp;·&nbsp;
                    <a href="<?= url('auth/logout.php') ?>">Sign out</a>
                </p>

            <?php elseif ($status === 'rejected'): ?>
                <!-- ── REJECTED STATE ────────────────────────────────── -->
                <div class="status-icon rejected"><i class="fa fa-times" aria-hidden="true"></i></div>
                <div class="status-badge rejected"><i class="fa fa-times" aria-hidden="true"></i> Application Rejected</div>
                <div class="status-title">Application Not Approved</div>
                <div class="status-desc">
                    Hi <strong><?= e($firstName) ?></strong>, unfortunately your tutor application was not approved at this time.
                    This could be due to incomplete information or capacity limits. Please contact the admin team for more details.
                </div>

                <div class="steps">
                    <div class="steps-title">Application Progress</div>
                    <div class="step">
                        <div class="step-dot done"><i class="fa fa-check" aria-hidden="true"></i></div>
                        <div class="step-text">
                            <strong>Account Created</strong>
                            <span>Your account was registered.</span>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-dot done"><i class="fa fa-check" aria-hidden="true"></i></div>
                        <div class="step-text">
                            <strong>Admin Review</strong>
                            <span>Your application was reviewed by the admin team.</span>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-dot blocked"><i class="fa fa-times" aria-hidden="true"></i></div>
                        <div class="step-text">
                            <strong>Access Denied</strong>
                            <span>Your application was not approved.</span>
                        </div>
                    </div>
                </div>

                <a href="mailto:admin@studybuddy.com" class="btn btn-ghost"
                    style="width:100%;justify-content:center;padding:12px;margin-bottom:12px">
                    <i class="fa fa-envelope" aria-hidden="true"></i> Contact Admin
                </a>
                <a href="<?= url('auth/logout.php') ?>" class="btn btn-danger"
                    style="width:100%;justify-content:center;padding:12px">
                    Sign Out
                </a>
            <?php endif; ?>

        </div>
    </div>

    <script src="<?= url('assets/js/app.js') ?>"></script>
    <script>
        <?php if ($status === 'pending'): ?>
            // Auto-refresh countdown
            let seconds = 30;
            const countEl = document.getElementById('countdown');

            const tick = setInterval(() => {
                seconds--;
                if (countEl) countEl.textContent = seconds;
                if (seconds <= 0) {
                    clearInterval(tick);
                    window.location.reload();
                }
            }, 1000);

            function checkStatus() {
                clearInterval(tick);
                window.location.reload();
            }
        <?php endif; ?>
    </script>
</body>

</html>