<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$message = '';
$resetLink = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = db()->prepare('SELECT id, full_name FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expires = date('Y-m-d H:i:s', time() + 3600);
            db()->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)')
               ->execute([$user['id'], $tokenHash, $expires]);
            $resetLink = base_url('reset-password.php?token=' . urlencode($token));
        }
        $message = 'If an active account matches that email, a password reset link has been generated (valid for 1 hour).';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Password — Aureum Finance</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            'primary': '#F4C430', 'on-primary': '#241A00', 'primary-hover': '#D2A501', 'primary-container': '#FFEFCF',
            'surface': '#FFFFFF', 'on-surface': '#252525', 'surface-dim': '#FAFAF5', 'surface-container': '#F1F1ED',
            'on-surface-variant': '#5D5F5B', 'outline': '#E2E3DE', 'error': '#DC2626', 'error-container': '#FFDAD6',
            'success': '#16A34A', 'success-container': '#DCFCE7'
          },
          fontFamily: { 'headline': ['"Red Hat Text"', 'sans-serif'], 'body': ['"Instrument Sans"', 'sans-serif'] }
        }
      }
    };
  </script>
  <link href="https://fonts.googleapis.com/css2?family=Red+Hat+Text:wght@600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
</head>
<body class="min-h-screen bg-surface-dim text-on-surface font-body antialiased flex flex-col justify-center items-center p-6">
  <div class="w-full max-w-md bg-surface border border-outline rounded-xl shadow-sm p-8 flex flex-col gap-5">
    <div>
      <h1 class="font-headline text-2xl font-bold text-on-surface">Forgot Password</h1>
      <p class="text-sm text-on-surface-variant mt-1">Enter your work email to generate a secure password reset token.</p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="rounded-lg bg-error-container px-4 py-3 text-sm text-error font-medium"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($message !== ''): ?>
      <div class="rounded-lg bg-success-container px-4 py-3 text-sm text-success font-medium">
        <?= e($message) ?>
        <?php if ($resetLink !== ''): ?>
          <div class="mt-2 pt-2 border-t border-success/20 text-xs text-on-surface">
            Local XAMPP Reset Link: <a href="<?= e($resetLink) ?>" class="underline font-semibold break-all"><?= e($resetLink) ?></a>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="" class="flex flex-col gap-4">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <label class="flex flex-col gap-1.5">
        <span class="text-xs font-medium text-on-surface">Work Email</span>
        <input type="email" name="email" required placeholder="amara@savannaventures.co.ke"
               class="rounded-lg border border-outline bg-surface-dim px-3.5 py-2.5 text-sm focus:bg-surface focus:border-primary focus:ring-2 focus:ring-primary-container focus:outline-none">
      </label>
      <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-primary text-on-primary hover:bg-primary-hover font-semibold text-sm">Send Reset Link</button>
    </form>

    <div class="text-center text-sm text-on-surface-variant">
      <a href="<?= e(base_url('login.php')) ?>" class="underline hover:text-on-surface">Back to Sign In</a>
    </div>
  </div>
</body>
</html>
