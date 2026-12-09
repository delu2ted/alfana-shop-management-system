<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Alfana Shop Management')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <aside class="sidebar">

        <div class="sidebar-brand">
            <h2>ALFANA</h2>
            <p>Shop Management</p>
        </div>

        <div class="sidebar-menu">

            <p class="menu-heading">MAIN MENU</p>

            <a href="{{ route('dashboard') }}"
                class="menu-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                Dashboard
            </a>

            <a href="{{ route('sales.index') }}" class="menu-link">
                Sales
            </a>

            <a href="{{ route('products.index') }}"
                class="menu-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                Products
            </a>

            <a href="{{ route('price-histories.index') }}"
                class="menu-link {{ request()->routeIs('price-histories.*') ? 'active' : '' }}">
                Price History
            </a>

            <a href="{{ route('inventory.index') }}"
                class="menu-link {{ request()->routeIs('inventory.index') ? 'active' : '' }}">
                Inventory Overview
            </a>

            <a href="{{ route('inventory.batches') }}"
                class="menu-link {{ request()->routeIs('inventory.batches') ? 'active' : '' }}">
                Stock Batches
            </a>

            <a href="{{ route('purchases.index') }}"
                class="menu-link {{ request()->routeIs('purchases.*') ? 'active' : '' }}">
                Purchases
            </a>

            <a href="{{ route('customers.index') }}"
                class="menu-link {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                Customers
            </a>

            <a href="{{ route('categories.index') }}"
                class="menu-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                Categories
            </a>


            <p class="menu-heading">MANAGEMENT</p>

            <a href="#" class="menu-link">
                Expenses
            </a>

            <a href="#" class="menu-link">
                Reports
            </a>

            <a href="{{ route('activity-logs.index') }}"
                class="menu-link {{ request()->routeIs('activity-logs.*') ? 'active' : '' }}">
                Activity Logs
            </a>

            <a href="#" class="menu-link">
                Settings
            </a>

        </div>

        <div class="sidebar-bottom">

            <form method="POST" action="{{ route('logout') }}">
                @csrf

                <button type="submit" class="logout-button">
                    Sign Out
                </button>
            </form>

        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">

            <div>
                <h3>@yield('page_title', 'Alfana')</h3>
                <p>@yield('page_subtitle', 'Shop Management System')</p>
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

        <section class="dashboard-content">

            @yield('content')

        </section>

        <footer class="dashboard-footer">
            © {{ date('Y') }} Alfana Shop Management System
        </footer>

    </main>

</div>

</body>
</html>