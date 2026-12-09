@extends('layouts.app')

@section('title', 'Sale Details | Alfana')
@section('page_title', 'Sale Details')
@section('page_subtitle', 'View transaction information.')

@section('content')
<div class="page-container">

    <div class="page-heading">
        <div>
            <h1>Sale {{ $sale->sale_number }}</h1>
            <p>
                Recorded on {{ $sale->sold_at?->format('d M Y, H:i') }}
            </p>
        </div>

        <div>
            <button onclick="window.print()" class="secondary-button">
                Print Receipt
            </button>

            <a href="{{ route('sales.index') }}" class="reset-button">
                Back to Sales
            </a>
        </div>
    </div>

    <div class="form-card receipt-card" id="receipt">

        <div class="receipt-header">
            <h2>ALFANA</h2>
            <p>Shop Management System</p>
            <h3>SALES RECEIPT</h3>
        </div>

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
                <strong>{{ $sale->customer?->name ?? 'Walk-in Customer' }}</strong>
            </div>

            <div>
                <span>Recorded By</span>
                <strong>{{ $sale->creator?->name ?? 'N/A' }}</strong>
            </div>
        </div>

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

                            <td>{{ $item->productUnit?->unit_name ?? 'N/A' }}</td>

                            <td>{{ number_format($item->quantity, 3) }}</td>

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

        <div class="receipt-totals">
            <div>
                <span>Subtotal</span>
                <strong>RWF {{ number_format($sale->subtotal, 2) }}</strong>
            </div>

            <div>
                <span>Discount</span>
                <strong>RWF {{ number_format($sale->discount, 2) }}</strong>
            </div>

            <div class="grand-total">
                <span>Total</span>
                <strong>RWF {{ number_format($sale->total_amount, 2) }}</strong>
            </div>
        </div>

        <div class="receipt-footer">
            <p>{{ $sale->notes }}</p>
            <strong>Thank you for shopping with Alfana!</strong>
        </div>

    </div>

</div>

<style>
@media print {
    body * {
        visibility: hidden;
    }

    #receipt,
    #receipt * {
        visibility: visible;
    }

    #receipt {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        box-shadow: none;
        border: none;
    }

    .sidebar,
    .topbar,
    .page-heading {
        display: none !important;
    }
}
</style>
@endsection