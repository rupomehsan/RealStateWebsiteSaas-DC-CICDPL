<?php

namespace Modules\Management\EstateManagement\Project\Validations;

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
            'project_stage' => ['nullable', Rule::in(['upcoming', 'ongoing', 'completed'])],
            'cover_image' => 'nullable',
            'gallery' => 'nullable',
            'location' => 'nullable|string|max:150',
            'address' => 'nullable|string|max:255',
            'land_area' => 'nullable|string|max:60',
            'total_floors' => 'nullable|integer|min:0|max:1000',
            'total_units' => 'nullable|integer|min:0|max:100000',
            'handover_date' => 'nullable|date',
            'starting_price' => 'nullable|numeric|min:0|max:999999999999',
            'short_description' => 'nullable|string|max:2000',
            'description' => 'nullable|string|max:60000',
            'features' => 'nullable|string|max:5000',
            'video_link' => 'nullable|url:http,https|max:255',
            'map' => 'nullable|string|max:2000',
            'brochure' => 'nullable',
            'is_featured' => ['nullable', Rule::in(['yes', 'no'])],
            'display_order' => 'nullable|integer|min:0|max:1000',
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ];
    }
}