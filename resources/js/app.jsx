import '../css/app.css';
import './bootstrap';

import { createInertiaApp, router } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { ThemeProvider } from '@/Contexts/ThemeContext';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

const applyHtmlDirection = (locale) => {
    const resolved = ['fr', 'ar', 'en'].includes(locale) ? locale : 'fr';
    document.documentElement.lang = resolved;
    document.documentElement.dir = resolved === 'ar' ? 'rtl' : 'ltr';
};

router.on('success', (event) => {
    const locale = event?.detail?.page?.props?.locale;
    if (locale) {
        applyHtmlDirection(locale);
    }
});

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.jsx`,
            import.meta.glob('./Pages/**/*.jsx'),
        ),
    setup({ el, App, props }) {
        applyHtmlDirection(props?.initialPage?.props?.locale || 'fr');

        const root = createRoot(el);

        root.render(
            <ThemeProvider>
                <App {...props} />
            </ThemeProvider>
        );
    },
    progress: {
        color: '#2a9d8f',
    },
});
