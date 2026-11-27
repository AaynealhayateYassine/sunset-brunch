/*
 * Sunset Brunch — back-office
 * 1. Asks for confirmation before submitting forms marked with data-confirm (cancel booking, delete dish).
 * 2. Shows a preview of the photo chosen in the dish form.
 */
'use strict';

document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

const imageInput = document.getElementById('image');
const imagePreview = document.getElementById('image-preview');

if (imageInput && imagePreview) {
    imageInput.addEventListener('change', () => {
        const file = imageInput.files[0];
        if (!file || !file.type.startsWith('image/')) return;
        // Local preview only: the server still checks and re-encodes the file
        imagePreview.src = URL.createObjectURL(file);
        imagePreview.hidden = false;
    });
}
