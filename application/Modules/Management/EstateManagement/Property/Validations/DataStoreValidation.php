<?php

namespace Modules\Management\EstateManagement\Property\Validations;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class DataStoreValidation extends FormRequest
{
    /**
     * Determine if the  is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }
    /**
     * validateError to make this request.
     */
    public function validateError($data)
    {
        $errorPayload =  $data->getMessages();
        return response(['status' => 'validation_error', 'errors' => $errorPayload], 422);
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException($this->validateError($validator->errors()));
        if ($this->wantsJson() || $this->ajax()) {
            throw new HttpResponseException($this->validateError($validator->errors()));
        }
        parent::failedValidation($validator);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        // An edit may send only some fields; a new row needs these
        $needed = $this->route('slug') ? 'sometimes|required|' : 'required|';

        return [
            'title' => $needed . 'string|max:200',
            'property_type_id' => ['nullable', 'integer', Rule::exists('property_types', 'id')->where('tenant_id', tenant()?->id)],
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')->where('tenant_id', tenant()?->id)],
            'agent_id' => ['nullable', 'integer', Rule::exists('agents', 'id')->where('tenant_id', tenant()?->id)],
            'purpose' => ['nullable', Rule::in(['sale', 'rent'])],
            'availability' => ['nullable', Rule::in(['available', 'booked', 'sold', 'rented'])],
            'price' => 'nullable|numeric|min:0|max:999999999999',
            'price_note' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:150',
            'address' => 'nullable|string|max:255',
            'size_sqft' => 'nullable|numeric|min:0|max:999999999999',
            'land_size' => 'nullable|string|max:60',
            'bedrooms' => 'nullable|integer|min:0|max:1000',
            'bathrooms' => 'nullable|integer|min:0|max:1000',
            'balconies' => 'nullable|integer|min:0|max:1000',
            'floor_no' => 'nullable|string|max:30',
            'parking' => 'nullable|integer|min:0|max:1000',
            'facing' => 'nullable|string|max:40',
            'cover_image' => 'nullable',
            'gallery' => 'nullable',
            'short_description' => 'nullable|string|max:2000',
            'description' => 'nullable|string|max:60000',
            'features' => 'nullable|string|max:5000',
            'video_link' => 'nullable|url:http,https|max:255',
            'map' => 'nullable|string|max:2000',
            'is_featured' => ['nullable', Rule::in(['yes', 'no'])],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ];
    }
}