<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuse un envoi dont le corps est un `multipart/form-data` transporte par
 * une methode autre que POST.
 *
 * PHP n'analyse un corps multipart que pour les requetes POST (avant
 * PHP 8.4) : les champs d'un PATCH multipart arrivent donc **vides** cote
 * serveur. La validation signale alors « champ obligatoire » sur tous les
 * champs obligatoires, alors que l'utilisateur a bien rempli le formulaire —
 * une erreur trompeuse qui fait perdre la saisie.
 *
 * La forme correcte est un POST accompagne du champ `_method` (method
 * spoofing Laravel) : le serveur applique alors la methode reelle. Ce
 * garde-fou verifie la forme de la requete et renvoie un message explicite
 * si elle est incorrecte, plutot que de la laisser se traduire par une perte
 * de donnees silencieuse.
 */
class VerifierEnvoiMultipart
{
    public function handle(Request $request, Closure $next): Response
    {
        $contentType = strtolower((string) $request->headers->get('Content-Type', ''));

        // `getRealMethod()` et non `getMethod()` : ce dernier renvoie la
        // methode usurpee (`_method`), qui est justement la forme attendue.
        $methode = strtoupper($request->getRealMethod());

        if (str_starts_with($contentType, 'multipart/form-data')
            && in_array($methode, ['PUT', 'PATCH', 'DELETE'], true)) {
            abort(405, 'Les envois contenant des fichiers doivent être adressés en POST avec le champ « _method ».');
        }

        return $next($request);
    }
}
