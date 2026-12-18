/** Alpine data for the offline banner. Livewire needs a connection, so the UI says so. */
export function offlineBanner() {
    return {
        online: true,

        init(): void {
            this.online = navigator.onLine;
            window.addEventListener('online', () => this.set(true));
            window.addEventListener('offline', () => this.set(false));
        },

        set(online: boolean): void {
            this.online = online;
            document.documentElement.toggleAttribute('data-offline', !online);
            document.querySelectorAll<HTMLButtonElement>('button[type="submit"][data-requires-online]').forEach((button) => {
                button.disabled = !online;
            });
        },
    };
}
