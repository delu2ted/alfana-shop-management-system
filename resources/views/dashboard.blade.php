@extends('layouts.app')

@section('title', 'Dashboard | Alfana')

@section('page_title', 'Dashboard')

@section('page_subtitle', 'Welcome to Alfana Shop Management System')

@section('content')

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
            <div class="card-icon">□</div>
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

@endsection