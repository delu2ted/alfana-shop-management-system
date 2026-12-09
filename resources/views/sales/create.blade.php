@extends('layouts.app')

@section('title', 'New Sale | Alfana')
@section('page_title', 'New Sale')
@section('page_subtitle', 'Record a customer transaction.')

@section('content')
<div class="page-container">

    <div class="page-heading">
        <div>
            <h1>New Sale</h1>
            <p>Search for products and add them to the sales cart.</p>
        </div>

        <a href="{{ route('sales.index') }}" class="reset-button">
            Back to Sales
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

    <form method="POST" action="{{ route('sales.store') }}" id="salesForm">
        @csrf

        <div class="form-card">
            <h3>Find Products</h3>

            <div class="form-group">
                <label for="productSearch">Search by product name, SKU or barcode</label>

                <input
                    type="text"
                    id="productSearch"
                    placeholder="Start typing a product name..."
                    autocomplete="off"
                >
            </div>

            <div id="productResults" class="sales-search-results"></div>
        </div>

        <div class="form-card">
            <h3>Shopping Cart</h3>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Unit</th>
                            <th>Quantity</th>
                            <th>Unit Price (RWF)</th>
                            <th>Total (RWF)</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody id="cartItems">
                        <tr id="emptyCart">
                            <td colspan="6" class="empty-table">
                                No products added yet.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="sales-totals">
                <div>
                    <span>Subtotal</span>
                    <strong id="subtotalDisplay">RWF 0</strong>
                </div>

                <div class="form-group">
                    <label for="discount">Discount (RWF)</label>
                    <input
                        type="number"
                        id="discount"
                        name="discount"
                        min="0"
                        step="0.01"
                        value="{{ old('discount', 0) }}"
                    >
                </div>

                <div class="grand-total">
                    <span>Total Amount</span>
                    <strong id="totalDisplay">RWF 0</strong>
                </div>
            </div>
        </div>

        <div class="form-card">
            <h3>Customer Information</h3>

            <div class="form-group">
                <label for="customer_id">Customer</label>

                <select name="customer_id" id="customer_id">
                    <option value="">Walk-in Customer</option>

                    @foreach($customers as $customer)
                        <option
                            value="{{ $customer->id }}"
                            @selected(old('customer_id') == $customer->id)
                        >
                            {{ $customer->name }}
                        </option>
                    @endforeach
                </select>

                <small>
                    Select a registered customer for credit and account tracking.
                </small>
            </div>

            <div class="form-group">
                <label for="notes">Notes</label>

                <textarea
                    name="notes"
                    id="notes"
                    rows="3"
                    maxlength="2000"
                >{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="form-card">

            <h3>Payment Information</h3>

            <p>
                Record the actual amount received from the customer.
                You can split payments between cash and MOMO.
            </p>

            <div id="paymentRows">

                <div class="payment-row">

                    <div class="form-group">
                        <label>Payment Method</label>

                        <select class="payment-method">
                            <option value="cash">Cash</option>
                            <option value="momo">Mobile Money (MOMO)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Amount (RWF)</label>

                        <input
                            type="number"
                            class="payment-amount"
                            min="0.01"
                            step="0.01"
                            placeholder="Enter amount"
                        >
                    </div>

                    <div class="form-group">
                        <label>Reference</label>

                        <input
                            type="text"
                            class="payment-reference"
                            maxlength="255"
                            placeholder="Optional transaction reference"
                        >
                    </div>

                    <button
                        type="button"
                        class="remove-payment-row"
                    >
                        Remove
                    </button>

                </div>

            </div>

            <button type="button" id="addPaymentRow" class="secondary-button">
                + Add Another Payment
            </button>

            <div class="form-group" style="margin-top:25px;">

                <label for="prepaid_amount">
                    Apply Customer Prepaid Balance (RWF)
                </label>

                <input
                    type="number"
                    name="prepaid_amount"
                    id="prepaid_amount"
                    min="0"
                    step="0.01"
                    value="0"
                >

                <small>
                    Available prepaid balance will be checked when the sale is submitted.
                </small>

            </div>

            <div class="payment-summary">

                <div>
                    <span>Sale Total</span>
                    <strong id="paymentSaleTotal">RWF 0</strong>
                </div>

                <div>
                    <span>New Payments</span>
                    <strong id="newPaymentsTotal">RWF 0</strong>
                </div>

                <div>
                    <span>Prepaid Applied</span>
                    <strong id="prepaidAppliedDisplay">RWF 0</strong>
                </div>

                <div class="grand-total">
                    <span>Remaining Balance</span>
                    <strong id="remainingPaymentBalance">RWF 0</strong>
                </div>

            </div>

            <small class="sales-payment-note">
                Any unpaid balance will remain outstanding on a registered customer's account.
            </small>

        </div>

        <div class="sales-checkout-actions">
            <a href="{{ route('sales.index') }}" class="reset-button">
                Cancel
            </a>

            <button type="submit" class="primary-button" id="submitSale">
                Complete Sale
            </button>
        </div>

    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('productSearch');
    const resultsContainer = document.getElementById('productResults');
    const cartContainer = document.getElementById('cartItems');
    const discountInput = document.getElementById('discount');
    const salesForm = document.getElementById('salesForm');

    const paymentRows = document.getElementById('paymentRows');
    const addPaymentRow = document.getElementById('addPaymentRow');
    const prepaidInput = document.getElementById('prepaid_amount');
    const customerSelect = document.getElementById('customer_id');
    const submitButton = document.getElementById('submitSale');

    const searchUrl = @json(route('sales.search-products'));

    let cart = [];
    let searchTimer = null;

    // ========================================
    // GENERAL HELPERS
    // ========================================

    function money(amount) {
        return 'RWF ' + Number(amount || 0).toLocaleString('en-US', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2
        });
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    }

    function addHiddenField(name, value) {
        const input = document.createElement('input');

        input.type = 'hidden';
        input.name = name;
        input.value = value;

        salesForm.appendChild(input);
    }

    // ========================================
    // PRODUCT SEARCH
    // ========================================

    searchInput.addEventListener('input', function () {

        clearTimeout(searchTimer);

        const search = this.value.trim();

        if (!search) {
            resultsContainer.innerHTML = '';
            return;
        }

        searchTimer = setTimeout(() => {
            searchProducts(search);
        }, 300);
    });

    async function searchProducts(search) {

        resultsContainer.innerHTML = '<p>Searching products...</p>';

        try {

            const response = await fetch(
                searchUrl + '?search=' + encodeURIComponent(search),
                {
                    headers: {
                        'Accept': 'application/json'
                    }
                }
            );

            if (!response.ok) {
                throw new Error('Product search failed.');
            }

            const products = await response.json();

            if (!products.length) {
                resultsContainer.innerHTML =
                    '<p>No matching products found.</p>';
                return;
            }

            resultsContainer.innerHTML = products.map(product => `
                <div class="sales-search-item">

                    <div>
                        <strong>${escapeHtml(product.name)}</strong>

                        <small>
                            SKU: ${escapeHtml(product.sku || 'N/A')}
                            | Available stock:
                            ${Number(product.available_stock).toLocaleString()}
                        </small>
                    </div>

                    <button
                        type="button"
                        class="secondary-button"
                        data-product-id="${product.id}">
                        Select
                    </button>

                </div>
            `).join('');

            resultsContainer.querySelectorAll('[data-product-id]')
                .forEach(button => {

                    button.addEventListener('click', function () {

                        const product = products.find(
                            item => item.id == this.dataset.productId
                        );

                        if (product) {
                            addProduct(product);
                        }

                    });

                });

        } catch (error) {

            resultsContainer.innerHTML =
                '<p class="error-message">Unable to search products. Please try again.</p>';

        }
    }

    // ========================================
    // SHOPPING CART
    // ========================================

    function addProduct(product) {

        if (!product.units || product.units.length === 0) {
            alert('This product has no active selling units.');
            return;
        }

        const defaultUnit = product.units[0];

        const existing = cart.find(item =>
            item.product_id === product.id &&
            item.product_unit_id === defaultUnit.id
        );

        if (existing) {

            existing.quantity += 1;

        } else {

            cart.push({
                product_id: product.id,
                product_name: product.name,
                available_stock: Number(product.available_stock),
                units: product.units,
                product_unit_id: defaultUnit.id,
                quantity: 1,
                unit_selling_price: Number(defaultUnit.selling_price),
                original_price: Number(defaultUnit.selling_price),
                price_adjustment_reason: ''
            });

        }

        renderCart();
    }

    function renderCart() {

        if (!cart.length) {

            cartContainer.innerHTML = `
                <tr>
                    <td colspan="6" class="empty-table">
                        No products added yet.
                    </td>
                </tr>
            `;

            updateAllTotals();
            return;
        }

        cartContainer.innerHTML = cart.map((item, index) => {

            const unitOptions = item.units.map(unit => `
                <option
                    value="${unit.id}"
                    ${unit.id == item.product_unit_id ? 'selected' : ''}>
                    ${escapeHtml(unit.unit_name)}
                </option>
            `).join('');

            return `
                <tr>

                    <td>
                        <strong>${escapeHtml(item.product_name)}</strong>
                        <br>
                        <small>
                            Available base stock:
                            ${item.available_stock.toLocaleString()}
                        </small>
                    </td>

                    <td>
                        <select class="cart-unit" data-index="${index}">
                            ${unitOptions}
                        </select>
                    </td>

                    <td>
                        <input
                            type="number"
                            class="cart-quantity"
                            data-index="${index}"
                            min="0.001"
                            step="0.001"
                            value="${item.quantity}">
                    </td>

                    <td>
                        <input
                            type="number"
                            class="cart-price"
                            data-index="${index}"
                            min="0"
                            step="0.01"
                            value="${item.unit_selling_price}">

                        <input
                            type="text"
                            class="cart-reason"
                            data-index="${index}"
                            maxlength="500"
                            placeholder="Reason if price changed"
                            value="${escapeHtml(item.price_adjustment_reason)}">
                    </td>

                    <td>
                        ${money(item.quantity * item.unit_selling_price)}
                    </td>

                    <td>
                        <button
                            type="button"
                            class="remove-cart-item"
                            data-index="${index}">
                            Remove
                        </button>
                    </td>

                </tr>
            `;

        }).join('');

        bindCartEvents();
        updateAllTotals();
    }

    function bindCartEvents() {

        document.querySelectorAll('.cart-unit').forEach(select => {

            select.addEventListener('change', function () {

                const item = cart[this.dataset.index];

                const unit = item.units.find(
                    unit => unit.id == this.value
                );

                if (!unit) return;

                item.product_unit_id = unit.id;
                item.unit_selling_price = Number(unit.selling_price);
                item.original_price = Number(unit.selling_price);
                item.price_adjustment_reason = '';

                renderCart();

            });

        });

        document.querySelectorAll('.cart-quantity').forEach(input => {

            input.addEventListener('input', function () {

                const item = cart[this.dataset.index];

                item.quantity = Number(this.value);

                updateRowTotal(this.dataset.index);
                updateAllTotals();

            });

        });

        document.querySelectorAll('.cart-price').forEach(input => {

            input.addEventListener('input', function () {

                const item = cart[this.dataset.index];

                item.unit_selling_price = Number(this.value);

                updateRowTotal(this.dataset.index);
                updateAllTotals();

            });

        });

        document.querySelectorAll('.cart-reason').forEach(input => {

            input.addEventListener('input', function () {

                cart[this.dataset.index].price_adjustment_reason =
                    this.value;

            });

        });

        document.querySelectorAll('.remove-cart-item').forEach(button => {

            button.addEventListener('click', function () {

                cart.splice(this.dataset.index, 1);

                renderCart();

            });

        });

    }

    function updateRowTotal(index) {

        const rows = cartContainer.querySelectorAll('tr');
        const row = rows[index];

        if (!row || !cart[index]) return;

        const item = cart[index];

        row.cells[4].textContent = money(
            item.quantity * item.unit_selling_price
        );

    }

    // ========================================
    // SALES TOTALS
    // ========================================

    function getSubtotal() {

        return cart.reduce((sum, item) => {

            return sum +
                (item.quantity * item.unit_selling_price);

        }, 0);

    }

    function getSaleTotal() {

        const subtotal = getSubtotal();

        const discount = Math.max(
            0,
            Number(discountInput.value) || 0
        );

        return Math.max(0, subtotal - discount);

    }

    function getPaymentTotal() {

        return Array.from(
            paymentRows.querySelectorAll('.payment-amount')
        ).reduce((sum, input) => {

            return sum + Math.max(
                0,
                Number(input.value) || 0
            );

        }, 0);

    }

    function getPrepaidAmount() {

        return Math.max(
            0,
            Number(prepaidInput.value) || 0
        );

    }

    function updateAllTotals() {

        const subtotal = getSubtotal();
        const total = getSaleTotal();

        document.getElementById('subtotalDisplay').textContent =
            money(subtotal);

        document.getElementById('totalDisplay').textContent =
            money(total);

        updatePaymentSummary();

    }

    // ========================================
    // PAYMENT SUMMARY
    // ========================================

    function updatePaymentSummary() {

        const total = getSaleTotal();
        const payments = getPaymentTotal();
        const prepaid = getPrepaidAmount();

        const remaining = Math.max(
            0,
            total - payments - prepaid
        );

        document.getElementById('paymentSaleTotal').textContent =
            money(total);

        document.getElementById('newPaymentsTotal').textContent =
            money(payments);

        document.getElementById('prepaidAppliedDisplay').textContent =
            money(prepaid);

        document.getElementById('remainingPaymentBalance').textContent =
            money(remaining);

    }

    discountInput.addEventListener('input', updateAllTotals);
    prepaidInput.addEventListener('input', updatePaymentSummary);

    // ========================================
    // PAYMENT ROWS
    // ========================================

    function bindPaymentEvents() {

        paymentRows.querySelectorAll(
            '.payment-amount, .payment-method, .payment-reference'
        ).forEach(input => {

            input.addEventListener('input', updatePaymentSummary);
            input.addEventListener('change', updatePaymentSummary);

        });

        paymentRows.querySelectorAll('.remove-payment-row')
            .forEach(button => {

                button.onclick = function () {

                    if (paymentRows.children.length === 1) {

                        alert('Keep at least one payment row.');
                        return;

                    }

                    this.closest('.payment-row').remove();

                    bindPaymentEvents();
                    updatePaymentSummary();

                };

            });

    }

    addPaymentRow.addEventListener('click', function () {

        const row = document.createElement('div');

        row.className = 'payment-row';

        row.innerHTML = `
            <div class="form-group">

                <label>Payment Method</label>

                <select class="payment-method">
                    <option value="cash">Cash</option>
                    <option value="momo">Mobile Money (MOMO)</option>
                </select>

            </div>

            <div class="form-group">

                <label>Amount (RWF)</label>

                <input
                    type="number"
                    class="payment-amount"
                    min="0"
                    step="0.01"
                    placeholder="Enter amount">

            </div>

            <div class="form-group">

                <label>Reference</label>

                <input
                    type="text"
                    class="payment-reference"
                    maxlength="255"
                    placeholder="Optional reference">

            </div>

            <button
                type="button"
                class="remove-payment-row">
                Remove
            </button>
        `;

        paymentRows.appendChild(row);

        bindPaymentEvents();
        updatePaymentSummary();

    });

    bindPaymentEvents();

    // ========================================
    // FORM SUBMISSION
    // ========================================

    salesForm.addEventListener('submit', function (event) {

        event.preventDefault();

        if (!cart.length) {

            alert('Please add at least one product.');
            return;

        }

        const subtotal = getSubtotal();
        const discount = Number(discountInput.value) || 0;
        const total = getSaleTotal();

        if (cart.some(item =>
            !Number.isFinite(item.quantity) ||
            item.quantity <= 0 ||
            !Number.isFinite(item.unit_selling_price) ||
            item.unit_selling_price < 0
        )) {

            alert('Please check all product quantities and prices.');
            return;

        }

        if (discount < 0 || discount > subtotal) {

            alert('The discount cannot exceed the subtotal.');
            return;

        }

        const invalidPriceAdjustment = cart.some(item => {

            return item.unit_selling_price !== item.original_price &&
                !item.price_adjustment_reason.trim();

        });

        if (invalidPriceAdjustment) {

            alert('Please provide a reason for every adjusted product price.');
            return;

        }

        const payments = [];

        for (const row of paymentRows.querySelectorAll('.payment-row')) {

            const amountInput = row.querySelector('.payment-amount');
            const amountText = amountInput.value.trim();
            const amount = Number(amountText);

            if (!amountText) continue;

            if (!Number.isFinite(amount) || amount <= 0) {

                alert('Enter a valid positive payment amount.');
                return;

            }

            payments.push({
                payment_method: row.querySelector('.payment-method').value,
                amount: amount,
                reference: row.querySelector('.payment-reference').value
            });

        }

        const prepaid = getPrepaidAmount();
        const paymentTotal = payments.reduce(
            (sum, payment) => sum + payment.amount,
            0
        );

        if (paymentTotal + prepaid > total + 0.001) {

            alert('Payments and prepaid balance cannot exceed the sale total.');
            return;

        }

        if (prepaid > 0 && !customerSelect.value) {

            alert('Select a registered customer to apply a prepaid balance.');
            return;

        }

        const remaining = total - paymentTotal - prepaid;

        if (remaining > 0.001 && !customerSelect.value) {

            alert('A walk-in sale must be fully paid. Select a registered customer to record an outstanding balance.');
            return;

        }

        // Remove previously generated fields before rebuilding.
        salesForm.querySelectorAll('.generated-sale-field')
            .forEach(field => field.remove());

        function addSaleField(name, value) {

            const input = document.createElement('input');

            input.type = 'hidden';
            input.name = name;
            input.value = value;
            input.classList.add('generated-sale-field');

            salesForm.appendChild(input);

        }

        // Add cart items exactly once.
        cart.forEach((item, index) => {

            addSaleField(
                `items[${index}][product_id]`,
                item.product_id
            );

            addSaleField(
                `items[${index}][product_unit_id]`,
                item.product_unit_id
            );

            addSaleField(
                `items[${index}][quantity]`,
                item.quantity
            );

            addSaleField(
                `items[${index}][unit_selling_price]`,
                item.unit_selling_price
            );

            addSaleField(
                `items[${index}][price_adjustment_reason]`,
                item.price_adjustment_reason
            );

        });

        // Add payment information exactly once.
        addSaleField('prepaid_amount', prepaid);

        payments.forEach((payment, index) => {

            addSaleField(
                `payments[${index}][payment_method]`,
                payment.payment_method
            );

            addSaleField(
                `payments[${index}][amount]`,
                payment.amount
            );

            addSaleField(
                `payments[${index}][reference]`,
                payment.reference
            );

        });

        submitButton.disabled = true;
        submitButton.textContent = 'Processing Sale...';

        HTMLFormElement.prototype.submit.call(salesForm);

    });

    // Initial calculations.
    updateAllTotals();

});
</script>
@endsection