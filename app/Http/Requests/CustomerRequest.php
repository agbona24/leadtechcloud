<?php

namespace App\Http\Requests;

use App\Store\Cart;
use App\Store\Catalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CustomerRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => strtolower(input_text($this->input('username'))),
            'country' => strtoupper(input_text($this->input('country'))),
        ]);

        if ($this->input('country') === 'US') {
            $this->merge(['state' => strtoupper(input_text($this->input('state')))]);
        }
    }

    public function rules(Catalog $catalog, Cart $cart): array
    {
        $countries = array_map('strval', array_keys($catalog->countries()));
        $rules = [
            'username' => ['required', 'regex:/^[a-z][a-z0-9]{3,11}$/'],
            'firstname' => ['required', 'string', 'max:60'],
            'lastname' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:120'],
            'phone' => ['required', 'regex:/^\+?[0-9][0-9 ().-]{5,24}$/'],
            'address1' => ['required', 'string', 'max:120'],
            'address2' => ['nullable', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', 'string', 'max:80', Rule::when($this->input('country') === 'US', ['regex:/^[A-Z]{2}$/'])],
            'zip' => ['required', 'string', 'max:20'],
            'country' => ['required', Rule::in($countries)],
            'is_business' => ['nullable', 'boolean'],
            'company_name' => ['nullable', 'string', 'max:120', 'required_if_accepted:is_business'],
            'vat_number' => ['nullable', 'string', 'max:30'],
            'company_owns_domains' => ['nullable', 'boolean'],
            'datacenter' => ['nullable', Rule::in(array_map('strval', array_keys($catalog->datacenters($cart->summary()['plan']))))],
            'extra' => ['nullable', 'array'],
        ];

        return $rules;
    }

    public function messages(): array
    {
        return [
            'username.regex' => 'Use 4 to 12 lowercase letters and numbers, starting with a letter.',
            'phone.regex' => 'Enter a phone number with its country code, such as +1 202 555 0100.',
            'state.regex' => 'Use the two-letter state code, such as TX.',
            'company_name.required_if_accepted' => 'Enter your company name.',
        ];
    }

    /** Check the answers some registries ask for (for example, .us purpose). */
    public function after(Cart $cart, Catalog $catalog): array
    {
        return [function (Validator $validator) use ($cart, $catalog) {
            foreach (array_values($cart->summary()['domains']) as $i => $domain) {
                foreach ($domain['attributes'] as $key => $field) {
                    $value = $this->input("extra.$i.$key");
                    $allowed = collect($field['options'] ?? [])->pluck('key')->map(fn ($k) => (string) $k);

                    if (! empty($field['required']) && blank($value)) {
                        $validator->errors()->add("extra.$i.$key", "This is required for {$domain['name']}.");
                    } elseif (filled($value) && (! is_string($value) || strlen($value) > 255 || ($allowed->isNotEmpty() && ! $allowed->contains($value)))) {
                        $validator->errors()->add("extra.$i.$key", 'Choose one of the listed answers.');
                    }
                }
            }

            if ($validator->errors()->isEmpty() && ! $catalog->usernameIsFree($this->input('username'))) {
                $validator->errors()->add('username', 'That username is taken. Try another.');
            }
        }];
    }

    /** Validated details, with registry answers keyed by domain name. */
    public function customer(Cart $cart): array
    {
        $data = $this->validated();
        $data['extra_attributes'] = [];

        foreach (array_values($cart->summary()['domains']) as $i => $domain) {
            $data['extra_attributes'][$domain['name']] = array_intersect_key((array) $this->input("extra.$i", []), $domain['attributes']);
        }
        unset($data['extra']);

        return $data;
    }
}
