@extends('layouts.app')

@section('title', 'Sales | Alfana')
@section('page_title', 'Sales')
@section('page_subtitle', 'Track and manage shop sales.')

@section('content')
<div class="page-container">

    <div class="page-heading">
        <div>
            <h1>Sales</h1>
            <p>View sales transactions and recorded revenue.</p>
        </div>

        <a href="{{ route('sales.create') }}" class="primary-button">
            + New Sale
        </a>
    </div>

    @if(session('success'))
        <div class="success-message">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="error-message">{{ session('error') }}</div>
    @endif

    <div class="sales-dashboard-summary">

        <div class="summary-card">
            <span>Today's Sales</span>
            <strong>{{ number_format($todaySales) }}</strong>
            <small>Completed transactions today</small>
        </div>

        <div class="summary-card">
            <span>Today's Revenue</span>
            <strong>RWF {{ number_format($todayRevenue, 0) }}</strong>
            <small>Value of completed sales today</small>
        </div>

        <div class="summary-card">
            <span>Payments Received Today</span>
            <strong>RWF {{ number_format($paymentsReceivedToday, 0) }}</strong>
            <small>Cash and MOMO receipts, including deposits</small>
        </div>

        <div class="summary-card">
            <span>Outstanding Balances</span>
            <strong>RWF {{ number_format($outstandingBalance, 0) }}</strong>
            <small>Unpaid completed sales</small>
        </div>

        <div class="summary-card">
            <span>Total Sales</span>
            <strong>{{ number_format($totalSales) }}</strong>
            <small>All completed transactions</small>
        </div>

        <div class="summary-card">
            <span>Total Revenue</span>
            <strong>RWF {{ number_format($totalRevenue, 0) }}</strong>
            <small>All completed sales</small>
        </div>

    </div>

    <div class="filter-card">
        <form method="GET" action="{{ route('sales.index') }}" class="filter-form">

            <input
                type="text"
                name="search"
                placeholder="Search sale number or customer..."
                value="{{ request('search') }}"
            >

            <input
                type="date"
                name="date_from"
                value="{{ request('date_from') }}"
            >

            <input
                type="date"
                name="date_to"
                value="{{ request('date_to') }}"
            >

            <button type="submit" class="primary-button">Filter</button>

            <a href="{{ route('sales.index') }}" class="reset-button">
                Reset
            </a>
        </form>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Sale Number</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Outstanding</th>
                        <th>Payment Status</th>
                        <th>Recorded By</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($sales as $sale)

                        @php
                            $paidAmount = (float) ($sale->paid_amount ?? 0);
                            $totalAmount = (float) $sale->total_amount;

                            $outstanding = max(0, $totalAmount - $paidAmount);

                            if ($outstanding <= 0.01) {
                                $paymentStatus = 'Paid';
                                $paymentClass = 'payment-paid';
                            } elseif ($paidAmount > 0) {
                                $paymentStatus = 'Partially Paid';
                                $paymentClass = 'payment-partial';
                            } else {
                                $paymentStatus = 'Unpaid';
                                $paymentClass = 'payment-unpaid';
                            }
                        @endphp

                        <tr>
                            <td>{{ $sale->sale_number }}</td>

                            <td>
                                {{ $sale->sold_at?->format('d M Y, H:i') }}
                            </td>

                            <td>
                                {{ $sale->customer?->name ?? 'Walk-in Customer' }}
                            </td>

                            <td>{{ $sale->items_count }}</td>

                            <td>
                                RWF {{ number_format($totalAmount, 0) }}
                            </td>

                            <td>
                                RWF {{ number_format($paidAmount, 0) }}
                            </td>

                            <td>
                                RWF {{ number_format($outstanding, 0) }}
                            </td>

                            <td>
                                <span class="payment-status {{ $paymentClass }}">
                                    {{ $paymentStatus }}
                                </span>
                            </td>

                            <td>
                                {{ $sale->creator?->name ?? 'N/A' }}
                            </td>

                            <td>
                                <a
                                    href="{{ route('sales.show', $sale) }}"
                                    class="action-button">
                                    View
                                </a>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="10" class="empty-table">
                                No sales records found.
                            </td>
                        </tr>

                    @endforelse
                </tbody>
                
            </table>
        </div>

        <div class="activity-pagination">
            {{ $sales->links() }}
        </div>
    </div>

</div>
@endsection