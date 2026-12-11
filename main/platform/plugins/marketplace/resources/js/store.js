$(() => {
    const SHOP_URL_REGEX = /^(?=.{3,50}$)(?=.*[A-Za-z])[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*$/
    let shopUrlRequestToken = 0
    let autoFilling = false

    const slugify = (value) => {
        return (value || '')
            .toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '')
            .trim()
            .replace(/[\s-]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 50)
    }

    const getReservedList = ($input) => {
        return String($input.data('reserved') || '')
            .split(',')
            .map((value) => value.trim().toLowerCase())
            .filter(Boolean)
    }

    const clearShopUrlFeedback = ($input) => {
        $input.removeClass('is-invalid is-valid')
        $input.closest('.shop-url-wrapper').find('.shop-url-format-feedback').remove()
        $input.closest('form').find('.form-label-description').text('').removeClass('text-success text-danger')
    }

    const showShopUrlError = ($input, message) => {
        clearShopUrlFeedback($input)
        $input.addClass('is-invalid')
        $input
            .closest('.shop-url-wrapper')
            .append(`<div class="invalid-feedback shop-url-format-feedback" style="display: block">${message}</div>`)
    }

    const updateShopUrlCharCounter = ($input) => {
        const counter = $input.closest('.shop-url-wrapper').find('.shop-url-char-counter')

        if (counter.length) {
            counter.text(`${$input.val().length}/50`)
        }
    }

    const validateShopUrlFormat = ($input) => {
        const value = $input.val() || ''

        updateShopUrlCharCounter($input)

        if (!value.trim()) {
            showShopUrlError($input, 'Shop URL is required.')

            return false
        }

        if (!SHOP_URL_REGEX.test(value)) {
            showShopUrlError(
                $input,
                'Shop URL must be 3-50 characters, contain at least one letter, and use only letters, numbers, and single hyphens (no leading, trailing, or repeated hyphens).',
            )

            return false
        }

        if (getReservedList($input).indexOf(value.toLowerCase()) !== -1) {
            showShopUrlError($input, 'This Shop URL is reserved. Please choose another.')

            return false
        }

        clearShopUrlFeedback($input)

        return true
    }

    $(document)
        .on('input', 'input[name="name"]', function () {
            const $shopName = $(this)
            const $shopUrl = $shopName.closest('form').find('#shop-url')

            if (!$shopUrl.length || $shopUrl.data('isNewStore') !== 1 || $shopUrl.data('manually-edited')) {
                return
            }

            autoFilling = true
            $shopUrl.val(slugify(this.value))
            autoFilling = false

            validateShopUrlFormat($shopUrl)
        })

        .on('keyup', '#shop-url', function () {
            const $input = $(this)
            const displayURL = $input.closest('.shop-url-wrapper').find('small')

            if (!autoFilling) {
                $input.data('manually-edited', true)
            }

            displayURL.html(`${displayURL.data('base-url')}/<strong>${this.value.toLowerCase()}</strong>`)

            validateShopUrlFormat($input)
        })

        .on('change', '#shop-url', function () {
            const $input = $(this)
            const $form = $input.closest('form')
            const $button = $form.find('button[type=submit]')
            const $urlStatus = $form.find('.form-label-description')

            if (!validateShopUrlFormat($input)) {
                $button.addClass('btn-disabled').prop('disabled', true)

                return
            }

            const token = ++shopUrlRequestToken
            const requestedValue = $input.val()

            $button.addClass('btn-disabled').prop('disabled', true)

            $httpClient
                .make()
                .withLoading($form.find('.shop-url-wrapper'))
                .post($input.data('url'), {
                    url: requestedValue,
                    reference_id: $form.find('input[name=reference_id]').val(),
                })
                .then(({ data }) => {
                    // The field has changed since this request was sent: its format may now
                    // be invalid, so leave whatever validateShopUrlFormat() already rendered alone.
                    if ($input.val() !== requestedValue) {
                        return
                    }

                    if (token !== shopUrlRequestToken) {
                        return
                    }

                    if (data.error) {
                        $input.addClass('is-invalid').removeClass('is-valid')
                        $urlStatus.removeClass('text-success').addClass('text-danger').text(data.message)
                    } else {
                        $input.removeClass('is-invalid').addClass('is-valid')
                        $urlStatus.removeClass('text-danger').addClass('text-success').text(data.message)
                        $button.prop('disabled', false).removeClass('btn-disabled')
                    }
                })
        })
})
