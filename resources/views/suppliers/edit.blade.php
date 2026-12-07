@extends('layouts.app')

@section('title', 'Edit Supplier | Alfana')
@section('page_title', 'Edit Supplier')
@section('page_subtitle', 'Update supplier information')

@section('content')

<div class="form-card">

    <div class="form-header">
        <h2>Edit Supplier Information</h2>
        <p>Update the supplier's contact and business details.</p>
    </div>

    <form method="POST" action="{{ route('suppliers.update', $supplier) }}">
        @csrf
        @method('PUT')

        <div class="form-grid">

            <div class="form-group">
                <label>Supplier Name *</label>
                <input
                    type="text"
                    name="name"
                    value="{{ old('name', $supplier->name) }}"
                    required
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
                    value="{{ old('contact_person', $supplier->contact_person) }}"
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
                    value="{{ old('phone', $supplier->phone) }}"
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
                    value="{{ old('email', $supplier->email) }}"
                >
                @error('email')
                    <small class="error-message">{{ $message }}</small>
                @enderror
            </div>

            <div class="form-group full-width">
                <label>Address</label>
                <textarea name="address" rows="3">{{ old('address', $supplier->address) }}</textarea>
                @error('address')
                    <small class="error-message">{{ $message }}</small>
                @enderror
            </div>

            <div class="form-group full-width">
                <label>Additional Notes</label>
                <textarea name="notes" rows="4">{{ old('notes', $supplier->notes) }}</textarea>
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
                Update Supplier
            </button>

        </div>

    </form>

</div>

@endsection