<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Models\ProductUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'purchase_date' => [
                'required',
                'date',
            ],

            'wholesaler_name' => [
                'nullable',
                'string',
                'max:255',
            ],

            'receipt_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'receipt_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'actual_amount_paid' => [
                'required',
                'numeric',
                'min:0',
            ],

            'payment_method' => [
                'required',
                'in:cash,momo',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*.product_id' => [
                'required',
                'integer',
                'exists:products,id',
            ],

            'items.*.product_unit_id' => [
                'required',
                'integer',
                'exists:product_units,id',
            ],

            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'items.*.unit_cost' => [
                'required',
                'numeric',
                'gte:0',
            ],

            'items.*.batch_number' => [
                'nullable',
                'string',
                'max:255',
            ],

            'items.*.expiry_date' => [
                'nullable',
                'date',
                'after_or_equal:purchase_date',
            ],

            'receipt_files' => [
                'nullable',
                'array',
                'max:10',
            ],

            'receipt_files.*' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:10240',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            foreach ($this->input('items', []) as $index => $item) {
                $product = Product::find($item['product_id'] ?? null);

                $unit = ProductUnit::find($item['product_unit_id'] ?? null);

                if (!$product || !$unit) {
                    continue;
                }

                if (!$product->is_active) {
                    $validator->errors()->add(
                        "items.$index.product_id",
                        'This product is inactive.'
                    );
                }

                if (
                    $unit->product_id != $product->id ||
                    !$unit->is_active ||
                    !$unit->is_purchase_unit
                ) {
                    $validator->errors()->add(
                        "items.$index.product_unit_id",
                        'Select an active purchase unit belonging to this product.'
                    );
                }

                if (
                    $product->track_expiry &&
                    empty($item['expiry_date'])
                ) {
                    $validator->errors()->add(
                        "items.$index.expiry_date",
                        'An expiry date is required for this product.'
                    );
                }
            }
        });
    }
}