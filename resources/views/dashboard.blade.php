<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | Alfana</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="dashboard-page">

    <div class="dashboard-layout">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <div class="sidebar-brand">
                <h2>ALFANA</h2>
                <p>Shop Management</p>
            </div>

            <div class="sidebar-menu">

                <p class="menu-heading">MAIN MENU</p>

                <a href="{{ route('dashboard') }}" class="menu-link active">
                    <span>▦</span> Dashboard
                </a>

                <a href="#" class="menu-link">
                    <span>▣</span> Sales
                </a>

                <a href="{{ route('categories.index') }}" class="menu-link">
                    <span>▤</span> Categories
                </a>

                <a href="#" class="menu-link">
                    <span>▣</span> Products
                </a>

                <a href="#" class="menu-link">
                    <span>▧</span> Inventory
                </a>

                <a href="#" class="menu-link">
                    <span>▣</span> Purchases
                </a>

                <a href="#" class="menu-link">
                    <span>♙</span> Customers
                </a>

                <p class="menu-heading">MANAGEMENT</p>

                <a href="#" class="menu-link">
                    <span>▤</span> Expenses
                </a>

                <a href="#" class="menu-link">
                    <span>▥</span> Reports
                </a>

                <a href="{{ route('activity-logs.index') }}" class="menu-link">
                    <span>◷</span> Activity Logs
                </a>

                <a href="#" class="menu-link">
                    <span>⚙</span> Settings
                </a>

            </div>

            <div class="sidebar-bottom">

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button type="submit" class="logout-button">
                        ⇥ Sign Out
                    </button>
                </form>

            </div>

        </aside>


        <!-- MAIN CONTENT -->
        <main class="main-content">

            <!-- TOPBAR -->
            <header class="topbar">

                <div>
                    <h3>Dashboard</h3>
                    <p>Welcome to Alfana Shop Management System</p>
                </div>

                <div class="user-profile">
                    <div class="user-avatar">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>

                    <div>
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>Administrator</small>
                    </div>
                </div>

            </header>


            <!-- PAGE CONTENT -->
            <section class="dashboard-content">

                <div class="page-heading">
                    <div>
                        <h1>Overview</h1>
                        <p>Here's what's happening in your shop.</p>
                    </div>

                    <div class="current-date">
                        {{ now()->format('l, d F Y') }}
                    </div>
                </div>


                <!-- SUMMARY CARDS -->
                <div class="summary-grid">

                    <div class="summary-card">
                        <div class="card-icon">₣</div>
                        <p>Today's Sales</p>
                        <h2>RWF 0</h2>
                        <small>Sales recorded today</small>
                    </div>

                    <div class="summary-card">
                        <div class="card-icon">↗</div>
                        <p>Gross Profit</p>
                        <h2>RWF 0</h2>
                        <small>Today's gross profit</small>
                    </div>

                    <div class="summary-card">
                        <div class="card-icon">▤</div>
                        <p>Operating Expenses</p>
                        <h2>RWF 0</h2>
                        <small>Expenses recorded today</small>
                    </div>

                    <div class="summary-card">
                        <div class="card-icon">▣</div>
                        <p>Inventory Value</p>
                        <h2>RWF 0</h2>
                        <small>Current stock value</small>
                    </div>

                </div>


                <!-- LOWER DASHBOARD -->
                <div class="dashboard-panels">

                    <div class="dashboard-panel">
                        <div class="panel-heading">
                            <h3>Recent Sales</h3>
                            <span>Latest transactions</span>
                        </div>

                        <div class="empty-state">
                            <div class="empty-icon">▤</div>
                            <p>No sales recorded yet.</p>
                            <small>Your recent transactions will appear here.</small>
                        </div>
                    </div>


                    <div class="dashboard-panel">
                        <div class="panel-heading">
                            <h3>Inventory Alerts</h3>
                            <span>Stock monitoring</span>
                        </div>

                        <div class="empty-state">
                            <div class="empty-icon">◇</div>
                            <p>No alerts available.</p>
                            <small>Low stock and expiry alerts will appear here.</small>
                        </div>
                    </div>

                </div>

            </section>

            <footer class="dashboard-footer">
                © {{ date('Y') }} Alfana Shop Management System
            </footer>

        </main>

    </div>

</body>
</html>