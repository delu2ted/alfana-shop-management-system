@extends('layouts.app')

@section('title', 'Edit Category | Alfana')

@section('page_title', 'Edit Category')

@section('page_subtitle', 'Update your product category information.')

@section('content')

<div class="form-page-container">

    <div class="form-page-header">

        <a href="{{ route('categories.index') }}" class="back-link">
            &larr; Back to Categories
        </a>

        <h1>Edit Category</h1>

        <p>Update category information.</p>

    </div>

    <div class="management-form-card">

        <form method="POST" action="{{ route('categories.update', $category) }}">

            @csrf
            @method('PUT')

            <div class="management-form-group">

                <label for="name">Category Name <span>*</span></label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name', $category->name) }}"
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
                >{{ old('description', $category->description) }}</textarea>

                @error('description')
                    <small class="field-error">{{ $message }}</small>
                @enderror

            </div>

            <div class="form-actions">

                <a href="{{ route('categories.index') }}" class="cancel-button">
                    Cancel
                </a>

                <button type="submit" class="primary-button">
                    Update Category
                </button>

            </div>

        </form>

    </div>

</div>

@endsection