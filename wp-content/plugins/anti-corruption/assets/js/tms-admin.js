/**
 * TMS Admin JavaScript
 * Handles inline status updates via AJAX
 */

(function($) {
    'use strict';

    $(document).ready(function() {

        $('select[name="sector"]').each(function() {
            var select = this;
            var form = select.form;
            var field = form ? form.querySelector('[data-tms-other-sector-field]') : null;
            var input = field ? field.querySelector('input[name="other_sector"]') : null;

            if (!field || !input) {
                return;
            }

            function updateOtherSectorField() {
                var isOther = select.value === 'other';
                field.hidden = !isOther;
                input.required = isOther;
                if (!isOther) {
                    input.value = '';
                }
            }

            $(select).on('change', updateOtherSectorField);
            updateOtherSectorField();
        });

        // Inline status save button
        $('.tms-save-inline').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();

            var id = $(this).data('id');
            var row = $('#tms-row-' + id);
            var referral = row.find('.tms-inline-referral').val();
            var investigation = row.find('.tms-inline-investigation').val();
            var btn = $(this);

            btn.prop('disabled', true).text('...');

            $.ajax({
                url: tms_admin_ajax.url,
                type: 'POST',
                data: {
                    action: 'tms_inline_status',
                    nonce: tms_admin_ajax.nonce,
                    id: id,
                    referral_status: referral,
                    investigation_status: investigation,
                },
                success: function(response) {
                    if (response.success) {
                        btn.text('ተቀምጧል').addClass('saved');
                        setTimeout(function() {
                            btn.text('አስቀምጥ').removeClass('saved').prop('disabled', false);
                        }, 2000);
                    } else {
                        btn.text('ስህተት!').prop('disabled', false);
                        setTimeout(function() {
                            btn.text('አስቀምጥ');
                        }, 2000);
                    }
                },
                error: function() {
                    btn.text('ስህተት!').prop('disabled', false);
                    setTimeout(function() {
                        btn.text('አስቀምጥ');
                    }, 2000);
                }
            });
        });

        // Auto-save on select change (with debounce)
        var saveTimeout;
        $('.tms-inline-referral, .tms-inline-investigation').on('change', function() {
            var id = $(this).data('id');
            var btn = $('.tms-save-inline[data-id="' + id + '"]');
            if (btn.length) {
                clearTimeout(saveTimeout);
                saveTimeout = setTimeout(function() {
                    btn.trigger('click');
                }, 800);
            }
        });

    });

})(jQuery);
