@extends('layouts.app')

@section('title', 'Inventory | Alfana')

@section('page_title', 'Inventory')

@section('page_subtitle', 'Stock monitoring and inventory management')

@section('content')

<div class="page-heading">
    <div>
        <h1>Inventory Overview</h1>
        <p>Monitor your stock levels, inventory value and expiry dates.</p>
    </div>

    <div class="current-date">
        {{ now()->format('l, d F Y') }}
    </div>
</div>


{{-- SUMMARY CARDS --}}

<div class="summary-grid inventory-summary-grid">

    <div class="summary-card">
        <p>Total Products</p>
        <h2>{{ number_format($totalProducts) }}</h2>
        <small>Active products</small>
    </div>

    <div class="summary-card">
        <p>Products In Stock</p>
        <h2>{{ number_format($productsInStock) }}</h2>
        <small>Products with sellable stock</small>
    </div>

    <div class="summary-card">
        <p>Low Stock</p>
        <h2>{{ number_format($lowStockProducts->count()) }}</h2>
        <small>Products below threshold</small>
    </div>

    <div class="summary-card">
        <p>Out of Stock</p>
        <h2>{{ number_format($outOfStock) }}</h2>
        <small>Products without sellable stock</small>
    </div>

    <div class="summary-card">
        <p>Inventory Value</p>
        <h2>RWF {{ number_format($inventoryValue, 0) }}</h2>
        <small>Non-expired stock at cost</small>
    </div>

    <div class="summary-card">
        <p>Expired Stock</p>
        <h2>{{ number_format($expiredQuantity, 3) }}</h2>
        <small>
            Cost value: RWF {{ number_format($expiredValue, 0) }}
        </small>
    </div>

</div>


{{-- STOCK QUANTITY --}}

<div class="dashboard-panels inventory-panels">

    <div class="dashboard-panel">

        <div class="panel-heading">
            <h3>Stock Summary</h3>
            <span>Current inventory quantities</span>
        </div>

        <div class="inventory-stat-row">
            <span>Physical Stock</span>
            <strong>{{ number_format($totalPhysicalQuantity, 3) }}</strong>
        </div>

        <div class="inventory-stat-row">
            <span>Sellable Stock</span>
            <strong>{{ number_format($totalSellableQuantity, 3) }}</strong>
        </div>

        <div class="inventory-stat-row">
            <span>Expired Stock</span>
            <strong>{{ number_format($expiredQuantity, 3) }}</strong>
        </div>

    </div>


    <div class="dashboard-panel">

        <div class="panel-heading">
            <h3>Inventory Value</h3>
            <span>Stock valuation at purchase cost</span>
        </div>

        <div class="inventory-value-display">
            <small>Sellable inventory value</small>

            <h2>RWF {{ number_format($inventoryValue, 0) }}</h2>
        </div>

        <div class="inventory-stat-row">
            <span>Expired inventory value</span>
            <strong>RWF {{ number_format($expiredValue, 0) }}</strong>
        </div>

    </div>

</div>


{{-- LOW STOCK PRODUCTS --}}

<div class="dashboard-panel inventory-table-panel">

    <div class="panel-heading">
        <div>
            <h3>Low Stock Products</h3>
            <span>Products requiring restocking</span>
        </div>
    </div>

    @if($lowStockList->isEmpty())

        <div class="empty-state">
            <p>No low-stock products.</p>
            <small>Your inventory levels are currently sufficient.</small>
        </div>

    @else

        <div class="table-wrapper">

            <table class="data-table">

                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Available Stock</th>
                        <th>Low Stock Threshold</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach($lowStockList as $product)

                        <tr>
                            <td>
                                <strong>{{ $product->name }}</strong>
                                <small>{{ $product->sku }}</small>
                            </td>

                            <td>
                                {{ $product->category?->name ?? 'Uncategorized' }}
                            </td>

                            <td>
                                {{ number_format($product->sellable_quantity, 3) }}
                            </td>

                            <td>
                                {{ number_format($product->low_stock_threshold, 3) }}
                            </td>

                            <td>
                                <span class="inventory-status status-low">
                                    Low Stock
                                </span>
                            </td>
                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    @endif

</div>


{{-- EXPIRY ALERTS --}}

<div class="dashboard-panels inventory-panels">

    <div class="dashboard-panel">

        <div class="panel-heading">
            <h3>Expired Products</h3>
            <span>Products requiring attention</span>
        </div>

        @forelse($expiredBatches as $batch)

            <div class="inventory-alert-row">

                <div>
                    <strong>{{ $batch->product->name }}</strong>

                    <small>
                        Expired: {{ $batch->expiry_date->format('d M Y') }}
                    </small>
                </div>

                <span class="inventory-status status-expired">
                    {{ number_format($batch->remaining_quantity, 3) }}
                </span>

            </div>

        @empty

            <div class="empty-state">
                <p>No expired stock.</p>
                <small>No expired batches currently have remaining quantities.</small>
            </div>

        @endforelse

    </div>


    <div class="dashboard-panel">

        <div class="panel-heading">
            <h3>Expiring Soon</h3>
            <span>Within the next 30 days</span>
        </div>

        @forelse($expiringBatches as $batch)

            <div class="inventory-alert-row">

                <div>
                    <strong>{{ $batch->product->name }}</strong>

                    <small>
                        Expires: {{ $batch->expiry_date->format('d M Y') }}
                    </small>
                </div>

                <span class="inventory-status status-warning">
                    {{ number_format($batch->remaining_quantity, 3) }}
                </span>

            </div>

        @empty

            <div class="empty-state">
                <p>No upcoming expiry alerts.</p>
                <small>No batches are expiring within 30 days.</small>
            </div>

        @endforelse

    </div>

</div>


{{-- INVENTORY BY CATEGORY --}}

<div class="dashboard-panel inventory-table-panel">

    <div class="panel-heading">
        <h3>Inventory Value by Category</h3>
        <span>Based on remaining non-expired stock</span>
    </div>

    @if($categoryValues->isEmpty())

        <div class="empty-state">
            <p>No inventory data available.</p>
        </div>

    @else

        <div class="table-wrapper">

            <table class="data-table">

                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Inventory Value</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach($categoryValues as $category)

                        <tr>
                            <td>{{ $category->category_name }}</td>

                            <td>
                                RWF {{ number_format($category->inventory_value, 0) }}
                            </td>
                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    @endif

</div>


{{-- RECENT STOCK MOVEMENTS --}}

<div class="dashboard-panel inventory-table-panel">

    <div class="panel-heading">
        <h3>Recent Stock Movements</h3>
        <span>Latest inventory transactions</span>
    </div>

    @if($recentMovements->isEmpty())

        <div class="empty-state">
            <p>No stock movements recorded.</p>
        </div>

    @else

        <div class="table-wrapper">

            <table class="data-table">

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Product</th>
                        <th>Movement Type</th>
                        <th>Quantity</th>
                        <th>Unit Cost</th>
                        <th>Notes</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach($recentMovements as $movement)

                        <tr>
                            <td>
                                {{ $movement->movement_date?->format('d M Y H:i') }}
                            </td>

                            <td>{{ $movement->product->name }}</td>

                            <td>
                                {{ ucwords(str_replace('_', ' ', $movement->movement_type)) }}
                            </td>

                            <td>{{ number_format($movement->quantity, 3) }}</td>

                            <td>
                                @if($movement->unit_cost !== null)
                                    RWF {{ number_format($movement->unit_cost, 0) }}
                                @else
                                    —
                                @endif
                            </td>

                            <td>{{ $movement->notes ?? '—' }}</td>
                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    @endif

</div>

@endsection