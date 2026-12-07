@extends('layouts.app')

@section('content')
<div class="purchase-details-container">

    {{-- Page Header --}}
    <div class="purchase-details-heading">
        <div>
            <a href="{{ route('purchases.index') }}" class="purchase-back-link">
                &larr; Back to Purchases
            </a>

            <h2>Purchase Details</h2>
            <p>Review purchased products, stock batches and payment information.</p>
        </div>

        <div class="purchase-reference">
            <span>Purchase Reference</span>
            <strong>{{ $purchase->purchase_number }}</strong>
        </div>
    </div>

    {{-- Purchase Information --}}
    <section class="purchase-details-card">

        <div class="purchase-details-section-heading">
            <div>
                <h3>Purchase Information</h3>
                <p>General information about this transaction.</p>
            </div>
        </div>

        <div class="purchase-details-grid">

            <div class="purchase-detail-item">
                <span>Purchase Number</span>
                <strong>{{ $purchase->purchase_number }}</strong>
            </div>

            <div class="purchase-detail-item">
                <span>Purchase Date</span>
                <strong>{{ $purchase->purchase_date?->format('d M Y') }}</strong>
            </div>

            <div class="purchase-detail-item">
                <span>Wholesaler</span>
                <strong>{{ $purchase->wholesaler_name ?: 'Not recorded' }}</strong>
            </div>

            <div class="purchase-detail-item">
                <span>Receipt Number</span>
                <strong>{{ $purchase->receipt_number ?: 'Not recorded' }}</strong>
            </div>

        </div>
    </section>

    {{-- Purchased Products --}}
    <section class="purchase-details-card">

        <div class="purchase-details-section-heading">
            <div>
                <h3>Purchased Products</h3>
                <p>Products and quantities received in this purchase.</p>
            </div>

            <span class="purchase-count-badge">
                {{ $purchase->items->count() }}
                {{ $purchase->items->count() === 1 ? 'Product' : 'Products' }}
            </span>
        </div>

        <div class="purchase-details-table-wrapper">
            <table class="purchase-details-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Purchase Unit</th>
                        <th>Quantity</th>
                        <th>Unit Cost</th>
                        <th>Total Cost</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($purchase->items as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->product->name }}</strong>
                            </td>

                            <td>{{ $item->productUnit->unit_name }}</td>

                            <td>
                                {{ number_format((float) $item->quantity, 0) }}
                            </td>

                            <td>
                                {{ number_format((float) $item->unit_cost, 0) }} RWF
                            </td>

                            <td class="purchase-table-total">
                                {{ number_format((float) $item->total_cost, 0) }} RWF
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="purchase-details-total">
            <span>Total Inventory Cost</span>
            <strong>
                {{ number_format((float) $purchase->total_amount, 0) }} RWF
            </strong>
        </div>
    </section>

    {{-- Stock Batch Information --}}
    <section class="purchase-details-card">

        <div class="purchase-details-section-heading">
            <div>
                <h3>Stock Batch Information</h3>
                <p>Inventory batches created from this purchase.</p>
            </div>
        </div>

        @foreach($purchase->items as $item)

            <div class="purchase-batch-product">

                <h4>{{ $item->product->name }}</h4>

                @if($item->stockBatches->isNotEmpty())

                    <div class="purchase-details-table-wrapper">
                        <table class="purchase-details-table">
                            <thead>
                                <tr>
                                    <th>Batch Number</th>
                                    <th>Received Date</th>
                                    <th>Expiry Date</th>
                                    <th>Initial Stock</th>
                                    <th>Remaining Stock</th>
                                    <th>Cost per Base Unit</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach($item->stockBatches as $batch)
                                    <tr>
                                        <td>
                                            {{ $batch->batch_number ?: 'Not assigned' }}
                                        </td>

                                        <td>
                                            {{ $batch->received_date?->format('d M Y') }}
                                        </td>

                                        <td>
                                            @if($batch->expiry_date)
                                                {{ $batch->expiry_date->format('d M Y') }}
                                            @else
                                                <span class="purchase-no-expiry">
                                                    Not applicable
                                                </span>
                                            @endif
                                        </td>

                                        <td>
                                            {{ number_format((float) $batch->initial_quantity, 0) }}
                                        </td>

                                        <td>
                                            <strong>
                                                {{ number_format((float) $batch->remaining_quantity, 0) }}
                                            </strong>
                                        </td>

                                        <td>
                                            {{ number_format((float) $batch->unit_cost, 2) }} RWF
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                @else
                    <p class="purchase-empty-message">
                        No stock batch information available.
                    </p>
                @endif

            </div>

        @endforeach
    </section>

    {{-- Payment Information --}}
    <section class="purchase-details-card">

        <div class="purchase-details-section-heading">
            <div>
                <h3>Payment Information</h3>
                <p>Comparison of inventory cost, receipt amount and actual payment.</p>
            </div>
        </div>

        @php
            $receiptAmount = $purchase->receipt_amount;
            $actualPaid = (float) $purchase->actual_amount_paid;

            $difference = $receiptAmount !== null
                ? $actualPaid - (float) $receiptAmount
                : null;
        @endphp

        <div class="purchase-payment-comparison">

            <div>
                <span>Inventory Cost</span>
                <strong>
                    {{ number_format((float) $purchase->total_amount, 0) }} RWF
                </strong>
            </div>

            <div>
                <span>Receipt Amount</span>
                <strong>
                    {{ $receiptAmount !== null
                        ? number_format((float) $receiptAmount, 0) . ' RWF'
                        : 'Not entered' }}
                </strong>
            </div>

            <div>
                <span>Actual Amount Paid</span>
                <strong>
                    {{ number_format($actualPaid, 0) }} RWF
                </strong>
            </div>

            <div>
                <span>Difference (Paid - Receipt)</span>
                <strong class="{{ $difference !== null && $difference != 0 ? 'purchase-difference-highlight' : '' }}">
                    {{ $difference !== null
                        ? number_format($difference, 0) . ' RWF'
                        : 'Not available' }}
                </strong>
            </div>

        </div>

        <div class="purchase-payment-method">
            <span>Payment Method</span>
            <strong>{{ strtoupper($purchase->payment_method ?? 'Not recorded') }}</strong>
        </div>

    </section>

    {{-- Receipt Attachments --}}
    <section class="purchase-details-card">

        <div class="purchase-details-section-heading">
            <div>
                <h3>Purchase Receipts</h3>
                <p>Receipts and supporting documents attached to this purchase.</p>
            </div>

            <span class="purchase-count-badge">
                {{ $purchase->attachments->count() }}
                {{ $purchase->attachments->count() === 1 ? 'File' : 'Files' }}
            </span>
        </div>

        @forelse($purchase->attachments as $attachment)

            <div class="purchase-attachment-row">

                <div class="purchase-attachment-icon">
                    {{ strtolower($attachment->file_type) === 'pdf' ? 'PDF' : 'IMG' }}
                </div>

                <div class="purchase-attachment-info">
                    <strong>{{ $attachment->original_filename }}</strong>

                    <span>
                        {{ number_format($attachment->file_size / 1024, 1) }} KB
                    </span>
                </div>

                <a
                    href="{{ route('purchases.attachments.download', [$purchase->id, $attachment->id]) }}"
                    class="purchase-download-button"
                >
                    Download
                </a>

            </div>

        @empty

            <p class="purchase-empty-message">
                No receipt attachments were uploaded.
            </p>

        @endforelse

    </section>

    {{-- Additional Notes --}}
    <section class="purchase-details-card">

        <div class="purchase-details-section-heading">
            <div>
                <h3>Additional Notes</h3>
                <p>Other information recorded for this purchase.</p>
            </div>
        </div>

        <p class="purchase-notes">
            {{ $purchase->notes ?: 'No additional notes were recorded.' }}
        </p>

    </section>

    <div class="purchase-details-footer">
        <a href="{{ route('purchases.index') }}" class="purchase-footer-button">
            Back to Purchases
        </a>
    </div>

</div>
@endsection