import { resetDictionaryCache } from './i18n';
import { offlineBanner } from './offline';
import { themeToggle } from './theme';

// wire:navigate swaps the body (and its embedded dictionary).
document.addEventListener('livewire:navigated', resetDictionaryCache);

// Livewire bundles Alpine; register components when it initialises.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('themeToggle', themeToggle);
    window.Alpine.data('offlineBanner', offlineBanner);
});
