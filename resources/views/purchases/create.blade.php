@extends('layouts.app')

@section('title', 'Record Purchase | Alfana')

@section('page_title', 'Record Purchase')

@section('page_subtitle', 'Record stock purchases and update your inventory.')

@section('content')

<div class="purchase-create-container">

    <div class="purchase-form-heading">
        <div>
            <a href="{{ route('purchases.index') }}" class="back-link">
                &larr; Back to Purchases
            </a>

            <h2>New Purchase</h2>
            <p>Enter the purchase details and products received.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="purchase-validation-errors">
            <strong>Please check the following:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($errors->has('purchase'))
        <div class="error-message">
            {{ $errors->first('purchase') }}
        </div>
    @endif

    <form
        action="{{ route('purchases.store') }}"
        method="POST"
        enctype="multipart/form-data"
        id="purchaseForm"
    >

        @csrf

        {{-- PURCHASE INFORMATION --}}
        <div class="purchase-form-card">

            <div class="purchase-section-heading">
                <div>
                    <h3>Purchase Information</h3>
                    <p>General information about this purchase.</p>
                </div>
            </div>

            <div class="purchase-form-grid">

                <div class="purchase-field">
                    <label for="purchase_date">Purchase Date <span>*</span></label>

                    <input
                        type="date"
                        id="purchase_date"
                        name="purchase_date"
                        value="{{ old('purchase_date', now()->format('Y-m-d')) }}"
                        required
                    >
                </div>

                <div class="purchase-field">
                    <label for="wholesaler_name">Wholesaler Name</label>

                    <input
                        type="text"
                        id="wholesaler_name"
                        name="wholesaler_name"
                        value="{{ old('wholesaler_name') }}"
                        placeholder="Enter wholesaler name"
                    >
                </div>

                <div class="purchase-field">
                    <label for="receipt_number">Receipt Number</label>

                    <input
                        type="text"
                        id="receipt_number"
                        name="receipt_number"
                        value="{{ old('receipt_number') }}"
                        placeholder="Enter receipt number"
                    >
                </div>

                <div class="purchase-field">
                    <label for="receipt_amount">Receipt Amount (RWF)</label>

                    <input
                        type="number"
                        id="receipt_amount"
                        name="receipt_amount"
                        value="{{ old('receipt_amount') }}"
                        min="0"
                        step="0.01"
                        placeholder="0"
                    >
                </div>

            </div>

        </div>


        {{-- PRODUCTS --}}
        <div class="purchase-form-card">

            <div class="purchase-section-heading purchase-products-heading">

                <div>
                    <h3>Purchased Products</h3>
                    <p>Add each product received in this purchase.</p>
                </div>

                <button type="button" class="secondary-button" id="addProductButton">
                    + Add Product
                </button>

            </div>

            <div id="purchaseItemsContainer"></div>

            <div class="purchase-total-box">
                <span>Total Inventory Cost</span>
                <strong id="inventoryTotal">0 RWF</strong>
            </div>

            <small class="purchase-help-text">
                Enter the actual cost per selected purchase unit.
                Inventory cost is calculated from quantity multiplied by unit cost.
            </small>

        </div>


        {{-- PAYMENT INFORMATION --}}
        <div class="purchase-form-card">

            <div class="purchase-section-heading">
                <div>
                    <h3>Payment Information</h3>
                    <p>Record the actual amount paid to the wholesaler.</p>
                </div>
            </div>

            <div class="purchase-form-grid">

                <div class="purchase-field">
                    <label for="actual_amount_paid">
                        Actual Amount Paid (RWF) <span>*</span>
                    </label>

                    <input
                        type="number"
                        id="actual_amount_paid"
                        name="actual_amount_paid"
                        value="{{ old('actual_amount_paid') }}"
                        min="0"
                        step="0.01"
                        placeholder="Enter actual amount paid"
                        required
                    >
                </div>

                <div class="purchase-field">
                    <label for="payment_method">Payment Method <span>*</span></label>

                    <select
                        id="payment_method"
                        name="payment_method"
                        required
                    >
                        <option value="">Select payment method</option>

                        <option value="cash"
                            @selected(old('payment_method') === 'cash')>
                            Cash
                        </option>

                        <option value="momo"
                            @selected(old('payment_method') === 'momo')>
                            Mobile Money (MOMO)
                        </option>

                    </select>
                </div>

            </div>

            <div class="purchase-payment-comparison">

                <div>
                    <span>Inventory Cost</span>
                    <strong id="comparisonInventory">0 RWF</strong>
                </div>

                <div>
                    <span>Receipt Amount</span>
                    <strong id="comparisonReceipt">Not entered</strong>
                </div>

                <div>
                    <span>Actual Amount Paid</span>
                    <strong id="comparisonPaid">0 RWF</strong>
                </div>

                <div>
                    <span>Difference (Paid - Receipt)</span>
                    <strong id="paymentDifference">Not available</strong>
                </div>

            </div>

            <small class="purchase-help-text">
                The receipt amount and actual amount paid are recorded separately.
                Neither automatically changes the inventory cost.
            </small>

        </div>


        {{-- RECEIPT ATTACHMENTS --}}
        <div class="purchase-form-card">

            <div class="purchase-section-heading">
                <div>
                    <h3>Purchase Receipts</h3>
                    <p>Attach photographs, scanned receipts or PDF documents.</p>
                </div>
            </div>

            <div class="purchase-upload-area">

                <label for="receipt_files" class="purchase-upload-label">
                    <span class="upload-icon">↑</span>
                    <strong>Select Receipt Files</strong>
                    <span>
                        Choose images or PDF files. You can select multiple files.
                    </span>
                </label>

                <input
                    type="file"
                    id="receipt_files"
                    name="receipt_files[]"
                    accept="image/jpeg,image/png,image/webp,application/pdf"
                    multiple
                    hidden
                >

                <small class="purchase-help-text">
                    Maximum 10 files, 10 MB per file.
                    On supported phones, the file picker may also offer camera access.
                </small>

                <div id="receiptPreview" class="receipt-preview-grid"></div>

            </div>

        </div>


        {{-- NOTES --}}
        <div class="purchase-form-card">

            <div class="purchase-section-heading">
                <div>
                    <h3>Additional Notes</h3>
                    <p>Optional information about this purchase.</p>
                </div>
            </div>

            <div class="purchase-field">
                <label for="notes">Notes</label>

                <textarea
                    id="notes"
                    name="notes"
                    rows="4"
                    placeholder="Enter any additional purchase information..."
                >{{ old('notes') }}</textarea>
            </div>

        </div>


        {{-- FORM ACTIONS --}}
        <div class="purchase-form-actions">

            <a href="{{ route('purchases.index') }}" class="cancel-button">
                Cancel
            </a>

            <button type="submit" class="primary-button" id="savePurchaseButton">
                Save Purchase
            </button>

        </div>

    </form>

</div>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const products = {{ Illuminate\Support\Js::from(
        $products->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'track_expiry' => (bool) $product->track_expiry,
                'units' => $product->units->map(function ($unit) {
                    return [
                        'id' => $unit->id,
                        'name' => $unit->unit_name,
                        'conversion_factor' => (float) $unit->conversion_factor,
                    ];
                })->values(),
            ];
        })->values()
    ) }};

    const oldItems = {{ Illuminate\Support\Js::from(old('items', [])) }};

    const container = document.getElementById('purchaseItemsContainer');
    const addButton = document.getElementById('addProductButton');

    const receiptInput = document.getElementById('receipt_files');
    const receiptPreview = document.getElementById('receiptPreview');

    const purchaseForm = document.getElementById('purchaseForm');

    let itemIndex = 0;

    const money = value =>
        new Intl.NumberFormat('en-RW', {
            maximumFractionDigits: 2
        }).format(Number(value) || 0) + ' RWF';


    function createProductRow(item = {}) {

        const index = itemIndex++;

        const row = document.createElement('div');

        row.className = 'purchase-item-row';

        row.dataset.index = index;

        row.innerHTML = `
            <div class="purchase-item-heading">
                <h4>Product <span class="product-number">${index + 1}</span></h4>

                <button type="button" class="remove-product-button">
                    Remove
                </button>
            </div>

            <div class="purchase-form-grid">

                <div class="purchase-field purchase-product-field">
                    <label>Product <span>*</span></label>

                    <select
                        name="items[${index}][product_id]"
                        class="product-select"
                        required
                    >
                        <option value="">Select product</option>
                    </select>
                </div>

                <div class="purchase-field">
                    <label>Purchase Unit <span>*</span></label>

                    <select
                        name="items[${index}][product_unit_id]"
                        class="unit-select"
                        required
                        disabled
                    >
                        <option value="">Select unit</option>
                    </select>
                </div>

                <div class="purchase-field">
                    <label>Quantity <span>*</span></label>

                    <input
                        type="number"
                        name="items[${index}][quantity]"
                        class="quantity-input"
                        min="0.001"
                        step="0.001"
                        value="${item.quantity ?? ''}"
                        placeholder="Quantity"
                        required
                    >
                </div>

                <div class="purchase-field">
                    <label>Unit Cost (RWF) <span>*</span></label>

                    <input
                        type="number"
                        name="items[${index}][unit_cost]"
                        class="unit-cost-input"
                        min="0"
                        step="0.01"
                        value="${item.unit_cost ?? ''}"
                        placeholder="Cost per purchase unit"
                        required
                    >
                </div>

                <div class="purchase-field">
                    <label>Batch Number</label>

                    <input
                        type="text"
                        name="items[${index}][batch_number]"
                        value="${item.batch_number ?? ''}"
                        placeholder="Optional batch number"
                    >
                </div>

                <div class="purchase-field expiry-field">
                    <label>Expiry Date</label>

                    <input
                        type="date"
                        name="items[${index}][expiry_date]"
                        class="expiry-input"
                        value="${item.expiry_date ?? ''}"
                    >

                    <small class="expiry-help"></small>
                </div>

            </div>

            <div class="purchase-item-total">
                Line Total:
                <strong class="line-total">0 RWF</strong>
            </div>
        `;

        container.appendChild(row);

        const productSelect = row.querySelector('.product-select');
        const unitSelect = row.querySelector('.unit-select');

        products.forEach(product => {

            const option = document.createElement('option');

            option.value = product.id;
            option.textContent = product.name;

            productSelect.appendChild(option);

        });

        productSelect.addEventListener('change', function () {

            updateUnits(row);

            calculateTotals();

        });

        unitSelect.addEventListener('change', calculateTotals);

        row.querySelector('.quantity-input')
            .addEventListener('input', calculateTotals);

        row.querySelector('.unit-cost-input')
            .addEventListener('input', calculateTotals);

        row.querySelector('.remove-product-button')
            .addEventListener('click', function () {

                row.remove();

                updateProductNumbers();

                calculateTotals();

            });

        if (item.product_id) {

            productSelect.value = item.product_id;

            updateUnits(row);

            if (item.product_unit_id) {
                unitSelect.value = item.product_unit_id;
            }

        }

        calculateTotals();

    }


    function updateUnits(row) {

        const productId = row.querySelector('.product-select').value;

        const unitSelect = row.querySelector('.unit-select');

        const product = products.find(
            p => String(p.id) === String(productId)
        );

        unitSelect.innerHTML = '<option value="">Select unit</option>';

        if (!product) {

            unitSelect.disabled = true;

            updateExpiryField(row, false);

            return;

        }

        product.units.forEach(unit => {

            const option = document.createElement('option');

            option.value = unit.id;

            option.textContent =
                `${unit.name} (${unit.conversion_factor} base units)`;

            unitSelect.appendChild(option);

        });

        unitSelect.disabled = product.units.length === 0;

        updateExpiryField(row, product.track_expiry);

    }


    function updateExpiryField(row, required) {

        const expiryInput = row.querySelector('.expiry-input');

        const expiryHelp = row.querySelector('.expiry-help');

        expiryInput.required = required;

        if (required) {

            expiryHelp.textContent =
                'Required for this expiry-tracked product.';

        } else {

            expiryHelp.textContent = 'Optional.';

        }

    }


    function updateProductNumbers() {

        container.querySelectorAll('.purchase-item-row')
            .forEach((row, index) => {

                row.querySelector('.product-number').textContent = index + 1;

            });

    }


    function calculateTotals() {

        let total = 0;

        container.querySelectorAll('.purchase-item-row')
            .forEach(row => {

                const quantity = Number(
                    row.querySelector('.quantity-input').value
                ) || 0;

                const unitCost = Number(
                    row.querySelector('.unit-cost-input').value
                ) || 0;

                const lineTotal = quantity * unitCost;

                total += lineTotal;

                row.querySelector('.line-total').textContent =
                    money(lineTotal);

            });

        document.getElementById('inventoryTotal').textContent = money(total);

        document.getElementById('comparisonInventory').textContent =
            money(total);

        updatePaymentComparison();

    }


    function updatePaymentComparison() {

        const receiptValue = document.getElementById('receipt_amount').value;

        const paidValue = document.getElementById('actual_amount_paid').value;

        const receiptDisplay = document.getElementById('comparisonReceipt');

        const paidDisplay = document.getElementById('comparisonPaid');

        const differenceDisplay = document.getElementById('paymentDifference');

        if (receiptValue === '') {

            receiptDisplay.textContent = 'Not entered';

            differenceDisplay.textContent = 'Not available';

        } else {

            const receipt = Number(receiptValue) || 0;

            receiptDisplay.textContent = money(receipt);

            if (paidValue !== '') {

                const difference = (Number(paidValue) || 0) - receipt;

                differenceDisplay.textContent = money(difference);

            } else {

                differenceDisplay.textContent = 'Awaiting payment';

            }

        }

        paidDisplay.textContent =
            paidValue === '' ? '0 RWF' : money(paidValue);

    }


    document.getElementById('receipt_amount')
        .addEventListener('input', updatePaymentComparison);

    document.getElementById('actual_amount_paid')
        .addEventListener('input', updatePaymentComparison);


    addButton.addEventListener('click', function () {

        createProductRow();

    });


    // Restore submitted product rows if validation fails.
    if (oldItems.length > 0) {

        oldItems.forEach(item => createProductRow(item));

    } else {

        createProductRow();

    }


    // Receipt file preview and removal.
    let selectedFiles = new DataTransfer();

    receiptInput.addEventListener('change', function () {

        for (const file of receiptInput.files) {

            const duplicate = Array.from(selectedFiles.files).some(
                existing =>
                    existing.name === file.name &&
                    existing.size === file.size &&
                    existing.lastModified === file.lastModified
            );

            if (!duplicate) {
                selectedFiles.items.add(file);
            }

        }

        receiptInput.files = selectedFiles.files;

        renderReceiptPreviews();

    });


    function renderReceiptPreviews() {

        receiptPreview.innerHTML = '';

        Array.from(selectedFiles.files).forEach((file, index) => {

            const card = document.createElement('div');

            card.className = 'receipt-preview-card';

            const information = document.createElement('div');

            information.className = 'receipt-file-information';

            const name = document.createElement('strong');

            name.textContent = file.name;

            const size = document.createElement('small');

            size.textContent =
                (file.size / 1024 / 1024).toFixed(2) + ' MB';

            information.appendChild(name);

            information.appendChild(size);

            if (file.type.startsWith('image/')) {

                const image = document.createElement('img');

                image.src = URL.createObjectURL(file);

                image.alt = 'Receipt preview';

                card.appendChild(image);

            } else {

                const pdf = document.createElement('div');

                pdf.className = 'receipt-pdf-icon';

                pdf.textContent = 'PDF';

                card.appendChild(pdf);

            }

            card.appendChild(information);

            const removeButton = document.createElement('button');

            removeButton.type = 'button';

            removeButton.textContent = 'Remove';

            removeButton.addEventListener('click', function () {

                const updatedFiles = new DataTransfer();

                Array.from(selectedFiles.files).forEach((existing, i) => {

                    if (i !== index) {
                        updatedFiles.items.add(existing);
                    }

                });

                selectedFiles = updatedFiles;

                receiptInput.files = selectedFiles.files;

                renderReceiptPreviews();

            });

            card.appendChild(removeButton);

            receiptPreview.appendChild(card);

        });

    }


    purchaseForm.addEventListener('submit', function () {

        const saveButton = document.getElementById('savePurchaseButton');

        saveButton.disabled = true;

        saveButton.textContent = 'Saving Purchase...';

    });


    updatePaymentComparison();

});
</script>

@endsection