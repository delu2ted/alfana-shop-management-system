@extends('layouts.app')

@section('title', 'Customers | Alfana')
@section('page_title', 'Customers')
@section('page_subtitle', 'Manage customer accounts and balances.')

@section('content')

<div class="page-container">

    <div class="page-heading">
        <div>
            <h1>Customers</h1>
            <p>Manage registered customers and their accounts.</p>
        </div>

        <a href="{{ route('customers.create') }}" class="primary-button">
            + Add Customer
        </a>
    </div>

    @if(session('success'))
        <div class="success-message">{{ session('success') }}</div>
    @endif

    <div class="category-summary">

        <div class="summary-card">
            <span>Total Customers</span>
            <strong>{{ number_format($totalCustomers) }}</strong>
        </div>

        <div class="summary-card">
            <span>Active Customers</span>
            <strong>{{ number_format($activeCustomers) }}</strong>
        </div>

        <div class="summary-card">
            <span>Inactive Customers</span>
            <strong>{{ number_format($inactiveCustomers) }}</strong>
        </div>

    </div>

    <div class="filter-card">

        <form method="GET" action="{{ route('customers.index') }}"
              class="filter-form">

            <input
                type="text"
                name="search"
                placeholder="Search customer name..."
                value="{{ request('search') }}"
            >

            <select name="status">
                <option value="">All Customers</option>
                <option value="active" @selected(request('status') === 'active')>
                    Active
                </option>
                <option value="inactive" @selected(request('status') === 'inactive')>
                    Inactive
                </option>
            </select>

            <button type="submit" class="primary-button">
                Filter
            </button>

            <a href="{{ route('customers.index') }}" class="reset-button">
                Reset
            </a>

        </form>

    </div>

    <div class="table-card">

        <div class="table-responsive">

            <table>

                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Purchases</th>
                        <th>Total Debit</th>
                        <th>Total Credit</th>
                        <th>Account Balance</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($customers as $customer)

                        @php
                            $debit = (float) ($customer->total_debit ?? 0);
                            $credit = (float) ($customer->total_credit ?? 0);
                            $balance = $debit - $credit;
                        @endphp

                        <tr>

                            <td>
                                <strong>{{ $customer->name }}</strong>
                            </td>

                            <td>{{ $customer->sales_count }}</td>

                            <td>
                                RWF {{ number_format($debit, 0) }}
                            </td>

                            <td>
                                RWF {{ number_format($credit, 0) }}
                            </td>

                            <td>
                                @if($balance > 0)
                                    <span class="customer-debt">
                                        RWF {{ number_format($balance, 0) }} Owed
                                    </span>
                                @elseif($balance < 0)
                                    <span class="customer-credit">
                                        RWF {{ number_format(abs($balance), 0) }} Advance
                                    </span>
                                @else
                                    RWF 0
                                @endif
                            </td>

                            <td>
                                <span class="status-badge">
                                    {{ $customer->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>

                            <td>
                                <a href="{{ route('customers.show', $customer) }}"
                                   class="action-button">
                                    View Account
                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="empty-table">
                                No customers found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="activity-pagination">
            {{ $customers->links() }}
        </div>

    </div>

</div>

@endsection