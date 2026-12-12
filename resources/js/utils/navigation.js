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
 * `active` liste les noms de routesconsideres comme courants, afin que la
 * page enfant (fiche d'un prestataire, detail d'une reservation) conserve
 * l'indicateur d'onglet actif.
 */
export const NAVIGATION = {
    client: [
        { key: 'dashboard', label: 'nav.dashboard', route: 'client.dashboard', active: ['client.dashboard'], icon: LayoutDashboard },
        { key: 'search', label: 'nav.search', route: 'client.recherche', active: ['client.recherche', 'client.prestataire.show', 'client.prestataire.reserver'], icon: Search },
        { key: 'bookings', label: 'nav.my_bookings', route: 'client.commandes', active: ['client.commandes'], icon: CalendarDays },
        { key: 'payments', label: 'nav.my_payments', route: 'client.paiements', active: ['client.paiements'], icon: Banknote },
        { key: 'reviews', label: 'nav.my_reviews', route: 'client.avis', active: ['client.avis'], icon: Star },
        { key: 'favorites', label: 'nav.my_favorites', route: 'client.favoris', active: ['client.favoris'], icon: Heart },
        { key: 'messaging', label: 'nav.messaging', route: 'client.messagerie', active: ['client.messagerie', 'client.messagerie.show'], icon: MessageCircle },
    ],

    prestataire: [
        { key: 'dashboard', label: 'nav.dashboard', route: 'prestataire.dashboard', active: ['prestataire.dashboard'], icon: LayoutDashboard },
        { key: 'profile', label: 'nav.salon_profile', route: 'prestataire.profil.edit', active: ['prestataire.profil.edit'], icon: Store },
        { key: 'preview', label: 'nav.public_preview', route: 'prestataire.profil.apercu', active: ['prestataire.profil.apercu'], icon: Eye },
        { key: 'planning', label: 'nav.planning', route: 'prestataire.planning', active: ['prestataire.planning'], icon: CalendarDays },
        { key: 'services', label: 'nav.services', route: 'prestataire.services', active: ['prestataire.services'], icon: Scissors },
        { key: 'employees', label: 'nav.employees', route: 'prestataire.employes', active: ['prestataire.employes'], icon: Users },
        { key: 'reservations', label: 'nav.reservations', route: 'prestataire.commandes', active: ['prestataire.commandes'], icon: ClipboardList },
        { key: 'reminders', label: 'nav.reminders', route: 'prestataire.relances', active: ['prestataire.relances'], icon: BellRing },
        { key: 'promotions', label: 'nav.promotions', route: 'prestataire.promotions', active: ['prestataire.promotions'], icon: Percent },
        { key: 'messaging', label: 'nav.messaging', route: 'prestataire.messagerie', active: ['prestataire.messagerie', 'prestataire.messagerie.show'], icon: MessageCircle },
        { key: 'payments', label: 'nav.payments', route: 'prestataire.paiements', active: ['prestataire.paiements'], icon: Banknote },
        { key: 'subscription', label: 'nav.subscription', route: 'prestataire.abonnements', active: ['prestataire.abonnements'], icon: Sparkles },
    ],

    employe: [
        { key: 'agenda', label: 'nav.my_schedule', route: 'employe.dashboard', active: ['employe.dashboard'], icon: LayoutDashboard },
        { key: 'reservations', label: 'nav.my_bookings', route: 'employe.commandes', active: ['employe.commandes'], icon: ClipboardList },
    ],

    admin: [
        { key: 'dashboard', label: 'nav.dashboard', route: 'admin.dashboard', active: ['admin.dashboard'], icon: LayoutDashboard },
        { key: 'providers', label: 'nav.providers', route: 'admin.prestataires', active: ['admin.prestataires'], icon: Store },
        { key: 'orders', label: 'nav.orders', route: 'admin.commandes', active: ['admin.commandes'], icon: ClipboardList },
    ],

    super_admin: [
        { key: 'dashboard', label: 'nav.dashboard', route: 'super-admin.dashboard', active: ['super-admin.dashboard'], icon: LayoutDashboard },
        { key: 'professionals', label: 'nav.professionals', route: 'super-admin.professionnels.index', active: ['super-admin.professionnels.index', 'super-admin.professionnels.show'], icon: Store },
        { key: 'categories', label: 'nav.categories', route: 'super-admin.categories.index', active: ['super-admin.categories.index'], icon: FolderTree },
        { key: 'payments', label: 'nav.payments', route: 'super-admin.paiements', active: ['super-admin.paiements'], icon: Banknote },
        { key: 'payouts', label: 'nav.payouts', route: 'super-admin.reversements', active: ['super-admin.reversements'], icon: ArrowLeftRight },
        { key: 'settings', label: 'nav.settings', route: 'super-admin.reglages', active: ['super-admin.reglages'], icon: Settings },
        { key: 'users', label: 'nav.users', route: 'super-admin.utilisateurs', active: ['super-admin.utilisateurs'], icon: Users },
        { key: 'subscriptions', label: 'nav.subscriptions', route: 'super-admin.abonnements', active: ['super-admin.abonnements'], icon: Sparkles },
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
