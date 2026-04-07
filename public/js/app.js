const API = '/api';
let currentUser = null;

// ============ Helpers ============
function getToken() {
    return localStorage.getItem('token');
}

function setToken(token) {
    localStorage.setItem('token', token);
}

function setUser(user) {
    currentUser = user;
    localStorage.setItem('user', JSON.stringify(user));
}

function getUser() {
    if (currentUser) return currentUser;
    const u = localStorage.getItem('user');
    if (u) {
        currentUser = JSON.parse(u);
        return currentUser;
    }
    return null;
}

function logout() {
    localStorage.removeItem('token');
    localStorage.removeItem('user');
    currentUser = null;
    window.location.href = '/login';
}

function isLoggedIn() {
    return !!getToken();
}

async function apiCall(method, endpoint, body = null) {
    const headers = {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
    };

    const token = getToken();
    if (token) {
        headers['Authorization'] = `Bearer ${token}`;
    }

    const options = { method, headers };
    if (body) {
        options.body = JSON.stringify(body);
    }

    const response = await fetch(`${API}${endpoint}`, options);
    const data = await response.json();

    if (response.status === 401) {
        logout();
        throw new Error('Session expired');
    }

    if (!response.ok) {
        const msg = data.message || data.errors
            ? Object.values(data.errors || {}).flat().join(', ') || data.message
            : 'Something went wrong';
        throw new Error(msg);
    }

    return data;
}

// ============ Toast ============
function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${message}`;
    container.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('removing');
        setTimeout(() => toast.remove(), 300);
    }, 3500);
}

// ============ Auth ============
async function handleRegister(e) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    const original = btn.innerHTML;
    btn.innerHTML = '<span class="spinner"></span> Creating account...';
    btn.disabled = true;

    try {
        const name = document.getElementById('reg-name').value;
        const email = document.getElementById('reg-email').value;
        const password = document.getElementById('reg-password').value;

        const data = await apiCall('POST', '/register', { name, email, password });
        setToken(data.token);
        setUser(data.user);
        window.location.href = '/dashboard';
    } catch (err) {
        showToast(err.message, 'error');
        btn.innerHTML = original;
        btn.disabled = false;
    }
}

async function handleLogin(e) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    const original = btn.innerHTML;
    btn.innerHTML = '<span class="spinner"></span> Signing in...';
    btn.disabled = true;

    try {
        const email = document.getElementById('login-email').value;
        const password = document.getElementById('login-password').value;

        const data = await apiCall('POST', '/login', { email, password });
        setToken(data.token);
        setUser(data.user);
        window.location.href = '/dashboard';
    } catch (err) {
        showToast(err.message, 'error');
        btn.innerHTML = original;
        btn.disabled = false;
    }
}

// ============ Navigation ============
function navigateTo(section) {
    document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));

    const sectionEl = document.getElementById(`section-${section}`);
    const navEl = document.querySelector(`[data-section="${section}"]`);

    if (sectionEl) sectionEl.classList.add('active');
    if (navEl) navEl.classList.add('active');

    // Load data for the section
    if (section === 'dashboard') loadDashboard();
    if (section === 'plans') loadPlans();
    if (section === 'subscriptions') loadSubscriptions();
    if (section === 'payments') loadPayments();

    // Close mobile sidebar
    document.querySelector('.sidebar')?.classList.remove('open');
}

// ============ Dashboard ============
async function loadDashboard() {
    try {
        const [plans, subscriptions] = await Promise.all([
            apiCall('GET', '/plans'),
            apiCall('GET', '/my-subscription'),
        ]);

        document.getElementById('stat-plans').textContent = plans.length;
        document.getElementById('stat-subscriptions').textContent = subscriptions.length;

        const active = subscriptions.filter(s => s.status === 'active' || s.status === 'trialing');
        document.getElementById('stat-active').textContent = active.length;

        const payments = subscriptions.reduce((acc, s) => acc + (s.payments ? s.payments.length : 0), 0);
        document.getElementById('stat-payments').textContent = payments;
    } catch (err) {
        console.error(err);
    }
}

// ============ Plans ============
async function loadPlans() {
    try {
        const plans = await apiCall('GET', '/plans');
        renderPlans(plans);
    } catch (err) {
        showToast(err.message, 'error');
    }
}

function renderPlans(plans) {
    const grid = document.getElementById('plans-grid');
    if (!grid) return;

    if (plans.length === 0) {
        grid.innerHTML = `
            <div class="empty-state" style="grid-column: 1/-1">
                <i class="fas fa-box-open"></i>
                <p>No plans yet. Create your first plan!</p>
            </div>`;
        return;
    }

    grid.innerHTML = plans.map(plan => `
        <div class="plan-card">
            <div class="plan-name">${escHtml(plan.name)}</div>
            <div class="plan-description">${escHtml(plan.description || 'No description')}</div>
            ${plan.trial_days > 0 ? `<div class="plan-trial"><i class="fas fa-gift"></i> ${plan.trial_days}-day free trial</div>` : ''}
            <div class="plan-prices">
                ${plan.prices && plan.prices.length > 0
                    ? plan.prices.map(p => `
                        <div class="price-tag">
                            <span><span class="price-amount">${p.amount} ${p.currency}</span></span>
                            <span class="price-cycle">${p.billing_cycle}</span>
                        </div>`).join('')
                    : '<div class="price-tag" style="color:var(--text-muted)"><i class="fas fa-info-circle"></i>&nbsp; No prices added yet</div>'}
            </div>
            <div class="plan-actions">
                <button class="btn btn-sm btn-secondary" onclick="openAddPriceModal(${plan.id})">
                    <i class="fas fa-plus"></i> Add Price
                </button>
                <button class="btn btn-sm btn-success" onclick="openSubscribeModal(${plan.id}, '${escHtml(plan.name)}')">
                    <i class="fas fa-bolt"></i> Subscribe
                </button>
            </div>
        </div>
    `).join('');
}

async function handleCreatePlan(e) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    const original = btn.innerHTML;
    btn.innerHTML = '<span class="spinner"></span>';
    btn.disabled = true;

    try {
        const name = document.getElementById('plan-name').value;
        const description = document.getElementById('plan-description').value;
        const trial_days = parseInt(document.getElementById('plan-trial').value) || 0;

        await apiCall('POST', '/plans', { name, description, trial_days });
        showToast('Plan created successfully!');
        closeModal('create-plan-modal');
        e.target.reset();
        loadPlans();
    } catch (err) {
        showToast(err.message, 'error');
    } finally {
        btn.innerHTML = original;
        btn.disabled = false;
    }
}

function openAddPriceModal(planId) {
    document.getElementById('price-plan-id').value = planId;
    openModal('add-price-modal');
}

async function handleAddPrice(e) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    const original = btn.innerHTML;
    btn.innerHTML = '<span class="spinner"></span>';
    btn.disabled = true;

    try {
        const planId = document.getElementById('price-plan-id').value;
        const currency = document.getElementById('price-currency').value;
        const amount = parseFloat(document.getElementById('price-amount').value);
        const billing_cycle = document.getElementById('price-cycle').value;

        await apiCall('POST', `/plans/${planId}/prices`, { currency, amount, billing_cycle });
        showToast('Price added successfully!');
        closeModal('add-price-modal');
        e.target.reset();
        loadPlans();
    } catch (err) {
        showToast(err.message, 'error');
    } finally {
        btn.innerHTML = original;
        btn.disabled = false;
    }
}

// ============ Subscribe ============
function openSubscribeModal(planId, planName) {
    document.getElementById('sub-plan-id').value = planId;
    document.getElementById('sub-plan-name').textContent = planName;
    openModal('subscribe-modal');
}

async function handleSubscribe(e) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    const original = btn.innerHTML;
    btn.innerHTML = '<span class="spinner"></span>';
    btn.disabled = true;

    try {
        const plan_id = parseInt(document.getElementById('sub-plan-id').value);
        const billing_cycle = document.getElementById('sub-cycle').value;
        const currency = document.getElementById('sub-currency').value;

        await apiCall('POST', '/subscribe', { plan_id, billing_cycle, currency });
        showToast('Subscribed successfully!');
        closeModal('subscribe-modal');
        loadSubscriptions();
        navigateTo('subscriptions');
    } catch (err) {
        showToast(err.message, 'error');
    } finally {
        btn.innerHTML = original;
        btn.disabled = false;
    }
}

// ============ Subscriptions ============
async function loadSubscriptions() {
    try {
        const subs = await apiCall('GET', '/my-subscription');
        renderSubscriptions(subs);
    } catch (err) {
        showToast(err.message, 'error');
    }
}

function renderSubscriptions(subs) {
    const container = document.getElementById('subscriptions-list');
    if (!container) return;

    if (subs.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-credit-card"></i>
                <p>No subscriptions yet. Go to Plans to subscribe!</p>
            </div>`;
        return;
    }

    container.innerHTML = subs.map(sub => `
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-crown" style="color: var(--warning); margin-right: 8px"></i>${sub.plan ? escHtml(sub.plan.name) : 'Plan #' + sub.plan_id}</h3>
                <span class="badge badge-${sub.status}">
                    <i class="fas fa-circle" style="font-size:8px"></i> ${sub.status.replace('_', ' ').toUpperCase()}
                </span>
            </div>
            <div class="sub-detail">
                <div class="sub-detail-item">
                    <label>Amount</label>
                    <span>${sub.amount} ${sub.currency}</span>
                </div>
                <div class="sub-detail-item">
                    <label>Billing Cycle</label>
                    <span>${sub.billing_cycle}</span>
                </div>
                <div class="sub-detail-item">
                    <label>Trial Ends</label>
                    <span>${sub.trial_ends_at ? formatDate(sub.trial_ends_at) : '—'}</span>
                </div>
                <div class="sub-detail-item">
                    <label>Period End</label>
                    <span>${sub.current_period_end ? formatDate(sub.current_period_end) : '—'}</span>
                </div>
                <div class="sub-detail-item">
                    <label>Grace Period End</label>
                    <span>${sub.grace_period_ends_at ? formatDate(sub.grace_period_ends_at) : '—'}</span>
                </div>
                <div class="sub-detail-item">
                    <label>Payments</label>
                    <span>${sub.payments ? sub.payments.length : 0} payment(s)</span>
                </div>
            </div>
            ${sub.payments && sub.payments.length > 0 ? `
                <div style="margin-top: 16px">
                    <h4 style="font-size:14px; color:var(--text-muted); margin-bottom:12px">Payment History</h4>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Amount</th>
                                    <th>Currency</th>
                                    <th>Status</th>
                                    <th>Paid At</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${sub.payments.map(p => `
                                    <tr>
                                        <td>${p.amount}</td>
                                        <td>${p.currency}</td>
                                        <td><span class="badge badge-${p.status}">${p.status}</span></td>
                                        <td>${p.paid_at ? formatDate(p.paid_at) : '—'}</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
            ` : ''}
            <div style="margin-top: 20px; display: flex; gap: 8px; flex-wrap: wrap">
                ${sub.status !== 'canceled' ? `
                    <button class="btn btn-sm btn-success" onclick="handlePayment(${sub.id}, 'success')">
                        <i class="fas fa-check"></i> Pay Now
                    </button>
                    <button class="btn btn-sm btn-warning" onclick="handlePayment(${sub.id}, 'failed')">
                        <i class="fas fa-times"></i> Simulate Failure
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="handleCancel(${sub.id})">
                        <i class="fas fa-ban"></i> Cancel
                    </button>
                ` : '<span style="color:var(--text-muted); font-size:13px"><i class="fas fa-info-circle"></i> This subscription is canceled</span>'}
            </div>
        </div>
    `).join('');
}

// ============ Payments ============
async function handlePayment(subId, status) {
    try {
        await apiCall('POST', '/pay', { subscription_id: subId, status: status });
        showToast(status === 'success' ? 'Payment successful!' : 'Payment failed — Grace period started.', status === 'success' ? 'success' : 'error');
        loadSubscriptions();
        loadPayments();
    } catch (err) {
        showToast(err.message, 'error');
    }
}

async function handleCancel(subId) {
    if (!confirm('Are you sure you want to cancel this subscription?')) return;

    try {
        await apiCall('POST', `/cancel/${subId}`);
        showToast('Subscription canceled.');
        loadSubscriptions();
    } catch (err) {
        showToast(err.message, 'error');
    }
}

async function loadPayments() {
    try {
        const subs = await apiCall('GET', '/my-subscription');
        const allPayments = [];
        subs.forEach(sub => {
            if (sub.payments) {
                sub.payments.forEach(p => {
                    p._plan_name = sub.plan ? sub.plan.name : 'Plan #' + sub.plan_id;
                    p._sub_id = sub.id;
                    allPayments.push(p);
                });
            }
        });
        allPayments.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
        renderPayments(allPayments);
    } catch (err) {
        showToast(err.message, 'error');
    }
}

function renderPayments(payments) {
    const container = document.getElementById('payments-table-body');
    if (!container) return;

    if (payments.length === 0) {
        container.innerHTML = `<tr><td colspan="6" style="text-align:center; color:var(--text-muted); padding:40px">No payments recorded yet</td></tr>`;
        return;
    }

    container.innerHTML = payments.map(p => `
        <tr>
            <td>#${p.id}</td>
            <td>${escHtml(p._plan_name)}</td>
            <td>${p.amount} ${p.currency}</td>
            <td><span class="badge badge-${p.status}">${p.status}</span></td>
            <td>${p.paid_at ? formatDate(p.paid_at) : '—'}</td>
            <td>${formatDate(p.created_at)}</td>
        </tr>
    `).join('');
}

// ============ Modal ============
function openModal(id) {
    document.getElementById(id)?.classList.add('show');
}

function closeModal(id) {
    document.getElementById(id)?.classList.remove('show');
}

// Close modal on overlay click
document.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('show');
    }
});

// ============ Utils ============
function escHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

function formatDate(dateStr) {
    if (!dateStr) return '—';
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// ============ Init ============
function initDashboard() {
    const user = getUser();
    if (!user) {
        logout();
        return;
    }

    // Set user info
    const nameEl = document.getElementById('user-name');
    const emailEl = document.getElementById('user-email');
    const avatarEl = document.getElementById('user-avatar');
    if (nameEl) nameEl.textContent = user.name;
    if (emailEl) emailEl.textContent = user.email;
    if (avatarEl) avatarEl.textContent = user.name.charAt(0).toUpperCase();

    // Navigation
    document.querySelectorAll('.nav-item').forEach(item => {
        item.addEventListener('click', () => {
            navigateTo(item.dataset.section);
        });
    });

    // Mobile toggle
    const toggle = document.querySelector('.mobile-toggle');
    if (toggle) {
        toggle.addEventListener('click', () => {
            document.querySelector('.sidebar').classList.toggle('open');
        });
    }

    // Load initial section
    navigateTo('dashboard');
}
