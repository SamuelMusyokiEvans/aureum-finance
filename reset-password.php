<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if ($token === '') {
        $error = 'Missing reset token.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $tokenHash = hash('sha256', $token);
        $stmt = db()->prepare(
            'SELECT id, user_id FROM password_resets
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()
             LIMIT 1'
        );
        $stmt->execute([$tokenHash]);
        $row = $stmt->fetch();

        if (!$row) {
            $error = 'This reset link is invalid or has expired.';
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $row['user_id']]);
                $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')->execute([$row['id']]);
                $pdo->commit();
                $success = 'Your password has been reset successfully. You can now sign in.';
            } catch (Throwable $e) {
                $pdo->rollBack();
                $error = 'Could not reset password. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Set New Password — Aureum Finance</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            'primary': '#F4C430', 'on-primary': '#241A00', 'primary-hover': '#D2A501', 'primary-container': '#FFEFCF',
            'surface': '#FFFFFF', 'on-surface': '#252525', 'surface-dim': '#FAFAF5', 'outline': '#E2E3DE',
            'error': '#DC2626', 'error-container': '#FFDAD6', 'success': '#16A34A', 'success-container': '#DCFCE7'
          },
          fontFamily: { 'headline': ['"Red Hat Text"', 'sans-serif'], 'body': ['"Instrument Sans"', 'sans-serif'] }
        }
      }
    };
  </script>
</head>
<body class="min-h-screen bg-surface-dim text-on-surface font-body antialiased flex flex-col justify-center items-center p-6">
  <div class="w-full max-w-md bg-surface border border-outline rounded-xl shadow-sm p-8 flex flex-col gap-5">
    <h1 class="font-headline text-2xl font-bold text-on-surface">Set New Password</h1>

    <?php if ($error !== ''): ?>
      <div class="rounded-lg bg-error-container px-4 py-3 text-sm text-error font-medium"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
      <div class="rounded-lg bg-success-container px-4 py-3 text-sm text-success font-medium">
        <?= e($success) ?>
        <div class="mt-2"><a href="<?= e(base_url('login.php')) ?>" class="underline font-semibold">Go to Sign In</a></div>
      </div>
    <?php else: ?>
      <form method="POST" action="" class="flex flex-col gap-4">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label class="flex flex-col gap-1.5">
          <span class="text-xs font-medium">New Password (min 8 chars)</span>
          <input type="password" name="password" required minlength="8" class="rounded-lg border border-outline bg-surface-dim px-3.5 py-2.5 text-sm focus:border-primary focus:outline-none">
        </label>
        <label class="flex flex-col gap-1.5">
          <span class="text-xs font-medium">Confirm New Password</span>
          <input type="password" name="confirm_password" required minlength="8" class="rounded-lg border border-outline bg-surface-dim px-3.5 py-2.5 text-sm focus:border-primary focus:outline-none">
        </label>
        <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-primary text-on-primary hover:bg-primary-hover font-semibold text-sm">Update Password</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
