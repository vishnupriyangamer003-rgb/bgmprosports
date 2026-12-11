<?php

namespace Botble\Marketplace\Http\Requests\Fronts;

use Botble\Marketplace\Facades\MarketplaceHelper;
use Botble\Support\Http\Requests\Request;

class CheckStoreUrlRequest extends Request
{
    public function rules(): array
    {
        return [
            'url' => MarketplaceHelper::getShopUrlValidationRules(),
        ];
    }

    public function messages(): array
    {
        return MarketplaceHelper::getShopUrlValidationMessages('url');
    }
}
