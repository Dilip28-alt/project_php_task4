/**
 * Employee Onboarding Wizard - Client-Side JavaScript & jQuery Validation
 * 
 * Handles real-time validation for active step inputs, visual feedback,
 * dynamic enabling/disabling of Next/Finish buttons, and live review updates.
 */

$(document).ready(function() {

    // Cache key DOM elements
    const $form = $('#onboardingForm');
    const $btnNext = $('#btn-next');
    const $btnFinish = $('#btn-finish');
    const activeStep = parseInt($form.data('step'), 10);

    // Track touched fields to only show invalid styles after user interacts
    const touchedFields = new Set();

    /**
     * Regex Patterns
     */
    const patterns = {
        email: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
        phone: /^[0-9\-\+\s\(\)]{7,20}$/,
        number: /^\d+(\.\d{1,2})?$/
    };

    /**
     * Validate individual field and update UI status
     */
    function validateField($input, isTouched = true) {
        const id = $input.attr('id');
        const value = $.trim($input.val());
        let isValid = true;

        if (isTouched) {
            touchedFields.add(id);
        }

        switch (id) {
            // STEP 1 FIELDS
            case 'full_name':
                isValid = value.length >= 2;
                break;
            case 'email':
                isValid = patterns.email.test(value);
                break;
            case 'phone':
                isValid = patterns.phone.test(value);
                break;
            case 'address':
                isValid = value.length >= 5;
                break;

            // STEP 2 FIELDS
            case 'bank_account_no':
                isValid = value.length >= 5;
                break;
            case 'bank_name':
                isValid = value.length >= 2;
                break;
            case 'salary':
                isValid = patterns.number.test(value) && parseFloat(value) > 0;
                break;

            // STEP 3 FIELDS
            case 'tax_id':
                isValid = value.length >= 3;
                // Live update Step 3 review section
                $('#review-tax-id').text(value || 'Not provided');
                break;

            default:
                isValid = true;
        }

        // Apply Bootstrap visual validation styles if field was touched
        if (touchedFields.has(id)) {
            if (isValid) {
                $input.addClass('is-valid').removeClass('is-invalid');
            } else {
                $input.addClass('is-invalid').removeClass('is-valid');
            }
        }

        return isValid;
    }

    /**
     * Validate all fields in the currently active step
     */
    function validateActiveStep() {
        let isStepValid = true;

        if (activeStep === 1) {
            const isNameValid = validateField($('#full_name'), false);
            const isEmailValid = validateField($('#email'), false);
            const isPhoneValid = validateField($('#phone'), false);
            const isAddressValid = validateField($('#address'), false);

            isStepValid = isNameValid && isEmailValid && isPhoneValid && isAddressValid;
            $btnNext.prop('disabled', !isStepValid);

        } else if (activeStep === 2) {
            const isBankAccValid = validateField($('#bank_account_no'), false);
            const isBankNameValid = validateField($('#bank_name'), false);
            const isSalaryValid = validateField($('#salary'), false);

            isStepValid = isBankAccValid && isBankNameValid && isSalaryValid;
            $btnNext.prop('disabled', !isStepValid);

        } else if (activeStep === 3) {
            const isTaxIdValid = validateField($('#tax_id'), false);

            isStepValid = isTaxIdValid;
            $btnFinish.prop('disabled', !isStepValid);
        }

        return isStepValid;
    }

    // Attach real-time input event handlers
    $form.find('input, textarea').on('input change blur keyup', function() {
        validateField($(this), true);
        validateActiveStep();
    });

    // Run initial validation check on page load (handles pre-filled session values)
    $form.find('input, textarea').each(function() {
        if ($.trim($(this).val()) !== '') {
            validateField($(this), true);
        }
    });

    validateActiveStep();
});
