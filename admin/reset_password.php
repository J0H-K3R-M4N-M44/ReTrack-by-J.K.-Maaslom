<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/password_reset.php';
startAppSession();

header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');

$csrf = csrfToken();
$token = is_string($_POST['token'] ?? ($_GET['token'] ?? null))
    ? (string) ($_POST['token'] ?? $_GET['token'])
    : '';
$tokenIsValid = preg_match('/^[a-f0-9]{64}$/', $token) === 1;
$initialGet = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET';
$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmPassword = is_string($_POST['confirm_password'] ?? null)
        ? $_POST['confirm_password']
        : '';

    if (!csrfIsValid(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '')) {
        $message = 'This form expired. Reload the page and try again.';
    } elseif (!$tokenIsValid) {
        $message = 'This reset link is invalid or has expired. Request a new one.';
    } elseif (!passwordIsAcceptable($password)) {
        $message = 'Choose a password with at least 12 characters and at most 72 UTF-8 bytes.';
    } elseif (!hash_equals($password, $confirmPassword)) {
        $message = 'The passwords do not match.';
    } else {
        try {
            $success = completeAdminPasswordReset($token, $password);
            $message = $success
                ? 'Your password has been updated. You can now sign in.'
                : 'This reset link is invalid or has expired. Request a new one.';
        } catch (Throwable $exception) {
            error_log('RepairTrack password reset completion failed: ' . get_class($exception));
            $message = 'We could not update the password right now. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Choose a New Password | RepairTrack</title>
    <link rel="stylesheet" href="../css/base.css">
    <link rel="stylesheet" href="../css/login.css">
</head>
<body class="page-fade">
    <video class="bg-video" autoplay muted loop playsinline aria-hidden="true">
        <source src="../assets/login-bg.mp4" type="video/mp4">
    </video>
    <div class="video-overlay" aria-hidden="true"></div>

    <main class="login-scene">
        <div class="login-shell">
            <div class="brand-wrap">
                <div class="brand-tag">Account Recovery</div>
                <h1 class="brand-title">RepairTrack</h1>
            </div>

            <div class="login-content">
                <section class="login-panel reset-panel">
                    <h2>Choose a new password</h2>
                    <p class="reset-copy">Use at least 12 characters and at most 72 UTF-8 bytes. This link works once and expires after 30 minutes.</p>

                    <?php if ($message !== ''): ?>
                        <div class="reset-box" role="<?php echo $success ? 'status' : 'alert'; ?>">
                            <?php echo h($message); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!$success && ($initialGet || $tokenIsValid)): ?>
                        <form action="reset_password.php" method="POST" autocomplete="on">
                            <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
                            <input type="hidden" id="reset-token" name="token" value="<?php echo h($token); ?>">
                            <p id="reset-token-help" class="reset-copy" hidden>Open this page from your password-reset email to load its one-time link.</p>
                            <noscript><p class="reset-copy">Enable JavaScript to load the one-time token securely from this email link.</p></noscript>

                            <label class="field-label" for="password">New password</label>
                            <div class="input-wrap">
                                <input type="password" id="password" name="password" autocomplete="new-password" required>
                            </div>

                            <label class="field-label" for="confirm-password">Confirm new password</label>
                            <div class="input-wrap">
                                <input type="password" id="confirm-password" name="confirm_password" autocomplete="new-password" required>
                            </div>

                            <button type="submit" class="login-btn">Update password</button>
                        </form>
                    <?php endif; ?>

                    <p class="reset-copy"><a href="login.php">Back to login</a></p>
                </section>
            </div>
        </div>
    </main>
    <script>
        (() => {
            const tokenField = document.getElementById('reset-token');
            const form = tokenField?.form;
            const help = document.getElementById('reset-token-help');
            if (!tokenField || !form) return;

            // New links carry the credential in the URL fragment. Fragments are
            // not sent in HTTP requests or access-log query strings.
            const fragmentToken = new URLSearchParams(window.location.hash.slice(1)).get('token') || '';
            if (/^[a-f0-9]{64}$/.test(fragmentToken)) tokenField.value = fragmentToken;

            // Also clean legacy query-string links after copying their token into
            // the hidden POST field. Never retain the credential in browser history.
            if (window.location.search || window.location.hash) {
                window.history.replaceState(null, document.title, window.location.pathname);
            }
            if (!/^[a-f0-9]{64}$/.test(tokenField.value)) {
                if (help) help.hidden = false;
                form.addEventListener('submit', event => {
                    if (!/^[a-f0-9]{64}$/.test(tokenField.value)) {
                        event.preventDefault();
                        if (help) help.hidden = false;
                    }
                });
            }
        })();
    </script>
    <script src="../js/trans.js"></script>
    <script src="../js/rt-tour.js" defer></script>
</body>
</html>
