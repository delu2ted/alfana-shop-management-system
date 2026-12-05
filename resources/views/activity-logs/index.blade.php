<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Activity Logs | Alfana</title>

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

            <a href="{{ route('activity-logs.index') }}" class="menu-link active">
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

        <header class="topbar">

            <div>
                <h3>Activity Logs</h3>
                <p>Administrator activity monitoring</p>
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

            <!-- PAGE HEADING -->
            <div class="page-heading">

                <div>
                    <h1>Activity History</h1>
                    <p>Monitor actions performed by administrators.</p>
                </div>

                <div class="activity-total">
                    <span>Total Activities</span>
                    <strong>{{ number_format($totalActivities) }}</strong>
                </div>

            </div>


            <!-- FILTER SECTION -->
            <div class="activity-filter-panel">

                <form method="GET" action="{{ route('activity-logs.index') }}">

                    <div class="filter-grid">

                        <div class="filter-field">
                            <label for="search">Search</label>

                            <input
                                type="text"
                                id="search"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Search activities..."
                            >
                        </div>


                        <div class="filter-field">
                            <label for="user_id">Administrator</label>

                            <select name="user_id" id="user_id">

                                <option value="">All administrators</option>

                                @foreach($users as $user)
                                    <option
                                        value="{{ $user->id }}"
                                        @selected(request('user_id') == $user->id)
                                    >
                                        {{ $user->name }}
                                    </option>
                                @endforeach

                            </select>
                        </div>


                        <div class="filter-field">
                            <label for="action">Activity Type</label>

                            <select name="action" id="action">

                                <option value="">All activities</option>

                                @foreach($actions as $action)
                                    <option
                                        value="{{ $action }}"
                                        @selected(request('action') == $action)
                                    >
                                        {{ ucwords(str_replace('_', ' ', $action)) }}
                                    </option>
                                @endforeach

                            </select>
                        </div>


                        <div class="filter-field">
                            <label for="date_from">From Date</label>

                            <input
                                type="date"
                                id="date_from"
                                name="date_from"
                                value="{{ request('date_from') }}"
                            >
                        </div>


                        <div class="filter-field">
                            <label for="date_to">To Date</label>

                            <input
                                type="date"
                                id="date_to"
                                name="date_to"
                                value="{{ request('date_to') }}"
                            >
                        </div>

                    </div>


                    <div class="filter-actions">

                        <button type="submit" class="filter-button">
                            Apply Filters
                        </button>

                        <a href="{{ route('activity-logs.index') }}" class="reset-button">
                            Clear Filters
                        </a>

                    </div>

                </form>

            </div>


            <!-- ACTIVITY TABLE -->
            <div class="activity-table-panel">

                <div class="table-heading">
                    <div>
                        <h3>Recorded Activities</h3>
                        <p>Latest administrator actions</p>
                    </div>

                    <span>{{ $activities->total() }} records found</span>
                </div>


                <div class="table-responsive">

                    <table class="activity-table">

                        <thead>
                            <tr>
                                <th>Administrator</th>
                                <th>Activity</th>
                                <th>Description</th>
                                <th>Related Record</th>
                                <th>IP Address</th>
                                <th>Date & Time</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($activities as $activity)

                                <tr>

                                    <td>
                                        <div class="activity-user">

                                            <div class="activity-avatar">
                                                {{ strtoupper(substr($activity->user->name ?? '?', 0, 1)) }}
                                            </div>

                                            <div>
                                                <strong>
                                                    {{ $activity->user->name ?? 'Deleted User' }}
                                                </strong>

                                                <small>Administrator</small>
                                            </div>

                                        </div>
                                    </td>


                                    <td>
                                        <span class="activity-badge">
                                            {{ ucwords(str_replace('_', ' ', $activity->action)) }}
                                        </span>
                                    </td>


                                    <td>
                                        {{ $activity->description ?? 'No description provided' }}
                                    </td>


                                    <td>
                                        @if($activity->subject)
                                            {{ class_basename($activity->subject_type) }}
                                            #{{ $activity->subject_id }}
                                        @else
                                            —
                                        @endif
                                    </td>


                                    <td>
                                        {{ $activity->ip_address ?? '—' }}
                                    </td>


                                    <td>
                                        <strong>
                                            {{ $activity->created_at->format('d M Y') }}
                                        </strong>

                                        <small class="date-time">
                                            {{ $activity->created_at->format('h:i A') }}
                                        </small>
                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="6" class="empty-table">
                                        <div>
                                            <span>◷</span>
                                            <p>No activity records found.</p>
                                            <small>Try changing your search or filters.</small>
                                        </div>
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>


                <!-- PAGINATION -->
                <div class="activity-pagination">

                    {{ $activities->links() }}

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