define([], function() {
    'use strict';
    function init(copied) {
        const root = document.querySelector('.ca-shell');
        if (!root) { return; }
        root.addEventListener('click', async function(event) {
            const button = event.target.closest('.ca-copy');
            if (!button) { return; }
            const url = button.dataset.url;
            try {
                await navigator.clipboard.writeText(url);
                button.textContent = copied;
                button.setAttribute('aria-live', 'polite');
            } catch (error) {
                // Present the URL for manual copying without claiming success.
                const input = document.createElement('input');
                input.type = 'text'; input.readOnly = true; input.value = url;
                input.className = 'form-control'; input.setAttribute('aria-label', button.textContent);
                button.replaceWith(input); input.focus(); input.select();
            }
        });
    }
    return {init: init};
});
