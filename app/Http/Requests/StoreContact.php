<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreContact extends FormRequest
{
    protected $redirect = '/#contact';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:100', 'not_regex:/[[:cntrl:]]/'],
            'email' => ['bail', 'required', 'string', 'max:254', 'not_regex:/[[:cntrl:]]/', 'email:rfc'],
            'message' => ['bail', 'required', 'string', 'min:10', 'max:4000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/'],
            'website' => ['prohibited'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $started = $this->session()->get('contact_started');
            if (! is_int($started) || now()->timestamp - $started < 3) {
                $validator->errors()->add('form', 'Please review your message and submit again.');
            }
        }];
    }
}
