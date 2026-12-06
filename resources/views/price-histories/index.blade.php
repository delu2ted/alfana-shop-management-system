@extends('layouts.app')

@section('title', 'Price History | Alfana')
@section('page_title', 'Price History')
@section('page_subtitle', 'Track product selling price changes over time.')

@section('content')

<div class="page-container">

    <div class="summary-grid">

        <div class="summary-card">
            <span>Total Price Changes</span>
            <h2>{{ number_format($totalChanges) }}</h2>
        </div>

        <div class="summary-card">
            <span>Changes This Month</span>
            <h2>{{ number_format($changesThisMonth) }}</h2>
        </div>

        <div class="summary-card">
            <span>Products Affected</span>
            <h2>{{ number_format($productsAffected) }}</h2>
        </div>

    </div>

    @if(session('success'))
        <div class="success-message">
            {{ session('success') }}
        </div>
    @endif

    <div class="form-card">

        <h3>Filter Price History</h3>

        <form method="GET" action="{{ route('price-histories.index') }}">

            <div class="form-grid">

                <div class="form-group">
                    <label>Search</label>
                    <input
                        type="text"
                        name="search"
                        placeholder="Product, unit or reason..."
                        value="{{ request('search') }}"
                    >
                </div>

                <div class="form-group">
                    <label>Product</label>

                    <select name="product_id">
                        <option value="">All Products</option>

                        @foreach($products as $product)
                            <option
                                value="{{ $product->id }}"
                                @selected(request('product_id') == $product->id)
                            >
                                {{ $product->name }}
                            </option>
                        @endforeach

                    </select>
                </div>

                <div class="form-group">
                    <label>Unit</label>

                    <select name="product_unit_id">
                        <option value="">All Units</option>

                        @foreach($units as $unit)
                            <option
                                value="{{ $unit->id }}"
                                @selected(request('product_unit_id') == $unit->id)
                            >
                                {{ $unit->product->name }} - {{ $unit->unit_name }}
                            </option>
                        @endforeach

                    </select>
                </div>

                <div class="form-group">
                    <label>From Date</label>

                    <input
                        type="date"
                        name="date_from"
                        value="{{ request('date_from') }}"
                    >
                </div>

                <div class="form-group">
                    <label>To Date</label>

                    <input
                        type="date"
                        name="date_to"
                        value="{{ request('date_to') }}"
                    >
                </div>

            </div>

            <div class="form-actions">

                <a
                    href="{{ route('price-histories.index') }}"
                    class="reset-button"
                >
                    Clear Filters
                </a>

                <button type="submit" class="primary-button">
                    Apply Filters
                </button>

            </div>

        </form>

    </div>

    <div class="table-card">

        <div class="section-heading">
            <div>
                <h3>Price Change Records</h3>
                <p>Historical selling prices for your products.</p>
            </div>
        </div>

        <div class="table-responsive">

            <table class="data-table">

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Product</th>
                        <th>Unit</th>
                        <th>Previous Price</th>
                        <th>New Price</th>
                        <th>Difference</th>
                        <th>Reason</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($priceHistories as $history)

                        @php
                            $oldPrice = $history->old_selling_price;
                            $newPrice = (float) $history->new_selling_price;

                            $difference = $oldPrice === null
                                ? null
                                : $newPrice - (float) $oldPrice;
                        @endphp

                        <tr>

                            <td>
                                {{ $history->effective_date->format('d M Y') }}
                            </td>

                            <td>
                                <strong>
                                    {{ $history->product->name ?? 'Deleted Product' }}
                                </strong>

                                @if($history->product?->category)
                                    <small>
                                        {{ $history->product->category->name }}
                                    </small>
                                @endif
                            </td>

                            <td>
                                {{ $history->productUnit?->unit_name ?? 'Product-level record' }}
                            </td>

                            <td>
                                @if($oldPrice !== null)
                                    {{ number_format((float) $oldPrice, 0) }} RWF
                                @else
                                    <span class="status-badge">Initial Price</span>
                                @endif
                            </td>

                            <td>
                                <strong>
                                    {{ number_format($newPrice, 0) }} RWF
                                </strong>
                            </td>

                            <td>
                                @if($difference !== null)

                                    <span class="{{ $difference > 0 ? 'price-increase' : ($difference < 0 ? 'price-decrease' : '') }}">
                                        {{ $difference > 0 ? '+' : '' }}{{ number_format($difference, 0) }} RWF
                                    </span>

                                @else
                                    —
                                @endif
                            </td>

                            <td>
                                {{ $history->reason ?? 'Not specified' }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="empty-state">
                                No price history records found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="pagination-wrapper">
            {{ $priceHistories->links() }}
        </div>

    </div>

</div>

@endsection