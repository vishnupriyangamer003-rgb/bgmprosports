var SHOP_URL_REGEX = /^(?=.{3,50}$)(?=.*[A-Za-z])[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*$/
    var shopUrlRequestToken = 0
    var autoFilling = false

    function slugify(value) {
        return (value || '')
            .toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '')
            .trim()
            .replace(/[\s-]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 50)
    }

    function getReservedList($input) {
        var raw = $input.data('reserved') || ''

        return String(raw)
            .split(',')
            .map(function (value) {
                return value.trim().toLowerCase()
            })
            .filter(Boolean)
    }

    function clearShopUrlFeedback($input) {
        $input.removeClass('is-invalid is-valid')
        $input.closest('.shop-url-wrapper').find('.shop-url-format-feedback').remove()
        $('.shop-url-status').text('').removeClass('text-success text-danger')
    }

    function showShopUrlError($input, message) {
        clearShopUrlFeedback($input)
        $input.addClass('is-invalid')
        $input
            .closest('.shop-url-wrapper')
            .append('<div class="invalid-feedback shop-url-format-feedback" style="display: block">' + message + '</div>')
    }

    function updateShopUrlCharCounter($input) {
        var counter = $input.closest('.shop-url-wrapper').find('.shop-url-char-counter')

        if (counter.length) {
            counter.text($input.val().length + '/50')
        }
    }

    // Format validation only — does not touch the server. Returns true when the
    // value is well-formed and not a reserved word, false otherwise.
    function validateShopUrlFormat($input) {
        var value = $input.val() || ''

        updateShopUrlCharCounter($input)

        if (!value.trim()) {
            showShopUrlError($input, $input.data('msg-required') || 'Shop URL is required.')

            return false
        }

        if (!SHOP_URL_REGEX.test(value)) {
            showShopUrlError(
                $input,
                $input.data('msg-invalid') ||
                    'Shop URL must be 3-50 characters, contain at least one letter, and use only letters, numbers, and single hyphens (no leading, trailing, or repeated hyphens).',
            )

            return false
        }

        if (getReservedList($input).indexOf(value.toLowerCase()) !== -1) {
            showShopUrlError($input, $input.data('msg-reserved') || 'This Shop URL is reserved. Please choose another.')

            return false
        }

        clearShopUrlFeedback($input)

        return true
    }

    function checkShopUrlAvailability($input) {
        var form = $input.closest('form')
        var url = $input.val()
        var slug = form.find('[data-slug-value]')
        var token = ++shopUrlRequestToken

        $.ajax({
            url: $input.data('url'),
            type: 'POST',
            data: {
                url: url,
                reference_id: form.find('input[name="reference_id"]').val(),
                _token: form.find('input[name="_token"]').val() || $('meta[name="csrf-token"]').attr('content'),
            },
            beforeSend: function () {
                form.find('button[type=submit]').prop('disabled', true)
            },
            success: function (response) {
                // The field has changed since this request was sent: its format may now be
                // invalid, so leave whatever validateShopUrlFormat() already rendered alone.
                if ($input.val() !== url) {
                    return
                }

                // A newer request has already started: this response is stale, ignore it.
                if (token !== shopUrlRequestToken) {
                    return
                }

                if (response.error) {
                    $input.addClass('is-invalid').removeClass('is-valid')
                    $('.shop-url-status').removeClass('text-success').addClass('text-danger').text(response.message)
                } else {
                    $input.removeClass('is-invalid').addClass('is-valid')
                    $('.shop-url-status').removeClass('text-danger').addClass('text-success').text(response.message)
                    form.find('button[type=submit]').prop('disabled', false)
                }

                if (response.data && response.data.slug && slug.length) {
                    slug.html(slug.data('base-url') + '/<strong>' + response.data.slug.substring(0, 50).toLowerCase() + '</strong>')
                }
            },
            complete: function () {
                if (token === shopUrlRequestToken) {
                    form.find('button[type=submit]').prop('disabled', false)
                }
            },
        })
    }

    function handleShopUrlInput($input) {
        if (validateShopUrlFormat($input)) {
            checkShopUrlAvailability($input)
        }
    }

    $(function () {
        var vendorFields = 'input[name="shop_name"], input[name="shop_url"], input[name="shop_phone"], input[name="shop_phone_display"]'

        // Switching back to "customer": clear + disable vendor-only data so it is not submitted.
        function syncVendorFields(form) {
            var checked = form.find('input[name="is_vendor"]:checked').val()
            var wrapper = form.find('[data-bb-toggle="vendor-info"]')

            if (checked == 1) {
                wrapper.find(vendorFields).prop('disabled', false)
            } else {
                wrapper.find(vendorFields).val('').prop('disabled', true).removeClass('is-valid is-invalid')
                wrapper.find('.shop-url-status').text('')
                wrapper.find('.shop-url-format-feedback').remove()
            }
        }

        $(document).on('change click', 'input[name="is_vendor"]', function () {
            syncVendorFields($(this).closest('form'))
        })
        $('input[name="is_vendor"]').first().closest('form').each(function () {
            syncVendorFields($(this))
        })

        // Shop Name -> Shop URL auto-suggest, only until the seller manually
        // edits the Shop URL field themselves.
        $(document).on('input', 'input[name="shop_name"]', function () {
            var $shopUrl = $(this).closest('form').find('input[name="shop_url"]')

            if (!$shopUrl.length || $shopUrl.data('manually-edited')) {
                return
            }

            autoFilling = true
            $shopUrl.val(slugify(this.value))
            autoFilling = false

            validateShopUrlFormat($shopUrl)
        })

        $(document).on('input', 'input[name="shop_url"]', function () {
            if (!autoFilling) {
                $(this).data('manually-edited', true)
            }

            // Keep stored input clean (lower-cased, disallowed characters stripped)
            // while leaving format feedback (length/reserved/etc.) to validation.
            var filtered = this.value.toLowerCase().replace(/[^a-z0-9-]/g, '')

            if (filtered !== this.value) {
                this.value = filtered
            }

            validateShopUrlFormat($(this))
        })

        $(document).on('blur change', 'input[name="shop_url"]', function () {
            handleShopUrlInput($(this))
        })

        $(document).on('click', '.js-regenerate-shop-url', function (e) {
            e.preventDefault()

            var $button = $(this)
            var form = $button.closest('form')
            var $shopUrl = form.find('input[name="shop_url"]')
            var $shopName = form.find('input[name="shop_name"]')

            $shopUrl.data('manually-edited', false)

            autoFilling = true
            $shopUrl.val(slugify($shopName.val()))
            autoFilling = false

            handleShopUrlInput($shopUrl)
        })

        // Phone inputs: digits only, capped (10 for +1 / +91, otherwise 15).
        $(document).on('input', '.js-phone-number-mask[data-country-code-selection="true"]', function () {
            var dial = $(this).closest('.iti').find('.iti__selected-dial-code').text().trim()
            var max = dial === '+1' || dial === '+91' ? 10 : 15
            var v = this.value.replace(/\D/g, '').slice(0, max)

            if (v !== this.value) {
                this.value = v
            }
        })
    })

$(() => {
    $(document).on('click', 'input[name=is_vendor]', (e) => {
        const currentTarget = $(e.currentTarget)

        if (currentTarget.val() == 1) {
            $('[data-bb-toggle="vendor-info"]').slideDown()
        } else {
            $('[data-bb-toggle="vendor-info"]').slideUp()
            currentTarget.closest('form').find('button[type=submit]').prop('disabled', false)
        }
    })

    if ($('.become-vendor-form').length) {
        let certificateDropzone = null
        let governmentIdDropzone = null

        if ($('#certificate-dropzone').length) {
            certificateDropzone = new Dropzone('#certificate-dropzone', {
                url: '#',
                autoProcessQueue: false,
                paramName: 'certificate_file',
                maxFiles: 1,
                acceptedFiles: '.pdf,.jpg,.jpeg,.png,.webp',
                addRemoveLinks: true,
                dictDefaultMessage: $('#certificate-dropzone').data('placeholder'),
                maxfilesexceeded: function (file) {
                    this.removeFile(file)
                },
            })
        }

        if ($('#government-id-dropzone').length) {
            governmentIdDropzone = new Dropzone('#government-id-dropzone', {
                url: '#',
                autoProcessQueue: false,
                paramName: 'government_id_file',
                maxFiles: 1,
                acceptedFiles: '.pdf,.jpg,.jpeg,.png,.webp',
                addRemoveLinks: true,
                dictDefaultMessage: $('#government-id-dropzone').data('placeholder'),
                maxfilesexceeded: function (file) {
                    this.removeFile(file)
                },
            })
        }

        $('form.become-vendor-form').on('submit', function (e) {
            e.preventDefault()

            const form = $(e.currentTarget)
            const $shopUrl = form.find('input[name="shop_url"]')

            if ($shopUrl.length && (!validateShopUrlFormat($shopUrl) || $shopUrl.hasClass('is-invalid'))) {
                $shopUrl.trigger('focus')

                return
            }

            const formData = new FormData(form.get(0))

            if (certificateDropzone && certificateDropzone.getQueuedFiles().length > 0) {
                formData.append('certificate_file', certificateDropzone.getQueuedFiles()[0])
            }

            if (governmentIdDropzone && governmentIdDropzone.getQueuedFiles().length > 0) {
                formData.append('government_id_file', governmentIdDropzone.getQueuedFiles()[0])
            }

            $.ajax({
                url: form.prop('action'),
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function ({ data }) {
                    if (data?.redirect_url) {
                        window.location.href = data.redirect_url
                    }
                },
                error: function (response) {
                    const { errors } = response.responseJSON

                    form.find('input').removeClass('is-invalid').removeClass('is-valid')
                    form.find('.invalid-feedback').remove()

                    if (errors) {
                        Object.keys(errors).forEach((key) => {
                            const input = form.find(`input[name="${key}"]`)
                            const error = errors[key]

                            if (['certificate_file', 'government_id_file'].includes(key)) {
                                const wrapper = form.find(`[data-field-name="${key}"]`)
                                wrapper.find('.invalid-feedback').remove()
                                wrapper.append(`<div class="invalid-feedback" style="display: block">${error}</div>`)
                            } else {
                                input.addClass('is-invalid').removeClass('is-valid')
                                if (!input.is(':checkbox')) {
                                    input.parent().append(`<div class="invalid-feedback">${error}</div>`)
                                }
                            }
                        })
                    }
                },
            })
        })
    }
})
