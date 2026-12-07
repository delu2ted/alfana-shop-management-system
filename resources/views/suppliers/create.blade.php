@extends('layouts.app')

@section('title', 'Add Supplier | Alfana')
@section('page_title', 'Add Supplier')
@section('page_subtitle', 'Register a new supplier')

@section('content')

<div class="form-card">

    <div class="form-header">
        <h2>Supplier Information</h2>
        <p>Enter the supplier's contact and business details.</p>
    </div>

    <form method="POST" action="{{ route('suppliers.store') }}">
        @csrf

        <div class="form-grid">

            <div class="form-group">
                <label>Supplier Name *</label>
                <input
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    placeholder="Enter supplier or business name"
                >
                @error('name')
                    <small class="error-message">{{ $message }}</small>
                @enderror
            </div>

            <div class="form-group">
                <label>Contact Person</label>
                <input
                    type="text"
                    name="contact_person"
                    value="{{ old('contact_person') }}"
                    placeholder="Enter contact person's name"
                >
                @error('contact_person')
                    <small class="error-message">{{ $message }}</small>
                @enderror
            </div>

            <div class="form-group">
                <label>Phone Number</label>
                <input
                    type="text"
                    name="phone"
                    value="{{ old('phone') }}"
                    placeholder="Enter phone number"
                >
                @error('phone')
                    <small class="error-message">{{ $message }}</small>
                @enderror
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="Enter email address"
                >
                @error('email')
                    <small class="error-message">{{ $message }}</small>
                @enderror
            </div>

            <div class="form-group full-width">
                <label>Address</label>
                <textarea
                    name="address"
                    rows="3"
                    placeholder="Enter supplier address"
                >{{ old('address') }}</textarea>
                @error('address')
                    <small class="error-message">{{ $message }}</small>
                @enderror
            </div>

            <div class="form-group full-width">
                <label>Additional Notes</label>
                <textarea
                    name="notes"
                    rows="4"
                    placeholder="Additional supplier information..."
                >{{ old('notes') }}</textarea>
                @error('notes')
                    <small class="error-message">{{ $message }}</small>
                @enderror
            </div>

        </div>

        <div class="form-actions">
            <a href="{{ route('suppliers.index') }}" class="secondary-button">
                Cancel
            </a>

            <button type="submit" class="primary-button">
                Save Supplier
            </button>
        </div>

    </form>

</div>

@endsection