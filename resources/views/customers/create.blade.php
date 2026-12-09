@extends('layouts.app')

@section('title', 'Add Customer | Alfana')
@section('page_title', 'Add Customer')
@section('page_subtitle', 'Register a new customer.')

@section('content')

<div class="page-container">

    <div class="page-heading">
        <div>
            <h1>Register Customer</h1>
            <p>Add a customer to the shop's customer database.</p>
        </div>

        <a href="{{ route('customers.index') }}" class="reset-button">
            Back to Customers
        </a>
    </div>

    @if($errors->any())
        <div class="error-message">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="form-card customer-form-card">

        <form method="POST" action="{{ route('customers.store') }}">
            @csrf

            <div class="form-group">

                <label for="name">Customer Name *</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    maxlength="255"
                    required
                    placeholder="Enter customer name"
                >

            </div>

            <div class="form-group">

                <label for="notes">Additional Information</label>

                <textarea
                    name="notes"
                    id="notes"
                    rows="4"
                    maxlength="2000"
                    placeholder="Optional customer information"
                >{{ old('notes') }}</textarea>

            </div>

            <div class="sales-checkout-actions">

                <a href="{{ route('customers.index') }}"
                    class="reset-button">
                    Cancel
                </a>

                <button type="submit" class="primary-button">
                    Register Customer
                </button>

            </div>

        </form>

    </div>

</div>

@endsection