<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'exists:categories,id'],

            'name' => ['required', 'string', 'max:255'],

            'sku' => ['nullable', 'string', 'max:100', 'unique:products,sku'],

            'barcode' => ['nullable', 'string', 'max:100', 'unique:products,barcode'],

            'description' => ['nullable', 'string', 'max:2000'],

            'image' => ['nullable', 'image', 'max:2048'],

            'track_expiry' => ['nullable', 'boolean'],

            'low_stock_threshold' => ['required', 'numeric', 'min:0'],

            'units' => ['required', 'array', 'min:1'],

            'units.*.unit_name' => ['required', 'string', 'max:100'],

            'units.*.conversion_factor' => ['required', 'numeric', 'gt:0'],

            'units.*.selling_price' => ['nullable', 'numeric', 'min:0'],

            'units.*.is_base_unit' => ['nullable', 'boolean'],

            'units.*.is_purchase_unit' => ['nullable', 'boolean'],

            'units.*.is_sale_unit' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator($validator): void
{
    $validator->after(function ($validator) {
        $units = collect($this->input('units', []));

        // Exactly one base unit.
        if ($units->filter(
            fn ($unit) => !empty($unit['is_base_unit'])
        )->count() !== 1) {
            $validator->errors()->add(
                'units',
                'A product must have exactly one base unit.'
            );
        }

        // At least one purchase unit.
        if (!$units->contains(
            fn ($unit) => !empty($unit['is_purchase_unit'])
        )) {
            $validator->errors()->add(
                'units',
                'A product must have at least one purchase unit.'
            );
        }

        // At least one selling unit.
        if (!$units->contains(
            fn ($unit) => !empty($unit['is_sale_unit'])
        )) {
            $validator->errors()->add(
                'units',
                'A product must have at least one selling unit.'
            );
        }

        // Base unit conversion factor must equal 1.
        foreach ($units as $index => $unit) {
            if (
                !empty($unit['is_base_unit']) &&
                (float) ($unit['conversion_factor'] ?? 0) !== 1.0
            ) {
                $validator->errors()->add(
                    "units.$index.conversion_factor",
                    'The base unit must have a conversion factor of 1.'
                );
            }
        }
    });
}
}