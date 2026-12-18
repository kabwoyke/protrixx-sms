interface AlpineStatic {
    data(name: string, factory: () => object): void;
}

interface Window {
    Alpine: AlpineStatic;
}
