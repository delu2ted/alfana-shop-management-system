@extends('layouts.app')
@section('title', 'Products | Alfana')
@section('page_title', 'Products')
@section('page_subtitle', 'Manage your shop products, prices and stock information.')

@section('content')
<div class="page-container">

    <div class="page-heading">
        <div>
            <h1>Add Product</h1>
            <p>Register a new product in your inventory.</p>
        </div>

        <a href="{{ route('products.index') }}" class="reset-button">
            Back to Products
        </a>
    </div>

    @if($errors->any())
        <div class="error-message">
            <strong>Please correct the following errors:</strong>

            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('products.store') }}"
        enctype="multipart/form-data"
    >
        @csrf

        <div class="form-card">
            <h3>Basic Information</h3>

            <div class="form-grid">

                <div class="form-group">
                    <label>Product Name *</label>
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Category</label>

                    <select name="category_id">
                        <option value="">Select Category</option>

                        @foreach($categories as $category)
                            <option
                                value="{{ $category->id }}"
                                @selected(old('category_id') == $category->id)
                            >
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label>SKU</label>
                    <input
                        type="text"
                        name="sku"
                        value="{{ old('sku') }}"
                    >
                </div>

                <div class="form-group">
                    <label>Barcode</label>
                    <input
                        type="text"
                        name="barcode"
                        value="{{ old('barcode') }}"
                    >
                </div>

                <div class="form-group full-width">
                    <label>Description</label>
                    <textarea name="description" rows="3">{{ old('description') }}</textarea>
                </div>

                <div class="form-group">
                    <label>Product Image</label>
                    <input
                        type="file"
                        name="image"
                        accept="image/*"
                        id="productImage"
                    >
                    <img id="imagePreview" class="image-preview" style="display:none;">
                </div>

                <div class="form-group">
                    <label>Low Stock Threshold *</label>
                    <input
                        type="number"
                        name="low_stock_threshold"
                        min="0"
                        step="0.001"
                        value="{{ old('low_stock_threshold', 0) }}"
                        required
                    >
                    <small>Minimum stock quantity before an alert is displayed.</small>
                </div>

                <div class="form-group full-width">
                    <label class="checkbox-label">
                        <input
                            type="checkbox"
                            name="track_expiry"
                            value="1"
                            @checked(old('track_expiry'))
                        >
                        Track expiry dates for this product
                    </label>
                </div>

            </div>
        </div>

        <div class="form-card">
            <div class="section-heading">
                <div>
                    <h3>Product Units and Pricing</h3>
                    <p>Define how this product is purchased and sold.</p>
                </div>

                <button type="button" class="secondary-button" id="addUnit">
                    + Add Unit
                </button>
            </div>

            <div id="unitsContainer">

                @php
                    $oldUnits = old('units', [
                        [
                            'unit_name' => 'Piece',
                            'conversion_factor' => '1',
                            'selling_price' => '',
                            'is_base_unit' => '1',
                            'is_purchase_unit' => '1',
                            'is_sale_unit' => '1',
                        ]
                    ]);
                @endphp

                @foreach($oldUnits as $index => $unit)
                    <div class="unit-card">

                        <div class="unit-card-heading">
                            <strong>Unit {{ $index + 1 }}</strong>

                            @if($index > 0)
                                <button type="button" class="remove-unit">
                                    Remove
                                </button>
                            @endif
                        </div>

                        <div class="form-grid">

                            <div class="form-group">
                                <label>Unit Name *</label>
                                <input
                                    type="text"
                                    name="units[{{ $index }}][unit_name]"
                                    value="{{ $unit['unit_name'] ?? '' }}"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label>Conversion Factor *</label>
                                <input
                                    type="number"
                                    name="units[{{ $index }}][conversion_factor]"
                                    min="0.001"
                                    step="0.001"
                                    value="{{ $unit['conversion_factor'] ?? 1 }}"
                                    required
                                >
                                <small>Number of base units represented.</small>
                            </div>

                            <div class="form-group">
                                <label>Selling Price (RWF)</label>
                                <input
                                    type="number"
                                    name="units[{{ $index }}][selling_price]"
                                    min="0"
                                    step="0.01"
                                    value="{{ $unit['selling_price'] ?? '' }}"
                                >
                            </div>

                            <div class="form-group unit-checkboxes">

                                <label>
                                    <input
                                        type="checkbox"
                                        name="units[{{ $index }}][is_base_unit]"
                                        value="1"
                                        @checked(!empty($unit['is_base_unit']))
                                        class="base-unit-checkbox"
                                    >
                                    Base Unit
                                </label>

                                <label>
                                    <input
                                        type="checkbox"
                                        name="units[{{ $index }}][is_purchase_unit]"
                                        value="1"
                                        @checked(!empty($unit['is_purchase_unit']))
                                    >
                                    Purchase Unit
                                </label>

                                <label>
                                    <input
                                        type="checkbox"
                                        name="units[{{ $index }}][is_sale_unit]"
                                        value="1"
                                        @checked(!empty($unit['is_sale_unit']))
                                    >
                                    Selling Unit
                                </label>

                            </div>

                        </div>
                    </div>
                @endforeach

            </div>
        </div>

        <div class="form-actions">
            <a href="{{ route('products.index') }}" class="reset-button">
                Cancel
            </a>

            <button type="submit" class="primary-button">
                Save Product
            </button>
        </div>

    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const container = document.getElementById('unitsContainer');
    const addButton = document.getElementById('addUnit');

    let unitIndex = {{ count($oldUnits) }};

    addButton.addEventListener('click', function () {

        const unit = document.createElement('div');
        unit.className = 'unit-card';

        unit.innerHTML = `
            <div class="unit-card-heading">
                <strong>New Unit</strong>
                <button type="button" class="remove-unit">Remove</button>
            </div>

            <div class="form-grid">

                <div class="form-group">
                    <label>Unit Name *</label>
                    <input type="text" name="units[${unitIndex}][unit_name]" required>
                </div>

                <div class="form-group">
                    <label>Conversion Factor *</label>
                    <input type="number"
                        name="units[${unitIndex}][conversion_factor]"
                        min="0.001" step="0.001" required>
                </div>

                <div class="form-group">
                    <label>Selling Price (RWF)</label>
                    <input type="number"
                        name="units[${unitIndex}][selling_price]"
                        min="0" step="0.01">
                </div>

                <div class="form-group unit-checkboxes">
                    <label>
                        <input type="checkbox"
                            name="units[${unitIndex}][is_base_unit]"
                            value="1"
                            class="base-unit-checkbox">
                        Base Unit
                    </label>

                    <label>
                        <input type="checkbox"
                            name="units[${unitIndex}][is_purchase_unit]"
                            value="1">
                        Purchase Unit
                    </label>

                    <label>
                        <input type="checkbox"
                            name="units[${unitIndex}][is_sale_unit]"
                            value="1">
                        Selling Unit
                    </label>
                </div>

            </div>
        `;

        container.appendChild(unit);
        unitIndex++;
    });

    container.addEventListener('click', function (event) {
        if (event.target.classList.contains('remove-unit')) {
            event.target.closest('.unit-card').remove();
        }
    });

    container.addEventListener('change', function (event) {
        if (event.target.classList.contains('base-unit-checkbox') && event.target.checked) {
            container.querySelectorAll('.base-unit-checkbox').forEach(function (checkbox) {
                if (checkbox !== event.target) {
                    checkbox.checked = false;
                }
            });

            event.target.closest('.unit-card')
                .querySelector('[name$="[conversion_factor]"]').value = 1;
        }
    });

    document.getElementById('productImage').addEventListener('change', function (event) {
        const file = event.target.files[0];
        const preview = document.getElementById('imagePreview');

        if (file) {
            preview.src = URL.createObjectURL(file);
            preview.style.display = 'block';
        } else {
            preview.style.display = 'none';
        }
    });

});
</script>
@endsection