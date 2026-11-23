import '../css/app.css';
import './bootstrap';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { initTheme } from './utils/theme';
import { setI18nState } from './utils/i18n';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

// La classe `dark` est deja posee sur <html> par le script de resources/views/app.blade.php.
// On se contente de refléter cet etat dans le module de theme.
initTheme();

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        // Langue et libelles traduits : initialises depuis la premiere page,
        // puis actualises a chaque navigation Inertia.
        setI18nState(props.initialPage.props);

        router.on('success', (event) => {
            setI18nState(event.detail.page.props);
        });

        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#B8962E',
        showSpinner: false,
    },
});
