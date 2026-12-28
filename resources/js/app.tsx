import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import type { ComponentType } from 'react';
import { createRoot } from 'react-dom/client';
import { initializeAppearance } from './hooks/use-appearance';

// Each page is its own file, loaded when it is opened.
const pages = import.meta.glob<{ default: ComponentType }>('./pages/**/*.tsx');

const appName = 'Braille Recognition Admin';

createInertiaApp({
    title: (title) => (title ? `${title} — ${appName}` : appName),
    resolve: (name) => pages[`./pages/${name}.tsx`]().then((page) => page.default),
    setup({ el, App, props }) {
        if (!el) {
            return;
        }

        createRoot(el).render(<App {...props} />);
    },
    progress: {
        color: '#2a78d6',
    },
});

initializeAppearance();
