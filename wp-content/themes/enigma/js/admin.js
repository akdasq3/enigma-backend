(function($) {

    function validateMenuParentSelect($select) {

        var selectedValue = $select.val();

        if (!selectedValue) {
            return;
        }

        var duplicate = false;

        $('.acf-field[data-name="menu_parent_id"] select').each(function() {

            var $current = $(this);

            // Don't compare the select with itself
            if ($current[0] === $select[0]) {
                return;
            }

            if ($current.val() === selectedValue) {
                duplicate = true;
                return false;
            }
        });

        // Remove previous error
        $select.closest('.acf-field').find('.menu-parent-error').remove();

        if (duplicate) {

            $select.closest('.acf-field').append(
                '<div class="menu-parent-error" style="color:#d63638;margin-top:5px;">' +
                'This option has already been selected.' +
                '</div>'
            );

            // Reset selection
            $select.val('').trigger('change');
        }
    }

    // ACF select change
    $(document).on('change', '.acf-field[data-name="menu_parent_id"] select', function() {

        validateMenuParentSelect($(this));

    });

    function validateMenuParentCatSelect($select) {

        var selectedValue = $select.val();

        if (!selectedValue) {
            return;
        }

        var duplicate = false;

        $('.acf-field[data-name="menu_category"] select').each(function() {

            var $current = $(this);

            // Don't compare the select with itself
            if ($current[0] === $select[0]) {
                return;
            }

            if ($current.val() === selectedValue) {
                duplicate = true;
                return false;
            }
        });

        // Remove previous error
        $select.closest('.acf-field').find('.menu-parent-error').remove();

        if (duplicate) {

            $select.closest('.acf-field').append(
                '<div class="menu-parent-error" style="color:#d63638;margin-top:5px;">' +
                'This option has already been selected.' +
                '</div>'
            );

            // Reset selection
            $select.val('').trigger('change');
        }
    }

    // ACF select change
    $(document).on('change', '.acf-field[data-name="menu_category"] select', function() {

        validateMenuParentCatSelect($(this));

    });

})(jQuery);