import '../css/app.css';
import './bootstrap';
import './lib/sesion';
import './lib/envios';
// Temprano: "beforeinstallprompt" llega una sola vez.
import './lib/instalar';

import { createInertiaApp } from '@inertiajs/react';
import { MotionConfig } from 'framer-motion';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { iniciarConexion } from './lib/conexion';
import { iniciarPwa } from './lib/pwa';

const appName = import.meta.env.VITE_APP_NAME || 'Cotizá';

iniciarPwa();
iniciarConexion();

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.jsx`,
            import.meta.glob('./Pages/**/*.jsx'),
        ),
    setup({ el, App, props }) {
        const root = createRoot(el);

        root.render(
            <MotionConfig reducedMotion="user">
                <App {...props} />
            </MotionConfig>,
        );
    },
    progress: {
        color: 'var(--color-progreso)',
    },
});
