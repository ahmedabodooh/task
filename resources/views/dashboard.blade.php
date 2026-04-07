@extends('layouts.app')
@section('title', 'Dashboard - Ahmed Abo Dooh')

@section('content')
<!-- Mobile Toggle -->
<button class="mobile-toggle" onclick="document.querySelector('.sidebar').classList.toggle('open')">
    <i class="fas fa-bars"></i>
</button>

<div class="dashboard">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-logo">
            <h1>Ahmed Abo Dooh</h1>
            <span>Subscription Engine</span>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-item active" data-section="dashboard">
                <i class="fas fa-th-large"></i> Dashboard
            </div>
            <div class="nav-item" data-section="plans">
                <i class="fas fa-box"></i> Plans
            </div>
            <div class="nav-item" data-section="subscriptions">
                <i class="fas fa-crown"></i> My Subscriptions
            </div>
            <div class="nav-item" data-section="payments">
                <i class="fas fa-credit-card"></i> Payments
            </div>
        </nav>

        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar" id="user-avatar">A</div>
                <div class="user-details">
                    <div class="name" id="user-name">User</div>
                    <div class="email" id="user-email">user@example.com</div>
                </div>
                <button class="btn-logout" onclick="logout()" title="Logout">
                    <i class="fas fa-sign-out-alt"></i>
                </button>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">

        <!-- ========== DASHBOARD SECTION ========== -->
        <div id="section-dashboard" class="section active">
            <div class="page-header">
                <h2>Dashboard</h2>
                <p>Welcome back! Here's an overview of your subscription system.</p>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon purple">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-info">
                        <h4 id="stat-plans">0</h4>
                        <p>Total Plans</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fas fa-crown"></i>
                    </div>
                    <div class="stat-info">
                        <h4 id="stat-subscriptions">0</h4>
                        <p>Subscriptions</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h4 id="stat-active">0</h4>
                        <p>Active / Trialing</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon pink">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <div class="stat-info">
                        <h4 id="stat-payments">0</h4>
                        <p>Payments</p>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-info-circle" style="color:var(--info); margin-right:8px"></i> Subscription Lifecycle</h3>
                </div>
                <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: center; padding: 20px 0">
                    <div style="text-align:center">
                        <span class="badge badge-trialing" style="font-size:14px; padding: 8px 16px"><i class="fas fa-flask"></i> Trialing</span>
                        <p style="font-size:11px; color:var(--text-muted); margin-top:6px">Free trial period</p>
                    </div>
                    <i class="fas fa-arrow-right" style="color:var(--text-muted)"></i>
                    <div style="text-align:center">
                        <span class="badge badge-active" style="font-size:14px; padding: 8px 16px"><i class="fas fa-check-circle"></i> Active</span>
                        <p style="font-size:11px; color:var(--text-muted); margin-top:6px">Paid & active</p>
                    </div>
                    <i class="fas fa-arrow-right" style="color:var(--text-muted)"></i>
                    <div style="text-align:center">
                        <span class="badge badge-past_due" style="font-size:14px; padding: 8px 16px"><i class="fas fa-exclamation-triangle"></i> Past Due</span>
                        <p style="font-size:11px; color:var(--text-muted); margin-top:6px">3-day grace period</p>
                    </div>
                    <i class="fas fa-arrow-right" style="color:var(--text-muted)"></i>
                    <div style="text-align:center">
                        <span class="badge badge-canceled" style="font-size:14px; padding: 8px 16px"><i class="fas fa-times-circle"></i> Canceled</span>
                        <p style="font-size:11px; color:var(--text-muted); margin-top:6px">Subscription ended</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========== PLANS SECTION ========== -->
        <div id="section-plans" class="section">
            <div class="page-header" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:16px">
                <div>
                    <h2>Plans</h2>
                    <p>Manage your subscription plans and pricing</p>
                </div>
                <button class="btn btn-primary" onclick="openModal('create-plan-modal')" style="width:auto">
                    <i class="fas fa-plus"></i> Create Plan
                </button>
            </div>

            <div id="plans-grid" class="plans-grid">
                <div class="empty-state" style="grid-column: 1/-1">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Loading plans...</p>
                </div>
            </div>
        </div>

        <!-- ========== SUBSCRIPTIONS SECTION ========== -->
        <div id="section-subscriptions" class="section">
            <div class="page-header">
                <h2>My Subscriptions</h2>
                <p>View and manage your subscriptions. Test payment flows here.</p>
            </div>

            <div id="subscriptions-list">
                <div class="empty-state">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Loading subscriptions...</p>
                </div>
            </div>
        </div>

        <!-- ========== PAYMENTS SECTION ========== -->
        <div id="section-payments" class="section">
            <div class="page-header">
                <h2>Payment History</h2>
                <p>All recorded payment transactions</p>
            </div>

            <div class="card">
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Plan</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Paid At</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody id="payments-table-body">
                            <tr><td colspan="6" style="text-align:center; color:var(--text-muted); padding:40px">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </main>
</div>

<!-- ========== MODALS ========== -->

<!-- Create Plan Modal -->
<div id="create-plan-modal" class="modal-overlay">
    <div class="modal">
        <h3><i class="fas fa-box" style="color:var(--primary-light); margin-right:8px"></i> Create New Plan</h3>
        <form onsubmit="handleCreatePlan(event)">
            <div class="form-group">
                <label>Plan Name</label>
                <input type="text" id="plan-name" class="form-control" placeholder="e.g. Premium, Business" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <input type="text" id="plan-description" class="form-control" placeholder="Short description">
            </div>
            <div class="form-group">
                <label>Trial Days</label>
                <input type="number" id="plan-trial" class="form-control" placeholder="0 for no trial" min="0" value="0">
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('create-plan-modal')">Cancel</button>
                <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Create Plan</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Price Modal -->
<div id="add-price-modal" class="modal-overlay">
    <div class="modal">
        <h3><i class="fas fa-tag" style="color:var(--secondary); margin-right:8px"></i> Add Price</h3>
        <form onsubmit="handleAddPrice(event)">
            <input type="hidden" id="price-plan-id">
            <div class="form-group">
                <label>Currency</label>
                <select id="price-currency" class="form-control" required>
                    <option value="AED">AED - UAE Dirham</option>
                    <option value="USD">USD - US Dollar</option>
                    <option value="EGP">EGP - Egyptian Pound</option>
                </select>
            </div>
            <div class="form-group">
                <label>Amount</label>
                <input type="number" id="price-amount" class="form-control" placeholder="99.99" step="0.01" min="0" required>
            </div>
            <div class="form-group">
                <label>Billing Cycle</label>
                <select id="price-cycle" class="form-control" required>
                    <option value="monthly">Monthly</option>
                    <option value="yearly">Yearly</option>
                </select>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('add-price-modal')">Cancel</button>
                <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Add Price</button>
            </div>
        </form>
    </div>
</div>

<!-- Subscribe Modal -->
<div id="subscribe-modal" class="modal-overlay">
    <div class="modal">
        <h3><i class="fas fa-bolt" style="color:var(--warning); margin-right:8px"></i> Subscribe to <span id="sub-plan-name"></span></h3>
        <form onsubmit="handleSubscribe(event)">
            <input type="hidden" id="sub-plan-id">
            <div class="form-group">
                <label>Billing Cycle</label>
                <select id="sub-cycle" class="form-control" required>
                    <option value="monthly">Monthly</option>
                    <option value="yearly">Yearly</option>
                </select>
            </div>
            <div class="form-group">
                <label>Currency</label>
                <select id="sub-currency" class="form-control" required>
                    <option value="AED">AED - UAE Dirham</option>
                    <option value="USD">USD - US Dollar</option>
                    <option value="EGP">EGP - Egyptian Pound</option>
                </select>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('subscribe-modal')">Cancel</button>
                <button type="submit" class="btn btn-success"><i class="fas fa-bolt"></i> Subscribe Now</button>
            </div>
        </form>
    </div>
</div>

@endsection

@section('scripts')
<script>
    if (!isLoggedIn()) {
        window.location.href = '/login';
    } else {
        initDashboard();
    }
</script>
@endsection
