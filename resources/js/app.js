import { guard, signOut } from './marks-privacy';
import { resetDictionaryCache, t } from './i18n';
import { offlineBanner } from './offline';
import { themeToggle } from './theme';

// wire:navigate swaps the body (and its embedded dictionary).
document.addEventListener('livewire:navigated', resetDictionaryCache);

// Livewire bundles Alpine; register components when it initialises.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('themeToggle', themeToggle);
    window.Alpine.data('offlineBanner', offlineBanner);
});

// The mark grid keeps names and marks on the device: they belong to one person.
guard(localStorage, indexedDB, document.body.dataset.user ?? '');
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement && form.hasAttribute('data-sign-out')) {
        if (!signOut(localStorage, indexedDB, (count) => window.confirm(t('js.marks.sign_out_warning', { number: count })))) {
            event.preventDefault();
        }
    }
});
