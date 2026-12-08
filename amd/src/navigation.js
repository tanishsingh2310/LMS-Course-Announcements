define([], function() {
    'use strict';
    // Preserve native navigation and overflow. Only reorder our own visible tab.
    function init(courseId, base, label) {
        const root = document.querySelector('.secondary-navigation');
        if (!root) { return; }
        const destination = new URL(base, location.href);
        function isOurs(a) {
            const u = new URL(a.href, location.href);
            return u.pathname === destination.pathname && u.searchParams.get('id') === String(courseId);
        }
        let released = false;
        function arrange() {
            const links = Array.from(root.querySelectorAll('a[href]'));
            const own = links.find(isOurs);
            if (!own) { return; }
            const ownItem = own.closest('li.nav-item');
            // The native five-tab limit can mark our tab as permanently overflowed.
            // Clear only our own flag and let the native resize handler fit the tabs.
            if (ownItem && ownItem.dataset.forceintomoremenu === 'true' && !released) {
                released = true;
                ownItem.dataset.forceintomoremenu = 'false';
                requestAnimationFrame(function() { window.dispatchEvent(new Event('resize')); });
            }
            const activities = links.find(a => a.textContent.trim().toLowerCase() === 'activities' || a.dataset.key === 'activities');
            const activityItem = activities && activities.closest('li.nav-item');
            // Do not pull an overflow item out of the native menu or create duplicate links.
            if (ownItem && !ownItem.closest('[data-region="moredropdown"]') && activityItem && ownItem !== activityItem && ownItem.parentElement === activityItem.parentElement &&
                    activityItem.nextElementSibling !== ownItem) {
                activityItem.insertAdjacentElement('afterend', ownItem);
            }
        }
        arrange();
        // The theme may move tabs as the viewport changes; keep the native overflow intact.
        let queued = false;
        const observer = new MutationObserver(function() {
            if (queued) { return; }
            queued = true;
            requestAnimationFrame(function() { queued = false; arrange(); });
        });
        observer.observe(root, {childList: true, subtree: true});
    }
    return {init: init};
});
