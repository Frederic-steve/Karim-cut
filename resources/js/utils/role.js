/**
 * Libellés et routes de départ par rôle.
 *
 * Centralisé pour que la barre supérieure, le menu profil et les pages
 * n'aient pas à redéclarer les mêmes libellés.
 */

export const ROLE_LABELS = {
    client: 'Espace client',
    prestataire: 'Espace professionnel',
    employe: 'Espace employé',
    admin: 'Espace administration',
    super_admin: 'Espace super administration',
};

export const ROLE_BADGES = {
    client: { label: 'Client', variant: 'rose' },
    prestataire: { label: 'Professionnel', variant: 'amber' },
    employe: { label: 'Employé', variant: 'emerald' },
    admin: { label: 'Administrateur', variant: 'stone' },
    super_admin: { label: 'Super administrateur', variant: 'dark' },
};

export const ROLE_HOME_ROUTES = {
    client: 'client.dashboard',
    prestataire: 'prestataire.dashboard',
    employe: 'employe.dashboard',
    admin: 'admin.dashboard',
    super_admin: 'super-admin.dashboard',
};

export function roleLabel(role) {
    return ROLE_LABELS[role] ?? ROLE_LABELS.client;
}

export function roleBadge(role) {
    return ROLE_BADGES[role] ?? ROLE_BADGES.client;
}

export function roleHomeRoute(role) {
    return ROLE_HOME_ROUTES[role] ?? ROLE_HOME_ROUTES.client;
}
