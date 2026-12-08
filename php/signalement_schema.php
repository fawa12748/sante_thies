<?php
// Mise à niveau automatique de la table « signalements » (suivi par numéro, 4 statuts, réponse de l'admin).
// Ne fait rien si la table est déjà à jour : un simple test sur la colonne « numero » à chaque appel.
function assurerSchemaSignalements($pdo) {
    try {
        $deja = $pdo->query("SELECT 1 FROM information_schema.columns
                             WHERE table_name = 'signalements' AND column_name = 'numero'")->fetchColumn();
        if ($deja) { return; }

        $pdo->exec("ALTER TABLE signalements ADD COLUMN IF NOT EXISTS numero     VARCHAR(20)");
        $pdo->exec("ALTER TABLE signalements ADD COLUMN IF NOT EXISTS reponse    TEXT");
        $pdo->exec("ALTER TABLE signalements ADD COLUMN IF NOT EXISTS traite_par VARCHAR(100)");
        $pdo->exec("ALTER TABLE signalements ADD COLUMN IF NOT EXISTS maj_le     TIMESTAMP");

        // Les anciens signalements « traite » deviennent « resolu »
        $pdo->exec("UPDATE signalements SET statut = 'resolu', maj_le = COALESCE(maj_le, cree_le) WHERE statut = 'traite'");

        // Numéros pour les signalements existants : SIG-année-6 caractères aléatoires
        $pdo->exec("UPDATE signalements
                    SET numero = 'SIG-' || to_char(cree_le, 'YYYY') || '-' || upper(substr(md5(random()::text || id::text), 1, 6))
                    WHERE numero IS NULL");

        $pdo->exec("CREATE UNIQUE INDEX IF NOT EXISTS ux_signalements_numero ON signalements (numero)");
    } catch (PDOException $e) {
        error_log('signalement_schema : ' . $e->getMessage());
    }
}

// Colonnes du formulaire complet (page signaler.php) : titre, urgence, localisation, pièces jointes.
// Un simple test sur la colonne « titre » : ne fait rien si tout est déjà en place.
function assurerSchemaFormulaire($pdo) {
    try {
        $deja = $pdo->query("SELECT 1 FROM information_schema.columns
                             WHERE table_name = 'signalements' AND column_name = 'pieces'")->fetchColumn();
        if ($deja) { return; }

        $pdo->exec("ALTER TABLE signalements ADD COLUMN IF NOT EXISTS titre     VARCHAR(150)");
        $pdo->exec("ALTER TABLE signalements ADD COLUMN IF NOT EXISTS urgence   VARCHAR(10)");
        $pdo->exec("ALTER TABLE signalements ADD COLUMN IF NOT EXISTS commune   VARCHAR(100)");
        $pdo->exec("ALTER TABLE signalements ADD COLUMN IF NOT EXISTS quartier  VARCHAR(100)");
        $pdo->exec("ALTER TABLE signalements ADD COLUMN IF NOT EXISTS latitude  DOUBLE PRECISION");
        $pdo->exec("ALTER TABLE signalements ADD COLUMN IF NOT EXISTS longitude DOUBLE PRECISION");
        $pdo->exec("ALTER TABLE signalements ADD COLUMN IF NOT EXISTS ip_hash   VARCHAR(64)");
        $pdo->exec("ALTER TABLE signalements ADD COLUMN IF NOT EXISTS pieces    TEXT");

        // La structure devient facultative (on peut signaler un problème sans la connaître)
        try { $pdo->exec("ALTER TABLE signalements ALTER COLUMN structure_id  DROP NOT NULL"); } catch (PDOException $e) {}
        try { $pdo->exec("ALTER TABLE signalements ALTER COLUMN structure_nom DROP NOT NULL"); } catch (PDOException $e) {}
    } catch (PDOException $e) {
        error_log('signalement_schema (formulaire) : ' . $e->getMessage());
    }
}

// Génère un numéro de suivi non devinable : SIG-2026-K7Q9XM (alphabet sans caractères ambigus)
function genererNumeroSignalement() {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < 6; $i++) { $code .= $alphabet[random_int(0, strlen($alphabet) - 1)]; }
    return 'SIG-' . date('Y') . '-' . $code;
}