@extends('layouts.app')

@section('title', 'Batch Details')

@section('page_title', 'Batch Details')

@section('page_subtitle', 'Stock batch information and transaction history')

@section('content')

<div class="batch-details-page">

    <div class="batch-details-heading">

        <div>
            <h2>{{ $batch->product->name }}</h2>

            <p>
                Batch: {{ $batch->batch_number ?: 'Not assigned' }}
            </p>
        </div>

        <a href="{{ route('inventory.batches') }}"
           class="batch-reset-button">
            Back to Stock Batches
        </a>

    </div>


    {{-- Quantity Summary --}}

    <div class="batch-summary-grid">

        <div class="batch-summary-card">
            <span>Initial Quantity</span>
            <h2>{{ number_format($initialQuantity, 3) }}</h2>
        </div>

        <div class="batch-summary-card">
            <span>Remaining Quantity</span>
            <h2>{{ number_format($remainingQuantity, 3) }}</h2>
        </div>

        <div class="batch-summary-card">
            <span>Consumed Quantity</span>
            <h2>{{ number_format($consumedQuantity, 3) }}</h2>
        </div>

        <div class="batch-summary-card">
            <span>Total Sold</span>
            <h2>{{ number_format($totalSoldQuantity, 3) }}</h2>
        </div>

    </div>


    {{-- Product and Batch Information --}}

    <div class="batch-details-grid">

        <div class="batch-section">

            <h3>Product Information</h3>

            <div class="batch-detail-row">
                <span>Product</span>
                <strong>{{ $batch->product->name }}</strong>
            </div>

            <div class="batch-detail-row">
                <span>SKU</span>
                <strong>{{ $batch->product->sku ?: '—' }}</strong>
            </div>

            <div class="batch-detail-row">
                <span>Category</span>
                <strong>
                    {{ $batch->product->category?->name ?? 'Uncategorized' }}
                </strong>
            </div>

        </div>


        <div class="batch-section">

            <h3>Batch Information</h3>

            <div class="batch-detail-row">
                <span>Batch Number</span>
                <strong>{{ $batch->batch_number ?: '—' }}</strong>
            </div>

            <div class="batch-detail-row">
                <span>Received Date</span>
                <strong>{{ $batch->received_date?->format('d M Y') ?? '—' }}</strong>
            </div>

            <div class="batch-detail-row">
                <span>Expiry Date</span>
                <strong>{{ $batch->expiry_date?->format('d M Y') ?? 'No expiry' }}</strong>
            </div>

        </div>


        {{-- Purchase Information --}}

        <div class="batch-section">

            <h3>Purchase Information</h3>

            @php
                $purchase = $batch->purchaseItem?->purchase;
            @endphp

            <div class="batch-detail-row">
                <span>Purchase Number</span>
                <strong>{{ $purchase?->purchase_number ?? '—' }}</strong>
            </div>

            <div class="batch-detail-row">
                <span>Receipt Number</span>
                <strong>{{ $purchase?->receipt_number ?? '—' }}</strong>
            </div>

            <div class="batch-detail-row">
                <span>Wholesaler</span>
                <strong>{{ $purchase?->wholesaler_name ?? '—' }}</strong>
            </div>

            <div class="batch-detail-row">
                <span>Purchase Date</span>
                <strong>{{ $purchase?->purchase_date?->format('d M Y') ?? '—' }}</strong>
            </div>

        </div>


        {{-- Stock Valuation --}}

        <div class="batch-section">

            <h3>Stock Valuation</h3>

            <div class="batch-detail-row">
                <span>Cost Per Base Unit</span>
                <strong>RWF {{ number_format($unitCost, 0) }}</strong>
            </div>

            <div class="batch-detail-row">
                <span>Initial Stock Value</span>
                <strong>RWF {{ number_format($initialValue, 0) }}</strong>
            </div>

            <div class="batch-detail-row">
                <span>Remaining Stock Value</span>
                <strong>RWF {{ number_format($remainingValue, 0) }}</strong>
            </div>

            <div class="batch-detail-row">
                <span>Consumed Stock Value</span>
                <strong>RWF {{ number_format($consumedValue, 0) }}</strong>
            </div>

        </div>

    </div>


    {{-- Stock Movements --}}

    <div class="batch-section">

        <h3>Stock Movement History</h3>

        <p>Recorded inventory movements associated with this batch.</p>

        <div class="batch-table-wrapper">

            <table class="batch-table">

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Movement Type</th>
                        <th>Quantity</th>
                        <th>Unit Cost</th>
                        <th>Reference</th>
                        <th>Notes</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($batch->movements as $movement)

                        <tr>
                            <td>
                                {{ $movement->movement_date?->format('d M Y H:i') }}
                            </td>

                            <td>
                                {{ ucfirst(str_replace('_', ' ', $movement->movement_type)) }}
                            </td>

                            <td>
                                {{ number_format((float) $movement->quantity, 3) }}
                            </td>

                            <td>
                                RWF {{ number_format((float) $movement->unit_cost, 0) }}
                            </td>

                            <td>
                                {{ $movement->reference_type
                                    ? ucfirst($movement->reference_type) . ' #' . $movement->reference_id
                                    : '—' }}
                            </td>

                            <td>{{ $movement->notes ?: '—' }}</td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="empty-table-message">
                                No stock movements recorded for this batch.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>


    {{-- Sales Allocations --}}

    <div class="batch-section">

        <h3>Sales Allocations</h3>

        <p>Sales transactions supplied by this stock batch.</p>

        <div class="batch-table-wrapper">

            <table class="batch-table">

                <thead>
                    <tr>
                        <th>Sale Number</th>
                        <th>Sale Date</th>
                        <th>Customer</th>
                        <th>Quantity</th>
                        <th>Unit Cost</th>
                        <th>Total Cost</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($batch->saleItemAllocations as $allocation)

                        @php
                            $sale = $allocation->saleItem?->sale;
                        @endphp

                        <tr>

                            <td>
                                {{ $sale?->sale_number ?? '—' }}
                            </td>

                            <td>
                                {{ $sale?->sold_at?->format('d M Y H:i') ?? '—' }}
                            </td>

                            <td>
                                {{ $sale?->customer?->name ?? 'Walk-in Customer' }}
                            </td>

                            <td>
                                {{ number_format((float) $allocation->quantity, 3) }}
                            </td>

                            <td>
                                RWF {{ number_format((float) $allocation->unit_cost, 0) }}
                            </td>

                            <td>
                                RWF {{ number_format((float) $allocation->total_cost, 0) }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="empty-table-message">
                                No sales allocations recorded for this batch.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>

@endsection