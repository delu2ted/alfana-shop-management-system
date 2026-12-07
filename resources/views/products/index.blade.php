@extends('layouts.app')

@section('title', 'Products | Alfana')
@section('page_title', 'Products')
@section('page_subtitle', 'Manage your shop products, prices and stock information.')

@section('content')

<div class="page-container product-page">

    {{-- PAGE HEADING --}}
    <div class="page-heading">
        <div>
            <h1>Products</h1>
            <p>Manage your shop products, prices and stock information.</p>
        </div>

        <a href="{{ route('products.create') }}" class="primary-button">
            + Add Product
        </a>
    </div>

    @if(session('success'))
        <div class="success-message">
            {{ session('success') }}
        </div>
    @endif

    {{-- SUMMARY CARDS --}}
    <div class="product-summary-grid">

        <div class="product-summary-card">
            <span>Total Products</span>
            <strong>{{ $totalProducts }}</strong>
        </div>

        <div class="product-summary-card">
            <span>Active Products</span>
            <strong>{{ $activeProducts }}</strong>
        </div>

        <div class="product-summary-card">
            <span>Inactive Products</span>
            <strong>{{ $inactiveProducts }}</strong>
        </div>

    </div>

    {{-- SEARCH AND FILTERS --}}
    <div class="product-filter-card">

        <form method="GET"
              action="{{ route('products.index') }}"
              class="product-filter-form">

            <div class="product-search-field">
                <label for="product-search">Search Products</label>

                <input
                    type="text"
                    id="product-search"
                    name="search"
                    placeholder="Search product, SKU or barcode..."
                    value="{{ request('search') }}"
                >
            </div>

            <div>
                <label for="category-filter">Category</label>

                <select name="category_id" id="category-filter">
                    <option value="">All Categories</option>

                    @foreach($categories as $category)
                        <option
                            value="{{ $category->id }}"
                            @selected(request('category_id') == $category->id)
                        >
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status-filter">Status</label>

                <select name="status" id="status-filter">
                    <option value="">All Statuses</option>

                    <option value="active"
                        @selected(request('status') === 'active')>
                        Active
                    </option>

                    <option value="inactive"
                        @selected(request('status') === 'inactive')>
                        Inactive
                    </option>
                </select>
            </div>

            <div class="product-filter-actions">

                <button type="submit" class="primary-button">
                    Search
                </button>

                <a href="{{ route('products.index') }}" class="reset-button">
                    Reset
                </a>

            </div>

        </form>

    </div>

    {{-- PRODUCT TABLE --}}
    <div class="product-table-card">

        <div class="product-table-heading">
            <div>
                <h3>All Products</h3>
                <p>Manage your shop inventory and product information.</p>
            </div>

            <span>{{ $products->total() }} records</span>
        </div>

        <div class="table-responsive">

            <table class="product-data-table">

                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Category</th>
                        <th>Selling Price</th>
                        <th>Available Stock</th>
                        <th>Expiry Tracking</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($products as $product)

                        @php
                            $stock = (float) ($product->available_stock ?? 0);
                            $threshold = (float) $product->low_stock_threshold;
                        @endphp

                        <tr>

                            <td>
                                <div class="product-table-info">

                                    @if($product->image_path)
                                        <img
                                            src="{{ asset('storage/' . $product->image_path) }}"
                                            alt="{{ $product->name }}"
                                            class="product-thumbnail"
                                        >
                                    @else
                                        <div class="product-placeholder">
                                            {{ strtoupper(substr($product->name, 0, 1)) }}
                                        </div>
                                    @endif

                                    <strong>{{ $product->name }}</strong>

                                </div>
                            </td>

                            <td>{{ $product->sku ?: '—' }}</td>

                            <td>
                                {{ $product->category?->name ?? 'Uncategorised' }}
                            </td>

                            <td>
                                RWF {{ number_format($product->current_selling_price) }}
                            </td>

                            <td>

                                <span class="stock-badge
                                    {{ $stock <= 0
                                        ? 'stock-empty'
                                        : ($stock <= $threshold ? 'stock-low' : 'stock-normal') }}">

                                    {{ number_format($stock, 0) }}

                                </span>

                            </td>

                            <td>
                                @if($product->track_expiry)
                                    <span class="tracking-enabled">Tracked</span>
                                @else
                                    <span class="tracking-disabled">Not tracked</span>
                                @endif
                            </td>

                            <td>
                                <span class="status-badge {{ $product->is_active ? 'active' : 'inactive' }}">
                                    {{ $product->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>

                            <td>

                                <div class="table-actions">

                                    <a href="{{ route('products.edit', $product) }}">
                                        Edit
                                    </a>

                                    @if($product->is_active)

                                        <form
                                            method="POST"
                                            action="{{ route('products.destroy', $product) }}"
                                            onsubmit="return confirm('Deactivate this product?')"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="danger-link">
                                                Deactivate
                                            </button>

                                        </form>

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="empty-table">
                                <p>No products found.</p>
                                <small>Your products will appear here once added.</small>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="pagination-wrapper">
            {{ $products->links() }}
        </div>

    </div>

</div>

@endsection