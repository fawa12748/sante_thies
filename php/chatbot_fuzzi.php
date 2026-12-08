<?php
/* Correcteur de fautes du chatbot Santé Thiès.
   Chaque mot du message est comparé au vocabulaire de l'application (mots-clés + noms de la base de données)
   en tolérant : lettres oubliées, ajoutées, inversées ou répétées, fautes de prononciation (ospital, farmacie, klinik),
   mots coupés (hopit, pharm) et mots collés (pharmaciedegarde).
   Utilise les fonctions distance(), reduire() et stem() définies dans api_chatbot.php. */

/* Prononciation simplifiée : deux mots qui se disent presque pareil ont presque la même clé */
function cb_phonetique($m) {
    static $cache = [];
    if (isset($cache[$m])) { return $cache[$m]; }
    $x = preg_replace('/(.)\1+/', '$1', $m);
    $x = strtr($x, ['eau' => 'o', 'au' => 'o', 'ou' => 'u', 'oi' => 'wa', 'ai' => 'e', 'ei' => 'e', 'ph' => 'f', 'ch' => 'S', 'qu' => 'k', 'gu' => 'g', 'th' => 't']);
    $x = preg_replace('/c(?=[eiy])/', 's', $x);
    $x = str_replace(['c', 'q'], 'k', $x);
    $x = preg_replace('/g(?=[eiy])/', 'j', $x);
    $x = str_replace(['y', 'z', 'w', 'h'], ['i', 's', 'v', ''], $x);
    $x = preg_replace('/(.)\1+/', '$1', $x);
    if (strlen($x) > 3) { $x = preg_replace('/[stxed]+$/', '', $x); }
    return $cache[$m] = $x;
}

/* Mots courants qu'on ne corrige jamais */
function cb_mots_courants() {
    return ['comment', 'quelle', 'quel', 'quels', 'quelles', 'pour', 'dans', 'avec', 'sans', 'sont', 'etre', 'vous', 'nous', 'mais', 'plus', 'tres', 'cette', 'votre', 'notre',
        'faire', 'peut', 'peux', 'veux', 'veut', 'voir', 'trouver', 'cherche', 'chercher', 'besoin', 'ferme', 'aujourd', 'donne', 'donner', 'liste', 'tout', 'toute', 'autre',
        'pres', 'ville', 'lieu', 'endroit', 'trouve', 'dire', 'savoir', 'aller', 'venir', 'aide', 'help', 'salut', 'hello', 'ouvre', 'ouvrir', 'fermer', 'fait', 'faut', 'autour',
        'avoir', 'quand', 'comme', 'chez', 'entre', 'depuis', 'pendant', 'apres', 'avant', 'meme', 'encore', 'aussi', 'alors', 'toujours', 'jamais', 'rien', 'quoi', 'pourquoi',
        'voici', 'voila', 'bonne', 'bon', 'nom', 'vite', 'vrai', 'vraie', 'grand', 'petit', 'nouveau', 'haut', 'bas', 'gauche', 'droite', 'derriere', 'devant', 'porte', 'couverture'];
}

/* Vocabulaire connu : mots-clés de l'application (priorité 1) + mots de la base de données (priorité 2) */
function cb_lexique($structures, $quartiers, $communes, $services) {
    $statique = ['hopital', 'pharmacie', 'pharmacien', 'clinique', 'maternite', 'dispensaire', 'cabinet', 'centre', 'garde', 'horaire', 'specialite', 'urgence', 'service',
        'signaler', 'signalement', 'suivi', 'suivre', 'carte', 'filtre', 'analyse', 'medicale', 'contact', 'connexion', 'connecter', 'deconnexion', 'inscription', 'quartier',
        'commune', 'combien', 'itineraire', 'statistique', 'application', 'erreur', 'probleme', 'bonjour', 'bonsoir', 'merci', 'structure', 'proche', 'plateforme',
        'presentation', 'objectif', 'projet', 'consultation', 'dentiste', 'pediatrie', 'radiologie', 'position', 'localiser', 'rayon', 'recherche', 'rechercher', 'exporter',
        'export', 'trajet', 'gestionnaire', 'administrateur', 'compte', 'passe', 'ouvert', 'ouverture', 'fermeture', 'heure', 'maintenant', 'nombre', 'total', 'chiffre',
        'equipe', 'joindre', 'ecrire', 'email', 'telephone', 'reclamation', 'incorrect', 'medecin', 'docteur', 'medicament', 'vaccination', 'vaccin', 'laboratoire',
        'echographie', 'dentaire', 'gynecologie', 'cardiologie', 'ophtalmologie', 'chirurgie', 'ambulance', 'accouchement', 'regional', 'central', 'principal', 'national',
        'departemental', 'universitaire', 'militaire', 'actualite', 'campagne', 'depistage', 'sensibilisation', 'tableau', 'visite', 'guidee', 'tutoriel', 'explique',
        'navigation', 'direction', 'chemin', 'adresse', 'localisation', 'parametre', 'profil', 'securite', 'utilisateur', 'dimanche', 'vendredi', 'samedi', 'mercredi',
        'jeudi', 'lundi', 'mardi', 'region', 'sante', 'thies', 'poste', 'tarif', 'gratuit'];
    $lex = [];
    foreach ($statique as $w) { $lex[$w] = 1; }
    $noms = [];
    foreach ($structures as $s) { foreach (['nom', 'type', 'quartier', 'commune'] as $c) { $noms[] = (string)($s[$c] ?? ''); } }
    foreach ($quartiers as $q) { foreach (['quartier', 'commune'] as $c) { $noms[] = (string)($q[$c] ?? ''); } }
    foreach ($communes as $c) { $noms[] = (string)$c; }
    foreach ($services as $sv) { $noms[] = (string)($sv['nom'] ?? ''); }
    foreach ($noms as $nm) {
        foreach (explode(' ', stem($nm)) as $w) {
            if ($w !== '' && !isset($lex[$w])) { $lex[$w] = 2; }
        }
    }
    return $lex;
}

/* Découpe un mot collé en mots connus : « pharmaciedegarde » -> pharmacie de garde */
function cb_segmenter($t, $lex) {
    $petits = ['de', 'du', 'la', 'le', 'les', 'a', 'au', 'en', 'un', 'une', 'des', 'et'];
    $n = strlen($t);
    $best = array_fill(0, $n + 1, null);
    $best[0] = [];
    for ($i = 0; $i < $n; $i++) {
        if ($best[$i] === null) { continue; }
        for ($j = $i + 2; $j <= $n; $j++) {
            $w = substr($t, $i, $j - $i);
            if (((isset($lex[$w]) && strlen($w) >= 4) || in_array($w, $petits, true)) && $best[$j] === null) {
                $best[$j] = array_merge($best[$i], [$w]);
            }
        }
    }
    return ($best[$n] !== null && count($best[$n]) >= 2) ? $best[$n] : null;
}

/* Corrige un mot. Retourne [mot corrigé, raison] ; raison = '' (inchangé), 'prefixe', 'colle' ou 'proche' */
function cb_corriger_mot($t, $lex, $phons, $stop, $retry = true) {
    if (strlen($t) < 4 || isset($lex[$t]) || in_array($t, $stop, true)) { return [$t, '']; }

    // 1) début de mot : « hopit » -> hopital, « pharm » -> pharmacie
    $cands = [];
    foreach ($lex as $w => $pr) {
        $w = (string)$w;
        if (strlen($w) > strlen($t) && strlen($w) >= 5 && strpos($w, $t) === 0) { $cands[$w] = $pr; }
    }
    if (count($cands) === 1) { reset($cands); return [(string)key($cands), 'prefixe']; }
    if (count($cands) > 1) {
        $prio = [];
        foreach ($cands as $w => $pr) { if ($pr === 1) { $prio[] = (string)$w; } }
        if (count($prio) >= 1) { usort($prio, function ($x, $y) { return strlen($x) <=> strlen($y); }); return [$prio[0], 'prefixe']; }
    }

    // 2) mots collés
    if (strlen($t) >= 9) {
        $seg = cb_segmenter($t, $lex);
        if ($seg) { return [implode(' ', $seg), 'colle']; }
    }

    // 3) fautes de frappe et de prononciation (mots de 5 lettres et plus)
    if (strlen($t) < 5) { return [$t, '']; }
    $pt = cb_phonetique($t);
    $tr = reduire($t);
    $trouves = [];
    foreach ($lex as $w => $pr) {
        $w = (string)$w;
        $lw = strlen($w);
        $ecart = abs($lw - strlen($t));
        if ($lw < 5 || $ecart > 2) { continue; }
        $pw = isset($phons[$w]) ? $phons[$w] : cb_phonetique($w);
        $d2 = (min(strlen($pt), strlen($pw)) >= 4) ? distance($pt, $pw) : 9;
        if ($ecart > 1 && $lw < 9 && $d2 > 1) { continue; }
        $d1 = distance($tr, reduire($w));
        $tol = ($lw <= 6) ? 1 : (($lw <= 11) ? 2 : 3);
        if ($t[0] === $w[0]) { $ok = ($d1 <= $tol) || ($d2 <= 1 && $d1 <= $tol + 1); }
        else { $ok = ($d2 === 0) || ($d2 <= 1 && $d1 <= 2 && $lw >= 7); }
        if ($ok) { $trouves[] = [min($d1, $d2), $pr, $ecart, $w]; }
    }
    if (!$trouves) {
        if ($retry && strpos('aeiou', $t[0]) !== false) {
            list($r2, $rs2) = cb_corriger_mot('h' . $t, $lex, $phons, $stop, false);
            if ($r2 !== 'h' . $t) { return [$r2, 'proche']; }
        }
        return [$t, ''];
    }
    usort($trouves, function ($a, $b) { return [$a[0], $a[1], $a[2]] <=> [$b[0], $b[1], $b[2]]; });
    // deux mots aussi proches l'un que l'autre : on ne devine pas
    if (count($trouves) > 1 && array_slice($trouves[0], 0, 3) === array_slice($trouves[1], 0, 3)) { return [$t, '']; }
    return [$trouves[0][3], 'proche'];
}

/* Corrige tout le message. $notes reçoit les corrections importantes (affichées : « J'ai compris … ») */
function cb_corriger_message($M, $lex, &$notes) {
    static $libelles = ['hopital' => 'hôpital', 'maternite' => 'maternité', 'specialite' => 'spécialité', 'itineraire' => 'itinéraire',
        'probleme' => 'problème', 'securite' => 'sécurité', 'reclamation' => 'réclamation', 'actualite' => 'actualité', 'deconnexion' => 'déconnexion',
        'departemental' => 'départemental', 'region' => 'région', 'sante' => 'santé', 'thies' => 'Thiès', 'pediatrie' => 'pédiatrie', 'gynecologie' => 'gynécologie',
        'echographie' => 'échographie', 'depistage' => 'dépistage', 'parametre' => 'paramètre', 'medicale' => 'médicale', 'medecin' => 'médecin'];
    $stop = cb_mots_courants();
    $phons = [];
    foreach ($lex as $w => $pr) { $phons[(string)$w] = cb_phonetique((string)$w); }
    $abrev = ['bon' => 'bonjour', 'bonj' => 'bonjour', 'bjr' => 'bonjour', 'bnjr' => 'bonjour', 'bnj' => 'bonjour', 'slt' => 'salut', 'salu' => 'salut', 'cc' => 'salut',
        'bsr' => 'bonsoir', 'bonsoire' => 'bonsoir', 'mrc' => 'merci', 'mersi' => 'merci', 'mrci' => 'merci', 'svp' => 'aide', 'sos' => 'urgence', 'pharm' => 'pharmacie',
        'hop' => 'hopital', 'hosp' => 'hopital', 'cli' => 'clinique', 'mater' => 'maternite', 'dispo' => 'dispensaire', 'ur' => 'urgence'];
    $mots = explode(' ', $M);
    $court = count($mots) <= 3;
    $out = [];
    foreach ($mots as $t) {
        if ($court && isset($abrev[$t])) { $out[] = $abrev[$t]; continue; }
        list($r, $raison) = cb_corriger_mot($t, $lex, $phons, $stop);
        $out[] = $r;
        if ($r !== $t && $raison !== '') {
            if ($raison !== 'proche' || distance(reduire($t), reduire($r)) >= 2) {
                $notes[$r] = isset($libelles[$r]) ? $libelles[$r] : $r;
            }
        }
    }
    return implode(' ', $out);
}