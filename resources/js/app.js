import './bootstrap';

import Alpine from 'alpinejs';
import './registration-wizard';

window.Alpine = Alpine;

Alpine.start();

if (document.querySelector('[data-staff-charts]')) {
    import('./dashboard-charts');
}

const reviewPanel = document.querySelector('[data-review-shortcuts]');
if (reviewPanel) {
    document.addEventListener('keydown', event => {
        if (!['a', 'r', 'n'].includes(event.key.toLowerCase())) return;
        if (event.target.matches('input, textarea, select, button') && !(event.altKey && event.key.toLowerCase() === 'r')) return;
        const cards = [...reviewPanel.querySelectorAll('[data-document-review]')];
        const activeIndex = Math.max(0, cards.findIndex(card => card.contains(document.activeElement)));
        const card = cards[activeIndex];
        if (!card) return;
        event.preventDefault();
        if (event.key.toLowerCase() === 'a') card.querySelector('[data-review-approve]')?.click();
        if (event.key.toLowerCase() === 'r' && !event.altKey) card.querySelector('textarea')?.focus();
        if (event.key.toLowerCase() === 'n') cards[(activeIndex + 1) % cards.length].scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (event.altKey && event.key.toLowerCase() === 'r') card.querySelector('[data-review-reject]')?.click();
    });
}
