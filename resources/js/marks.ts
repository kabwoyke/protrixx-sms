import { markGrid } from './marks/grid';

// Loaded only on the mark grid page. Modules run before Livewire starts Alpine.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('markGrid', markGrid as (...args: never[]) => object);
});
