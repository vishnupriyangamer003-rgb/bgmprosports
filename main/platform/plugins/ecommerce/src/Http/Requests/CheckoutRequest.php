<?php

namespace Botble\Ecommerce\Http\Requests;

use Botble\Base\Http\Requests\Concerns\HasPhoneFieldValidation;
use Botble\Base\Rules\EmailRule;
use Botble\Ecommerce\Enums\ShippingMethodEnum;
use Botble\Ecommerce\Facades\Cart;
use Botble\Ecommerce\Facades\EcommerceHelper;
use Botble\Ecommerce\Models\Address;
use Botble\Ecommerce\Models\Customer;
use Botble\Payment\Enums\PaymentMethodEnum;
use Botble\Support\Http\Requests\Request;
use Botble\Theme\Facades\Theme;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class CheckoutRequest extends Request
{
    use HasPhoneFieldValidation;

    protected function prepareForValidation(): void
    {
        $this->mergeSavedAddressData();

        $this->preparePhoneFieldForCheckout('address');

        if ($this->has('billing_address')) {
            $this->preparePhoneFieldForCheckout('billing_address');
        }

        if ($this->has('address.email') && is_string($this->input('address.email'))) {
            $address = $this->input('address', []);
            $address['email'] = strtolower(trim((string) $address['email']));
            $this->merge(['address' => $address]);
        }

        if ($this->has('billing_address.email') && is_string($this->input('billing_address.email'))) {
            $billingAddress = $this->input('billing_address', []);
            $billingAddress['email'] = strtolower(trim((string) $billingAddress['email']));
            $this->merge(['billing_address' => $billingAddress]);
        }

        if ($this->has('tax_information.company_email') && is_string($this->input('tax_information.company_email'))) {
            $taxInfo = $this->input('tax_information', []);
            $taxInfo['company_email'] = strtolower(trim((string) $taxInfo['company_email']));
            $this->merge(['tax_information' => $taxInfo]);
        }

        $taxInfo = $this->input('tax_information', []);
        if (is_array($taxInfo)) {
            foreach (['company_name', 'company_address', 'company_tax_code'] as $field) {
                if (isset($taxInfo[$field]) && is_string($taxInfo[$field])) {
                    $taxInfo[$field] = trim($taxInfo[$field]);
                }
            }
            $this->merge(['tax_information' => $taxInfo]);
        }
    }

    protected function mergeSavedAddressData(): void
    {
        if (! auth('customer')->check()) {
            return;
        }

        $addressId = $this->input('address.address_id');

        if (! $addressId || $addressId === 'new') {
            return;
        }

        $savedAddress = Address::query()
            ->where('customer_id', auth('customer')->id())
            ->find($addressId);

        if (! $savedAddress) {
            return;
        }

        $addressData = $this->input('address', []);

        if (! is_array($addressData)) {
            $addressData = [];
        }

        $fields = ['name', 'phone', 'email', 'country', 'state', 'city', 'address', 'zip_code'];

        foreach ($fields as $field) {
            if (empty($addressData[$field]) && ! empty($savedAddress->{$field})) {
                $addressData[$field] = $savedAddress->{$field};
            }
        }

        $this->merge(['address' => $addressData]);
    }

    protected function preparePhoneFieldForCheckout(string $prefix): void
    {
        $data = $this->input($prefix, []);

        if (! is_array($data)) {
            $data = [];
        }

        if ((! isset($data['phone']) || ! $data['phone']) && isset($data['phone_display']) && is_string($data['phone_display']) && $data['phone_display']) {
            $data['phone'] = $data['phone_display'];
        }

        if (isset($data['phone']) && is_string($data['phone']) && $data['phone']) {
            $cleanedPhone = preg_replace('/[^\d+]/', '', $data['phone']);
            if ($cleanedPhone) {
                $data['phone'] = $cleanedPhone;
            }
        } elseif (isset($data['phone']) && ! is_string($data['phone'])) {
            unset($data['phone']);
        }

        $this->merge([
            $prefix => $data,
        ]);
    }

    public function rules(): array
    {
        $rules = [
            'amount' => ['required', 'min:0'],
        ];

        if (Theme::termAndPrivacyPolicyUrl() && get_ecommerce_setting('show_terms_and_policy_checkbox', true)) {
            $rules['agree_terms_and_policy'] = 'required|accepted:1';
        }

        if (is_plugin_active('payment') && Cart::instance('cart')->rawTotal()) {
            $paymentMethods = Arr::where(PaymentMethodEnum::values(), function ($value) {
                return (int) get_payment_setting('status', $value) == 1;
            });

            $rules['payment_method'] = 'sometimes|' . Rule::in($paymentMethods);
        }

        $addressId = $this->input('address.address_id');

        $products = Cart::instance('cart')->products();
        if (
            ! EcommerceHelper::isDisabledPhysicalProduct()
            && EcommerceHelper::isAvailableShipping($products)
            && ! (bool) get_ecommerce_setting('disable_shipping_options', false)
        ) {
            $rules['shipping_method'] = 'required|' . Rule::in(ShippingMethodEnum::values());
            if (auth('customer')->check()) {
                $rules['address.address_id'] = 'required_without:address.name';
            }
            $rules = array_merge($rules, EcommerceHelper::getCustomerAddressValidationRules('address.'));
        }

        $billingAddressSameAsShippingAddress = false;
        if (EcommerceHelper::isBillingAddressEnabled()) {
            $isSaveOrderShippingAddress = EcommerceHelper::isSaveOrderShippingAddress($products);
            $rules['billing_address_same_as_shipping_address'] = 'nullable|' . Rule::in(['0', '1']);
            if (! $this->input('billing_address_same_as_shipping_address') || (! $isSaveOrderShippingAddress && auth('customer')->check() && ! $addressId)) {
                $rules['billing_address'] = 'array';
                $rules = array_merge($rules, EcommerceHelper::getCustomerAddressValidationRules('billing_address.'));
            } else {
                $billingAddressSameAsShippingAddress = true;
            }
        }

        if (EcommerceHelper::isDisplayTaxFieldsAtCheckoutPage()) {
            $rules = array_merge($rules, [
                'with_tax_information' => ['nullable', 'bool'],
                'tax_information' => ['array'],
                'tax_information.company_tax_code' => [
                    'bail',
                    'required_if:with_tax_information,1',
                    'nullable',
                    'string',
                    'min:3',
                    'max:20',
                    'regex:/^[A-Za-z0-9-]+$/',
                ],
                'tax_information.company_name' => [
                    'bail',
                    'required_if:with_tax_information,1',
                    'nullable',
                    'string',
                    'min:3',
                    'max:120',
                    'regex:/^(?=.*\p{L}{2,})[\p{L}\p{N}\s.,&\'\-()]+$/u',
                ],
                'tax_information.company_address' => [
                    'bail',
                    'required_if:with_tax_information,1',
                    'nullable',
                    'string',
                    'min:3',
                    'max:255',
                    'regex:/^(?=.*\p{L}{2,})[\p{L}\p{N}\s.,\-\/#\']+$/u',
                ],
                'tax_information.company_email' => [
                    'required_if:with_tax_information,1',
                    'nullable',
                    'max:60',
                    'email:rfc',
                    new EmailRule(),
                ],
            ]);
        }

        if (! auth('customer')->check()) {
            $isDigitalOnly = EcommerceHelper::countDigitalProducts($products) == $products->count();

            if ($isDigitalOnly) {
                $rules['address.name'] = ['required', 'string', 'min:3', 'max:120', 'regex:/^[\p{L}\s.\'-]+$/u'];
                $rules['address.email'] = ['required', 'email:rfc', new EmailRule(), 'max:60', 'min:6'];
            } else {
                $rules = array_merge($rules, EcommerceHelper::getCustomerAddressValidationRules('address.'));
                $rules['address.email'] = ['required', 'email:rfc', new EmailRule(), 'max:60', 'min:6'];
            }
        }

        $isCreateAccount = ! auth('customer')->check() && $this->input('create_account') == 1;
        if ($isCreateAccount) {
            $rules['password'] = ['required', 'string', 'min:6'];
            $rules['password_confirmation'] = 'required|same:password';
            $rules['address.email'] = ['required', 'email:rfc', new EmailRule(), Rule::unique((new Customer())->getTable(), 'email')];
            $rules['address.name'] = ['required', 'string', 'min:3', 'max:120', 'regex:/^[\p{L}\s.\'-]+$/u'];
        }

        $availableMandatoryFields = EcommerceHelper::getEnabledMandatoryFieldsAtCheckout();
        $mandatoryFields = array_keys(EcommerceHelper::getMandatoryFieldsAtCheckout());
        $nullableFields = array_diff($mandatoryFields, $availableMandatoryFields);
        $hiddenFields = EcommerceHelper::getHiddenFieldsAtCheckout();

        if ($hiddenFields) {
            Arr::forget($rules, array_map(fn ($value) => "address.$value", $hiddenFields));
        }

        if ($nullableFields) {
            foreach ($nullableFields as $value) {
                $key = "address.$value";

                if (! isset($rules[$key])) {
                    continue;
                }

                if (is_string($rules[$key])) {
                    $rules[$key] = str_replace('required', 'nullable', $rules[$key]);

                    continue;
                }

                if (is_array($rules[$key])) {
                    $rules[$key] = array_merge(['nullable'], array_filter($rules[$key], fn ($item) => $item !== 'required'));
                }
            }
        }

        return apply_filters(PROCESS_CHECKOUT_RULES_REQUEST_ECOMMERCE, $rules);
    }

    public function messages(): array
    {
        return apply_filters(PROCESS_CHECKOUT_MESSAGES_REQUEST_ECOMMERCE, [
            'agree_terms_and_policy.required' => trans('plugins/ecommerce::ecommerce.agree_terms_and_policy_error'),
            'agree_terms_and_policy.accepted' => trans('plugins/ecommerce::ecommerce.agree_terms_and_policy_error'),
            'address.name.regex' => __('The shipping name must only contain letters, spaces, hyphens, and dots.'),
            'billing_address.name.required' => __('Please enter billing full name.'),
            'billing_address.name.min' => __('The billing name must be at least 3 characters.'),
            'billing_address.name.regex' => __('The billing name must only contain letters, spaces, hyphens, and dots.'),
            'billing_address.email.regex' => __('The billing email format is invalid. Please enter a valid email address with a valid domain extension.'),
            'billing_address.address.required' => __('Please enter billing address.'),
            'billing_address.address.min' => __('The billing address must be at least 3 characters.'),
            'billing_address.zip_code.required' => __('Please enter billing zip/PIN code.'),
            'billing_address.zip_code.regex' => __('The billing zip/PIN code format is invalid.'),
            'tax_information.company_name.required_if' => __('Please enter the company name.'),
            'tax_information.company_name.regex' => __('Please enter a valid company name.'),
            'tax_information.company_name.min' => __('Please enter a valid company name.'),
            'tax_information.company_name.max' => __('Please enter a valid company name.'),
            'tax_information.company_address.required_if' => __('Please enter the company address.'),
            'tax_information.company_address.regex' => __('Please enter a valid company address.'),
            'tax_information.company_address.min' => __('Please enter a valid company address.'),
            'tax_information.company_address.max' => __('Please enter a valid company address.'),
            'tax_information.company_tax_code.required_if' => __('Please enter the company code.'),
            'tax_information.company_tax_code.regex' => __('Please enter a valid company code.'),
            'tax_information.company_tax_code.min' => __('Please enter a valid company code.'),
            'tax_information.company_tax_code.max' => __('Please enter a valid company code.'),
            'tax_information.company_email.required_if' => __('Please enter the company email.'),
            'tax_information.company_email.email' => __('Please enter a valid company email address.'),
            'tax_information.company_email.max' => __('Please enter a valid company email address.'),
        ]);
    }

    public function attributes(): array
    {
        return [
            'address.name' => __('Name'),
            'address.phone' => __('Phone'),
            'address.email' => __('Email'),
            'address.state' => __('State'),
            'address.city' => __('City'),
            'address.country' => __('Country'),
            'address.address' => __('Address'),
            'address.zip_code' => __('Zipcode'),
            'billing_address.name' => __('Billing Name'),
            'billing_address.phone' => __('Billing Phone'),
            'billing_address.email' => __('Billing Email'),
            'billing_address.state' => __('Billing State'),
            'billing_address.city' => __('Billing City'),
            'billing_address.country' => __('Billing Country'),
            'billing_address.address' => __('Billing Address'),
            'billing_address.zip_code' => __('Billing Zipcode / PIN Code'),
            'tax_information.company_name' => __('Company Name'),
            'tax_information.company_address' => __('Company Address'),
            'tax_information.company_tax_code' => __('Company Code'),
            'tax_information.company_email' => __('Company Email'),
        ];
    }

    public function removeRequired(array $rules, string|array $keys): array
    {
        if (! is_array($keys)) {
            $keys = [$keys];
        }

        foreach ($keys as $key) {
            if (! empty($rules[$key])) {
                $values = $rules[$key];
                if (is_string($values)) {
                    $explode = explode('|', $values);
                    if (($k = array_search('required', $explode)) !== false) {
                        unset($explode[$k]);
                    }
                    $explode[] = 'nullable';
                    $values = $explode;
                } elseif (is_array($values)) {
                    if (($k = array_search('required', $values)) !== false) {
                        unset($values[$k]);
                    }
                    $values[] = 'nullable';
                }
                $rules[$key] = $values;
            }
        }

        return $rules;
    }
}
