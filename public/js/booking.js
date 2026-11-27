/*
 * Sunset Brunch — booking form
 * 1. Validates every field in the browser (the server validates again).
 * 2. Sends the form with fetch() and shows the server's success / error message.
 */
'use strict';

(function () {
    const form = document.getElementById('booking-form');
    if (!form) return;

    const statusBox = document.getElementById('form-status');
    const submitBtn = form.querySelector('button[type="submit"]');
    const submitLabel = submitBtn.textContent;

    // Rules read from the HTML, which PHP renders from config.php
    const maxGuests = Number(form.dataset.maxGuests);
    const allowedSlots = Array.from(form.querySelectorAll('input[name="time_slot"]'), (r) => r.value);
    const messageMax = Number(form.elements.message.maxLength) || 500;

    const NAME_RE = /^\p{L}[\p{L}\s'.-]{1,99}$/u;
    const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    // Moroccan numbers (05/06/07 + 8 digits) or international format (+33…, 0044…)
    const PHONE_RE = /^(?:0[5-7]\d{8}|(?:\+|00)\d{8,15})$/;

    /* ---------- Date helpers ---------- */

    // "YYYY-MM-DD" -> Date at local midnight.
    // (new Date("YYYY-MM-DD") would be parsed as UTC and can shift the day.)
    function parseDate(value) {
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
        if (!match) return null;
        const [, y, m, d] = match.map(Number);
        const date = new Date(y, m - 1, d);
        // Reject impossible dates such as 2026-02-31
        return date.getMonth() === m - 1 && date.getDate() === d ? date : null;
    }

    function startOfToday() {
        const now = new Date();
        now.setHours(0, 0, 0, 0);
        return now;
    }

    // True if the chosen seating is today and its start time has already passed
    function slotHasStarted(dateValue, slot) {
        const date = parseDate(dateValue);
        if (!date || date.getTime() !== startOfToday().getTime()) return false;
        const [h, min] = slot.split(':').map(Number);
        date.setHours(h, min);
        return date <= new Date();
    }

    /* ---------- Validators: return an error message, or '' when valid ---------- */

    const validators = {
        full_name(value) {
            const v = value.trim();
            if (!v) return 'Please enter your full name.';
            if (!NAME_RE.test(v)) return 'Please use letters only (2 to 100 characters).';
            return '';
        },

        phone(value) {
            const v = value.replace(/[\s.\-()]/g, '');
            if (!v) return 'Please enter your phone number.';
            if (!PHONE_RE.test(v)) return 'Please enter a valid phone number, e.g. 06 12 34 56 78 or +33 6 12 34 56 78.';
            return '';
        },

        email(value) {
            const v = value.trim();
            if (!v) return 'Please enter your email address.';
            if (v.length > 150 || !EMAIL_RE.test(v)) return 'Please enter a valid email address.';
            return '';
        },

        booking_date(value) {
            if (!value) return 'Please choose a date.';
            const date = parseDate(value);
            if (!date) return 'Please enter a valid date.';
            if (date < startOfToday()) return 'This date is in the past. Please choose an upcoming Sunday.';
            if (date.getDay() !== 0) return 'Brunch is served on Sundays only. Please choose a Sunday.';
            return '';
        },

        time_slot(value) {
            if (!value) return 'Please choose a time slot.';
            if (!allowedSlots.includes(value)) return 'Please choose one of the listed time slots.';
            if (slotHasStarted(form.elements.booking_date.value, value)) {
                return 'This seating has already started today. Please choose a later one.';
            }
            return '';
        },

        guests(value) {
            if (!value) return 'Please choose the number of guests.';
            const n = Number(value);
            if (!Number.isInteger(n) || n < 1 || n > maxGuests) {
                return `Bookings are for 1 to ${maxGuests} guests.`;
            }
            return '';
        },

        message(value) {
            if (value.trim().length > messageMax) return `Your message is too long (${messageMax} characters max).`;
            return '';
        },
    };

    /* ---------- Showing errors ---------- */

    function setFieldError(name, message) {
        const wrapper = form.querySelector(`[data-field="${name}"]`);
        const errorEl = document.getElementById(`err-${name}`);
        if (!wrapper || !errorEl) return;

        errorEl.textContent = message; // textContent, never innerHTML: no HTML injection
        wrapper.classList.toggle('has-error', Boolean(message));
        wrapper.querySelectorAll('input, select, textarea').forEach((el) => {
            if (message) el.setAttribute('aria-invalid', 'true');
            else el.removeAttribute('aria-invalid');
        });
    }

    // Validate one field; returns true when valid
    function validateField(name) {
        // form.elements[name].value also works for a group of radio buttons
        const error = validators[name](form.elements[name].value);
        setFieldError(name, error);
        return !error;
    }

    // Validate everything; returns the name of the first invalid field, or null
    function validateAll() {
        let firstInvalid = null;
        Object.keys(validators).forEach((name) => {
            if (!validateField(name) && !firstInvalid) firstInvalid = name;
        });
        return firstInvalid;
    }

    function focusField(name) {
        const field = form.elements[name];
        // For radio buttons, elements[name] is a list: focus the first one
        const el = field instanceof RadioNodeList ? field[0] : field;
        el.focus();
    }

    function showStatus(type, message) {
        statusBox.className = `form-status form-status--${type}`;
        statusBox.textContent = message;
        statusBox.focus({ preventScroll: true });
        statusBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function clearStatus() {
        statusBox.className = 'form-status';
        statusBox.textContent = '';
    }

    function setLoading(isLoading) {
        submitBtn.disabled = isLoading;
        submitBtn.setAttribute('aria-busy', String(isLoading));
        submitBtn.textContent = isLoading ? 'Sending…' : submitLabel;
    }

    /* ---------- Live validation ---------- */

    // Validate a field when the user leaves it
    form.addEventListener('focusout', (event) => {
        const name = event.target.name;
        // Skip empty, untouched fields so we don't show errors too early
        if (validators[name] && event.target.value !== '') validateField(name);
    });

    // While typing, clear an error as soon as the field becomes valid
    form.addEventListener('input', (event) => {
        const name = event.target.name;
        const wrapper = form.querySelector(`[data-field="${name}"]`);
        if (validators[name] && wrapper && wrapper.classList.contains('has-error')) validateField(name);
    });

    form.addEventListener('change', (event) => {
        const name = event.target.name;
        if (name === 'time_slot' || name === 'guests') validateField(name);
        // A new date can make the chosen slot valid / invalid (slot already started today)
        if (name === 'booking_date' && form.elements.time_slot.value) validateField('time_slot');
    });

    /* ---------- Submit with fetch ---------- */

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearStatus();

        const firstInvalid = validateAll();
        if (firstInvalid) {
            showStatus('error', 'Please check the highlighted fields.');
            focusField(firstInvalid);
            return;
        }

        setLoading(true);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
            });

            // The server should always answer JSON, but don't crash if it doesn't
            let data = null;
            try {
                data = await response.json();
            } catch (e) {
                data = null;
            }

            if (response.ok && data && data.success) {
                form.reset();
                form.querySelectorAll('.has-error').forEach((el) => el.classList.remove('has-error'));
                showStatus('success', data.message);
                return;
            }

            // Field errors returned by the server validation
            if (data && data.errors) {
                Object.entries(data.errors).forEach(([name, message]) => setFieldError(name, message));
            }
            showStatus('error', (data && data.message) || 'Sorry, something went wrong. Please try again or call us.');
        } catch (error) {
            showStatus('error', 'Network error. Please check your connection and try again.');
        } finally {
            setLoading(false);
        }
    });
})();
