<?php

namespace Botble\Ecommerce\Http\Requests\Settings;

use Botble\Base\Facades\BaseHelper;
use Botble\Base\Rules\EmailRule;
use Botble\Base\Rules\OnOffRule;
use Botble\Ecommerce\Facades\InvoiceHelper;
use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class InvoiceSettingRequest extends Request
{
    public function rules(): array
    {
        return [
            'company_name_for_invoicing' => [
                'nullable',
                'string',
                'min:2',
                'max:120',
                'regex:/^[\p{L}\p{N}\s.,&\'\-()]+$/u',
                'regex:/^(?=.*\p{L}).*$/u',
            ],
            'company_address_for_invoicing' => [
                'nullable',
                'string',
                'min:3',
                'max:255',
                'regex:/^[\p{L}\p{N}\s.,\-\/#\']+$/u',
                'regex:/^(?=.*\p{L}).*$/u',
            ],
            'company_country_for_invoicing' => ['nullable', 'string', 'max:120'],
            'company_state_for_invoicing' => ['nullable', 'string', 'max:120'],
            'company_city_for_invoicing' => ['nullable', 'string', 'max:120'],
            'company_email_for_invoicing' => ['nullable', new EmailRule()],
            'company_phone_for_invoicing' => 'sometimes|' . BaseHelper::getPhoneValidationRule(),
            'company_tax_id_for_invoicing' => ['nullable', 'string', 'max:120'],
            'company_logo_for_invoicing' => ['nullable', 'string', 'max:255'],
            'using_custom_font_for_invoice' => $onOffRule = new OnOffRule(),
            'invoice_language_support' => ['sometimes', 'string'],
            'enable_invoice_stamp' => $onOffRule,
            'invoice_code_prefix' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-_]+$/'],
            'disable_order_invoice_until_order_confirmed' => $onOffRule,
            'invoice_font_family' => ['nullable', Rule::in(BaseHelper::getFonts())],
            'invoice_date_format' => [Rule::in(InvoiceHelper::supportedDateFormats())],
            'invoice_processing_library' => ['nullable', Rule::in(['dompdf', 'mpdf'])],
        ];
    }

    public function messages(): array
    {
        return [
            'company_name_for_invoicing.regex' => __('The company name must only contain letters, numbers, spaces, and the characters & . , \' - ( ), and cannot be numbers or symbols only.'),
            'company_address_for_invoicing.regex' => __('The company address must only contain letters, numbers, spaces, and the characters . , - / # \', and cannot be numbers or symbols only.'),
            'invoice_code_prefix.regex' => __('The invoice code prefix must only contain letters, numbers, hyphens, and underscores.'),
        ];
    }

    public function attributes(): array
    {
        return [
            'company_name_for_invoicing' => __('Company name'),
            'company_address_for_invoicing' => __('Company address'),
            'invoice_code_prefix' => __('Invoice code prefix'),
        ];
    }
}
