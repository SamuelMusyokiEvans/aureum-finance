<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$user = require_auth();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Aureum Finance — Complete KES Management Suite</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">
    globalThis.tailwind = globalThis.tailwind || {};
    globalThis.tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            'golden-yellow': '#F4C430',
            'soft-off-white': '#FAFAF5',
            'pure-white': '#FFFFFF',
            'dark-charcoal': '#252525',
            'light-grey': '#F1F1ED',
            'primary': '#F4C430',
            'on-primary': '#241A00',
            'primary-hover': '#D2A501',
            'primary-container': '#FFEFCF',
            'on-primary-container': '#3D2E00',
            'surface': '#FFFFFF',
            'on-surface': '#252525',
            'surface-dim': '#FAFAF5',
            'surface-container': '#F1F1ED',
            'on-surface-variant': '#5D5F5B',
            'outline': '#E2E3DE',
            'outline-strong': '#C6C7C2',
            'success': '#16A34A',
            'on-success': '#FFFFFF',
            'success-container': '#DCFCE7',
            'on-success-container': '#14532D',
            'warning': '#937300',
            'on-warning': '#070707',
            'warning-container': '#FFEFCF',
            'on-warning-container': '#3D2E00',
            'error': '#DC2626',
            'on-error': '#FFFFFF',
            'error-container': '#FFDAD6',
            'on-error-container': '#410002',
          },
          borderRadius: {
            'sm': '6px', 'DEFAULT': '8px', 'md': '12px', 'lg': '16px', 'xl': '20px', 'full': '9999px',
          },
          spacing: {
            'gutter-xs': '4px', 'gutter-sm': '8px', 'gutter-md': '12px', 'gutter-lg': '16px', 'gutter-xl': '24px', 'section': '32px', 'page-margin': '24px',
          },
          fontFamily: {
            'display': ['"Red Hat Text"', 'sans-serif'],
            'headline': ['"Red Hat Text"', 'sans-serif'],
            'title': ['"Instrument Sans"', 'sans-serif'],
            'body': ['"Instrument Sans"', 'sans-serif'],
            'label': ['"Instrument Sans"', 'sans-serif'],
            'mono': ['"Red Hat Mono"', 'monospace'],
          },
          fontSize: {
            'display-lg': ['36px', { lineHeight: '42px', letterSpacing: '-0.5px', fontWeight: '700' }],
            'headline-lg': ['24px', { lineHeight: '30px', letterSpacing: '-0.25px', fontWeight: '700' }],
            'headline-md': ['18px', { lineHeight: '24px', letterSpacing: '-0.1px', fontWeight: '600' }],
            'headline-sm': ['16px', { lineHeight: '22px', letterSpacing: '0px', fontWeight: '600' }],
            'title-md': ['15px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '600' }],
            'body-md': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '400' }],
            'body-sm': ['13px', { lineHeight: '18px', letterSpacing: '0px', fontWeight: '400' }],
            'label-lg': ['14px', { lineHeight: '18px', letterSpacing: '0px', fontWeight: '600' }],
            'label-md': ['12px', { lineHeight: '16px', letterSpacing: '0.1px', fontWeight: '500' }],
            'label-sm': ['12px', { lineHeight: '14px', letterSpacing: '0.2px', fontWeight: '500' }],
            'mono-md': ['13px', { lineHeight: '18px', letterSpacing: '0px', fontWeight: '500' }],
            'mono-sm': ['12px', { lineHeight: '16px', letterSpacing: '0px', fontWeight: '400' }],
          },
        },
      },
    };
  </script>
  <link href="https://fonts.googleapis.com/css2?family=Red+Hat+Text:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Red+Hat+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
  <style>
    .material-symbols-outlined { display: inline-block; width: 1em; height: 1em; line-height: 1 !important; box-sizing: content-box; overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle; }
    [hidden] { display: none !important; }
  </style>
  <script>
    window.AUREUM_CONFIG = {
      baseUrl: <?= json_encode(rtrim(base_url(), '/')) ?>,
      csrfToken: <?= json_encode($csrf) ?>,
      user: {
        id: <?= (int) $user['id'] ?>,
        name: <?= json_encode($user['full_name']) ?>,
        email: <?= json_encode($user['email']) ?>,
        role: <?= json_encode($user['role']) ?>,
        initials: <?= json_encode($user['avatar_initials']) ?>,
        orgName: <?= json_encode($user['organization_name']) ?>,
        kraPin: <?= json_encode($user['kra_pin'] ?? '') ?>
      },
      permissions: {
        create_transaction: <?= json_encode(has_permission('create_transaction')) ?>,
        edit_transaction: <?= json_encode(has_permission('edit_transaction')) ?>,
        delete_transaction: <?= json_encode(has_permission('delete_transaction')) ?>,
        manage_budgets: <?= json_encode(has_permission('manage_budgets')) ?>,
        delete_budget: <?= json_encode(has_permission('delete_budget')) ?>,
        manage_categories: <?= json_encode(has_permission('manage_categories')) ?>,
        manage_accounts: <?= json_encode(has_permission('manage_accounts')) ?>,
        manage_invoices: <?= json_encode(has_permission('manage_invoices')) ?>,
        export_reports: <?= json_encode(has_permission('export_reports')) ?>,
        manage_users: <?= json_encode(has_permission('manage_users')) ?>,
        manage_organization: <?= json_encode(has_permission('manage_organization')) ?>
      }
    };
  </script>
</head>
<body class="bg-surface-dim text-on-surface font-body antialiased">
  <div class="min-h-screen flex bg-surface-dim">
    <div id="mobile-backdrop" class="fixed inset-0 z-40 bg-on-surface/40 lg:hidden hidden" onclick="toggleMobileSidebar()"></div>

    <!-- Left Sidebar Navigation -->
    <aside id="app-sidebar" class="fixed inset-y-0 left-0 z-50 w-64 shrink-0 bg-surface-dim border-r border-outline min-h-screen flex flex-col justify-between transform -translate-x-full lg:translate-x-0 lg:static transition-transform duration-200">
      <div class="flex flex-col gap-gutter-xl p-gutter-lg">
        <button type="button" onclick="switchView('dashboard')" class="flex items-center gap-gutter-md px-gutter-sm py-gutter-xs text-left">
          <div class="w-9 h-9 rounded bg-primary flex items-center justify-center shrink-0">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
              <path d="M12 3L4 20H8.2L12 11.4L15.8 20H20L12 3Z" fill="#241A00"></path>
              <rect x="8.5" y="15" width="7" height="2.4" rx="1.2" fill="#241A00"></rect>
            </svg>
          </div>
          <div class="flex flex-col">
            <span class="font-headline text-headline-sm text-on-surface leading-tight">Aureum</span>
            <span class="font-body text-label-sm text-on-surface-variant">KES FinTech</span>
          </div>
        </button>

        <nav aria-label="Primary Navigation" class="flex flex-col gap-gutter-xs">
          <button type="button" data-nav="dashboard" onclick="switchView('dashboard')" class="nav-item flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded bg-primary text-on-primary transition-colors text-left">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">dashboard</span>
            <span class="font-body text-label-lg">Dashboard</span>
          </button>
          <button type="button" data-nav="transactions" onclick="switchView('transactions')" class="nav-item flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors text-left">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">swap_horiz</span>
            <span class="font-body text-body-md">Transactions</span>
          </button>
          <button type="button" data-nav="income" onclick="switchView('income')" class="nav-item flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors text-left">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_downward</span>
            <span class="font-body text-body-md">Income</span>
          </button>
          <button type="button" data-nav="expenses" onclick="switchView('expenses')" class="nav-item flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors text-left">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_upward</span>
            <span class="font-body text-body-md">Expenses</span>
          </button>
          <button type="button" data-nav="budgets" onclick="switchView('budgets')" class="nav-item flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors text-left">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">pie_chart</span>
            <span class="font-body text-body-md">Budgets</span>
          </button>
          <button type="button" data-nav="invoices" onclick="switchView('invoices')" class="nav-item flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors text-left">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">receipt_long</span>
            <span class="font-body text-body-md">Invoices</span>
          </button>
          <button type="button" data-nav="accounts" onclick="switchView('accounts')" class="nav-item flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors text-left">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">account_balance</span>
            <span class="font-body text-body-md">Accounts</span>
          </button>
          <button type="button" data-nav="reports" onclick="switchView('reports')" class="nav-item flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors text-left">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">summarize</span>
            <span class="font-body text-body-md">Financial Reports</span>
          </button>
          <button type="button" data-nav="categories" onclick="switchView('categories')" class="nav-item flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors text-left">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">category</span>
            <span class="font-body text-body-md">Categories</span>
          </button>
          <button type="button" data-nav="settings" onclick="switchView('settings')" class="nav-item flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors text-left">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">settings</span>
            <span class="font-body text-body-md">Settings</span>
          </button>
        </nav>
      </div>

      <div class="p-gutter-lg border-t border-outline">
        <div class="px-gutter-md py-gutter-xs mb-gutter-sm rounded bg-surface-container/70">
          <span class="block font-body text-label-sm text-on-surface-variant">Signed in as</span>
          <span class="block font-body text-label-md text-on-surface font-semibold"><?= e($user['role']) ?></span>
        </div>
        <button type="button" onclick="openModal('logout-modal')" class="w-full flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded text-on-surface-variant hover:bg-error-container hover:text-on-error-container transition-colors">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">logout</span>
          <span class="font-body text-body-md">Logout</span>
        </button>
      </div>
    </aside>

    <!-- Main Workspace -->
    <div class="flex-1 flex flex-col min-w-0">
      <!-- Top Navigation Bar -->
      <header class="sticky top-0 z-30 bg-surface border-b border-outline px-gutter-lg lg:px-gutter-xl py-gutter-md flex items-center justify-between gap-gutter-lg">
        <div class="flex items-center gap-gutter-md flex-1 max-w-md">
          <button type="button" onclick="toggleMobileSidebar()" aria-label="Toggle navigation" class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">menu</span>
          </button>
          <div class="relative flex-1 flex items-center">
            <span aria-hidden="true" class="material-symbols-outlined text-[18px] text-on-surface-variant absolute left-3 pointer-events-none">search</span>
            <input id="global-search" type="search" placeholder="Search transactions, invoices, or accounts..." aria-label="Global search"
                   onkeydown="if(event.key==='Enter'){ handleGlobalSearch(this.value); }"
                   class="w-full rounded border border-outline bg-surface-dim pl-9 pr-gutter-md py-gutter-sm font-body text-body-sm text-on-surface placeholder:text-on-surface-variant focus:bg-surface focus:border-primary focus:ring-2 focus:ring-primary-container focus:outline-none">
          </div>
        </div>

        <div class="flex items-center gap-gutter-sm sm:gap-gutter-md">
          <div class="hidden sm:flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded border border-outline bg-surface-dim text-on-surface">
            <span class="material-symbols-outlined text-[18px] text-on-surface-variant" aria-hidden="true">calendar_today</span>
            <select id="global-period" onchange="onPeriodChange(this.value)" aria-label="Reporting period" class="bg-transparent border-0 p-0 pr-5 font-body text-label-md text-on-surface focus:ring-0">
              <option value="month" selected>This Month</option>
              <option value="today">Today</option>
              <option value="week">This Week</option>
              <option value="year">This Year</option>
              <option value="custom">Custom Range</option>
            </select>
          </div>

          <div id="custom-range-inputs" hidden class="hidden md:flex items-center gap-1">
            <input id="custom-start" type="date" class="rounded border border-outline bg-surface-dim px-2 py-1 text-xs">
            <span class="text-xs text-on-surface-variant">to</span>
            <input id="custom-end" type="date" class="rounded border border-outline bg-surface-dim px-2 py-1 text-xs">
            <button type="button" onclick="loadDashboard()" class="px-2.5 py-1 rounded bg-primary text-on-primary text-xs font-semibold">Apply</button>
          </div>

          <div class="relative">
            <button type="button" onclick="togglePopover('notifications-menu')" aria-label="Notifications" class="relative inline-flex items-center justify-center w-9 h-9 rounded bg-surface border border-outline text-on-surface hover:bg-surface-container">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">notifications</span>
              <span id="notif-badge" class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-primary text-on-primary font-body text-label-sm flex items-center justify-center">0</span>
            </button>
            <div id="notifications-menu" hidden class="absolute right-0 mt-2 w-80 bg-surface border border-outline rounded-md shadow-lg p-gutter-lg z-40">
              <div class="flex items-center justify-between pb-gutter-sm border-b border-outline">
                <span class="font-body text-title-md text-on-surface">Recent Alerts &amp; Activity</span>
                <span id="notif-count-label" class="font-body text-label-sm text-on-surface-variant">0 items</span>
              </div>
              <ul id="notif-list" class="divide-y divide-outline mt-gutter-sm max-h-64 overflow-y-auto"></ul>
            </div>
          </div>

          <div class="relative">
            <button type="button" onclick="togglePopover('profile-menu')" class="flex items-center gap-gutter-sm pl-gutter-xs pr-gutter-sm py-1 rounded border border-outline bg-surface hover:bg-surface-dim">
              <span class="w-7 h-7 rounded-full bg-primary text-on-primary font-headline text-label-md flex items-center justify-center"><?= e($user['avatar_initials']) ?></span>
              <span class="hidden md:flex flex-col text-left">
                <span class="font-body text-label-md text-on-surface leading-tight"><?= e($user['full_name']) ?></span>
                <span class="font-body text-label-sm text-on-surface-variant leading-tight"><?= e($user['organization_name']) ?></span>
              </span>
              <span class="material-symbols-outlined text-[18px] text-on-surface-variant" aria-hidden="true">expand_more</span>
            </button>
            <div id="profile-menu" hidden class="absolute right-0 mt-2 w-56 bg-surface border border-outline rounded-md shadow-lg py-gutter-xs z-40">
              <div class="px-gutter-lg py-gutter-xs border-b border-outline">
                <span class="block text-xs font-semibold text-on-surface"><?= e($user['role']) ?></span>
                <span class="block text-xs text-on-surface-variant truncate"><?= e($user['email']) ?></span>
              </div>
              <button type="button" onclick="switchView('settings'); togglePopover('profile-menu')" class="w-full text-left px-gutter-lg py-gutter-sm font-body text-body-sm text-on-surface hover:bg-surface-dim">Profile &amp; Preferences</button>
              <button type="button" onclick="switchView('accounts'); togglePopover('profile-menu')" class="w-full text-left px-gutter-lg py-gutter-sm font-body text-body-sm text-on-surface hover:bg-surface-dim">Accounts &amp; Balances</button>
              <div class="border-t border-outline my-1"></div>
              <button type="button" onclick="openModal('logout-modal')" class="w-full text-left px-gutter-lg py-gutter-sm font-body text-body-sm text-error hover:bg-error-container">Sign Out</button>
            </div>
          </div>
        </div>
      </header>

      <!-- Toast Notification -->
      <div id="toast" hidden class="fixed bottom-5 right-5 z-50 px-4 py-3 rounded-lg shadow-lg border border-outline bg-surface text-on-surface text-sm font-medium flex items-center gap-2"></div>

      <!-- MAIN VIEWS CONTAINER -->
      <main class="flex-1 p-gutter-lg lg:p-gutter-xl max-w-[1440px] w-full mx-auto">

        <!-- 1. DASHBOARD VIEW -->
        <div id="view-dashboard" class="view-panel flex flex-col gap-gutter-xl">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
            <div>
              <h1 class="font-headline text-headline-lg text-on-surface">Financial Overview</h1>
              <p id="dash-subtitle" class="font-body text-body-md text-on-surface-variant">Real-time KES liquidity, M-Pesa &amp; bank reconciliation, and cash flow performance.</p>
            </div>
            <div class="flex flex-wrap items-center gap-gutter-sm">
              <button type="button" onclick="switchView('reports')" class="inline-flex items-center gap-gutter-sm px-gutter-lg py-gutter-sm rounded bg-surface border border-outline text-on-surface hover:bg-surface-container">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
                <span class="font-body text-label-lg">Export Report</span>
              </button>
              <?php if (has_permission('create_transaction')): ?>
              <button type="button" onclick="openTxnModal()" class="inline-flex items-center gap-gutter-sm px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary hover:bg-primary-hover">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                <span class="font-body text-label-lg">Record Transaction</span>
              </button>
              <?php endif; ?>
            </div>
          </div>

          <!-- 5 KPI Cards -->
          <section aria-label="Financial Summary" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-gutter-lg items-stretch">
            <article class="bg-surface border border-outline rounded-md p-gutter-lg shadow-sm flex flex-col justify-between gap-gutter-md">
              <header class="flex items-center justify-between gap-gutter-sm">
                <span class="font-body text-label-md text-on-surface-variant">Total Balance</span>
                <span class="inline-flex items-center justify-center w-8 h-8 rounded bg-primary text-on-primary">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">account_balance_wallet</span>
                </span>
              </header>
              <div class="flex flex-col gap-gutter-xs">
                <p id="kpi-balance" class="font-headline text-headline-md text-on-surface tabular-nums">KES 0.00</p>
                <span class="font-body text-label-sm text-on-surface-variant">Across active accounts</span>
              </div>
            </article>

            <article class="bg-surface border border-outline rounded-md p-gutter-lg shadow-sm flex flex-col justify-between gap-gutter-md">
              <header class="flex items-center justify-between gap-gutter-sm">
                <span class="font-body text-label-md text-on-surface-variant">Total Income</span>
                <span class="inline-flex items-center justify-center w-8 h-8 rounded bg-primary-container text-on-primary-container">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_downward</span>
                </span>
              </header>
              <div class="flex flex-col gap-gutter-xs">
                <p id="kpi-income" class="font-headline text-headline-md text-on-surface tabular-nums">KES 0.00</p>
                <span id="kpi-monthly-income" class="font-body text-label-sm text-success">Month: KES 0.00</span>
              </div>
            </article>

            <article class="bg-surface border border-outline rounded-md p-gutter-lg shadow-sm flex flex-col justify-between gap-gutter-md">
              <header class="flex items-center justify-between gap-gutter-sm">
                <span class="font-body text-label-md text-on-surface-variant">Total Expenses</span>
                <span class="inline-flex items-center justify-center w-8 h-8 rounded bg-surface-container text-on-surface">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_upward</span>
                </span>
              </header>
              <div class="flex flex-col gap-gutter-xs">
                <p id="kpi-expenses" class="font-headline text-headline-md text-on-surface tabular-nums">KES 0.00</p>
                <span id="kpi-monthly-expenses" class="font-body text-label-sm text-on-surface-variant">Month: KES 0.00</span>
              </div>
            </article>

            <article class="bg-surface border border-outline rounded-md p-gutter-lg shadow-sm flex flex-col justify-between gap-gutter-md">
              <header class="flex items-center justify-between gap-gutter-sm">
                <span class="font-body text-label-md text-on-surface-variant">Net Profit</span>
                <span class="inline-flex items-center justify-center w-8 h-8 rounded bg-success-container text-on-success-container">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">savings</span>
                </span>
              </header>
              <div class="flex flex-col gap-gutter-xs">
                <p id="kpi-profit" class="font-headline text-headline-md text-on-surface tabular-nums">KES 0.00</p>
                <span id="kpi-margin" class="font-body text-label-sm text-on-surface-variant">0% margin</span>
              </div>
            </article>

            <article class="bg-surface border border-outline rounded-md p-gutter-lg shadow-sm flex flex-col justify-between gap-gutter-md">
              <header class="flex items-center justify-between gap-gutter-sm">
                <span class="font-body text-label-md text-on-surface-variant">Outstanding</span>
                <span class="inline-flex items-center justify-center w-8 h-8 rounded bg-warning-container text-on-warning-container">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">schedule</span>
                </span>
              </header>
              <div class="flex flex-col gap-gutter-xs">
                <p id="kpi-outstanding" class="font-headline text-headline-md text-on-surface tabular-nums">KES 0.00</p>
                <span id="kpi-outstanding-cnt" class="font-body text-label-sm text-on-warning-container">0 invoices pending</span>
              </div>
            </article>
          </section>

          <!-- Charts & Performance -->
          <section class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg">
            <article class="lg:col-span-8 bg-surface border border-outline rounded-md p-gutter-xl shadow-sm flex flex-col gap-gutter-lg">
              <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-sm">
                <div>
                  <h2 class="font-headline text-headline-sm text-on-surface">Income vs Expenses</h2>
                  <p class="font-body text-body-sm text-on-surface-variant">6-month trajectory in KES</p>
                </div>
              </header>
              <div class="h-64 relative">
                <canvas id="chart-income-expense"></canvas>
              </div>
            </article>

            <article class="lg:col-span-4 bg-surface border border-outline rounded-md p-gutter-xl shadow-sm flex flex-col justify-between gap-gutter-lg">
              <header>
                <h2 class="font-headline text-headline-sm text-on-surface">Expense Distribution</h2>
                <p id="exp-dist-sub" class="font-body text-body-sm text-on-surface-variant">Category breakdown</p>
              </header>
              <div class="h-52 relative flex items-center justify-center">
                <canvas id="chart-expense-doughnut"></canvas>
              </div>
              <ul id="exp-dist-legend" class="grid grid-cols-2 gap-gutter-sm text-body-sm"></ul>
            </article>

            <article class="lg:col-span-6 bg-surface border border-outline rounded-md p-gutter-xl shadow-sm flex flex-col gap-gutter-lg">
              <header class="flex items-center justify-between">
                <div>
                  <h2 class="font-headline text-headline-sm text-on-surface">Monthly Cash Flow</h2>
                  <p class="font-body text-body-sm text-on-surface-variant">Net cash flow (KES)</p>
                </div>
              </header>
              <div class="h-52 relative">
                <canvas id="chart-cash-flow"></canvas>
              </div>
            </article>

            <article class="lg:col-span-6 bg-surface border border-outline rounded-md p-gutter-xl shadow-sm flex flex-col gap-gutter-lg">
              <header class="flex items-center justify-between">
                <div>
                  <h2 class="font-headline text-headline-sm text-on-surface">Budget Utilization</h2>
                  <p class="font-body text-body-sm text-on-surface-variant">Current month category caps</p>
                </div>
                <button type="button" onclick="switchView('budgets')" class="font-body text-label-md text-on-surface underline hover:text-primary-hover">Manage budgets</button>
              </header>
              <div id="dash-budget-list" class="flex flex-col gap-gutter-md"></div>
            </article>

            <!-- Recent Transactions Table on Dashboard -->
            <article class="lg:col-span-7 bg-surface border border-outline rounded-md p-gutter-xl shadow-sm flex flex-col gap-gutter-md">
              <header class="flex items-center justify-between">
                <div>
                  <h2 class="font-headline text-headline-sm text-on-surface">Recent Transactions</h2>
                  <p class="font-body text-body-sm text-on-surface-variant">Latest ledger entries</p>
                </div>
                <button type="button" onclick="switchView('transactions')" class="font-body text-label-md text-on-surface underline hover:text-primary-hover">View all</button>
              </header>
              <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                  <thead class="border-b border-outline text-label-md text-on-surface-variant">
                    <tr>
                      <th class="py-2 pr-3">Description</th>
                      <th class="py-2 pr-3">Date</th>
                      <th class="py-2 pr-3">Method</th>
                      <th class="py-2 text-right">Amount (KES)</th>
                    </tr>
                  </thead>
                  <tbody id="dash-recent-txns" class="divide-y divide-outline text-body-sm"></tbody>
                </table>
              </div>
            </article>

            <!-- Recent Financial Activities Feed -->
            <article class="lg:col-span-5 bg-surface border border-outline rounded-md p-gutter-xl shadow-sm flex flex-col gap-gutter-md">
              <header>
                <h2 class="font-headline text-headline-sm text-on-surface">Recent Financial Activities</h2>
                <p class="font-body text-body-sm text-on-surface-variant">Audit trail &amp; system events</p>
              </header>
              <ul id="dash-activities" class="divide-y divide-outline text-body-sm"></ul>
            </article>
          </section>
        </div>

        <!-- 2. TRANSACTIONS VIEW -->
        <div id="view-transactions" hidden class="view-panel flex flex-col gap-gutter-xl">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
            <div>
              <h1 class="font-headline text-headline-lg text-on-surface">Transactions</h1>
              <p class="font-body text-body-md text-on-surface-variant">Complete ledger of M-Pesa, corporate bank, cash, and card movements in KES.</p>
            </div>
            <div class="flex flex-wrap items-center gap-gutter-sm">
              <button type="button" onclick="downloadExport('transactions','csv')" class="px-gutter-md py-gutter-sm rounded bg-surface border border-outline text-on-surface hover:bg-surface-container font-body text-label-lg">Export CSV</button>
              <button type="button" onclick="downloadExport('transactions','excel')" class="px-gutter-md py-gutter-sm rounded bg-surface border border-outline text-on-surface hover:bg-surface-container font-body text-label-lg">Export Excel</button>
              <button type="button" onclick="downloadExport('transactions','pdf')" class="px-gutter-md py-gutter-sm rounded bg-surface border border-outline text-on-surface hover:bg-surface-container font-body text-label-lg">Export PDF</button>
              <?php if (has_permission('create_transaction')): ?>
              <button type="button" onclick="openTxnModal()" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary hover:bg-primary-hover font-body text-label-lg">Add Transaction</button>
              <?php endif; ?>
            </div>
          </div>

          <section class="bg-surface border border-outline rounded-md p-gutter-lg shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-gutter-md items-end">
            <label class="flex flex-col gap-gutter-xs lg:col-span-2">
              <span class="font-body text-label-md text-on-surface-variant">Search</span>
              <input id="txn-search" type="search" oninput="loadTransactions()" placeholder="ID, description, payee, ref..." class="w-full rounded border border-outline bg-surface-dim px-gutter-md py-gutter-sm text-body-sm focus:bg-surface focus:border-primary focus:outline-none">
            </label>
            <label class="flex flex-col gap-gutter-xs">
              <span class="font-body text-label-md text-on-surface-variant">Type</span>
              <select id="txn-filter-type" onchange="loadTransactions()" class="w-full rounded border border-outline bg-surface-dim px-gutter-md py-gutter-sm text-body-sm focus:border-primary focus:outline-none">
                <option value="">All Types</option>
                <option value="Income">Income</option>
                <option value="Expense">Expense</option>
                <option value="Transfer">Transfer</option>
              </select>
            </label>
            <label class="flex flex-col gap-gutter-xs">
              <span class="font-body text-label-md text-on-surface-variant">Category</span>
              <select id="txn-filter-cat" onchange="loadTransactions()" class="w-full rounded border border-outline bg-surface-dim px-gutter-md py-gutter-sm text-body-sm focus:border-primary focus:outline-none">
                <option value="">All Categories</option>
              </select>
            </label>
            <label class="flex flex-col gap-gutter-xs">
              <span class="font-body text-label-md text-on-surface-variant">Method</span>
              <select id="txn-filter-method" onchange="loadTransactions()" class="w-full rounded border border-outline bg-surface-dim px-gutter-md py-gutter-sm text-body-sm focus:border-primary focus:outline-none">
                <option value="">All Methods</option>
                <option value="M-Pesa">M-Pesa</option>
                <option value="Bank transfer">Bank transfer</option>
                <option value="Cash">Cash</option>
                <option value="Card">Card</option>
                <option value="Cheque">Cheque</option>
                <option value="Other">Other</option>
              </select>
            </label>
            <label class="flex flex-col gap-gutter-xs">
              <span class="font-body text-label-md text-on-surface-variant">From Date</span>
              <input id="txn-filter-date" type="date" onchange="loadTransactions()" class="w-full rounded border border-outline bg-surface-dim px-gutter-md py-gutter-sm text-body-sm focus:border-primary focus:outline-none">
            </label>
          </section>

          <section class="bg-surface border border-outline rounded-md shadow-sm overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[960px]">
              <thead class="bg-surface-dim border-b border-outline">
                <tr>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Description</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Txn ID</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Category</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Date</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Method</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Type</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant text-right">Amount (KES)</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Status</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant text-right">Actions</th>
                </tr>
              </thead>
              <tbody id="txn-tbody" class="divide-y divide-outline"></tbody>
            </table>
            <div id="txn-empty" hidden class="p-section text-center flex flex-col items-center gap-gutter-md">
              <p class="font-headline text-headline-sm text-on-surface">No matching transactions</p>
              <button type="button" onclick="resetTxnFilters()" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary font-body text-label-lg">Reset Filters</button>
            </div>
          </section>
        </div>

        <!-- 3. INCOME VIEW -->
        <div id="view-income" hidden class="view-panel flex flex-col gap-gutter-xl">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
            <div>
              <h1 class="font-headline text-headline-lg text-on-surface">Income Management</h1>
              <p class="font-body text-body-md text-on-surface-variant">Track revenue streams, recurring retainers, and monthly KES income performance.</p>
            </div>
            <div class="flex items-center gap-gutter-sm">
              <button type="button" onclick="downloadExport('income','pdf')" class="px-gutter-md py-gutter-sm rounded bg-surface border border-outline text-on-surface hover:bg-surface-container font-body text-label-lg">Income PDF Report</button>
              <?php if (has_permission('create_transaction')): ?>
              <button type="button" onclick="openTxnModal('Income')" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary hover:bg-primary-hover font-body text-label-lg">Record Income</button>
              <?php endif; ?>
            </div>
          </div>
          <section class="grid grid-cols-1 md:grid-cols-3 gap-gutter-lg">
            <article class="bg-surface border border-outline rounded-md p-gutter-xl shadow-sm"><span class="text-label-md text-on-surface-variant">Total Recorded Income</span><p id="inc-total" class="font-headline text-headline-lg text-on-surface tabular-nums mt-1">KES 0.00</p></article>
            <article class="bg-surface border border-outline rounded-md p-gutter-xl shadow-sm"><span class="text-label-md text-on-surface-variant">Recurring Income Streams</span><p id="inc-recurring" class="font-headline text-headline-lg text-on-surface tabular-nums mt-1">KES 0.00</p></article>
            <article class="bg-surface border border-outline rounded-md p-gutter-xl shadow-sm"><span class="text-label-md text-on-surface-variant">Total Entries</span><p id="inc-count" class="font-headline text-headline-lg text-on-surface tabular-nums mt-1">0</p></article>
          </section>
          <section class="bg-surface border border-outline rounded-md shadow-sm overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[780px]">
              <thead class="bg-surface-dim border-b border-outline">
                <tr>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Description / Source</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Category</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Date</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Recurring</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant text-right">Amount (KES)</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant text-right">Actions</th>
                </tr>
              </thead>
              <tbody id="income-tbody" class="divide-y divide-outline"></tbody>
            </table>
          </section>
        </div>

        <!-- 4. EXPENSES VIEW -->
        <div id="view-expenses" hidden class="view-panel flex flex-col gap-gutter-xl">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
            <div>
              <h1 class="font-headline text-headline-lg text-on-surface">Expense Management</h1>
              <p class="font-body text-body-md text-on-surface-variant">Control operating costs, attach receipts, and monitor recurring bills.</p>
            </div>
            <div class="flex items-center gap-gutter-sm">
              <button type="button" onclick="downloadExport('expenses','pdf')" class="px-gutter-md py-gutter-sm rounded bg-surface border border-outline text-on-surface hover:bg-surface-container font-body text-label-lg">Expense PDF Report</button>
              <?php if (has_permission('create_transaction')): ?>
              <button type="button" onclick="openTxnModal('Expense')" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary hover:bg-primary-hover font-body text-label-lg">Record Expense</button>
              <?php endif; ?>
            </div>
          </div>
          <section class="grid grid-cols-1 md:grid-cols-3 gap-gutter-lg">
            <article class="bg-surface border border-outline rounded-md p-gutter-xl shadow-sm"><span class="text-label-md text-on-surface-variant">Total Recorded Expenses</span><p id="exp-total" class="font-headline text-headline-lg text-on-surface tabular-nums mt-1">KES 0.00</p></article>
            <article class="bg-surface border border-outline rounded-md p-gutter-xl shadow-sm"><span class="text-label-md text-on-surface-variant">Recurring Expenses</span><p id="exp-recurring" class="font-headline text-headline-lg text-on-surface tabular-nums mt-1">KES 0.00</p></article>
            <article class="bg-surface border border-outline rounded-md p-gutter-xl shadow-sm"><span class="text-label-md text-on-surface-variant">With Supporting Receipt</span><p id="exp-receipts" class="font-headline text-headline-lg text-on-surface tabular-nums mt-1">0</p></article>
          </section>
          <section class="bg-surface border border-outline rounded-md shadow-sm overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[820px]">
              <thead class="bg-surface-dim border-b border-outline">
                <tr>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Description / Payee</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Category</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Date</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Method</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Receipt</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant text-right">Amount (KES)</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant text-right">Actions</th>
                </tr>
              </thead>
              <tbody id="expense-tbody" class="divide-y divide-outline"></tbody>
            </table>
          </section>
        </div>

        <!-- 5. BUDGETS VIEW -->
        <div id="view-budgets" hidden class="view-panel flex flex-col gap-gutter-xl">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
            <div>
              <h1 class="font-headline text-headline-lg text-on-surface">Budget Management</h1>
              <p class="font-body text-body-md text-on-surface-variant">Set monthly category caps and automatically track Remaining Budget = Budget Amount − Actual Spending.</p>
            </div>
            <div class="flex items-center gap-gutter-sm">
              <input id="budget-month" type="month" value="<?= date('Y-m') ?>" onchange="loadBudgets()" class="rounded border border-outline bg-surface px-gutter-md py-gutter-sm text-body-sm">
              <?php if (has_permission('manage_budgets')): ?>
              <button type="button" onclick="openBudgetModal()" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary hover:bg-primary-hover font-body text-label-lg">Create Budget</button>
              <?php endif; ?>
            </div>
          </div>
          <section id="budgets-grid" class="grid grid-cols-1 md:grid-cols-2 gap-gutter-lg"></section>
        </div>

        <!-- 6. INVOICES VIEW -->
        <div id="view-invoices" hidden class="view-panel flex flex-col gap-gutter-xl">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
            <div>
              <h1 class="font-headline text-headline-lg text-on-surface">Invoices &amp; Payments</h1>
              <p class="font-body text-body-md text-on-surface-variant">Create KRA-compliant 16% VAT invoices and track customer payment status.</p>
            </div>
            <?php if (has_permission('manage_invoices')): ?>
            <button type="button" onclick="openModal('invoice-modal')" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary hover:bg-primary-hover font-body text-label-lg">Create Invoice</button>
            <?php endif; ?>
          </div>
          <section class="bg-surface border border-outline rounded-md shadow-sm overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[780px]">
              <thead class="bg-surface-dim border-b border-outline">
                <tr>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Invoice #</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Customer</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Due Date</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant text-right">Total (incl. 16% VAT)</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant">Status</th>
                  <th class="px-gutter-lg py-gutter-md text-label-md text-on-surface-variant text-right">Actions</th>
                </tr>
              </thead>
              <tbody id="invoices-tbody" class="divide-y divide-outline"></tbody>
            </table>
          </section>
        </div>

        <!-- 7. ACCOUNTS VIEW -->
        <div id="view-accounts" hidden class="view-panel flex flex-col gap-gutter-xl">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
            <div>
              <h1 class="font-headline text-headline-lg text-on-surface">Accounts &amp; Wallets</h1>
              <p class="font-body text-body-md text-on-surface-variant">Live KES balances across M-Pesa Paybill, Bank EFT/RTGS, Corporate Cards, and Petty Cash.</p>
            </div>
            <?php if (has_permission('manage_accounts')): ?>
            <button type="button" onclick="openModal('account-modal')" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary hover:bg-primary-hover font-body text-label-lg">Add Account</button>
            <?php endif; ?>
          </div>
          <section id="accounts-grid" class="grid grid-cols-1 md:grid-cols-3 gap-gutter-lg"></section>
        </div>

        <!-- 8. FINANCIAL REPORTS VIEW -->
        <div id="view-reports" hidden class="view-panel flex flex-col gap-gutter-xl">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
            <div>
              <h1 class="font-headline text-headline-lg text-on-surface">Financial Reports</h1>
              <p class="font-body text-body-md text-on-surface-variant">Live Profit &amp; Loss, Income Statement, and Expense summaries in KES.</p>
            </div>
            <div class="flex flex-wrap items-center gap-gutter-sm">
              <button type="button" onclick="downloadExport('pnl','csv')" class="px-gutter-md py-gutter-sm rounded bg-surface border border-outline text-on-surface font-body text-label-lg">Export CSV</button>
              <button type="button" onclick="downloadExport('pnl','excel')" class="px-gutter-md py-gutter-sm rounded bg-surface border border-outline text-on-surface font-body text-label-lg">Export Excel</button>
              <button type="button" onclick="downloadExport('pnl','pdf')" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary font-body text-label-lg">Export PDF</button>
            </div>
          </div>
          <section class="bg-surface border border-outline rounded-md p-gutter-xl shadow-sm flex flex-col gap-gutter-lg">
            <h2 class="font-headline text-headline-md text-on-surface">Profit &amp; Loss Summary (Selected Period)</h2>
            <table class="w-full text-left border-collapse">
              <thead class="bg-surface-dim border-b border-outline">
                <tr><th class="px-gutter-md py-gutter-sm text-label-md text-on-surface-variant">Category</th><th class="px-gutter-md py-gutter-sm text-label-md text-on-surface-variant">Type</th><th class="px-gutter-md py-gutter-sm text-label-md text-on-surface-variant text-right">Amount (KES)</th></tr>
              </thead>
              <tbody id="pnl-tbody" class="divide-y divide-outline"></tbody>
            </table>
          </section>
        </div>

        <!-- 9. CATEGORIES VIEW -->
        <div id="view-categories" hidden class="view-panel flex flex-col gap-gutter-xl">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
            <div>
              <h1 class="font-headline text-headline-lg text-on-surface">Categories</h1>
              <p class="font-body text-body-md text-on-surface-variant">Configure Income and Expense categories for your organization.</p>
            </div>
            <?php if (has_permission('manage_categories')): ?>
            <button type="button" onclick="openModal('category-modal')" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary hover:bg-primary-hover font-body text-label-lg">Add Category</button>
            <?php endif; ?>
          </div>
          <section id="categories-grid" class="grid grid-cols-1 md:grid-cols-2 gap-gutter-lg"></section>
        </div>

        <!-- 10. SETTINGS & USER MANAGEMENT VIEW -->
        <div id="view-settings" hidden class="view-panel flex flex-col gap-gutter-xl max-w-[1050px]">
          <div>
            <h1 class="font-headline text-headline-lg text-on-surface">Settings &amp; Access Control</h1>
            <p class="font-body text-body-md text-on-surface-variant">Manage your profile, password, organization details, and role-based user access.</p>
          </div>

          <section class="bg-surface border border-outline rounded-md p-gutter-xl shadow-sm">
            <h2 class="font-headline text-headline-sm text-on-surface mb-gutter-md">Profile &amp; Organization</h2>
            <form onsubmit="saveProfile(event)" class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
              <label class="flex flex-col gap-gutter-xs"><span class="text-label-md">Full Name</span><input id="set-fullname" type="text" value="<?= e($user['full_name']) ?>" required class="rounded border border-outline bg-surface px-gutter-md py-gutter-sm focus:border-primary focus:outline-none"></label>
              <label class="flex flex-col gap-gutter-xs"><span class="text-label-md">Role</span><input type="text" value="<?= e($user['role']) ?>" disabled class="rounded border border-outline bg-surface-container px-gutter-md py-gutter-sm text-on-surface-variant"></label>
              <label class="flex flex-col gap-gutter-xs"><span class="text-label-md">Organization</span><input id="set-orgname" type="text" value="<?= e($user['organization_name']) ?>" <?= has_permission('manage_organization') ? '' : 'disabled' ?> class="rounded border border-outline bg-surface px-gutter-md py-gutter-sm focus:border-primary focus:outline-none"></label>
              <label class="flex flex-col gap-gutter-xs"><span class="text-label-md">KRA PIN</span><input id="set-krapin" type="text" value="<?= e($user['kra_pin'] ?? '') ?>" <?= has_permission('manage_organization') ? '' : 'disabled' ?> class="rounded border border-outline bg-surface px-gutter-md py-gutter-sm focus:border-primary focus:outline-none"></label>
              <div class="md:col-span-2 flex justify-end"><button type="submit" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary font-body text-label-lg">Save Profile</button></div>
            </form>
          </section>

          <section class="bg-surface border border-outline rounded-md p-gutter-xl shadow-sm">
            <h2 class="font-headline text-headline-sm text-on-surface mb-gutter-md">Change Password</h2>
            <form onsubmit="changePassword(event)" class="grid grid-cols-1 md:grid-cols-3 gap-gutter-md">
              <label class="flex flex-col gap-gutter-xs"><span class="text-label-md">Current Password</span><input id="pw-current" type="password" required class="rounded border border-outline bg-surface px-gutter-md py-gutter-sm focus:border-primary focus:outline-none"></label>
              <label class="flex flex-col gap-gutter-xs"><span class="text-label-md">New Password</span><input id="pw-new" type="password" required minlength="8" class="rounded border border-outline bg-surface px-gutter-md py-gutter-sm focus:border-primary focus:outline-none"></label>
              <label class="flex flex-col gap-gutter-xs"><span class="text-label-md">Confirm New Password</span><input id="pw-confirm" type="password" required minlength="8" class="rounded border border-outline bg-surface px-gutter-md py-gutter-sm focus:border-primary focus:outline-none"></label>
              <div class="md:col-span-3 flex justify-end"><button type="submit" class="px-gutter-lg py-gutter-sm rounded bg-on-surface text-surface font-body text-label-lg">Update Password</button></div>
            </form>
          </section>

          <?php if (has_permission('manage_users')): ?>
          <section class="bg-surface border border-outline rounded-md p-gutter-xl shadow-sm flex flex-col gap-gutter-md">
            <div class="flex items-center justify-between">
              <div>
                <h2 class="font-headline text-headline-sm text-on-surface">User &amp; Role Management</h2>
                <p class="text-body-sm text-on-surface-variant">Manage organization members and their RBAC permissions.</p>
              </div>
              <button type="button" onclick="openModal('user-modal')" class="px-gutter-md py-gutter-sm rounded bg-primary text-on-primary font-body text-label-lg">Add User</button>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse">
                <thead class="bg-surface-dim border-b border-outline">
                  <tr><th class="px-3 py-2 text-label-md">Name</th><th class="px-3 py-2 text-label-md">Email</th><th class="px-3 py-2 text-label-md">Role</th><th class="px-3 py-2 text-label-md">Status</th></tr>
                </thead>
                <tbody id="users-tbody" class="divide-y divide-outline text-body-sm"></tbody>
              </table>
            </div>
          </section>
          <?php endif; ?>
        </div>

      </main>
    </div>
  </div>

  <!-- TRANSACTION MODAL (Add & Edit with Receipt Upload) -->
  <div id="txn-modal" hidden class="fixed inset-0 z-50 flex items-center justify-center bg-on-surface/40 p-gutter-lg overflow-y-auto" role="dialog" aria-modal="true">
    <form id="txn-form" onsubmit="submitTransaction(event)" enctype="multipart/form-data" class="bg-surface border border-outline rounded-md shadow-xl max-w-lg w-full p-gutter-xl flex flex-col gap-gutter-md my-auto">
      <div class="flex items-center justify-between">
        <h2 id="txn-modal-title" class="font-headline text-headline-md text-on-surface">Record Transaction</h2>
        <button type="button" onclick="closeModal('txn-modal')" class="text-on-surface-variant hover:text-on-surface">&times;</button>
      </div>
      <input type="hidden" id="txn-id" name="id" value="">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
        <label class="flex flex-col gap-1"><span class="text-label-md">Type</span>
          <select id="txn-type" name="transaction_type" onchange="onTxnTypeChange()" class="rounded border border-outline px-3 py-2 text-sm focus:border-primary focus:outline-none">
            <option value="Income">Income</option>
            <option value="Expense" selected>Expense</option>
            <option value="Transfer">Transfer</option>
          </select>
        </label>
        <label class="flex flex-col gap-1"><span class="text-label-md">Date</span>
          <input id="txn-date" name="transaction_date" type="date" required value="<?= date('Y-m-d') ?>" class="rounded border border-outline px-3 py-2 text-sm focus:border-primary focus:outline-none">
        </label>
        <label class="flex flex-col gap-1 sm:col-span-2"><span class="text-label-md">Description</span>
          <input id="txn-desc" name="description" type="text" required placeholder="e.g. Nairobi Logistics Retainer" class="rounded border border-outline px-3 py-2 text-sm focus:border-primary focus:outline-none">
        </label>
        <label class="flex flex-col gap-1"><span class="text-label-md">Amount (KES)</span>
          <input id="txn-amount" name="amount" type="number" step="0.01" min="0.01" required placeholder="25000" class="rounded border border-outline px-3 py-2 text-sm tabular-nums focus:border-primary focus:outline-none">
        </label>
        <label class="flex flex-col gap-1"><span class="text-label-md">Account</span>
          <select id="txn-account" name="account_id" required class="rounded border border-outline px-3 py-2 text-sm focus:border-primary focus:outline-none"></select>
        </label>
        <label id="txn-to-account-wrap" hidden class="flex flex-col gap-1 sm:col-span-2"><span class="text-label-md">Transfer To Account</span>
          <select id="txn-to-account" name="transfer_to_account_id" class="rounded border border-outline px-3 py-2 text-sm focus:border-primary focus:outline-none"></select>
        </label>
        <label id="txn-category-wrap" class="flex flex-col gap-1"><span class="text-label-md">Category</span>
          <select id="txn-category" name="category_id" class="rounded border border-outline px-3 py-2 text-sm focus:border-primary focus:outline-none"></select>
        </label>
        <label class="flex flex-col gap-1"><span class="text-label-md">Payment Method</span>
          <select id="txn-method" name="payment_method" class="rounded border border-outline px-3 py-2 text-sm focus:border-primary focus:outline-none">
            <option value="M-Pesa">M-Pesa</option>
            <option value="Bank transfer">Bank transfer</option>
            <option value="Cash">Cash</option>
            <option value="Card">Card</option>
            <option value="Cheque">Cheque</option>
            <option value="Other">Other</option>
          </select>
        </label>
        <label class="flex flex-col gap-1"><span class="text-label-md">Source / Payee</span>
          <input id="txn-payee" name="source_or_payee" type="text" placeholder="Client or vendor name" class="rounded border border-outline px-3 py-2 text-sm focus:border-primary focus:outline-none">
        </label>
        <label class="flex flex-col gap-1"><span class="text-label-md">Reference #</span>
          <input id="txn-ref" name="reference_number" type="text" placeholder="e.g. UJK9281PLQ" class="rounded border border-outline px-3 py-2 text-sm focus:border-primary focus:outline-none">
        </label>
        <label class="flex flex-col gap-1"><span class="text-label-md">Status</span>
          <select id="txn-status" name="status" class="rounded border border-outline px-3 py-2 text-sm focus:border-primary focus:outline-none">
            <option value="Completed">Completed</option>
            <option value="Pending">Pending</option>
            <option value="Failed">Failed</option>
          </select>
        </label>
        <label class="flex flex-col gap-1"><span class="text-label-md">Recurring</span>
          <select id="txn-recurring" name="recurring_frequency" class="rounded border border-outline px-3 py-2 text-sm focus:border-primary focus:outline-none">
            <option value="None">One-time</option>
            <option value="Weekly">Weekly</option>
            <option value="Monthly">Monthly</option>
            <option value="Quarterly">Quarterly</option>
            <option value="Yearly">Yearly</option>
          </select>
        </label>
        <label class="flex flex-col gap-1 sm:col-span-2"><span class="text-label-md">Supporting Receipt (JPG, PNG, PDF — max 5MB)</span>
          <input id="txn-receipt" name="receipt" type="file" accept=".jpg,.jpeg,.png,.pdf" class="text-xs">
        </label>
        <label class="flex flex-col gap-1 sm:col-span-2"><span class="text-label-md">Notes</span>
          <textarea id="txn-notes" name="notes" rows="2" class="rounded border border-outline px-3 py-2 text-sm focus:border-primary focus:outline-none"></textarea>
        </label>
      </div>
      <div class="flex justify-end gap-gutter-sm pt-2">
        <button type="button" onclick="closeModal('txn-modal')" class="px-gutter-lg py-gutter-sm rounded border border-outline font-body text-label-lg">Cancel</button>
        <button type="submit" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary font-body text-label-lg">Save Transaction</button>
      </div>
    </form>
  </div>

  <!-- TRANSACTION DETAILS MODAL -->
  <div id="txn-detail-modal" hidden class="fixed inset-0 z-50 flex items-center justify-center bg-on-surface/40 p-gutter-lg" role="dialog" aria-modal="true">
    <div class="bg-surface border border-outline rounded-md shadow-xl max-w-md w-full p-gutter-xl flex flex-col gap-gutter-md">
      <div class="flex items-center justify-between border-b border-outline pb-2">
        <h2 class="font-headline text-headline-md text-on-surface">Transaction Details</h2>
        <button type="button" onclick="closeModal('txn-detail-modal')" class="text-on-surface-variant">&times;</button>
      </div>
      <div id="txn-detail-body" class="flex flex-col gap-2 text-body-sm"></div>
      <div class="flex justify-end pt-2"><button type="button" onclick="closeModal('txn-detail-modal')" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary font-body text-label-lg">Close</button></div>
    </div>
  </div>

  <!-- BUDGET MODAL -->
  <div id="budget-modal" hidden class="fixed inset-0 z-50 flex items-center justify-center bg-on-surface/40 p-gutter-lg" role="dialog" aria-modal="true">
    <form onsubmit="submitBudget(event)" class="bg-surface border border-outline rounded-md shadow-xl max-w-md w-full p-gutter-xl flex flex-col gap-gutter-md">
      <h2 id="budget-modal-title" class="font-headline text-headline-md text-on-surface">Create Monthly Budget</h2>
      <input type="hidden" id="bud-id" value="">
      <label class="flex flex-col gap-1"><span class="text-label-md">Expense Category</span>
        <select id="bud-cat" required class="rounded border border-outline px-3 py-2 text-sm focus:border-primary focus:outline-none"></select>
      </label>
      <label class="flex flex-col gap-1"><span class="text-label-md">Month</span>
        <input id="bud-month" type="month" required value="<?= date('Y-m') ?>" class="rounded border border-outline px-3 py-2 text-sm focus:border-primary focus:outline-none">
      </label>
      <label class="flex flex-col gap-1"><span class="text-label-md">Monthly Limit (KES)</span>
        <input id="bud-amount" type="number" step="0.01" min="1" required placeholder="150000" class="rounded border border-outline px-3 py-2 text-sm tabular-nums focus:border-primary focus:outline-none">
      </label>
      <label class="flex flex-col gap-1"><span class="text-label-md">Alert Threshold (%)</span>
        <input id="bud-threshold" type="number" min="10" max="100" value="80" class="rounded border border-outline px-3 py-2 text-sm focus:border-primary focus:outline-none">
      </label>
      <div class="flex justify-end gap-gutter-sm pt-2">
        <button type="button" onclick="closeModal('budget-modal')" class="px-gutter-lg py-gutter-sm rounded border border-outline font-body text-label-lg">Cancel</button>
        <button type="submit" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary font-body text-label-lg">Save Budget</button>
      </div>
    </form>
  </div>

  <!-- INVOICE MODAL -->
  <div id="invoice-modal" hidden class="fixed inset-0 z-50 flex items-center justify-center bg-on-surface/40 p-gutter-lg" role="dialog" aria-modal="true">
    <form onsubmit="submitInvoice(event)" class="bg-surface border border-outline rounded-md shadow-xl max-w-md w-full p-gutter-xl flex flex-col gap-gutter-md">
      <h2 class="font-headline text-headline-md text-on-surface">Create KRA VAT Invoice</h2>
      <label class="flex flex-col gap-1"><span class="text-label-md">Customer Name</span><input id="inv-customer" type="text" required class="rounded border border-outline px-3 py-2 text-sm"></label>
      <label class="flex flex-col gap-1"><span class="text-label-md">Customer Email</span><input id="inv-email" type="email" class="rounded border border-outline px-3 py-2 text-sm"></label>
      <label class="flex flex-col gap-1"><span class="text-label-md">Due Date</span><input id="inv-due" type="date" required value="<?= date('Y-m-d', strtotime('+14 days')) ?>" class="rounded border border-outline px-3 py-2 text-sm"></label>
      <label class="flex flex-col gap-1"><span class="text-label-md">Subtotal excl. 16% VAT (KES)</span><input id="inv-subtotal" type="number" step="0.01" min="1" required class="rounded border border-outline px-3 py-2 text-sm tabular-nums"></label>
      <div class="flex justify-end gap-gutter-sm pt-2">
        <button type="button" onclick="closeModal('invoice-modal')" class="px-gutter-lg py-gutter-sm rounded border border-outline font-body text-label-lg">Cancel</button>
        <button type="submit" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary font-body text-label-lg">Save Invoice</button>
      </div>
    </form>
  </div>

  <!-- ACCOUNT MODAL -->
  <div id="account-modal" hidden class="fixed inset-0 z-50 flex items-center justify-center bg-on-surface/40 p-gutter-lg" role="dialog" aria-modal="true">
    <form onsubmit="submitAccount(event)" class="bg-surface border border-outline rounded-md shadow-xl max-w-md w-full p-gutter-xl flex flex-col gap-gutter-md">
      <h2 class="font-headline text-headline-md text-on-surface">Add Financial Account</h2>
      <label class="flex flex-col gap-1"><span class="text-label-md">Account Name</span><input id="acc-name" type="text" required placeholder="e.g. NCBA Corporate" class="rounded border border-outline px-3 py-2 text-sm"></label>
      <label class="flex flex-col gap-1"><span class="text-label-md">Type</span>
        <select id="acc-type" class="rounded border border-outline px-3 py-2 text-sm"><option value="M-Pesa">M-Pesa</option><option value="Bank">Bank</option><option value="Cash">Cash</option><option value="Card">Card</option></select>
      </label>
      <label class="flex flex-col gap-1"><span class="text-label-md">Account / Till Number</span><input id="acc-num" type="text" class="rounded border border-outline px-3 py-2 text-sm"></label>
      <label class="flex flex-col gap-1"><span class="text-label-md">Opening Balance (KES)</span><input id="acc-bal" type="number" step="0.01" value="0" class="rounded border border-outline px-3 py-2 text-sm tabular-nums"></label>
      <div class="flex justify-end gap-gutter-sm pt-2">
        <button type="button" onclick="closeModal('account-modal')" class="px-gutter-lg py-gutter-sm rounded border border-outline font-body text-label-lg">Cancel</button>
        <button type="submit" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary font-body text-label-lg">Save Account</button>
      </div>
    </form>
  </div>

  <!-- CATEGORY MODAL -->
  <div id="category-modal" hidden class="fixed inset-0 z-50 flex items-center justify-center bg-on-surface/40 p-gutter-lg" role="dialog" aria-modal="true">
    <form onsubmit="submitCategory(event)" class="bg-surface border border-outline rounded-md shadow-xl max-w-md w-full p-gutter-xl flex flex-col gap-gutter-md">
      <h2 class="font-headline text-headline-md text-on-surface">Add Category</h2>
      <label class="flex flex-col gap-1"><span class="text-label-md">Category Name</span><input id="cat-name" type="text" required class="rounded border border-outline px-3 py-2 text-sm"></label>
      <label class="flex flex-col gap-1"><span class="text-label-md">Type</span>
        <select id="cat-type" class="rounded border border-outline px-3 py-2 text-sm"><option value="Income">Income</option><option value="Expense" selected>Expense</option></select>
      </label>
      <label class="flex flex-col gap-1"><span class="text-label-md">Color</span><input id="cat-color" type="color" value="#F4C430" class="h-9 w-16 rounded border border-outline"></label>
      <div class="flex justify-end gap-gutter-sm pt-2">
        <button type="button" onclick="closeModal('category-modal')" class="px-gutter-lg py-gutter-sm rounded border border-outline font-body text-label-lg">Cancel</button>
        <button type="submit" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary font-body text-label-lg">Save Category</button>
      </div>
    </form>
  </div>

  <!-- ADD USER MODAL -->
  <div id="user-modal" hidden class="fixed inset-0 z-50 flex items-center justify-center bg-on-surface/40 p-gutter-lg" role="dialog" aria-modal="true">
    <form onsubmit="submitNewUser(event)" class="bg-surface border border-outline rounded-md shadow-xl max-w-md w-full p-gutter-xl flex flex-col gap-gutter-md">
      <h2 class="font-headline text-headline-md text-on-surface">Add Team Member</h2>
      <label class="flex flex-col gap-1"><span class="text-label-md">Full Name</span><input id="usr-name" type="text" required class="rounded border border-outline px-3 py-2 text-sm"></label>
      <label class="flex flex-col gap-1"><span class="text-label-md">Email</span><input id="usr-email" type="email" required class="rounded border border-outline px-3 py-2 text-sm"></label>
      <label class="flex flex-col gap-1"><span class="text-label-md">Role</span>
        <select id="usr-role" class="rounded border border-outline px-3 py-2 text-sm">
          <option value="Regular User">Regular User</option>
          <option value="Accountant">Accountant</option>
          <option value="Finance Manager">Finance Manager</option>
          <option value="Administrator">Administrator</option>
          <?php if ($user['role'] === 'Super Admin'): ?><option value="Super Admin">Super Admin</option><?php endif; ?>
        </select>
      </label>
      <label class="flex flex-col gap-1"><span class="text-label-md">Temporary Password (min 8 chars)</span><input id="usr-pass" type="password" required minlength="8" class="rounded border border-outline px-3 py-2 text-sm"></label>
      <div class="flex justify-end gap-gutter-sm pt-2">
        <button type="button" onclick="closeModal('user-modal')" class="px-gutter-lg py-gutter-sm rounded border border-outline font-body text-label-lg">Cancel</button>
        <button type="submit" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary font-body text-label-lg">Create User</button>
      </div>
    </form>
  </div>

  <!-- LOGOUT MODAL -->
  <div id="logout-modal" hidden class="fixed inset-0 z-50 flex items-center justify-center bg-on-surface/40 p-gutter-lg" role="dialog" aria-modal="true">
    <div class="bg-surface border border-outline rounded-md shadow-xl max-w-sm w-full p-gutter-xl flex flex-col gap-gutter-lg">
      <h2 class="font-headline text-headline-sm text-on-surface">Sign out of Aureum?</h2>
      <p class="font-body text-body-sm text-on-surface-variant">You will need to re-authenticate to access KES financial ledgers.</p>
      <div class="flex justify-end gap-gutter-sm">
        <button type="button" onclick="closeModal('logout-modal')" class="px-gutter-lg py-gutter-sm rounded border border-outline font-body text-label-lg">Cancel</button>
        <a href="<?= e(base_url('logout.php')) ?>" class="px-gutter-lg py-gutter-sm rounded bg-primary text-on-primary font-body text-label-lg">Confirm Sign Out</a>
      </div>
    </div>
  </div>

  <script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>
