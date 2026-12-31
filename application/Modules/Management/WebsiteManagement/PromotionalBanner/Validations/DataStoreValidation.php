<?php

namespace Modules\Management\WebsiteManagement\PromotionalBanner\Validations;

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
        return [
            'title' => 'nullable',
            'heading' => 'sometimes|required',
            'icon' => 'nullable',
            'heading_color' => 'nullable',
            'title_color' => 'nullable',
            'description' => 'nullable',
            'description_color' => 'nullable',
            'url' => 'nullable',
            'btn_text' => 'nullable',
            'btn_text_color' => 'nullable',
            'btn_bg_color' => 'nullable',
            'background_color' => 'nullable',
            'background_image' => 'nullable',
            'product_image' => 'nullable',
            'video_url' => 'nullable',
            'started_at' => 'nullable',
            'end_at' => 'nullable',
            'time_bg_color' => 'nullable',
            'time_font_color' => 'nullable',
            'place' => ['nullable', Rule::in(['page', 'popup'])],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ];
    }
}