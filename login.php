<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    header('Location: ' . base_url('index.php'));
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Please enter both your email address and password.';
    } else {
        try {
            $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $error = 'Invalid email address or password.';
            } elseif ((int) $user['is_active'] !== 1) {
                $error = 'Your account has been deactivated. Contact your administrator.';
            } else {
                login_user_session($user);
                log_activity((int) $user['organization_id'], (int) $user['id'], 'User Login', 'user', (int) $user['id'], $user['full_name'] . ' signed in');
                header('Location: ' . base_url('index.php'));
                exit;
            }
        } catch (Throwable $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — Aureum Finance</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            'primary': '#F4C430', 'on-primary': '#241A00', 'primary-hover': '#D2A501', 'primary-container': '#FFEFCF',
            'surface': '#FFFFFF', 'on-surface': '#252525', 'surface-dim': '#FAFAF5', 'surface-container': '#F1F1ED',
            'on-surface-variant': '#5D5F5B', 'outline': '#E2E3DE', 'error': '#DC2626', 'error-container': '#FFDAD6'
          },
          fontFamily: { 'headline': ['"Red Hat Text"', 'sans-serif'], 'body': ['"Instrument Sans"', 'sans-serif'] }
        }
      }
    };
  </script>
  <link href="https://fonts.googleapis.com/css2?family=Red+Hat+Text:wght@600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
</head>
<body class="min-h-screen bg-surface-dim text-on-surface font-body antialiased flex flex-col justify-center items-center p-6">
  <div class="w-full max-w-md flex flex-col gap-6">
    <div class="flex items-center justify-center gap-3">
      <div class="w-10 h-10 rounded-lg bg-primary flex items-center justify-center shrink-0">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path d="M12 3L4 20H8.2L12 11.4L15.8 20H20L12 3Z" fill="#241A00"></path>
          <rect x="8.5" y="15" width="7" height="2.4" rx="1.2" fill="#241A00"></rect>
        </svg>
      </div>
      <div>
        <span class="font-headline text-xl font-bold text-on-surface block leading-tight">Aureum</span>
        <span class="text-xs text-on-surface-variant">KES FinTech Management Suite</span>
      </div>
    </div>

    <div class="bg-surface border border-outline rounded-xl shadow-sm p-8 flex flex-col gap-5">
      <div>
        <h1 class="font-headline text-2xl font-bold text-on-surface">Sign in to your ledger</h1>
      </div>

      <?php if ($error !== ''): ?>
        <div class="rounded-lg bg-error-container border border-error/20 px-4 py-3 text-sm text-error font-medium">
          <?= e($error) ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="" class="flex flex-col gap-4">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label class="flex flex-col gap-1.5">
          <span class="text-xs font-medium text-on-surface">Work Email</span>
          <input type="email" name="email" required value="<?= e($email) ?>" placeholder="amara@savannaventures.co.ke"
                 class="rounded-lg border border-outline bg-surface-dim px-3.5 py-2.5 text-sm focus:bg-surface focus:border-primary focus:ring-2 focus:ring-primary-container focus:outline-none">
        </label>
        <label class="flex flex-col gap-1.5">
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-on-surface">Password</span>
            <a href="<?= e(base_url('forgot-password.php')) ?>" class="text-xs text-on-surface-variant hover:text-on-surface underline">Forgot password?</a>
          </div>
          <input type="password" name="password" required placeholder="••••••••"
                 class="rounded-lg border border-outline bg-surface-dim px-3.5 py-2.5 text-sm focus:bg-surface focus:border-primary focus:ring-2 focus:ring-primary-container focus:outline-none">
        </label>
        <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-primary text-on-primary hover:bg-primary-hover font-semibold text-sm transition-colors">
          Sign In
        </button>
      </form>

      <div class="border-t border-outline pt-4 text-center text-sm text-on-surface-variant">
        New organization? <a href="<?= e(base_url('register.php')) ?>" class="font-semibold text-on-surface underline hover:text-primary-hover">Create an account</a>
      </div>
    </div>
  </div>
</body>
</html>
