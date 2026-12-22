import { t } from '@/utils/i18n';

/**
 * Libelles et routes de depart par role.
 *
 * Centralise pour que la barre superieure, le menu profil et les pages
 * n'aient pas a redeclarer les memes libelles. Les libelles visibles sont
 * traduits : ils passent par la cle de traduction correspondante.
 */

/** Cle de traduction du libelle d'espace (barre superieure). */
export const ROLE_LABELS = {
    client: 'roles.client',
    prestataire: 'roles.prestataire',
    employe: 'roles.employe',
    admin: 'roles.admin',
    super_admin: 'roles.super_admin',
};

/** Libelle court du role et variante de pastille. */
export const ROLE_BADGES = {
    client: { key: 'role_labels.client', variant: 'neutral' },
    prestataire: { key: 'role_labels.prestataire', variant: 'gold' },
    employe: { key: 'role_labels.employe', variant: 'neutral' },
    admin: { key: 'role_labels.admin', variant: 'stone' },
    super_admin: { key: 'role_labels.super_admin', variant: 'dark' },
};

/** Route d'accueil de chaque espace. */
export const ROLE_HOME_ROUTES = {
    client: 'client.dashboard',
    prestataire: 'prestataire.dashboard',
    employe: 'employe.dashboard',
    admin: 'admin.dashboard',
    super_admin: 'super-admin.dashboard',
};

/**
 * Libelle traduit de l'espace correspondant au role.
 *
 * @param {string} role
 * @returns {string}
 */
export function roleLabel(role) {
    return t(ROLE_LABELS[role] ?? ROLE_LABELS.client);
}

/**
 * Libelle court traduit du role, avec sa variante de pastille.
 *
 * @param {string} role
 * @returns {{label: string, variant: string}}
 */
export function roleBadge(role) {
    const badge = ROLE_BADGES[role] ?? ROLE_BADGES.client;

    return { label: t(badge.key), variant: badge.variant };
}

/**
 * Route d'accueil de l'espace correspondant au role.
 *
 * @param {string} role
 * @returns {string}
 */
export function roleHomeRoute(role) {
    return ROLE_HOME_ROUTES[role] ?? ROLE_HOME_ROUTES.client;
}
