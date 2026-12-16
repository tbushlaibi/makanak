// booking.js - Checks availability with fetch() when the customer picks a date
// on the hall page. It asks api/availability.php which slots are taken and
// disables them in the form. It also shows the total price for the chosen slot.
// The server checks everything again (and works out the real price) on submit.

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('booking-form');
    if (!form) {
        return;     // no booking form on this page (not a customer)
    }

    const dateInput  = document.getElementById('event_date');
    const slotSelect = document.getElementById('time_slot');
    const submitBtn  = document.getElementById('booking-submit');
    const messageDiv = document.getElementById('availability-message');
    const totalText  = document.getElementById('total-price');
    const hallId     = form.dataset.hallId;
    const price      = parseFloat(form.dataset.price);        // per slot
    const multiplier = parseFloat(form.dataset.multiplier);   // for Full Day

    // Show the total price for the chosen slot under the form
    function updateTotal() {
        const slot = slotSelect.value;
        if (slot === '') {
            totalText.textContent = 'Total: choose a time slot';
        } else if (slot === 'Full Day') {
            totalText.textContent = 'Total: ' + (price * multiplier).toFixed(3) + ' BHD (full day, ' + multiplier + '\u00d7 price)';
        } else {
            totalText.textContent = 'Total: ' + price.toFixed(3) + ' BHD (' + slot.toLowerCase() + ' slot)';
        }
    }

    // Show a short message under the date field
    function showMessage(text, isError) {
        messageDiv.textContent = text;
        messageDiv.className = isError ? 'availability-error' : 'availability-ok';   // colours are in style.css
    }

    // Enable all slots and the submit button again
    function resetForm() {
        slotSelect.querySelectorAll('option').forEach(option => {
            option.disabled = false;
        });
        slotSelect.disabled = false;
        submitBtn.disabled = false;
    }

    function checkAvailability() {
        resetForm();
        const date = dateInput.value;
        if (date === '') {
            messageDiv.textContent = '';
            return;
        }

        // The date must be after today (same rule as the server).
        // dateInput.min is tomorrow's date, set by PHP.
        if (date < dateInput.min) {
            showMessage('Please choose a date after today.', true);
            submitBtn.disabled = true;
            return;
        }

        showMessage('Checking availability...', false);

        fetch('api/availability.php?hall_id=' + hallId + '&date=' + encodeURIComponent(date))
            .then(res => res.json())
            .then(result => {
                if (result.status !== 'success') {
                    showMessage(result.message || 'Could not check this date.', true);
                    return;
                }

                // The owner closed the whole day
                if (result.blocked) {
                    slotSelect.disabled = true;
                    submitBtn.disabled = true;
                    showMessage('The hall is closed on this date. Please choose another day.', true);
                    return;
                }

                // Disable the slots that are already taken
                result.taken.forEach(slot => {
                    const option = slotSelect.querySelector('option[value="' + slot + '"]');
                    if (option) {
                        option.disabled = true;
                    }
                });

                // If the chosen slot is now disabled, clear the choice
                if (slotSelect.selectedOptions[0] && slotSelect.selectedOptions[0].disabled) {
                    slotSelect.value = '';
                    updateTotal();
                }

                // The slots that are still free (Morning, Evening, Full Day)
                const free = [];
                slotSelect.querySelectorAll('option').forEach(option => {
                    if (option.value !== '' && !option.disabled) {
                        free.push(option.value);
                    }
                });

                if (free.length === 0) {
                    submitBtn.disabled = true;
                    showMessage('This date is fully booked. Please choose another day.', true);
                } else if (result.taken.length > 0) {
                    showMessage('Taken: ' + result.taken.join(', ') + '. Still free: ' + free.join(', ') + '.', false);
                } else {
                    showMessage('Morning, Evening and Full Day are all free on this date.', false);
                }
            })
            .catch(err => {
                console.error('Availability error:', err);
                showMessage('Could not check availability. You can still send the request.', true);
            });
    }

    dateInput.addEventListener('change', checkAvailability);
    slotSelect.addEventListener('change', updateTotal);
    updateTotal();

    // Check again if the page was reloaded with a date already filled in
    if (dateInput.value !== '') {
        checkAvailability();
    }
});
