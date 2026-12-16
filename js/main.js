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
                    error = field.title || 'Wrong format.';   // the title says what is expected
                } else if (field.dataset.match) {
                    const other = document.getElementById(field.dataset.match);
                    if (other && other.value !== field.value) {
                        error = 'Passwords do not match.';
                    }
                } else if (field.type === 'number' && field.value !== '' &&
                           ((field.min !== '' && Number(field.value) < Number(field.min)) ||
                            (field.max !== '' && Number(field.value) > Number(field.max)))) {
                    error = 'Must be between ' + (field.min || '0') + ' and ' + (field.max || 'any') + '.';
                } else if (field.type === 'file' && field.dataset.maxSize && field.files.length > 0 &&
                           field.files[0].size > Number(field.dataset.maxSize)) {
                    error = 'The file is too big (max ' + Math.round(field.dataset.maxSize / 1024 / 1024) + ' MB).';
                } else if (field.maxLength > 0 && field.value.length > field.maxLength) {
                    error = 'Must be at most ' + field.maxLength + ' characters.';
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

            // Checkbox groups where at least one box must be ticked
            form.querySelectorAll('[data-required-group]').forEach(group => {
                if (group.querySelectorAll('input:checked').length === 0) {
                    valid = false;
                    const msg = document.createElement('div');
                    msg.className = 'error-text';
                    msg.textContent = 'Please tick at least one.';
                    group.insertAdjacentElement('afterend', msg);
                }
            });

            if (!valid) {
                e.preventDefault();   // stop the form from being sent
            }
        });
    });
});

// Menu button on small screens: shows or hides the navigation links
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('menu-toggle');
    const header = document.getElementById('site-header');
    if (toggle && header) {
        toggle.addEventListener('click', () => {
            const open = header.classList.toggle('nav-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }
});

// Facilities dropdown on the home page: show how many boxes are ticked,
// e.g. "Facilities (2)", and close the panel when the user clicks outside it
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('details.dropdown').forEach(dropdown => {
        const summary = dropdown.querySelector('summary');

        dropdown.addEventListener('change', () => {
            const ticked = dropdown.querySelectorAll('input:checked').length;
            summary.firstChild.textContent = 'Facilities' + (ticked > 0 ? ' (' + ticked + ')' : '') + ' ';
        });

        document.addEventListener('click', (e) => {
            if (dropdown.open && !dropdown.contains(e.target)) {
                dropdown.open = false;
            }
        });
    });
});
