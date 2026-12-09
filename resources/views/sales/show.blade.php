@extends('layouts.app')

@section('title', 'Sale Details | Alfana')
@section('page_title', 'Sale Details')
@section('page_subtitle', 'View transaction and payment information.')

@section('content')

<div class="page-container">

    <div class="page-heading">
        <div>
            <h1>Sale {{ $sale->sale_number }}</h1>
            <p>
                Recorded on {{ $sale->sold_at?->format('d M Y, H:i') }}
            </p>
        </div>

        <div class="sales-checkout-actions">
            <button onclick="window.print()" class="secondary-button">
                Print Receipt
            </button>

            <a href="{{ route('sales.index') }}" class="reset-button">
                Back to Sales
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="success-message">{{ session('success') }}</div>
    @endif

    {{-- RECEIPT --}}

    <div class="form-card receipt-card" id="receipt">

        <div class="receipt-header">
            <h2>ALFANA</h2>
            <p>Shop Management System</p>
            <h3>SALES RECEIPT</h3>
        </div>

        {{-- SALE INFORMATION --}}

        <div class="receipt-information">

            <div>
                <span>Sale Number</span>
                <strong>{{ $sale->sale_number }}</strong>
            </div>

            <div>
                <span>Date</span>
                <strong>{{ $sale->sold_at?->format('d M Y, H:i') }}</strong>
            </div>

            <div>
                <span>Customer</span>
                <strong>
                    {{ $sale->customer?->name ?? 'Walk-in Customer' }}
                </strong>
            </div>

            <div>
                <span>Recorded By</span>
                <strong>{{ $sale->creator?->name ?? 'N/A' }}</strong>
            </div>

        </div>

        {{-- PRODUCTS --}}

        <h3 class="receipt-section-title">Products Purchased</h3>

        <div class="table-responsive">

            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Unit</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Total</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach($sale->items as $item)

                        <tr>
                            <td>
                                {{ $item->product?->name ?? 'Product unavailable' }}

                                @if($item->price_adjustment_reason)
                                    <br>
                                    <small>
                                        Price adjustment:
                                        {{ $item->price_adjustment_reason }}
                                    </small>
                                @endif
                            </td>

                            <td>
                                {{ $item->productUnit?->unit_name ?? 'N/A' }}
                            </td>

                            <td>
                                {{ number_format($item->quantity, 3) }}
                            </td>

                            <td>
                                RWF {{ number_format($item->unit_selling_price, 2) }}
                            </td>

                            <td>
                                RWF {{ number_format($item->total_price, 2) }}
                            </td>
                        </tr>

                    @endforeach

                </tbody>
            </table>

        </div>

        {{-- SALE TOTALS --}}

        <div class="receipt-totals">

            <div>
                <span>Subtotal</span>
                <strong>
                    RWF {{ number_format($sale->subtotal, 2) }}
                </strong>
            </div>

            <div>
                <span>Discount</span>
                <strong>
                    RWF {{ number_format($sale->discount, 2) }}
                </strong>
            </div>

            <div class="grand-total">
                <span>Total Sale Amount</span>
                <strong>
                    RWF {{ number_format($sale->total_amount, 2) }}
                </strong>
            </div>

        </div>

        {{-- PAYMENT DETAILS --}}

        <div class="receipt-payment-section">

            <h3>Payment Summary</h3>

            <div class="receipt-information">

                <div>
                    <span>New Payments Received</span>
                    <strong>
                        RWF {{ number_format($newPaymentsReceived, 2) }}
                    </strong>
                </div>

                <div>
                    <span>Prepaid Balance Applied</span>
                    <strong>
                        RWF {{ number_format($prepaidApplied, 2) }}
                    </strong>
                </div>

                <div>
                    <span>Total Settled</span>
                    <strong>
                        RWF {{ number_format($totalPaid, 2) }}
                    </strong>
                </div>

                <div>
                    <span>Outstanding Balance</span>
                    <strong class="{{ $outstandingBalance > 0 ? 'outstanding-amount' : 'paid-amount' }}">
                        RWF {{ number_format($outstandingBalance, 2) }}
                    </strong>
                </div>

            </div>

            <h4>Payment Transactions</h4>

            <div class="table-responsive">

                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Method</th>
                            <th>Reference</th>
                            <th>Applied Amount</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($sale->paymentAllocations->groupBy('payment_id') as $allocations)

                            @php
                                $payment = $allocations->first()->payment;
                                $allocatedAmount = $allocations->sum('amount');
                            @endphp

                            @if($payment)

                                <tr>
                                    <td>
                                        {{ $payment->paid_at?->format('d M Y, H:i') ?? 'N/A' }}
                                    </td>

                                    <td>
                                        {{ $payment->payment_type === 'deposit' ? 'Prepaid Balance' : 'Sale Payment' }}
                                    </td>

                                    <td>
                                        {{ strtoupper($payment->payment_method) }}
                                    </td>

                                    <td>
                                        {{ $payment->reference ?? 'N/A' }}
                                    </td>

                                    <td>
                                        RWF {{ number_format($allocatedAmount, 2) }}
                                    </td>
                                </tr>

                            @endif

                        @empty

                            <tr>
                                <td colspan="5" class="empty-table">
                                    No payments recorded.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>
                </table>

            </div>

        </div>

        {{-- NOTES --}}

        @if($sale->notes)

            <div class="receipt-notes">
                <strong>Notes</strong>
                <p>{{ $sale->notes }}</p>
            </div>

        @endif

        <div class="receipt-footer">
            <strong>Thank you for shopping with Alfana!</strong>
        </div>

    </div>

</div>

@endsection