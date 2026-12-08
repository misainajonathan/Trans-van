document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('trip-search-form');
    const input = document.getElementById('trip-search');

    if (!form || !input) {
        return;
    }

    let debounceTimer;
    input.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(() => form.requestSubmit(), 350);
    });
});