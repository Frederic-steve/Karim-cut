import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

/**
 * Client temps reel (Laravel Reverb, protocole Pusher).
 *
 * Cree seulement si Reverb est configure (VITE_REVERB_APP_KEY) : sinon la
 * messagerie se rabat sur une actualisation periodique.
 */
const cle = import.meta.env.VITE_REVERB_APP_KEY;

if (cle) {
    window.Pusher = Pusher;

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: cle,
        wsHost: import.meta.env.VITE_REVERB_HOST,
        wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
        wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
        forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
        enabledTransports: ['ws', 'wss'],
    });
}
