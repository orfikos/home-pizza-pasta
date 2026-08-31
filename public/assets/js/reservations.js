/**
 * Public Reservation Availability
 *
 * Handles the first step of the customer reservation flow:
 *
 * 1. Customer selects date.
 * 2. Customer selects party size.
 * 3. Browser requests live availability from the backend.
 * 4. Only currently available reservation times are displayed.
 *
 * Important:
 * This JavaScript does NOT calculate availability itself.
 * The PHP backend remains the single source of truth.
 */

const form = document.getElementById('reservation-search-form');
const resultContainer = document.getElementById('availability-result');
const detailsSection = document.getElementById(
    'reservation-details-section'
);

const detailsForm = document.getElementById(
    'reservation-details-form'
);

const selectedDateInput = document.getElementById(
    'selected-date'
);

const selectedGuestsInput = document.getElementById(
    'selected-guests'
);

const selectedTimeInput = document.getElementById(
    'selected-time'
);

const reservationSummary = document.getElementById(
    'reservation-summary'
);

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    /*
    * Any previous time selection becomes invalid when availability
    * is requested again.
    */
    detailsSection.hidden = true;

    selectedDateInput.value = '';
    selectedGuestsInput.value = '';
    selectedTimeInput.value = '';

    const date = document.getElementById('reservation-date').value;
    const guests = document.getElementById('guest-count').value;

    if (!date || !guests) {
        showMessage('Please select a date and number of guests.');
        return;
    }

    showMessage('Checking availability...');

    try {
        const params = new URLSearchParams({
            date,
            guests,
        });

        const response = await fetch(
            `../api/available-slots.php?${params.toString()}`,
            {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                },
            }
        );

        const data = await response.json();

        if (!response.ok || data.success !== true) {
            throw new Error(
                data.error || 'availability_request_failed'
            );
        }

        renderAvailability(data);

    } catch (error) {
        console.error('Availability request failed:', error);

        showMessage(
            'We could not load availability right now. Please try again.'
        );
    }
});


/**
 * Renders the availability returned by the backend.
 */
function renderAvailability(data) {

    resultContainer.innerHTML = '';

    if (
        data.reason === 'past_date'
        || data.reason === 'online_reservations_disabled'
    ) {
        showMessage(
            'Online reservations are not available for this date.'
        );

        return;
    }

    const slots = Array.isArray(data.available_slots)
        ? data.available_slots
        : [];

    if (slots.length === 0) {
        showMessage(
            'There are no more online reservation times available for this date.'
        );

        return;
    }

    const heading = document.createElement('h2');
    heading.textContent = 'Available Times';

    resultContainer.appendChild(heading);

    const slotGrid = document.createElement('div');
    slotGrid.className = 'slot-grid';

    slots.forEach((slot) => {

        const button = document.createElement('button');

        button.type = 'button';
        button.className = 'slot-button';

        button.textContent = slot.time;

        /*
         * The second reservation step will later attach the selected time
         * to the customer-details form.
         *
         * For now we only confirm that selection works.
         */
        button.addEventListener('click', () => {

            document
                .querySelectorAll('.slot-button')
                .forEach((slotButton) => {
                    slotButton.classList.remove('selected');
                });

            button.classList.add('selected');

            showSelectedTime(slot.time);
        });

        slotGrid.appendChild(button);
    });

    resultContainer.appendChild(slotGrid);
}


/**
 * Stores the selected reservation details and reveals the customer form.
 *
 * The hidden fields are only used to carry the currently selected values
 * through the frontend flow.
 *
 * The backend will validate all three values again before creating a
 * reservation.
 */
function showSelectedTime(time) {

    const date = document.getElementById(
        'reservation-date'
    ).value;

    const guests = document.getElementById(
        'guest-count'
    ).value;

    selectedDateInput.value = date;
    selectedGuestsInput.value = guests;
    selectedTimeInput.value = time;

    reservationSummary.textContent =
        `${date} — ${time} — ${guests} guest${guests === '1' ? '' : 's'}`;

    detailsSection.hidden = false;

    /*
     * Move the user naturally to the next reservation step,
     * especially useful on mobile devices.
     */
    detailsSection.scrollIntoView({
        behavior: 'smooth',
        block: 'start',
    });
}


/**
 * Displays a simple status/error message.
 */
function showMessage(message) {

    resultContainer.innerHTML = '';

    const paragraph = document.createElement('p');

    paragraph.className = 'availability-message';
    paragraph.textContent = message;

    resultContainer.appendChild(paragraph);
}

/**
 * Submits the final reservation request to the backend.
 *
 * The selected slot may have become unavailable since it was first displayed,
 * so the backend performs the complete availability check again before
 * creating the reservation.
 */
detailsForm.addEventListener('submit', async (event) => {
    event.preventDefault();

    const submitButton = detailsForm.querySelector(
        'button[type="submit"]'
    );

    const formData = new FormData(detailsForm);

    const payload = Object.fromEntries(
        formData.entries()
    );

    submitButton.disabled = true;
    submitButton.textContent = 'Booking...';

    try {

        const response = await fetch(
            '../api/reservations.php',
            {
                method: 'POST',

                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },

                body: JSON.stringify(payload),
            }
        );

        const data = await response.json();

        if (!response.ok || data.success !== true) {

            throw new Error(
                data.message
                || 'The reservation could not be completed.'
            );
        }

        renderReservationConfirmation(
            data.reservation
        );

    } catch (error) {

        console.error(
            'Reservation submission failed:',
            error
        );

        alert(
            error.message
            || 'The reservation could not be completed. Please try again.'
        );

        submitButton.disabled = false;
        submitButton.textContent = 'Confirm Reservation';
    }
});

/**
 * Replaces the reservation form with a clear confirmation after the backend
 * has successfully created the reservation.
 */
function renderReservationConfirmation(reservation) {

    detailsSection.innerHTML = '';

    const heading = document.createElement('h2');
    heading.textContent = 'Reservation Confirmed';

    const message = document.createElement('p');
    message.textContent =
        `Thank you, ${reservation.customer_name}. Your table has been reserved.`;

    const details = document.createElement('div');
    details.className = 'reservation-confirmation';

    details.innerHTML = `
        <p>
            <strong>Booking reference:</strong>
            ${escapeHtml(reservation.booking_reference)}
        </p>

        <p>
            <strong>Date:</strong>
            ${escapeHtml(reservation.date)}
        </p>

        <p>
            <strong>Time:</strong>
            ${escapeHtml(reservation.time)}
        </p>

        <p>
            <strong>Guests:</strong>
            ${escapeHtml(String(reservation.guest_count))}
        </p>
    `;

    detailsSection.appendChild(heading);
    detailsSection.appendChild(message);
    detailsSection.appendChild(details);

    detailsSection.scrollIntoView({
        behavior: 'smooth',
        block: 'start',
    });
}


/**
 * Escapes text before inserting it into HTML markup.
 */
function escapeHtml(value) {

    const element = document.createElement('div');

    element.textContent = value;

    return element.innerHTML;
}