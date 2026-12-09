@extends('layouts.app')

@section('title', 'Customer Account | Alfana')
@section('page_title', 'Customer Account')
@section('page_subtitle', 'Customer financial records and transaction history.')

@section('content')

<div class="page-container">

    <div class="page-heading">

        <div>
            <h1>{{ $customer->name }}</h1>
            <p>Customer account overview.</p>
        </div>

        <div class="sales-checkout-actions">

            <a href="{{ route('customers.edit', $customer) }}"
               class="secondary-button">
                Edit Customer
            </a>

            <a href="{{ route('customers.index') }}"
               class="reset-button">
                Back to Customers
            </a>

        </div>

    </div>

    @if(session('success'))
        <div class="success-message">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="error-message">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="error-message">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ACCOUNT SUMMARY --}}

    <div class="sales-dashboard-summary">

        <div class="summary-card">
            <span>Total Purchases</span>
            <strong>
                RWF {{ number_format($totalPurchases, 0) }}
            </strong>
        </div>

        <div class="summary-card">
            <span>Outstanding Sales</span>
            <strong>
                RWF {{ number_format($outstandingBalance, 0) }}
            </strong>
        </div>

        <div class="summary-card">
            <span>Available Prepaid Balance</span>
            <strong>
                RWF {{ number_format($availableCredit, 0) }}
            </strong>
        </div>

        <div class="summary-card">
            <span>Total Deposits</span>
            <strong>
                RWF {{ number_format($totalDeposits, 0) }}
            </strong>
        </div>

        <div class="summary-card">
            <span>Ledger Balance</span>
            <strong>
                RWF {{ number_format(abs($balance), 0) }}
            </strong>

            <small>
                {{ $balance > 0 ? 'Customer owes' : ($balance < 0 ? 'Customer has advance credit' : 'Account settled') }}
            </small>
        </div>

    </div>

    {{-- RECORD DEPOSIT --}}

    <div class="form-card">

        <h3>Record Customer Deposit</h3>

        <p>
            Record money received from this customer before or during a future purchase.
        </p>

        <form method="POST"
              action="{{ route('customers.deposits.store', $customer) }}">

            @csrf

            <div class="customer-deposit-grid">

                <div class="form-group">

                    <label for="payment_method">Payment Method</label>

                    <select name="payment_method" id="payment_method" required>

                        <option value="cash">Cash</option>
                        <option value="momo">Mobile Money (MOMO)</option>

                    </select>

                </div>

                <div class="form-group">

                    <label for="amount">Amount (RWF)</label>

                    <input
                        type="number"
                        name="amount"
                        id="amount"
                        min="0.01"
                        step="0.01"
                        value="{{ old('amount') }}"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="reference">Transaction Reference</label>

                    <input
                        type="text"
                        name="reference"
                        id="reference"
                        maxlength="255"
                        value="{{ old('reference') }}"
                        placeholder="Optional MOMO reference"
                    >

                </div>

            </div>

            <div class="form-group">

                <label for="notes">Notes</label>

                <textarea
                    name="notes"
                    id="notes"
                    rows="2"
                    maxlength="1000"
                >{{ old('notes') }}</textarea>

            </div>

            <button type="submit" class="primary-button">
                Record Deposit
            </button>

        </form>

    </div>

    {{-- CUSTOMER LEDGER --}}

    <div class="table-card customer-history-card">

        <div class="section-heading">
            <h3>Customer Account Ledger</h3>
            <p>Recorded debits and credits.</p>
        </div>

        <div class="table-responsive">

            <table>

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Reference</th>
                        <th>Debit</th>
                        <th>Credit</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($customer->ledgerEntries as $entry)

                        <tr>

                            <td>
                                {{ $entry->transaction_date?->format('d M Y, H:i') }}
                            </td>

                            <td>
                                {{ $entry->description ?? ucfirst($entry->entry_type) }}
                            </td>

                            <td>

                                @if($entry->sale)
                                    <a href="{{ route('sales.show', $entry->sale) }}">
                                        {{ $entry->sale->sale_number }}
                                    </a>
                                @elseif($entry->payment)
                                    Payment #{{ $entry->payment->id }}
                                @else
                                    N/A
                                @endif

                            </td>

                            <td>
                                @if($entry->debit > 0)
                                    RWF {{ number_format($entry->debit, 2) }}
                                @else
                                    -
                                @endif
                            </td>

                            <td>
                                @if($entry->credit > 0)
                                    RWF {{ number_format($entry->credit, 2) }}
                                @else
                                    -
                                @endif
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="5" class="empty-table">
                                No ledger entries recorded.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

    {{-- PURCHASE HISTORY --}}

    <div class="table-card customer-history-card">

        <div class="section-heading">
            <h3>Purchase History</h3>
        </div>

        <div class="table-responsive">

            <table>

                <thead>
                    <tr>
                        <th>Sale Number</th>
                        <th>Date</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($customer->sales as $sale)

                        <tr>

                            <td>{{ $sale->sale_number }}</td>

                            <td>
                                {{ $sale->sold_at?->format('d M Y, H:i') }}
                            </td>

                            <td>
                                RWF {{ number_format($sale->total_amount, 2) }}
                            </td>

                            <td>
                                {{ ucfirst($sale->status) }}
                            </td>

                            <td>
                                <a href="{{ route('sales.show', $sale) }}"
                                   class="action-button">
                                    View Sale
                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="5" class="empty-table">
                                No purchases recorded.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

    {{-- PAYMENT HISTORY --}}

    <div class="table-card customer-history-card">

        <div class="section-heading">
            <h3>Payment History</h3>
        </div>

        <div class="table-responsive">

            <table>

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Payment Type</th>
                        <th>Method</th>
                        <th>Amount</th>
                        <th>Reference</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($customer->payments as $payment)

                        <tr>

                            <td>
                                {{ $payment->paid_at?->format('d M Y, H:i') }}
                            </td>

                            <td>
                                {{ ucfirst(str_replace('_', ' ', $payment->payment_type)) }}
                            </td>

                            <td>
                                {{ strtoupper($payment->payment_method) }}
                            </td>

                            <td>
                                RWF {{ number_format($payment->amount, 2) }}
                            </td>

                            <td>
                                {{ $payment->reference ?? 'N/A' }}
                            </td>

                        </tr>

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

</div>

@endsection
