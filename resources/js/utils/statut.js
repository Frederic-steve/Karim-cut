import { t, has } from '@/utils/i18n';

/**
 * Libelles et variantes de badge des statuts.
 *
 * Le meme statut etait recopie dans dix pages, avec des variantes
 * divergentes (« Payé » / « Payée », « Terminé » / « Terminée »). Les
 * libelles sont ici regroupes par famille metier et traduits : la page
 * affiche le libelle, la couleur reste une regle de presentation.
 */

/** Variantes de badge associees aux statuts de commande. */
const COMMANDE_VARIANTS = {
    en_attente: 'amber',
    confirmee: 'emerald',
    confirme: 'emerald',
    en_cours: 'amber',
    terminee: 'stone',
    completed: 'stone',
    annulee: 'stone',
    cancelled: 'stone',
    refusee: 'rose',
    no_show: 'rose',
};

/** Variantes de badge associees aux statuts de paiement. */
const PAIEMENT_VARIANTS = {
    paye: 'emerald',
    payee: 'emerald',
    en_attente: 'amber',
    en_cours: 'amber',
    termine: 'emerald',
    terminee: 'emerald',
    echec: 'rose',
    failed: 'rose',
    rembourse: 'stone',
    remboursee: 'stone',
    annule: 'stone',
    annulee: 'stone',
};

/** Variantes de badge associees aux statuts d'abonnement. */
const ABONNEMENT_VARIANTS = {
    actif: 'emerald',
    en_attente: 'amber',
    refuse: 'rose',
    expire: 'stone',
    suspendu: 'stone',
};

/** Variantes de badge associees aux statuts de validation de fiche. */
const VALIDATION_VARIANTS = {
    valide: 'emerald',
    refuse: 'rose',
    en_attente: 'amber',
    non_renseigne: 'stone',
};

/** Variantes de badge associees aux statuts de reversement. */
const VIREMENT_VARIANTS = {
    a_virer: 'amber',
    vire: 'emerald',
};

/**
 * Libelle traduit d'un statut, pour une famille donnee.
 *
 * @param {string|null} statut
 * @param {string} famille  commande | paiement | abonnement | validation | virement
 * @returns {string}
 */
export function statutLabel(statut, famille = 'commande') {
    const cle = `status.${famille}.${statut}`;

    if (statut === null || statut === undefined || statut === '') {
        return t(`status.${famille}.en_attente`);
    }

    const libelle = t(cle);

    // Une cle absente renvoie la cle elle-meme : on affiche alors la valeur
    // brute, qui reste comprehensible pour l'utilisateur.
    return libelle === cle ? String(statut ?? '') : libelle;
}

/**
 * Variante de badge d'un statut.
 *
 * @param {string|null} statut
 * @param {string} famille
 * @returns {string}
 */
export function statutVariant(statut, famille = 'commande') {
    const tables = {
        commande: COMMANDE_VARIANTS,
        paiement: PAIEMENT_VARIANTS,
        abonnement: ABONNEMENT_VARIANTS,
        validation: VALIDATION_VARIANTS,
        virement: VIREMENT_VARIANTS,
    };

    const table = tables[famille] ?? COMMANDE_VARIANTS;

    return table[statut] ?? 'neutral';
}

/**
 * Libelle traduit du metier d'un professionnel.
 *
 * @param {string|null} type
 * @returns {string}
 */
export function typeProfessionnelLabel(type) {
    if (! type) {
        return t('type_professionnel.default');
    }

    const cle = `type_professionnel.${type}`;
    const libelle = t(cle);

    return libelle === cle ? t('type_professionnel.default') : libelle;
}

/**
 * Libelle traduit d'un moyen de paiement.
 *
 * @param {string|null} moyen
 * @returns {string}
 */
export function moyenPaiementLabel(moyen) {
    if (! moyen) {
        return t('moyen_paiement.default');
    }

    const cle = `moyen_paiement.${moyen}`;
    const libelle = t(cle);

    return libelle === cle ? t('moyen_paiement.default') : libelle;
}

/**
 * Libelle traduit du canal de collecte d'un paiement.
 *
 * @param {string|null} canal
 * @returns {string}
 */
export function canalPaiementLabel(canal) {
    return canal === 'collecteur' ? t('status.canal.collecteur') : t('status.canal.direct');
}

/**
 * Libelle du metier tel qu'affiche au public.
 *
 * Certaines pages recoivent la cle (« salon_beaute »), d'autres le libelle
 * deja traduit par le serveur : la cle est traduite, le libelle est conserve.
 *
 * @param {string|null} type
 * @returns {string}
 */
export function metierLabel(type) {
    if (! type) {
        return t('type_professionnel.default');
    }

    // Le serveur envoie parfois le libelle deja traduit : il est alors rendu tel quel.
    const cle = `type_professionnel.${type}`;

    return has(cle) ? t(cle) : type;
}
