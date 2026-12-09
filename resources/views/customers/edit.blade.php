@extends('layouts.app')

@section('title', 'Edit Customer | Alfana')
@section('page_title', 'Edit Customer')
@section('page_subtitle', 'Update customer information.')

@section('content')

<div class="page-container">

    <div class="page-heading">
        <div>
            <h1>Edit Customer</h1>
            <p>{{ $customer->name }}</p>
        </div>

        <a href="{{ route('customers.show', $customer) }}"
           class="reset-button">
            Back to Account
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

        <form method="POST"
              action="{{ route('customers.update', $customer) }}">

            @csrf
            @method('PUT')

            <div class="form-group">

                <label for="name">Customer Name *</label>

                <input
                    type="text"
                    name="name"
                    id="name"
                    value="{{ old('name', $customer->name) }}"
                    required
                    maxlength="255"
                >

            </div>

            <div class="form-group">

                <label for="notes">Additional Information</label>

                <textarea
                    name="notes"
                    id="notes"
                    rows="4"
                    maxlength="2000"
                >{{ old('notes', $customer->notes) }}</textarea>

            </div>

            <div class="form-group">

                <label for="is_active">Account Status</label>

                <select name="is_active" id="is_active" required>

                    <option value="1"
                        @selected((string) old('is_active', (int) $customer->is_active) === '1')>
                        Active
                    </option>

                    <option value="0"
                        @selected((string) old('is_active', (int) $customer->is_active) === '0')>
                        Inactive
                    </option>

                </select>

            </div>

            <div class="sales-checkout-actions">

                <a href="{{ route('customers.show', $customer) }}"
                    class="reset-button">
                    Cancel
                </a>

                <button type="submit" class="primary-button">
                    Save Changes
                </button>

            </div>

        </form>

    </div>

</div>

@endsection