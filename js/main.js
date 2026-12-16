// main.js - Client-side form validation
// Any form with class="validate-form" is checked before it is sent.
// PHP checks everything again on the server, this is only for a faster response.

document.addEventListener('DOMContentLoaded', () => {
    const forms = document.querySelectorAll('.validate-form');

    forms.forEach(form => {
        form.addEventListener('submit', (e) => {
            let valid = true;

            // Remove old error messages
            form.querySelectorAll('.error-text').forEach(el => el.remove());
            form.querySelectorAll('.field-error').forEach(el => el.classList.remove('field-error'));

            form.querySelectorAll('input, select, textarea').forEach(field => {
                let error = '';

                if (field.required && field.value.trim() === '') {
                    error = 'This field is required.';
                } else if (field.type === 'email' && field.value && !/^\S+@\S+\.\S+$/.test(field.value)) {
                    error = 'Please enter a valid email.';
                } else if (field.minLength > 0 && field.value.length < field.minLength) {
                    error = 'Must be at least ' + field.minLength + ' characters.';
                } else if (field.pattern && field.value && !new RegExp('^' + field.pattern + '$').test(field.value)) {
                    error = 'Wrong format.';
                } else if (field.dataset.match) {
                    const other = document.getElementById(field.dataset.match);
                    if (other && other.value !== field.value) {
                        error = 'Passwords do not match.';
                    }
                }

                if (error) {
                    valid = false;
                    field.classList.add('field-error');
                    const msg = document.createElement('div');
                    msg.className = 'error-text';
                    msg.textContent = error;
                    field.insertAdjacentElement('afterend', msg);
                }
            });

            if (!valid) {
                e.preventDefault();   // stop the form from being sent
            }
        });
    });
});
