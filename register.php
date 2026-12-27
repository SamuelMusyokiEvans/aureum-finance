<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    header('Location: ' . base_url('index.php'));
    exit;
}

$error = '';
$fullName = '';
$orgName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $orgName = trim((string) ($_POST['organization_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if ($fullName === '' || $orgName === '' || $email === '' || $password === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $pdo = db();
            $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $check->execute([$email]);
            if ($check->fetch()) {
                $error = 'An account with this email already exists.';
            } else {
                $pdo->beginTransaction();
                try {
                $stmtOrg = $pdo->prepare('INSERT INTO organizations (name, currency, email) VALUES (?, ?, ?)');
                $stmtOrg->execute([$orgName, 'KES', $email]);
                $orgId = (int) $pdo->lastInsertId();

                $initials = make_initials($fullName);
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmtUser = $pdo->prepare(
                    'INSERT INTO users (organization_id, full_name, email, password_hash, role, avatar_initials, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, 1)'
                );
                $stmtUser->execute([$orgId, $fullName, $email, $hash, 'Super Admin', $initials]);
                $userId = (int) $pdo->lastInsertId();

                // Seed default accounts and categories for the new organization
                $pdo->prepare('INSERT INTO accounts (organization_id, name, account_type, account_number, balance) VALUES (?, ?, ?, ?, 0.00)')
                    ->execute([$orgId, 'M-Pesa Paybill', 'M-Pesa', 'MPESA-01']);
                $pdo->prepare('INSERT INTO accounts (organization_id, name, account_type, account_number, balance) VALUES (?, ?, ?, ?, 0.00)')
                    ->execute([$orgId, 'Corporate Bank Account', 'Bank', 'BANK-01']);
                $pdo->prepare('INSERT INTO accounts (organization_id, name, account_type, account_number, balance) VALUES (?, ?, ?, ?, 0.00)')
                    ->execute([$orgId, 'Petty Cash', 'Cash', 'CASH-01']);

                $defaultCats = [
                    ['Sales & Revenue', 'Income', '#F4C430'],
                    ['Client Retainer', 'Income', '#16A34A'],
                    ['Payroll', 'Expense', '#F4C430'],
                    ['Operations & Logistics', 'Expense', '#252525'],
                    ['Software & Cloud', 'Expense', '#5D5F5B'],
                    ['Marketing & Events', 'Expense', '#16A34A'],
                ];
                $stmtCat = $pdo->prepare('INSERT INTO categories (organization_id, name, type, color, is_default, created_by) VALUES (?, ?, ?, ?, 1, ?)');
                foreach ($defaultCats as $cat) {
                    $stmtCat->execute([$orgId, $cat[0], $cat[1], $cat[2], $userId]);
                }

                $pdo->commit();

                $stmtFetch = $pdo->prepare('SELECT * FROM users WHERE id = ?');
                $stmtFetch->execute([$userId]);
                $newUser = $stmtFetch->fetch();
                login_user_session($newUser);
                log_activity($orgId, $userId, 'Organization Registered', 'organization', $orgId, $orgName . ' workspace created');
                header('Location: ' . base_url('index.php'));
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Registration failed: ' . $e->getMessage();
            }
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
  <title>Create Account — Aureum Finance</title>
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
        <h1 class="font-headline text-2xl font-bold text-on-surface">Create your workspace</h1>
        <p class="text-sm text-on-surface-variant mt-1">Register your organization and start tracking KES finances.</p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="rounded-lg bg-error-container border border-error/20 px-4 py-3 text-sm text-error font-medium">
          <?= e($error) ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="" class="flex flex-col gap-4">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label class="flex flex-col gap-1.5">
          <span class="text-xs font-medium text-on-surface">Full Name</span>
          <input type="text" name="full_name" required value="<?= e($fullName) ?>" placeholder="Amara Kamau"
                 class="rounded-lg border border-outline bg-surface-dim px-3.5 py-2.5 text-sm focus:bg-surface focus:border-primary focus:ring-2 focus:ring-primary-container focus:outline-none">
        </label>
        <label class="flex flex-col gap-1.5">
          <span class="text-xs font-medium text-on-surface">Organization Name</span>
          <input type="text" name="organization_name" required value="<?= e($orgName) ?>" placeholder="Savanna Ventures Ltd"
                 class="rounded-lg border border-outline bg-surface-dim px-3.5 py-2.5 text-sm focus:bg-surface focus:border-primary focus:ring-2 focus:ring-primary-container focus:outline-none">
        </label>
        <label class="flex flex-col gap-1.5">
          <span class="text-xs font-medium text-on-surface">Work Email</span>
          <input type="email" name="email" required value="<?= e($email) ?>" placeholder="finance@company.co.ke"
                 class="rounded-lg border border-outline bg-surface-dim px-3.5 py-2.5 text-sm focus:bg-surface focus:border-primary focus:ring-2 focus:ring-primary-container focus:outline-none">
        </label>
        <label class="flex flex-col gap-1.5">
          <span class="text-xs font-medium text-on-surface">Password (min 8 chars)</span>
          <input type="password" name="password" required minlength="8" placeholder="••••••••"
                 class="rounded-lg border border-outline bg-surface-dim px-3.5 py-2.5 text-sm focus:bg-surface focus:border-primary focus:ring-2 focus:ring-primary-container focus:outline-none">
        </label>
        <label class="flex flex-col gap-1.5">
          <span class="text-xs font-medium text-on-surface">Confirm Password</span>
          <input type="password" name="confirm_password" required minlength="8" placeholder="••••••••"
                 class="rounded-lg border border-outline bg-surface-dim px-3.5 py-2.5 text-sm focus:bg-surface focus:border-primary focus:ring-2 focus:ring-primary-container focus:outline-none">
        </label>
        <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-primary text-on-primary hover:bg-primary-hover font-semibold text-sm transition-colors">
          Create Workspace
        </button>
      </form>

      <div class="border-t border-outline pt-4 text-center text-sm text-on-surface-variant">
        Already have an account? <a href="<?= e(base_url('login.php')) ?>" class="font-semibold text-on-surface underline hover:text-primary-hover">Sign In</a>
      </div>
    </div>
  </div>
</body>
</html>
