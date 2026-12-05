<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Category | Alfana</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="dashboard-page">

<div class="form-page-container">

    <div class="form-page-header">

        <a href="{{ route('categories.index') }}" class="back-link">
            ← Back to Categories
        </a>

        <h1>Add New Category</h1>

        <p>Create a category to organise your shop products.</p>

    </div>


    <div class="management-form-card">

        <form method="POST" action="{{ route('categories.store') }}">

            @csrf

            <div class="management-form-group">

                <label for="name">Category Name <span>*</span></label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    placeholder="e.g. Beverages"
                    required
                >

                @error('name')
                    <small class="field-error">{{ $message }}</small>
                @enderror

            </div>


            <div class="management-form-group">

                <label for="description">Description</label>

                <textarea
                    id="description"
                    name="description"
                    rows="5"
                    placeholder="Describe this category..."
                >{{ old('description') }}</textarea>

                @error('description')
                    <small class="field-error">{{ $message }}</small>
                @enderror

            </div>


            <div class="form-actions">

                <a href="{{ route('categories.index') }}" class="cancel-button">
                    Cancel
                </a>

                <button type="submit" class="primary-button">
                    Save Category
                </button>

            </div>

        </form>

    </div>

</div>

</body>
</html>