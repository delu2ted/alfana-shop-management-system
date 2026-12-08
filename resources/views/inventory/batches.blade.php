@extends('layouts.app')

@section('title', 'Stock Batch Management')

@section('page_title', 'Stock Batch Management')

@section('page_subtitle', 'Monitor stock batches, expiry dates and purchase records')

@section('content')

<div class="batch-management-page">

    {{-- Statistics --}}
    <div class="batch-summary-grid">

        <div class="batch-summary-card">
            <span>Total Batches</span>
            <h2>{{ number_format($statistics['total']) }}</h2>
        </div>

        <div class="batch-summary-card">
            <span>Available</span>
            <h2>{{ number_format($statistics['available']) }}</h2>
        </div>

        <div class="batch-summary-card">
            <span>Expiring Soon</span>
            <h2>{{ number_format($statistics['expiring']) }}</h2>
        </div>

        <div class="batch-summary-card">
            <span>Expired</span>
            <h2>{{ number_format($statistics['expired']) }}</h2>
        </div>

        <div class="batch-summary-card">
            <span>Depleted</span>
            <h2>{{ number_format($statistics['depleted']) }}</h2>
        </div>

    </div>


    {{-- Filters --}}
    <div class="batch-section">

        <div class="batch-section-header">
            <div>
                <h3>Stock Batches</h3>
                <p>Search and monitor individual stock batches.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('inventory.batches') }}"
                class="batch-filter-form">

            <input
                type="text"
                name="search"
                placeholder="Search product, SKU, batch or purchase..."
                value="{{ request('search') }}"
            >

            <select name="product_id">
                <option value="">All Products</option>

                @foreach($products as $product)
                    <option value="{{ $product->id }}"
                        @selected(request('product_id') == $product->id)>
                        {{ $product->name }}
                    </option>
                @endforeach
            </select>

            <select name="category_id">
                <option value="">All Categories</option>

                @foreach($categories as $category)
                    <option value="{{ $category->id }}"
                        @selected(request('category_id') == $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>

            <select name="status">
                <option value="">All Statuses</option>
                <option value="available" @selected(request('status') === 'available')>
                    Available
                </option>
                <option value="expiring" @selected(request('status') === 'expiring')>
                    Expiring Soon
                </option>
                <option value="expired" @selected(request('status') === 'expired')>
                    Expired
                </option>
                <option value="depleted" @selected(request('status') === 'depleted')>
                    Depleted
                </option>
            </select>

            <button type="submit" class="batch-filter-button">
                Apply Filters
            </button>

            <a href="{{ route('inventory.batches') }}"
               class="batch-reset-button">
                Reset
            </a>

        </form>


        {{-- Batch Table --}}
        <div class="batch-table-wrapper">

            <table class="batch-table">

                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Batch Number</th>
                        <th>Purchase Reference</th>
                        <th>Received Date</th>
                        <th>Expiry Date</th>
                        <th>Initial Qty</th>
                        <th>Remaining Qty</th>
                        <th>Unit Cost</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($batches as $batch)

                        @php
                            if ($batch->remaining_quantity <= 0) {
                                $status = 'Depleted';
                                $statusClass = 'status-neutral';
                            } elseif (
                                $batch->expiry_date &&
                                $batch->expiry_date->lt(today())
                            ) {
                                $status = 'Expired';
                                $statusClass = 'status-danger';
                            } elseif (
                                $batch->expiry_date &&
                                $batch->expiry_date->lte(today()->addDays(30))
                            ) {
                                $status = 'Expiring Soon';
                                $statusClass = 'status-warning';
                            } else {
                                $status = 'Available';
                                $statusClass = 'status-success';
                            }

                            $purchase = $batch->purchaseItem?->purchase;
                        @endphp

                        <tr>

                            <td>
                                <strong>{{ $batch->product->name }}</strong>
                                <small>
                                    {{ $batch->product->category?->name ?? 'Uncategorized' }}
                                </small>
                            </td>

                            <td>
                                {{ $batch->batch_number ?: '—' }}
                            </td>

                            <td>
                                @if($purchase)
                                    <strong>{{ $purchase->purchase_number }}</strong>
                                    <small>
                                        Receipt:
                                        {{ $purchase->receipt_number ?: '—' }}
                                    </small>
                                @else
                                    —
                                @endif
                            </td>

                            <td>
                                {{ $batch->received_date?->format('d M Y') ?? '—' }}
                            </td>

                            <td>
                                {{ $batch->expiry_date?->format('d M Y') ?? 'No expiry' }}
                            </td>

                            <td>
                                {{ number_format((float) $batch->initial_quantity, 3) }}
                            </td>

                            <td>
                                <strong>
                                    {{ number_format((float) $batch->remaining_quantity, 3) }}
                                </strong>
                            </td>

                            <td>
                                RWF {{ number_format((float) $batch->unit_cost, 0) }}
                            </td>

                            <td>
                                <span class="batch-status {{ $statusClass }}">
                                    {{ $status }}
                                </span>
                            </td>

                            <td>
                                <a href="{{ route('inventory.batches.show', $batch) }}"
                                class="batch-view-button">
                                    View Details
                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="10" class="empty-table-message">
                                No stock batches found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- Pagination --}}
        <div class="batch-pagination">
            {{ $batches->links() }}
        </div>

    </div>

</div>

@endsection