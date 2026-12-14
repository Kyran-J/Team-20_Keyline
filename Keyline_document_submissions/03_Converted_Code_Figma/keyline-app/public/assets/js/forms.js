/* =====================================================================
   forms.js
   ---------------------------------------------------------------------
   Small helpers that make Keyline's forms friendlier:

     1. Show / Hide buttons on password fields
     2. Password rules that tick off as you type (Create account)
     3. "Passwords match" check on the confirm field
     4. Stop forms being sent twice by double-clicking
     5. "Are you sure?" before removing something

   IMPORTANT: none of this is security. Anyone can switch JavaScript off
   or send requests without a browser, so the PHP code checks
   everything again. These helpers only make the forms nicer to use.

   How it finds things: each helper looks for a data-* attribute in the
   HTML (for example data-toggle-password). To use a helper on a new
   page, just add the same attribute to your HTML.
   ===================================================================== */

'use strict';

document.addEventListener('DOMContentLoaded', function () {
    setUpPasswordToggles();
    setUpPasswordRules();
    setUpPasswordMatch();
    setUpSubmitOnce();
    setUpConfirmations();
});

/* 1. Show / Hide password ---------------------------------------------
   HTML: <button type="button" data-toggle-password="field-password">Show</button> */
function setUpPasswordToggles() {
    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        var input = document.getElementById(button.dataset.togglePassword);
        if (!input) {
            return;
        }

        button.addEventListener('click', function () {
            var isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            button.textContent = isHidden ? 'Hide' : 'Show';
            button.setAttribute('aria-pressed', String(isHidden));
            input.focus();
        });
    });
}

/* 2. Live password rules ---------------------------------------------
   HTML: <ul data-password-rules="field-password">
           <li data-rule="length">...</li> <li data-rule="case">...</li> <li data-rule="number">...</li>
         </ul>
   These rules MUST match password_problems() in includes/auth.php.
   The minimum length is read from the input's minlength attribute,
   which PHP fills in from PASSWORD_MIN_LENGTH in config.php. */
var PASSWORD_RULES = {
    length: function (value, input) {
        var minimum = parseInt(input.getAttribute('minlength') || '12', 10);
        return value.length >= minimum;
    },
    case: function (value) { return /[a-z]/.test(value) && /[A-Z]/.test(value); },
    number: function (value) { return /[^a-zA-Z]/.test(value); }
};

function setUpPasswordRules() {
    document.querySelectorAll('[data-password-rules]').forEach(function (list) {
        var input = document.getElementById(list.dataset.passwordRules);
        if (!input) {
            return;
        }

        function update() {
            list.querySelectorAll('[data-rule]').forEach(function (item) {
                var check = PASSWORD_RULES[item.dataset.rule];
                item.classList.toggle('is-met', Boolean(check && check(input.value, input)));
            });
        }

        input.addEventListener('input', update);
        update();
    });
}

/* 3. Confirm password must match -------------------------------------
   HTML: <input data-match="field-password"> */
function setUpPasswordMatch() {
    document.querySelectorAll('[data-match]').forEach(function (confirmInput) {
        var original = document.getElementById(confirmInput.dataset.match);
        if (!original) {
            return;
        }

        function update() {
            var mismatch = confirmInput.value !== '' && confirmInput.value !== original.value;
            // setCustomValidity makes the browser show this message and block sending.
            confirmInput.setCustomValidity(mismatch ? 'The two passwords do not match.' : '');
        }

        confirmInput.addEventListener('input', update);
        original.addEventListener('input', update);
    });
}

/* 4. Submit once ------------------------------------------------------
   HTML: <form data-submit-once> ... <button data-loading-text="Saving…"> */
function setUpSubmitOnce() {
    document.querySelectorAll('form[data-submit-once]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var button = form.querySelector('button[type="submit"]');
            if (!button) {
                return;
            }
            // Wait a moment so the browser sends the form before the button is disabled.
            setTimeout(function () {
                button.disabled = true;
                if (button.dataset.loadingText) {
                    button.textContent = button.dataset.loadingText;
                }
            }, 0);
        });
    });
}

/* 5. Ask before doing something that cannot be undone -----------------
   HTML: <form data-confirm="Remove Ellie from your staff list?"> */
function setUpConfirmations() {
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
}
