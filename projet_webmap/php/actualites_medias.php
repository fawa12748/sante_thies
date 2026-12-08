<?php
// Images et vidéos des actualités.
const ACTU_DOSSIER    = __DIR__ . '/../uploads/actualites';
const ACTU_URL        = 'uploads/actualites/';
const ACTU_MAX_IMAGE  = 5 * 1024 * 1024;    // 5 Mo
const ACTU_MAX_VIDEO  = 50 * 1024 * 1024;   // 50 Mo
const ACTU_MAX_MEDIAS = 8;                  // par actualité

function actuTypesAutorises() {
    return [
        'image/jpeg' => ['image', 'jpg'],
        'image/png'  => ['image', 'png'],
        'image/webp' => ['image', 'webp'],
        'image/gif'  => ['image', 'gif'],
        'video/mp4'  => ['video', 'mp4'],
        'video/webm' => ['video', 'webm'],
    ];
}

function assurerTableMedias($pdo) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS actualite_medias (
            id            SERIAL PRIMARY KEY,
            actualite_id  INTEGER NOT NULL REFERENCES actualites(id) ON DELETE CASCADE,
            type          VARCHAR(10)  NOT NULL CHECK (type IN ('image','video')),
            fichier       VARCHAR(100) NOT NULL,
            nom_original  VARCHAR(200),
            ajoute_le     TIMESTAMPTZ  NOT NULL DEFAULT now()
        )");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_actu_medias ON actualite_medias (actualite_id)");
    } catch (PDOException $e) {
        error_log('assurerTableMedias : ' . $e->getMessage());
    }
}

function preparerDossierActualites() {
    if (!is_dir(ACTU_DOSSIER)) { @mkdir(ACTU_DOSSIER, 0755, true); }
    $ht = ACTU_DOSSIER . '/.htaccess';
    if (is_dir(ACTU_DOSSIER) && !is_file($ht)) {
        @file_put_contents($ht, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|php[0-9])$\">\n    Require all denied\n</FilesMatch>\n");
    }
    return is_dir(ACTU_DOSSIER) && is_writable(ACTU_DOSSIER);
}

function mediasDesActualites($pdo, array $ids) {
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) { return []; }
    try {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT id, actualite_id, type, fichier, nom_original
                             FROM actualite_medias WHERE actualite_id IN ($in) ORDER BY id");
        $st->execute($ids);
        $res = [];
        foreach ($st->fetchAll() as $m) {
            $res[(int)$m['actualite_id']][] = [
                'id'   => (int)$m['id'],
                'type' => $m['type'],
                'url'  => ACTU_URL . $m['fichier'],
                'nom'  => (string)$m['nom_original'],
            ];
        }
        return $res;
    } catch (PDOException $e) {
        return [];
    }
}

function nombreMedias($pdo, $actuId) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM actualite_medias WHERE actualite_id = :a");
    $st->execute([':a' => $actuId]);
    return (int)$st->fetchColumn();
}

function typeMimeReel($chemin) {
    if (class_exists('finfo')) {
        $f = new finfo(FILEINFO_MIME_TYPE);
        $t = $f->file($chemin);
        return is_string($t) ? $t : '';
    }
    return '';
}

function enregistrerMedias($pdo, $actuId, array &$erreurs) {
    if (empty($_FILES['medias']) || !is_array($_FILES['medias']['name'])) { return 0; }
    $f = $_FILES['medias'];
    $autorises = actuTypesAutorises();
    $ajoutes = 0;
    $dejaLa = nombreMedias($pdo, $actuId);

    for ($i = 0, $n = count($f['name']); $i < $n; $i++) {
        $nom = mb_substr(basename((string)$f['name'][$i]), 0, 200);
        $err = (int)$f['error'][$i];
        if ($err === UPLOAD_ERR_NO_FILE) { continue; }
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            $erreurs[] = "« $nom » dépasse la taille autorisée par le serveur (upload_max_filesize = " . ini_get('upload_max_filesize') . ").";
            continue;
        }
        if ($err !== UPLOAD_ERR_OK) { $erreurs[] = "« $nom » : l'envoi a échoué."; continue; }
        if ($dejaLa + $ajoutes >= ACTU_MAX_MEDIAS) {
            $erreurs[] = "« $nom » ignoré : " . ACTU_MAX_MEDIAS . " fichiers maximum par actualité.";
            continue;
        }
        $tmp = $f['tmp_name'][$i];
        if (!is_uploaded_file($tmp)) { continue; }

        $mime = typeMimeReel($tmp);
        if (!isset($autorises[$mime])) {
            $erreurs[] = "« $nom » : format non accepté (JPG, PNG, WebP, GIF, MP4 ou WebM uniquement).";
            continue;
        }
        list($type, $ext) = $autorises[$mime];
        $taille = (int)$f['size'][$i];
        if ($taille > ($type === 'image' ? ACTU_MAX_IMAGE : ACTU_MAX_VIDEO)) {
            $erreurs[] = "« $nom » est trop volumineux (" . ($type === 'image' ? '5 Mo' : '50 Mo') . " maximum pour une " . ($type === 'image' ? 'image' : 'vidéo') . ").";
            continue;
        }
        if ($type === 'image' && @getimagesize($tmp) === false) {
            $erreurs[] = "« $nom » n'est pas une image valide.";
            continue;
        }
        if (!preparerDossierActualites()) {
            $erreurs[] = "Le dossier uploads/actualites est introuvable ou non inscriptible.";
            break;
        }
        $fichier = bin2hex(random_bytes(12)) . '.' . $ext;
        if (!move_uploaded_file($tmp, ACTU_DOSSIER . '/' . $fichier)) {
            $erreurs[] = "« $nom » : enregistrement impossible.";
            continue;
        }
        $pdo->prepare("INSERT INTO actualite_medias (actualite_id, type, fichier, nom_original)
                       VALUES (:a, :t, :f, :n)")
            ->execute([':a' => $actuId, ':t' => $type, ':f' => $fichier, ':n' => $nom]);
        $ajoutes++;
    }
    return $ajoutes;
}

function supprimerMedias($pdo, $actuId, array $mediaIds) {
    $mediaIds = array_values(array_filter(array_map('intval', $mediaIds)));
    if (!$mediaIds) { return 0; }
    $in = implode(',', array_fill(0, count($mediaIds), '?'));
    $st = $pdo->prepare("DELETE FROM actualite_medias WHERE actualite_id = ? AND id IN ($in) RETURNING fichier");
    $st->execute(array_merge([$actuId], $mediaIds));
    $fichiers = $st->fetchAll(PDO::FETCH_COLUMN);
    effacerFichiers($fichiers);
    return count($fichiers);
}

function fichiersActualite($pdo, $actuId) {
    $st = $pdo->prepare("SELECT fichier FROM actualite_medias WHERE actualite_id = :a");
    $st->execute([':a' => $actuId]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

function effacerFichiers(array $fichiers) {
    foreach ($fichiers as $f) {
        $f = basename((string)$f);
        $chemin = ACTU_DOSSIER . '/' . $f;
        if ($f !== '' && is_file($chemin)) { @unlink($chemin); }
    }
}