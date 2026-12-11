<?php

namespace Botble\Marketplace\Http\Requests;

use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Facades\BaseHelper;
use Botble\Base\Rules\EmailRule;
use Botble\Base\Rules\MediaImageRule;
use Botble\Base\Rules\OnOffRule;
use Botble\Marketplace\Facades\MarketplaceHelper;
use Botble\Marketplace\Models\Store;
use Botble\Slug\Facades\SlugHelper;
use Botble\Support\Http\Requests\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreRequest extends Request
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'max:250', 'min:2'],
            'email' => [
                'required',
                new EmailRule(),
                Rule::unique((new Store())->getTable(), 'email')
                    ->ignore($this->route('store.id')),
            ],
            'phone' => 'required|' . BaseHelper::getPhoneValidationRule(),
            'slug' => Rule::when(
                $this->slugChanged(),
                fn () => MarketplaceHelper::getShopUrlValidationRules(),
                fn () => ['required', 'string']
            ),
            'customer_id' => ['required', 'string', 'exists:ec_customers,id'],
            'description' => ['nullable', 'max:400', 'string'],
            'status' => Rule::in(BaseStatusEnum::values()),
            'company' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:255'],
            'zip_code' => ['nullable', ...BaseHelper::getZipcodeValidationRule(true)],
            'logo' => ['nullable', 'string', new MediaImageRule()],
            'logo_square' => ['nullable', 'string', new MediaImageRule()],
            'cover_image' => ['nullable', 'string', new MediaImageRule()],
            'vacation_mode' => [new OnOffRule()],
            'vacation_message' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return MarketplaceHelper::getShopUrlValidationMessages('slug');
    }

    protected function getStoreId(): int|string|null
    {
        return $this->route('store.id');
    }

    protected function slugChanged(): bool
    {
        $storeId = $this->getStoreId();

        if (! $storeId) {
            return true;
        }

        $currentSlug = SlugHelper::getSlug(null, SlugHelper::getPrefix(Store::class), Store::class, $storeId)?->key;

        if ($currentSlug === null) {
            return true;
        }

        return Str::lower((string) $this->input('slug')) !== Str::lower($currentSlug);
    }
}
