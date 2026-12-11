document.addEventListener('change', async (event) => {
    const country = event.target.closest('select.ph-input-select-countries[data-region-id][data-region-url]');

    if (!country) {
        return;
    }

    const region = document.getElementById(country.getAttribute('data-region-id'));

    if (!region) {
        return;
    }

    const body = new URLSearchParams();
    body.set('countryid', country.value);

    try {
        const response = await fetch(country.getAttribute('data-region-url'), {
            method: 'POST',
            body,
        });

        if (!response.ok) {
            throw new Error(`Region request failed with status ${response.status}`);
        }

        const data = await response.json();

        if (data.status == 1) {
            region.innerHTML = data.content;
            region.dispatchEvent(new CustomEvent('chosen:updated'));
            return;
        }

        const message = document.getElementById('ph-request-message');

        if (message) {
            message.hidden = false;
            message.style.display = '';
            message.innerHTML = data.error;
        }
    } catch (error) {
        console.error('Unable to update the region field:', error);
    }
});
