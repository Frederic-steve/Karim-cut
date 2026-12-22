import {
    ArrowLeftRight,
    Banknote,
    BellRing,
    CalendarDays,
    ClipboardList,
    Eye,
    FolderTree,
    Heart,
    LayoutDashboard,
    MessageCircle,
    Percent,
    Scissors,
    Search,
    Settings,
    Sparkles,
    Star,
    Store,
    Users,
} from 'lucide-vue-next';

/**
 * Navigation par role.
 *
 * Source unique de la structure du menu : la barre laterale du gabarit
 * authentifie, le tiroir mobile et la barre publique s'appuient sur ces
 * listes. Chaque entree porte une cle de traduction (`label`) plutot qu'un
 * libelle en dur : le menu suit automatiquement la langue active.
 *
 * `group` range l'entree sous un intitule (`nav.groups.*`) et `mobile` porte
 * le libelle court des entrees reprises dans la barre du bas, sur telephone.
 *
 * `active` liste les noms de routes consideres comme courants, afin que la
 * page enfant (fiche d'un prestataire, detail d'une reservation) conserve
 * l'indicateur d'onglet actif.
 */
export const NAVIGATION = {
    client: [
        { key: 'dashboard', label: 'nav.dashboard', route: 'client.dashboard', active: ['client.dashboard'], icon: LayoutDashboard, group: 'activity', mobile: 'nav.short.home' },
        { key: 'search', label: 'nav.search', route: 'client.recherche', active: ['client.recherche', 'client.prestataire.show', 'client.prestataire.reserver'], icon: Search, group: 'activity', mobile: 'nav.short.search' },
        { key: 'favorites', label: 'nav.my_favorites', route: 'client.favoris', active: ['client.favoris'], icon: Heart, group: 'activity' },
        { key: 'bookings', label: 'nav.my_bookings', route: 'client.commandes', active: ['client.commandes'], icon: CalendarDays, group: 'bookings', mobile: 'nav.short.bookings' },
        { key: 'payments', label: 'nav.my_payments', route: 'client.paiements', active: ['client.paiements'], icon: Banknote, group: 'bookings' },
        { key: 'reviews', label: 'nav.my_reviews', route: 'client.avis', active: ['client.avis'], icon: Star, group: 'bookings' },
        { key: 'messaging', label: 'nav.messaging', route: 'client.messagerie', active: ['client.messagerie', 'client.messagerie.show'], icon: MessageCircle, group: 'bookings', mobile: 'nav.short.messages' },
    ],

    prestataire: [
        { key: 'dashboard', label: 'nav.dashboard', route: 'prestataire.dashboard', active: ['prestataire.dashboard'], icon: LayoutDashboard, group: 'activity', mobile: 'nav.short.home' },
        { key: 'planning', label: 'nav.planning', route: 'prestataire.planning', active: ['prestataire.planning'], icon: CalendarDays, group: 'activity', mobile: 'nav.short.planning' },
        { key: 'reservations', label: 'nav.reservations', route: 'prestataire.commandes', active: ['prestataire.commandes'], icon: ClipboardList, group: 'activity', mobile: 'nav.short.bookings' },
        { key: 'messaging', label: 'nav.messaging', route: 'prestataire.messagerie', active: ['prestataire.messagerie', 'prestataire.messagerie.show'], icon: MessageCircle, group: 'activity', mobile: 'nav.short.messages' },
        { key: 'profile', label: 'nav.salon_profile', route: 'prestataire.profil.edit', active: ['prestataire.profil.edit'], icon: Store, group: 'salon' },
        { key: 'preview', label: 'nav.public_preview', route: 'prestataire.profil.apercu', active: ['prestataire.profil.apercu'], icon: Eye, group: 'salon' },
        { key: 'services', label: 'nav.services', route: 'prestataire.services', active: ['prestataire.services'], icon: Scissors, group: 'salon' },
        { key: 'employees', label: 'nav.employees', route: 'prestataire.employes', active: ['prestataire.employes'], icon: Users, group: 'salon' },
        { key: 'reminders', label: 'nav.reminders', route: 'prestataire.relances', active: ['prestataire.relances'], icon: BellRing, group: 'growth' },
        { key: 'promotions', label: 'nav.promotions', route: 'prestataire.promotions', active: ['prestataire.promotions'], icon: Percent, group: 'growth' },
        { key: 'payments', label: 'nav.payments', route: 'prestataire.paiements', active: ['prestataire.paiements'], icon: Banknote, group: 'finance' },
        { key: 'subscription', label: 'nav.subscription', route: 'prestataire.abonnements', active: ['prestataire.abonnements'], icon: Sparkles, group: 'finance' },
    ],

    employe: [
        { key: 'agenda', label: 'nav.my_schedule', route: 'employe.dashboard', active: ['employe.dashboard'], icon: LayoutDashboard, mobile: 'nav.short.planning' },
        { key: 'reservations', label: 'nav.my_bookings', route: 'employe.commandes', active: ['employe.commandes'], icon: ClipboardList, mobile: 'nav.short.bookings' },
    ],

    admin: [
        { key: 'dashboard', label: 'nav.dashboard', route: 'admin.dashboard', active: ['admin.dashboard'], icon: LayoutDashboard, mobile: 'nav.short.home' },
        { key: 'providers', label: 'nav.providers', route: 'admin.prestataires', active: ['admin.prestataires'], icon: Store, mobile: 'nav.short.professionals' },
        { key: 'orders', label: 'nav.orders', route: 'admin.commandes', active: ['admin.commandes'], icon: ClipboardList, mobile: 'nav.short.bookings' },
    ],

    super_admin: [
        { key: 'dashboard', label: 'nav.dashboard', route: 'super-admin.dashboard', active: ['super-admin.dashboard'], icon: LayoutDashboard, group: 'activity', mobile: 'nav.short.home' },
        { key: 'professionals', label: 'nav.professionals', route: 'super-admin.professionnels.index', active: ['super-admin.professionnels.index', 'super-admin.professionnels.show'], icon: Store, group: 'network', mobile: 'nav.short.professionals' },
        { key: 'categories', label: 'nav.categories', route: 'super-admin.categories.index', active: ['super-admin.categories.index'], icon: FolderTree, group: 'network' },
        { key: 'users', label: 'nav.users', route: 'super-admin.utilisateurs', active: ['super-admin.utilisateurs'], icon: Users, group: 'network', mobile: 'nav.short.users' },
        { key: 'payments', label: 'nav.payments', route: 'super-admin.paiements', active: ['super-admin.paiements'], icon: Banknote, group: 'finance', mobile: 'nav.short.payments' },
        { key: 'payouts', label: 'nav.payouts', route: 'super-admin.reversements', active: ['super-admin.reversements'], icon: ArrowLeftRight, group: 'finance' },
        { key: 'subscriptions', label: 'nav.subscriptions', route: 'super-admin.abonnements', active: ['super-admin.abonnements'], icon: Sparkles, group: 'finance' },
        { key: 'settings', label: 'nav.settings', route: 'super-admin.reglages', active: ['super-admin.reglages'], icon: Settings, group: 'platform' },
    ],
};

/**
 * Liste de navigation correspondant au role.
 *
 * @param {string} role
 * @returns {Array<{key: string, label: string, route: string, active: string[], icon: object}>}
 */
export function navigationFor(role) {
    return NAVIGATION[role] ?? NAVIGATION.client;
}

/**
 * Navigation regroupee par intitule, dans l'ordre de declaration.
 *
 * @param {Array} items
 * @returns {Array<{key: string|null, items: Array}>}
 */
export function navigationGroups(items) {
    const groups = [];

    for (const item of items) {
        const key = item.group ?? null;
        const last = groups[groups.length - 1];

        if (last && last.key === key) {
            last.items.push(item);
        } else {
            groups.push({ key, items: [item] });
        }
    }

    return groups;
}

/**
 * L'entree est active si la route courante correspond a l'une des routes
 * declarees dans `active`.
 *
 * @param {object} item
 * @param {Function|null} ziggyRoute
 * @returns {boolean}
 */
export function isNavItemActive(item, ziggyRoute) {
    const router = typeof ziggyRoute === 'function' ? ziggyRoute() : null;

    if (! router || typeof router.current !== 'function') {
        return false;
    }

    return item.active.some((pattern) => router.current(pattern));
}
