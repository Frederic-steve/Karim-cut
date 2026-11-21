/**
 * Envoi des formulaires (espace prestataire).
 *
 * Contrainte PHP : le corps d'une requete `multipart/form-data` n'est analyse
 * que pour les requetes POST. Les navigateurs n'envoient d'ailleurs des
 * fichiers qu'en POST. Un `PATCH` multipart arrive donc *vide* cote serveur :
 * Laravel signale « champ obligatoire » sur tous les champs obligatoires,
 * alors que l'utilisateur a bien rempli le formulaire (verifie sur
 * PHP 8.2 : Symfony ne decompose un corps multipart que pour les methodes
 * PUT/DELETE/PATCH/QUERY, et uniquement s'il est `x-www-form-urlencoded`).
 *
 * Deux strategies selon le contenu du formulaire :
 * - aucun fichier : envoi classique (PATCH + `application/x-www-form-urlencoded`),
 *   corps decompose par Symfony — requete legere et sans piece jointe ;
 * - au moins un fichier : envoi en POST avec le champ `_method` (method
 *   spoofing Laravel), seul format que PHP analyse pour toutes les methodes.
 *
 * La methode reelle est toujours respectee par le serveur : `_method` ne fait
 * que transporte l'intention du navigateur, qui ne peut envoyer qu'un POST.
 */

const METHODES_INERTIA = {
    POST: 'post',
    PUT: 'put',
    PATCH: 'patch',
    DELETE: 'delete',
};

function estFichier(valeur) {
    if (typeof File !== 'undefined' && (valeur instanceof File || valeur instanceof Blob)) {
        return true;
    }

    if (Array.isArray(valeur)) {
        return valeur.some(estFichier);
    }

    return false;
}

/**
 * Le formulaire contient-il au moins un fichier a envoyer ?
 */
export function formulaireContientFichier(formulaire) {
    return Object.values(formulaire ?? {}).some(estFichier);
}

/**
 * Envoie un formulaire en respectant la contrainte PHP decrite ci-dessus.
 *
 * @param {object} formulaire  objet renvoye par `useForm()`
 * @param {string} url         URL de destination
 * @param {object} options     options Inertia (`preserveScroll`, callbacks…) et
 *                              `method` ('POST', 'PUT', 'PATCH', 'DELETE')
 */
export function soumettreFormulaire(formulaire, url, options = {}) {
    const { method = 'PATCH', ...optionsInertia } = options;
    const methode = method.toUpperCase();
    const action = METHODES_INERTIA[methode] ?? 'patch';
    const avecFichier = formulaireContientFichier(formulaire);

    // `useForm()` n'envoie que les champs declares a la creation du
    // formulaire : `_method` passe par `transform()`, qui s'applique a la
    // charge utile juste avant l'envoi.
    formulaire.transform((donnees) => {
        const charge = { ...donnees };

        if (avecFichier && methode !== 'POST') {
            // Le PATCH multipart devient un POST analyse normalement par PHP ;
            // `_method` indique au serveur la methode reelle.
            charge._method = methode;
        } else {
            delete charge._method;
        }

        return charge;
    });

    if (!avecFichier) {
        // Requete legere : corps simple, analyse par Symfony ou par Laravel.
        return formulaire[action](url, optionsInertia);
    }

    return formulaire.post(url, { ...optionsInertia, forceFormData: true });
}
