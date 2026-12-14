<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCustomerRequest extends FormRequest
{
    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Vui lòng nhập :attribute.',
            'string' => ':Attribute phải là văn bản.',
            'max' => ':Attribute không được vượt quá :max ký tự.',
            'unique' => ':Attribute đã được sử dụng.',
            'in' => ':Attribute không hợp lệ.',
            'email' => ':Attribute không hợp lệ.',
            'url' => ':Attribute phải là địa chỉ http hoặc https hợp lệ.',
            'regex' => ':Attribute không đúng định dạng.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'code' => 'mã khách hàng',
            'name' => 'tên khách hàng',
            'type' => 'loại khách hàng',
            'company_name' => 'tên doanh nghiệp',
            'contact_name' => 'người đại diện',
            'phone' => 'số điện thoại',
            'email' => 'email',
            'address' => 'địa chỉ',
            'tax_number' => 'mã số thuế',
            'website' => 'website',
            'notes' => 'ghi chú',
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->isMethod('POST')
            ? ($this->user()?->can('create', Customer::class) ?? false)
            : ($this->user()?->can('update', $this->route('customer')) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:80', Rule::unique('customers', 'code')->ignore($this->route('customer'))],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['INDIVIDUAL', 'COMPANY'])],
            'company_name' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+(). -]+$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'tax_number' => ['nullable', 'string', 'max:32', 'regex:/^[0-9-]+$/'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
