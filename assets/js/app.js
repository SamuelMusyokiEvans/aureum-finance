'use strict';

const CFG = window.AUREUM_CONFIG;
let cachedCategories = [];
let cachedAccounts = [];
let charts = { incExp: null, doughnut: null, cashFlow: null };

function apiUrl(path) {
  return (CFG.baseUrl || '') + '/' + path.replace(/^\/+/, '');
}

function fmtKes(val) {
  const num = Number(val || 0);
  const abs = Math.abs(num).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  return (num < 0 ? '-KES ' : 'KES ') + abs;
}

function esc(str) {
  const d = document.createElement('div');
  d.textContent = str ?? '';
  return d.innerHTML;
}

function showToast(msg, isError = false) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className = 'fixed bottom-5 right-5 z-50 px-4 py-3 rounded-lg shadow-lg border text-sm font-medium flex items-center gap-2 ' +
    (isError ? 'bg-error-container border-error text-on-error-container' : 'bg-surface border-outline text-on-surface');
  t.hidden = false;
  clearTimeout(t._timer);
  t._timer = setTimeout(() => { t.hidden = true; }, 3500);
}

async function apiFetch(path, options = {}) {
  const headers = options.headers || {};
  headers['Accept'] = 'application/json';
  if (!(options.body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
  }
  headers['X-CSRF-Token'] = CFG.csrfToken;
  const res = await fetch(apiUrl(path), { ...options, headers });
  const data = await res.json().catch(() => ({ success: false, message: 'Invalid server response' }));
  if (!res.ok || !data.success) {
    throw new Error(data.message || 'Request failed');
  }
  return data.data;
}

// ============================================================================
// NAVIGATION & MODALS
// ============================================================================
function switchView(viewName) {
  document.querySelectorAll('.view-panel').forEach(p => { p.hidden = true; });
  const target = document.getElementById('view-' + viewName);
  if (target) target.hidden = false;

  document.querySelectorAll('.nav-item').forEach(btn => {
    const isActive = btn.dataset.nav === viewName;
    btn.className = isActive
      ? 'nav-item flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded bg-primary text-on-primary transition-colors text-left font-semibold'
      : 'nav-item flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors text-left';
  });

  const sb = document.getElementById('app-sidebar');
  const bd = document.getElementById('mobile-backdrop');
  if (!sb.classList.contains('-translate-x-full') && window.innerWidth < 1024) {
    sb.classList.add('-translate-x-full');
    bd.classList.add('hidden');
  }

  if (viewName === 'dashboard') loadDashboard();
  else if (viewName === 'transactions') loadTransactions();
  else if (viewName === 'income') loadIncomeView();
  else if (viewName === 'expenses') loadExpenseView();
  else if (viewName === 'budgets') loadBudgets();
  else if (viewName === 'invoices') loadInvoices();
  else if (viewName === 'accounts') loadAccountsView();
  else if (viewName === 'reports') loadReportsView();
  else if (viewName === 'categories') loadCategoriesView();
  else if (viewName === 'settings') loadSettingsView();
}

function toggleMobileSidebar() {
  document.getElementById('app-sidebar').classList.toggle('-translate-x-full');
  document.getElementById('mobile-backdrop').classList.toggle('hidden');
}

function togglePopover(id) {
  const el = document.getElementById(id);
  el.hidden = !el.hidden;
}

function openModal(id) { document.getElementById(id).hidden = false; }
function closeModal(id) { document.getElementById(id).hidden = true; }

function handleGlobalSearch(q) {
  document.getElementById('txn-search').value = q;
  switchView('transactions');
}

function onPeriodChange(val) {
  const customWrap = document.getElementById('custom-range-inputs');
  customWrap.hidden = val !== 'custom';
  if (val !== 'custom') {
    loadDashboard();
  }
}

function getPeriodQuery() {
  const preset = document.getElementById('global-period').value;
  let q = 'period=' + encodeURIComponent(preset);
  if (preset === 'custom') {
    const s = document.getElementById('custom-start').value;
    const e = document.getElementById('custom-end').value;
    if (s) q += '&start_date=' + encodeURIComponent(s);
    if (e) q += '&end_date=' + encodeURIComponent(e);
  }
  return q;
}

// ============================================================================
// BOOTSTRAP DATA (CATEGORIES & ACCOUNTS)
// ============================================================================
async function loadReferenceData() {
  const [cats, accs] = await Promise.all([
    apiFetch('api/categories.php'),
    apiFetch('api/accounts.php')
  ]);
  cachedCategories = cats;
  cachedAccounts = accs;

  // Populate transaction filter category select
  const filterCat = document.getElementById('txn-filter-cat');
  filterCat.innerHTML = '<option value="">All Categories</option>' +
    cats.map(c => `<option value="${c.id}">${esc(c.name)} (${esc(c.type)})</option>`).join('');

  // Populate account selects in txn modal
  const accOpts = accs.map(a => `<option value="${a.id}">${esc(a.name)}</option>`).join('');
  document.getElementById('txn-account').innerHTML = accOpts;
  document.getElementById('txn-to-account').innerHTML = accOpts;

  // Populate budget category select (Expense only)
  const expCats = cats.filter(c => c.type === 'Expense');
  document.getElementById('bud-cat').innerHTML = expCats.map(c => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
}

// ============================================================================
// DASHBOARD & CHART.JS
// ============================================================================
async function loadDashboard() {
  try {
    const data = await apiFetch('api/dashboard.php?' + getPeriodQuery());
    const k = data.kpis;
    document.getElementById('dash-subtitle').textContent = `Real-time KES liquidity & cash flow (${data.period.label}).`;
    document.getElementById('kpi-balance').textContent = fmtKes(k.total_balance);
    document.getElementById('kpi-income').textContent = fmtKes(k.total_income);
    document.getElementById('kpi-monthly-income').textContent = 'This month: ' + fmtKes(k.monthly_income);
    document.getElementById('kpi-expenses').textContent = fmtKes(k.total_expenses);
    document.getElementById('kpi-monthly-expenses').textContent = 'This month: ' + fmtKes(k.monthly_expenses);
    document.getElementById('kpi-profit').textContent = fmtKes(k.net_profit);
    document.getElementById('kpi-margin').textContent = k.margin_pct + '% margin';
    document.getElementById('kpi-outstanding').textContent = fmtKes(k.outstanding_amount);
    document.getElementById('kpi-outstanding-cnt').textContent = k.outstanding_invoices + ' invoice(s) pending';

    renderDashboardCharts(data.charts);
    renderDashboardBudgets(data.budgets);
    renderDashboardRecentTxns(data.recent_transactions);
    renderDashboardActivities(data.recent_activities);
  } catch (err) {
    showToast(err.message, true);
  }
}

function renderDashboardCharts(chartData) {
  const labels = chartData.trajectory.map(m => m.label);
  const incSeries = chartData.trajectory.map(m => m.income);
  const expSeries = chartData.trajectory.map(m => m.expense);
  const netSeries = chartData.trajectory.map(m => m.net);

  // A. Income vs Expenses Line Chart
  const ctx1 = document.getElementById('chart-income-expense').getContext('2d');
  if (charts.incExp) charts.incExp.destroy();
  charts.incExp = new Chart(ctx1, {
    type: 'line',
    data: {
      labels,
      datasets: [
        { label: 'Income (KES)', data: incSeries, borderColor: '#F4C430', backgroundColor: 'rgba(244,196,48,0.12)', borderWidth: 3, tension: 0.3, fill: true, pointRadius: 4, pointBackgroundColor: '#F4C430' },
        { label: 'Expenses (KES)', data: expSeries, borderColor: '#5D5F5B', backgroundColor: 'transparent', borderWidth: 2.5, tension: 0.3, pointRadius: 3, pointBackgroundColor: '#5D5F5B' }
      ]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { position: 'top', align: 'end' } },
      scales: { y: { beginAtZero: true, grid: { color: '#E2E3DE' } }, x: { grid: { display: false } } }
    }
  });

  // B. Monthly Cash Flow Bar Chart
  const ctx2 = document.getElementById('chart-cash-flow').getContext('2d');
  if (charts.cashFlow) charts.cashFlow.destroy();
  charts.cashFlow = new Chart(ctx2, {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        label: 'Net Cash Flow (KES)',
        data: netSeries,
        backgroundColor: netSeries.map(v => v >= 0 ? '#F4C430' : '#DC2626'),
        borderRadius: 6
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: { y: { grid: { color: '#E2E3DE' } }, x: { grid: { display: false } } }
    }
  });

  // C. Expense Distribution Doughnut
  const dist = chartData.expense_distribution;
  const totalExp = dist.reduce((acc, d) => acc + Number(d.total), 0);
  document.getElementById('exp-dist-sub').textContent = fmtKes(totalExp) + ' across ' + dist.length + ' categories';
  const palette = ['#F4C430', '#252525', '#5D5F5B', '#16A34A', '#937300', '#D2A501'];

  const ctx3 = document.getElementById('chart-expense-doughnut').getContext('2d');
  if (charts.doughnut) charts.doughnut.destroy();
  charts.doughnut = new Chart(ctx3, {
    type: 'doughnut',
    data: {
      labels: dist.length ? dist.map(d => d.name) : ['No expenses'],
      datasets: [{
        data: dist.length ? dist.map(d => Number(d.total)) : [1],
        backgroundColor: dist.length ? dist.map((d, i) => d.color || palette[i % palette.length]) : ['#F1F1ED'],
        borderWidth: 0
      }]
    },
    options: { responsive: true, maintainAspectRatio: false, cutout: '68%', plugins: { legend: { display: false } } }
  });

  document.getElementById('exp-dist-legend').innerHTML = dist.map((d, i) => {
    const pct = totalExp > 0 ? Math.round((Number(d.total) / totalExp) * 100) : 0;
    const col = d.color || palette[i % palette.length];
    return `<li class="flex items-center justify-between"><span class="inline-flex items-center gap-1.5 truncate"><span class="w-2.5 h-2.5 rounded-full shrink-0" style="background:${esc(col)}"></span>${esc(d.name)}</span><span class="font-semibold tabular-nums">${pct}%</span></li>`;
  }).join('');
}

function renderDashboardBudgets(budgets) {
  const el = document.getElementById('dash-budget-list');
  if (!budgets.length) {
    el.innerHTML = '<p class="text-body-sm text-on-surface-variant">No budgets configured for this month.</p>';
    return;
  }
  el.innerHTML = budgets.slice(0, 4).map(b => {
    const pct = Math.min(100, b.utilization_pct);
    const barColor = b.utilization_pct >= 100 ? 'bg-error' : (b.utilization_pct >= b.alert_threshold ? 'bg-warning' : 'bg-primary');
    return `<div class="flex flex-col gap-1">
      <div class="flex justify-between text-body-sm">
        <span class="font-medium">${esc(b.category_name)}</span>
        <span class="tabular-nums text-on-surface-variant">${fmtKes(b.actual_spent)} / ${fmtKes(b.budget_amount)} (${b.utilization_pct}%)</span>
      </div>
      <div class="w-full h-2.5 rounded-full bg-surface-container"><div class="h-full ${barColor} rounded-full" style="width:${pct}%"></div></div>
    </div>`;
  }).join('');
}

function renderDashboardRecentTxns(txns) {
  const tbody = document.getElementById('dash-recent-txns');
  if (!txns.length) {
    tbody.innerHTML = '<tr><td colspan="4" class="py-4 text-center text-on-surface-variant">No transactions yet.</td></tr>';
    return;
  }
  tbody.innerHTML = txns.map(t => {
    const isInc = t.transaction_type === 'Income';
    const amtClass = isInc ? 'text-success font-semibold' : 'text-on-surface font-semibold';
    const sign = isInc ? '+' : (t.transaction_type === 'Expense' ? '-' : '');
    return `<tr class="hover:bg-surface-dim">
      <td class="py-2.5 pr-3 font-medium">${esc(t.description)}<span class="block text-xs text-on-surface-variant">${esc(t.category_name)}</span></td>
      <td class="py-2.5 pr-3 tabular-nums text-on-surface-variant">${esc(t.transaction_date)}</td>
      <td class="py-2.5 pr-3">${esc(t.payment_method)}</td>
      <td class="py-2.5 text-right tabular-nums ${amtClass}">${sign}${fmtKes(t.amount)}</td>
    </tr>`;
  }).join('');
}

function renderDashboardActivities(logs) {
  const list = document.getElementById('dash-activities');
  const notifList = document.getElementById('notif-list');
  const html = logs.length ? logs.map(l => `<li class="py-2.5">
    <p class="font-medium text-on-surface">${esc(l.action)} <span class="font-normal text-on-surface-variant">by ${esc(l.actor)}</span></p>
    <p class="text-xs text-on-surface-variant mt-0.5">${esc(l.details)}</p>
    <span class="text-[11px] text-on-surface-variant">${esc(l.created_at)}</span>
  </li>`).join('') : '<li class="py-4 text-on-surface-variant">No recent activity.</li>';
  list.innerHTML = html;
  notifList.innerHTML = html;
  document.getElementById('notif-badge').textContent = logs.length;
  document.getElementById('notif-count-label').textContent = logs.length + ' recent';
}

// ============================================================================
// TRANSACTIONS CRUD
// ============================================================================
async function loadTransactions() {
  const params = new URLSearchParams();
  const s = document.getElementById('txn-search').value.trim();
  const type = document.getElementById('txn-filter-type').value;
  const cat = document.getElementById('txn-filter-cat').value;
  const method = document.getElementById('txn-filter-method').value;
  const date = document.getElementById('txn-filter-date').value;
  if (s) params.set('search', s);
  if (type) params.set('type', type);
  if (cat) params.set('category_id', cat);
  if (method) params.set('payment_method', method);
  if (date) params.set('start_date', date);

  const txns = await apiFetch('api/transactions.php?' + params.toString());
  const tbody = document.getElementById('txn-tbody');
  document.getElementById('txn-empty').hidden = txns.length > 0;
  tbody.innerHTML = txns.map(t => renderTxnRow(t)).join('');
}

function renderTxnRow(t) {
  const isInc = t.transaction_type === 'Income';
  const typeBadge = isInc ? 'bg-success-container text-on-success-container' : (t.transaction_type === 'Transfer' ? 'bg-primary-container text-on-primary-container' : 'bg-surface-container text-on-surface');
  const statusBadge = t.status === 'Completed' ? 'bg-success-container text-on-success-container' : (t.status === 'Pending' ? 'bg-warning-container text-on-warning-container' : 'bg-error-container text-on-error-container');
  const sign = isInc ? '+' : (t.transaction_type === 'Expense' ? '-' : '');
  const amtCls = isInc ? 'text-success font-semibold' : 'text-on-surface font-semibold';

  const editBtn = CFG.permissions.edit_transaction ? `<button type="button" onclick="editTransaction(${t.id})" class="text-xs underline hover:text-primary-hover">Edit</button>` : '';
  const delBtn = CFG.permissions.delete_transaction ? `<button type="button" onclick="deleteTransaction(${t.id}, '${esc(t.transaction_code)}')" class="text-xs text-error underline">Delete</button>` : '';

  return `<tr class="hover:bg-surface-dim">
    <td class="px-gutter-lg py-gutter-md font-medium">${esc(t.description)}</td>
    <td class="px-gutter-lg py-gutter-md font-mono text-mono-sm text-on-surface-variant">${esc(t.transaction_code)}</td>
    <td class="px-gutter-lg py-gutter-md text-body-sm">${esc(t.category_name)}</td>
    <td class="px-gutter-lg py-gutter-md text-body-sm tabular-nums text-on-surface-variant">${esc(t.transaction_date)}</td>
    <td class="px-gutter-lg py-gutter-md text-body-sm">${esc(t.payment_method)}</td>
    <td class="px-gutter-lg py-gutter-md"><span class="px-2 py-0.5 rounded text-label-sm ${typeBadge}">${esc(t.transaction_type)}</span></td>
    <td class="px-gutter-lg py-gutter-md text-right tabular-nums ${amtCls}">${sign}${fmtKes(t.amount)}</td>
    <td class="px-gutter-lg py-gutter-md"><span class="px-2 py-0.5 rounded-full text-label-sm ${statusBadge}">${esc(t.status)}</span></td>
    <td class="px-gutter-lg py-gutter-md text-right space-x-2 whitespace-nowrap">
      <button type="button" onclick="viewTransaction(${t.id})" class="text-xs underline">View</button>
      ${editBtn} ${delBtn}
    </td>
  </tr>`;
}

function resetTxnFilters() {
  document.getElementById('txn-search').value = '';
  document.getElementById('txn-filter-type').value = '';
  document.getElementById('txn-filter-cat').value = '';
  document.getElementById('txn-filter-method').value = '';
  document.getElementById('txn-filter-date').value = '';
  loadTransactions();
}

function onTxnTypeChange() {
  const type = document.getElementById('txn-type').value;
  document.getElementById('txn-to-account-wrap').hidden = type !== 'Transfer';
  document.getElementById('txn-category-wrap').hidden = type === 'Transfer';
  const catSel = document.getElementById('txn-category');
  const filtered = cachedCategories.filter(c => c.type === type);
  catSel.innerHTML = filtered.map(c => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
}

function openTxnModal(defaultType = 'Expense') {
  document.getElementById('txn-form').reset();
  document.getElementById('txn-id').value = '';
  document.getElementById('txn-modal-title').textContent = 'Record Transaction';
  document.getElementById('txn-type').value = defaultType;
  document.getElementById('txn-date').value = new Date().toISOString().slice(0, 10);
  onTxnTypeChange();
  openModal('txn-modal');
}

async function editTransaction(id) {
  const t = await apiFetch('api/transactions.php?id=' + id);
  document.getElementById('txn-id').value = t.id;
  document.getElementById('txn-modal-title').textContent = 'Edit ' + t.transaction_code;
  document.getElementById('txn-type').value = t.transaction_type;
  onTxnTypeChange();
  document.getElementById('txn-date').value = t.transaction_date;
  document.getElementById('txn-desc').value = t.description;
  document.getElementById('txn-amount').value = t.amount;
  document.getElementById('txn-account').value = t.account_id;
  if (t.transfer_to_account_id) document.getElementById('txn-to-account').value = t.transfer_to_account_id;
  if (t.category_id) document.getElementById('txn-category').value = t.category_id;
  document.getElementById('txn-method').value = t.payment_method;
  document.getElementById('txn-payee').value = t.source_or_payee || '';
  document.getElementById('txn-ref').value = t.reference_number || '';
  document.getElementById('txn-status').value = t.status;
  document.getElementById('txn-recurring').value = t.recurring_frequency || 'None';
  document.getElementById('txn-notes').value = t.notes || '';
  openModal('txn-modal');
}

async function viewTransaction(id) {
  const t = await apiFetch('api/transactions.php?id=' + id);
  const receiptHtml = t.receipt_path
    ? `<a href="${apiUrl('api/receipt.php?txn_id=' + t.id)}" target="_blank" class="underline text-primary-hover font-semibold">View Uploaded Receipt</a>`
    : 'None';
  document.getElementById('txn-detail-body').innerHTML = `
    <div class="flex justify-between"><span class="text-on-surface-variant">Transaction ID</span><span class="font-mono font-semibold">${esc(t.transaction_code)}</span></div>
    <div class="flex justify-between"><span class="text-on-surface-variant">Type</span><span>${esc(t.transaction_type)}</span></div>
    <div class="flex justify-between"><span class="text-on-surface-variant">Amount</span><span class="font-semibold tabular-nums">${fmtKes(t.amount)}</span></div>
    <div class="flex justify-between"><span class="text-on-surface-variant">Date</span><span>${esc(t.transaction_date)}</span></div>
    <div class="flex justify-between"><span class="text-on-surface-variant">Account</span><span>${esc(t.account_name)}</span></div>
    <div class="flex justify-between"><span class="text-on-surface-variant">Category</span><span>${esc(t.category_name || 'Transfer')}</span></div>
    <div class="flex justify-between"><span class="text-on-surface-variant">Method</span><span>${esc(t.payment_method)}</span></div>
    <div class="flex justify-between"><span class="text-on-surface-variant">Reference #</span><span>${esc(t.reference_number || '-')}</span></div>
    <div class="flex justify-between"><span class="text-on-surface-variant">Receipt</span><span>${receiptHtml}</span></div>
    <div class="flex justify-between"><span class="text-on-surface-variant">Created By</span><span>${esc(t.created_by_name)}</span></div>
    <div class="pt-2 border-t border-outline"><span class="text-on-surface-variant block">Notes</span><span>${esc(t.notes || '-')}</span></div>
  `;
  openModal('txn-detail-modal');
}

async function submitTransaction(e) {
  e.preventDefault();
  const form = e.target;
  const fd = new FormData(form);
  const id = document.getElementById('txn-id').value;
  if (id) fd.append('_method', 'PUT');
  const freq = document.getElementById('txn-recurring').value;
  if (freq !== 'None') fd.append('is_recurring', '1');

  try {
    await apiFetch('api/transactions.php', { method: 'POST', body: fd });
    closeModal('txn-modal');
    showToast(id ? 'Transaction updated.' : 'Transaction recorded.');
    await loadReferenceData();
    loadDashboard();
    if (!document.getElementById('view-transactions').hidden) loadTransactions();
    if (!document.getElementById('view-income').hidden) loadIncomeView();
    if (!document.getElementById('view-expenses').hidden) loadExpenseView();
  } catch (err) {
    showToast(err.message, true);
  }
}

async function deleteTransaction(id, code) {
  if (!confirm(`Delete transaction ${code}? Account balances will be adjusted automatically.`)) return;
  try {
    await apiFetch('api/transactions.php?id=' + id, { method: 'DELETE' });
    showToast(`Deleted ${code}.`);
    loadDashboard();
    if (!document.getElementById('view-transactions').hidden) loadTransactions();
    if (!document.getElementById('view-income').hidden) loadIncomeView();
    if (!document.getElementById('view-expenses').hidden) loadExpenseView();
  } catch (err) {
    showToast(err.message, true);
  }
}

// ============================================================================
// INCOME & EXPENSE VIEWS
// ============================================================================
async function loadIncomeView() {
  const txns = await apiFetch('api/transactions.php?type=Income');
  const total = txns.filter(t => t.status !== 'Failed').reduce((s, t) => s + Number(t.amount), 0);
  const rec = txns.filter(t => t.is_recurring == 1 && t.status !== 'Failed').reduce((s, t) => s + Number(t.amount), 0);
  document.getElementById('inc-total').textContent = fmtKes(total);
  document.getElementById('inc-recurring').textContent = fmtKes(rec);
  document.getElementById('inc-count').textContent = txns.length;

  document.getElementById('income-tbody').innerHTML = txns.map(t => `<tr class="hover:bg-surface-dim">
    <td class="px-gutter-lg py-gutter-md font-medium">${esc(t.description)}<span class="block text-xs text-on-surface-variant">${esc(t.source_or_payee || '')}</span></td>
    <td class="px-gutter-lg py-gutter-md text-body-sm">${esc(t.category_name)}</td>
    <td class="px-gutter-lg py-gutter-md text-body-sm tabular-nums">${esc(t.transaction_date)}</td>
    <td class="px-gutter-lg py-gutter-md text-body-sm">${t.is_recurring == 1 ? esc(t.recurring_frequency) : 'One-time'}</td>
    <td class="px-gutter-lg py-gutter-md text-right tabular-nums text-success font-semibold">+${fmtKes(t.amount)}</td>
    <td class="px-gutter-lg py-gutter-md text-right space-x-2">
      ${CFG.permissions.edit_transaction ? `<button type="button" onclick="editTransaction(${t.id})" class="text-xs underline">Edit</button>` : ''}
      ${CFG.permissions.delete_transaction ? `<button type="button" onclick="deleteTransaction(${t.id}, '${esc(t.transaction_code)}')" class="text-xs text-error underline">Delete</button>` : ''}
    </td>
  </tr>`).join('');
}

async function loadExpenseView() {
  const txns = await apiFetch('api/transactions.php?type=Expense');
  const total = txns.filter(t => t.status !== 'Failed').reduce((s, t) => s + Number(t.amount), 0);
  const rec = txns.filter(t => t.is_recurring == 1 && t.status !== 'Failed').reduce((s, t) => s + Number(t.amount), 0);
  const rcpts = txns.filter(t => !!t.receipt_path).length;
  document.getElementById('exp-total').textContent = fmtKes(total);
  document.getElementById('exp-recurring').textContent = fmtKes(rec);
  document.getElementById('exp-receipts').textContent = rcpts;

  document.getElementById('expense-tbody').innerHTML = txns.map(t => `<tr class="hover:bg-surface-dim">
    <td class="px-gutter-lg py-gutter-md font-medium">${esc(t.description)}<span class="block text-xs text-on-surface-variant">${esc(t.source_or_payee || '')}</span></td>
    <td class="px-gutter-lg py-gutter-md text-body-sm">${esc(t.category_name)}</td>
    <td class="px-gutter-lg py-gutter-md text-body-sm tabular-nums">${esc(t.transaction_date)}</td>
    <td class="px-gutter-lg py-gutter-md text-body-sm">${esc(t.payment_method)}</td>
    <td class="px-gutter-lg py-gutter-md text-body-sm">${t.receipt_path ? `<a href="${apiUrl('api/receipt.php?txn_id=' + t.id)}" target="_blank" class="underline text-primary-hover">View</a>` : '—'}</td>
    <td class="px-gutter-lg py-gutter-md text-right tabular-nums font-semibold">-${fmtKes(t.amount)}</td>
    <td class="px-gutter-lg py-gutter-md text-right space-x-2">
      ${CFG.permissions.edit_transaction ? `<button type="button" onclick="editTransaction(${t.id})" class="text-xs underline">Edit</button>` : ''}
      ${CFG.permissions.delete_transaction ? `<button type="button" onclick="deleteTransaction(${t.id}, '${esc(t.transaction_code)}')" class="text-xs text-error underline">Delete</button>` : ''}
    </td>
  </tr>`).join('');
}

// ============================================================================
// BUDGETS, INVOICES, ACCOUNTS, CATEGORIES, REPORTS, SETTINGS
// ============================================================================
async function loadBudgets() {
  const ym = document.getElementById('budget-month').value;
  const rows = await apiFetch('api/budgets.php?month_year=' + encodeURIComponent(ym));
  const grid = document.getElementById('budgets-grid');
  if (!rows.length) {
    grid.innerHTML = '<div class="md:col-span-2 bg-surface border border-outline rounded-md p-8 text-center text-on-surface-variant">No budgets set for ' + esc(ym) + '.</div>';
    return;
  }
  grid.innerHTML = rows.map(b => {
    const pct = Math.min(100, b.utilization_pct);
    const isOver = b.remaining < 0;
    const isWarn = !isOver && b.utilization_pct >= b.alert_threshold;
    const badge = isOver ? 'bg-error-container text-on-error-container' : (isWarn ? 'bg-warning-container text-on-warning-container' : 'bg-success-container text-on-success-container');
    const bar = isOver ? 'bg-error' : (isWarn ? 'bg-warning' : 'bg-primary');
    const del = CFG.permissions.delete_budget ? `<button type="button" onclick="deleteBudget(${b.id})" class="text-xs text-error underline">Delete</button>` : '';
    const edit = CFG.permissions.manage_budgets ? `<button type="button" onclick="editBudget(${b.id}, ${b.category_id}, '${esc(b.month_year)}', ${b.budget_amount}, ${b.alert_threshold})" class="text-xs underline">Edit</button>` : '';
    return `<article class="bg-surface border border-outline rounded-md p-gutter-xl shadow-sm flex flex-col gap-gutter-md">
      <header class="flex items-start justify-between">
        <div><h2 class="font-headline text-headline-sm text-on-surface">${esc(b.category_name)}</h2><span class="text-body-sm text-on-surface-variant">Planned: ${fmtKes(b.budget_amount)}</span></div>
        <span class="px-gutter-sm py-0.5 rounded-full text-label-sm tabular-nums ${badge}">${b.utilization_pct}% used</span>
      </header>
      <div class="w-full h-3 rounded-full bg-surface-container"><div class="h-full ${bar} rounded-full" style="width:${pct}%"></div></div>
      <div class="flex justify-between text-body-sm">
        <span class="tabular-nums font-medium">Spent: ${fmtKes(b.actual_spent)}</span>
        <span class="tabular-nums font-semibold ${isOver ? 'text-error' : 'text-success'}">Remaining: ${fmtKes(b.remaining)}</span>
      </div>
      <div class="flex justify-end gap-3 border-t border-outline pt-2">${edit} ${del}</div>
    </article>`;
  }).join('');
}

function openBudgetModal() {
  document.getElementById('bud-id').value = '';
  document.getElementById('budget-modal-title').textContent = 'Create Monthly Budget';
  document.getElementById('bud-month').value = document.getElementById('budget-month').value;
  openModal('budget-modal');
}

function editBudget(id, catId, ym, amt, thr) {
  document.getElementById('bud-id').value = id;
  document.getElementById('budget-modal-title').textContent = 'Edit Budget';
  document.getElementById('bud-cat').value = catId;
  document.getElementById('bud-month').value = ym;
  document.getElementById('bud-amount').value = amt;
  document.getElementById('bud-threshold').value = thr;
  openModal('budget-modal');
}

async function submitBudget(e) {
  e.preventDefault();
  const id = document.getElementById('bud-id').value;
  const payload = {
    id: id || undefined,
    category_id: document.getElementById('bud-cat').value,
    month_year: document.getElementById('bud-month').value,
    amount: document.getElementById('bud-amount').value,
    alert_threshold: document.getElementById('bud-threshold').value
  };
  await apiFetch('api/budgets.php', { method: id ? 'PUT' : 'POST', body: JSON.stringify(payload) });
  closeModal('budget-modal');
  showToast('Budget saved.');
  loadBudgets();
  loadDashboard();
}

async function deleteBudget(id) {
  if (!confirm('Delete this budget?')) return;
  await apiFetch('api/budgets.php?id=' + id, { method: 'DELETE' });
  showToast('Budget deleted.');
  loadBudgets();
}

async function loadInvoices() {
  const rows = await apiFetch('api/invoices.php');
  document.getElementById('invoices-tbody').innerHTML = rows.map(inv => {
    const cls = inv.status === 'Paid' ? 'bg-success-container text-on-success-container' : (inv.status === 'Overdue' ? 'bg-error-container text-on-error-container' : 'bg-warning-container text-on-warning-container');
    const markBtn = (CFG.permissions.manage_invoices && inv.status !== 'Paid')
      ? `<button type="button" onclick="markInvoicePaid(${inv.id})" class="text-xs underline text-success">Mark Paid</button>` : '';
    return `<tr class="hover:bg-surface-dim">
      <td class="px-gutter-lg py-gutter-md font-mono text-mono-sm font-medium">${esc(inv.invoice_number)}</td>
      <td class="px-gutter-lg py-gutter-md">${esc(inv.customer_name)}</td>
      <td class="px-gutter-lg py-gutter-md tabular-nums">${esc(inv.due_date)}</td>
      <td class="px-gutter-lg py-gutter-md text-right tabular-nums font-semibold">${fmtKes(inv.total_amount)}</td>
      <td class="px-gutter-lg py-gutter-md"><span class="px-2 py-0.5 rounded-full text-label-sm ${cls}">${esc(inv.status)}</span></td>
      <td class="px-gutter-lg py-gutter-md text-right">${markBtn}</td>
    </tr>`;
  }).join('');
}

async function submitInvoice(e) {
  e.preventDefault();
  await apiFetch('api/invoices.php', {
    method: 'POST',
    body: JSON.stringify({
      customer_name: document.getElementById('inv-customer').value,
      customer_email: document.getElementById('inv-email').value,
      due_date: document.getElementById('inv-due').value,
      subtotal: document.getElementById('inv-subtotal').value
    })
  });
  closeModal('invoice-modal');
  showToast('Invoice created.');
  loadInvoices();
  loadDashboard();
}

async function markInvoicePaid(id) {
  await apiFetch('api/invoices.php', { method: 'PUT', body: JSON.stringify({ id, status: 'Paid' }) });
  showToast('Invoice marked as Paid.');
  loadInvoices();
  loadDashboard();
}

async function loadAccountsView() {
  const accs = await apiFetch('api/accounts.php');
  document.getElementById('accounts-grid').innerHTML = accs.map(a => `
    <article class="bg-surface border border-outline rounded-md p-gutter-xl shadow-sm flex flex-col gap-2">
      <span class="text-label-sm text-on-surface-variant">${esc(a.account_type)} · ${esc(a.account_number || '')}</span>
      <h2 class="font-headline text-headline-sm text-on-surface">${esc(a.name)}</h2>
      <p class="font-headline text-headline-lg text-on-surface tabular-nums mt-2">${fmtKes(a.balance)}</p>
    </article>`).join('');
}

async function submitAccount(e) {
  e.preventDefault();
  await apiFetch('api/accounts.php', {
    method: 'POST',
    body: JSON.stringify({
      name: document.getElementById('acc-name').value,
      account_type: document.getElementById('acc-type').value,
      account_number: document.getElementById('acc-num').value,
      balance: document.getElementById('acc-bal').value
    })
  });
  closeModal('account-modal');
  showToast('Account added.');
  await loadReferenceData();
  loadAccountsView();
  loadDashboard();
}

async function loadCategoriesView() {
  const cats = await apiFetch('api/categories.php');
  const inc = cats.filter(c => c.type === 'Income');
  const exp = cats.filter(c => c.type === 'Expense');
  const renderCard = (title, list) => `<article class="bg-surface border border-outline rounded-md p-gutter-xl shadow-sm">
    <h2 class="font-headline text-headline-sm mb-3">${title}</h2>
    <ul class="divide-y divide-outline">${list.map(c => `<li class="py-2 flex items-center justify-between text-body-sm">
      <span class="inline-flex items-center gap-2"><span class="w-3 h-3 rounded-full" style="background:${esc(c.color)}"></span>${esc(c.name)}</span>
      ${CFG.permissions.manage_categories ? `<button type="button" onclick="deleteCategory(${c.id})" class="text-xs text-error underline">Remove</button>` : ''}
    </li>`).join('')}</ul>
  </article>`;
  document.getElementById('categories-grid').innerHTML = renderCard('Income Categories', inc) + renderCard('Expense Categories', exp);
}

async function submitCategory(e) {
  e.preventDefault();
  await apiFetch('api/categories.php', {
    method: 'POST',
    body: JSON.stringify({
      name: document.getElementById('cat-name').value,
      type: document.getElementById('cat-type').value,
      color: document.getElementById('cat-color').value
    })
  });
  closeModal('category-modal');
  showToast('Category added.');
  await loadReferenceData();
  loadCategoriesView();
}

async function deleteCategory(id) {
  if (!confirm('Delete this category?')) return;
  await apiFetch('api/categories.php?id=' + id, { method: 'DELETE' });
  showToast('Category deleted.');
  await loadReferenceData();
  loadCategoriesView();
}

async function loadReportsView() {
  const data = await apiFetch('api/dashboard.php?' + getPeriodQuery());
  const tbody = document.getElementById('pnl-tbody');
  const incRows = data.charts.income_sources.map(r => `<tr><td class="px-gutter-md py-3 font-medium">${esc(r.name)}</td><td class="px-gutter-md py-3 text-success">Income</td><td class="px-gutter-md py-3 text-right tabular-nums">${fmtKes(r.total)}</td></tr>`).join('');
  const expRows = data.charts.expense_distribution.map(r => `<tr><td class="px-gutter-md py-3 font-medium">${esc(r.name)}</td><td class="px-gutter-md py-3 text-on-surface-variant">Expense</td><td class="px-gutter-md py-3 text-right tabular-nums">(${fmtKes(r.total)})</td></tr>`).join('');
  const netCls = data.kpis.net_profit >= 0 ? 'text-success' : 'text-error';
  tbody.innerHTML = incRows + expRows + `<tr class="bg-primary-container/50 font-headline">
    <td class="px-gutter-md py-3">Net Operating Profit (${esc(data.period.label)})</td><td>Summary</td>
    <td class="px-gutter-md py-3 text-right tabular-nums ${netCls}">${fmtKes(data.kpis.net_profit)}</td>
  </tr>`;
}

function downloadExport(scope, format) {
  const url = apiUrl(`api/export.php?scope=${encodeURIComponent(scope)}&format=${encodeURIComponent(format)}&${getPeriodQuery()}`);
  window.location.href = url;
}

async function loadSettingsView() {
  if (!CFG.permissions.manage_users) return;
  const users = await apiFetch('api/users.php');
  const roles = ['Super Admin', 'Administrator', 'Finance Manager', 'Accountant', 'Regular User'];
  document.getElementById('users-tbody').innerHTML = users.map(u => `<tr>
    <td class="px-3 py-2.5 font-medium">${esc(u.full_name)}</td>
    <td class="px-3 py-2.5 text-on-surface-variant">${esc(u.email)}</td>
    <td class="px-3 py-2.5">
      <select onchange="updateUserRole(${u.id}, this.value, ${u.is_active})" class="rounded border border-outline px-2 py-1 text-xs">
        ${roles.map(r => `<option value="${r}" ${u.role === r ? 'selected' : ''}>${r}</option>`).join('')}
      </select>
    </td>
    <td class="px-3 py-2.5">${u.is_active == 1 ? '<span class="text-success font-medium">Active</span>' : '<span class="text-error">Inactive</span>'}</td>
  </tr>`).join('');
}

async function saveProfile(e) {
  e.preventDefault();
  try {
    await apiFetch('api/users.php', {
      method: 'POST',
      body: JSON.stringify({
        action: 'update_profile',
        full_name: document.getElementById('set-fullname').value,
        organization_name: document.getElementById('set-orgname').value,
        kra_pin: document.getElementById('set-krapin').value
      })
    });
    showToast('Profile saved.');
  } catch (err) { showToast(err.message, true); }
}

async function changePassword(e) {
  e.preventDefault();
  try {
    await apiFetch('api/users.php', {
      method: 'POST',
      body: JSON.stringify({
        action: 'change_password',
        current_password: document.getElementById('pw-current').value,
        new_password: document.getElementById('pw-new').value,
        confirm_password: document.getElementById('pw-confirm').value
      })
    });
    e.target.reset();
    showToast('Password updated successfully.');
  } catch (err) { showToast(err.message, true); }
}

async function submitNewUser(e) {
  e.preventDefault();
  try {
    await apiFetch('api/users.php', {
      method: 'POST',
      body: JSON.stringify({
        action: 'create_user',
        full_name: document.getElementById('usr-name').value,
        email: document.getElementById('usr-email').value,
        role: document.getElementById('usr-role').value,
        password: document.getElementById('usr-pass').value
      })
    });
    closeModal('user-modal');
    e.target.reset();
    showToast('Team member added.');
    loadSettingsView();
  } catch (err) { showToast(err.message, true); }
}

async function updateUserRole(id, role, isActive) {
  try {
    await apiFetch('api/users.php', { method: 'PUT', body: JSON.stringify({ id, role, is_active: isActive }) });
    showToast('User role updated.');
  } catch (err) { showToast(err.message, true); loadSettingsView(); }
}

// ============================================================================
// INIT
// ============================================================================
document.addEventListener('DOMContentLoaded', async () => {
  try {
    await loadReferenceData();
    await loadDashboard();
  } catch (err) {
    showToast(err.message, true);
  }
});
