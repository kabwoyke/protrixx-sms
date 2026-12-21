import js from '@eslint/js';
import tseslint from 'typescript-eslint';

export default tseslint.config(
    { ignores: ['vendor/**', 'node_modules/**', 'public/build/**', 'storage/**', 'bootstrap/cache/**'] },
    js.configs.recommended,
    ...tseslint.configs.recommended,
    {
        files: ['resources/js/**/*.js'],
        languageOptions: {
            globals: { window: 'readonly', document: 'readonly', navigator: 'readonly', localStorage: 'readonly', indexedDB: 'readonly', HTMLFormElement: 'readonly' },
        },
    },
    {
        files: ['resources/js/**/*.{js,ts}', 'tests/js/**/*.{js,ts}'],
        rules: {
            'no-console': 'error',
            '@typescript-eslint/no-explicit-any': 'error',
        },
    },
);
