<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Categories | Alfana</title>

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

            <a href="{{ route('dashboard') }}" class="menu-link">
                <span>▦</span> Dashboard
            </a>

            <a href="#" class="menu-link">
                <span>▣</span> Sales
            </a>

            <a href="#" class="menu-link">
                <span>▤</span> Products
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


    <main class="main-content">

        <header class="topbar">

            <div>
                <h3>Categories</h3>
                <p>Organise your shop products</p>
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

            <div class="page-heading">

                <div>
                    <h1>Product Categories</h1>
                    <p>Create and manage your product categories.</p>
                </div>

                <a href="{{ route('categories.create') }}" class="primary-button">
                    + Add Category
                </a>

            </div>


            @if(session('success'))
                <div class="success-message">
                    {{ session('success') }}
                </div>
            @endif


            <!-- SUMMARY CARDS -->

            <div class="category-summary-grid">

                <div class="category-summary-card">
                    <span>Total Categories</span>
                    <strong>{{ $totalCategories }}</strong>
                </div>

                <div class="category-summary-card">
                    <span>Active Categories</span>
                    <strong>{{ $activeCategories }}</strong>
                </div>

                <div class="category-summary-card">
                    <span>Inactive Categories</span>
                    <strong>{{ $inactiveCategories }}</strong>
                </div>

            </div>


            <!-- SEARCH AND FILTER -->

            <div class="category-filter-panel">

                <form method="GET" action="{{ route('categories.index') }}">

                    <div class="category-filter-fields">

                        <div>
                            <label for="search">Search Categories</label>

                            <input
                                type="text"
                                id="search"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Search by name or description..."
                            >
                        </div>

                        <div>
                            <label for="status">Status</label>

                            <select name="status" id="status">
                                <option value="">All Categories</option>

                                <option value="active"
                                    @selected(request('status') === 'active')>
                                    Active
                                </option>

                                <option value="inactive"
                                    @selected(request('status') === 'inactive')>
                                    Inactive
                                </option>
                            </select>
                        </div>

                        <button type="submit" class="filter-button">
                            Search
                        </button>

                        <a href="{{ route('categories.index') }}" class="reset-button">
                            Reset
                        </a>

                    </div>

                </form>

            </div>


            <!-- CATEGORY TABLE -->

            <div class="category-table-panel">

                <div class="table-heading">

                    <div>
                        <h3>All Categories</h3>
                        <p>Manage your product classifications.</p>
                    </div>

                    <span>{{ $categories->total() }} records</span>

                </div>


                <div class="table-responsive">

                    <table class="activity-table">

                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Category Name</th>
                                <th>Description</th>
                                <th>Products</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($categories as $category)

                                <tr>

                                    <td>{{ $categories->firstItem() + $loop->index }}</td>

                                    <td>
                                        <strong>{{ $category->name }}</strong>
                                    </td>

                                    <td>
                                        {{ $category->description ?: '—' }}
                                    </td>

                                    <td>
                                        {{ $category->products_count }}
                                    </td>

                                    <td>
                                        @if($category->is_active)
                                            <span class="status-active">Active</span>
                                        @else
                                            <span class="status-inactive">Inactive</span>
                                        @endif
                                    </td>

                                    <td>
                                        {{ $category->created_at->format('d M Y') }}
                                    </td>

                                    <td>

                                        <div class="category-actions">

                                            <a
                                                href="{{ route('categories.edit', $category) }}"
                                                class="edit-button"
                                            >
                                                Edit
                                            </a>

                                            @if($category->is_active)

                                                <form
                                                    method="POST"
                                                    action="{{ route('categories.destroy', $category) }}"
                                                    onsubmit="return confirm('Deactivate this category?')"
                                                >
                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit" class="deactivate-button">
                                                        Deactivate
                                                    </button>

                                                </form>

                                            @endif

                                        </div>

                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="7" class="empty-table">
                                        <p>No categories found.</p>
                                        <small>Create your first product category.</small>
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>


                <div class="activity-pagination">
                    {{ $categories->links() }}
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