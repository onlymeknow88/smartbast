import { createInertiaApp } from '@inertiajs/react';
import createServer from '@inertiajs/react/server';
import ReactDOMServer from 'react-dom/server';
import { route } from '../../vendor/tightenco/ziggy';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

const appPages = import.meta.glob('./Pages/**/*.jsx');
const modulePages = import.meta.glob('../../Modules/*/resources/js/Pages/**/*.jsx');

createServer((page) =>
    createInertiaApp({
        page,
        render: ReactDOMServer.renderToString,
        title: (title) => `${title} - ${appName}`,
        resolve: (name) => {
            const appPath = `./Pages/${name}.jsx`;
            if (appPages[appPath]) {
                return appPages[appPath]().then((m) => m.default || m);
            }
            for (const [modulePath, importer] of Object.entries(modulePages)) {
                if (modulePath.endsWith(`/Pages/${name}.jsx`)) {
                    return importer().then((m) => m.default || m);
                }
            }
        },
        setup: ({ App, props }) => {
            global.route = (name, params, absolute) =>
                route(name, params, absolute, {
                    ...page.props.ziggy,
                    location: new URL(page.props.ziggy.location),
                });

            return <App {...props} />;
        },
    }),
);
