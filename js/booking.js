// booking.js - Checks availability with fetch() when the customer picks a date
// on the hall page. It asks api/availability.php which slots are taken and
// disables them in the form. The server checks everything again on submit.

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('booking-form');
    if (!form) {
        return;     // no booking form on this page (not a customer)
    }

    const dateInput  = document.getElementById('event_date');
    const slotSelect = document.getElementById('time_slot');
    const submitBtn  = document.getElementById('booking-submit');
    const messageDiv = document.getElementById('availability-message');
    const hallId     = form.dataset.hallId;

    // Show a short message under the date field
    function showMessage(text, isError) {
        messageDiv.textContent = text;
        messageDiv.style.color = isError ? '#c0392b' : '#1e5e24';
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
                }

                if (result.taken.length === 2) {
                    submitBtn.disabled = true;
                    showMessage('Both slots are taken on this date. Please choose another day.', true);
                } else if (result.taken.length === 1) {
                    showMessage('The ' + result.taken[0] + ' slot is taken. The other slot is free.', false);
                } else {
                    showMessage('Both Morning and Evening are free on this date.', false);
                }
            })
            .catch(err => {
                console.error('Availability error:', err);
                showMessage('Could not check availability. You can still send the request.', true);
            });
    }

    dateInput.addEventListener('change', checkAvailability);

    // Check again if the page was reloaded with a date already filled in
    if (dateInput.value !== '') {
        checkAvailability();
    }
});
