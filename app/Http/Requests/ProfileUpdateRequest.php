<?php

namespace App\Http\Requests;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $address = [
            'address_line1' => ['nullable', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'postcode' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
        ];

        // The address form must not be able to change account details.
        if ($this->input('_form') === 'address') {
            return $address;
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'nullable', 'string', 'min:3', 'max:30',
                'regex:/^[a-z0-9][a-z0-9-]+[a-z0-9]$/',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'bio' => ['nullable', 'string', 'max:500'],
            'profile_is_public' => ['boolean', function (string $attribute, mixed $value, Closure $fail) {
                if (filter_var($value, FILTER_VALIDATE_BOOLEAN) && ! $this->filled('username')) {
                    $fail('You must set a username before making your profile public.');
                }
            }],
            ...$address,
        ];
    }
}
