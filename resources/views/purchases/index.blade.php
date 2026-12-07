@extends('layouts.app')

@section('title', 'Purchases | Alfana')
@section('page_title', 'Purchases')
@section('page_subtitle', 'Manage purchases, receipts and stock replenishment')

@section('content')

<div class="page-header">
    <div>
        <h2>Purchase Management</h2>
        <p>Track stock purchases, payments and supplier receipts.</p>
    </div>

    <a href="{{ route('purchases.create') }}" class="primary-button">
        + Record Purchase
    </a>
</div>

@if(session('success'))
    <div class="success-message">
        {{ session('success') }}
    </div>
@endif

@if($errors->has('purchase'))
    <div class="error-message purchase-error">
        {{ $errors->first('purchase') }}
    </div>
@endif

{{-- Summary cards --}}
<div class="purchase-summary">

    <div class="purchase-summary-card">
        <span>Total Purchases</span>
        <h3>{{ number_format($totalPurchases) }}</h3>
    </div>

    <div class="purchase-summary-card">
        <span>Total Inventory Cost</span>
        <h3>{{ number_format($totalInventoryCost, 0) }} RWF</h3>
    </div>

    <div class="purchase-summary-card">
        <span>Total Actual Payments</span>
        <h3>{{ number_format($totalActualPaid, 0) }} RWF</h3>
    </div>

</div>

{{-- Search and filters --}}
<div class="table-card purchase-history-card">

    <form method="GET"
        action="{{ route('purchases.index') }}"
        class="purchase-filter-form">

        <input
            type="text"
            name="search"
            placeholder="Search purchase number, wholesaler or receipt..."
            value="{{ request('search') }}"
        >

        <input
            type="date"
            name="date_from"
            value="{{ request('date_from') }}"
            title="From date"
        >

        <input
            type="date"
            name="date_to"
            value="{{ request('date_to') }}"
            title="To date"
        >

        <button type="submit" class="primary-button">
            Search
        </button>

        <a href="{{ route('purchases.index') }}"
           class="secondary-button">
            Reset
        </a>

    </form>

    {{-- Purchase table --}}
    <div class="table-responsive">

        <table class="data-table purchase-history-table">

            <thead>
                <tr>
                    <th>Purchase Number</th>
                    <th>Date</th>
                    <th>Wholesaler</th>
                    <th>Receipt Number</th>
                    <th>Inventory Cost</th>
                    <th>Actual Paid</th>
                    <th>Receipt</th>
                    <th>Items</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                @forelse($purchases as $purchase)

                    @php
                        $difference = $purchase->receipt_amount !== null
                            ? (float) $purchase->actual_amount_paid - (float) $purchase->receipt_amount
                            : null;
                    @endphp

                    <tr>

                        <td class="purchase-number-cell">
                            <strong>{{ $purchase->purchase_number }}</strong>
                        </td>

                        <td>
                            {{ $purchase->purchase_date->format('d M Y') }}
                        </td>

                        <td>
                            {{ $purchase->wholesaler_name ?: 'Not recorded' }}
                        </td>

                        <td>
                            {{ $purchase->receipt_number ?: '—' }}
                        </td>

                        <td>
                            {{ number_format($purchase->total_amount, 0) }} RWF
                        </td>

                        <td>
                            <strong>
                                {{ number_format($purchase->actual_amount_paid, 0) }} RWF
                            </strong>
                        </td>

                        <td>
                            @if($purchase->attachments_count > 0)
                                <span class="attachment-badge">
                                    {{ $purchase->attachments_count }}
                                    file(s)
                                </span>
                            @else
                                <span class="muted-text">No receipt</span>
                            @endif

                            @if($difference !== null && abs($difference) > 0.001)
                                <small class="difference-warning">
                                    Difference:
                                    {{ number_format($difference, 0) }} RWF
                                </small>
                            @endif
                        </td>

                        <td>
                            {{ $purchase->items_count }}
                        </td>

                        <td>
                            <a href="{{ route('purchases.show', $purchase) }}"
                                class="edit-button">
                                View
                            </a>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="9" class="empty-state">
                            No purchases have been recorded yet.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    <div class="pagination-wrapper">
        {{ $purchases->links() }}
    </div>

</div>

@endsection