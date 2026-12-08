<?php
// Tables du module « pharmacies de garde » (créées au besoin, sans effet si elles existent)
//  - garde_pharmacie   : période pendant laquelle une pharmacie est de garde
//  - garde_empechement : période pendant laquelle une pharmacie de garde ne pourra PAS ouvrir
function assurerTablesGarde($pdo) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS garde_pharmacie (
            id           SERIAL PRIMARY KEY,
            structure_id INTEGER NOT NULL,
            debut        TIMESTAMPTZ NOT NULL,
            fin          TIMESTAMPTZ NOT NULL,
            telephone    VARCHAR(30),
            cree_par     VARCHAR(100),
            cree_le      TIMESTAMPTZ NOT NULL DEFAULT now()
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS garde_empechement (
            id           SERIAL PRIMARY KEY,
            structure_id INTEGER NOT NULL,
            debut        TIMESTAMPTZ NOT NULL,
            fin          TIMESTAMPTZ NOT NULL,
            motif        VARCHAR(200) NOT NULL,
            statut       VARCHAR(20)  NOT NULL DEFAULT 'en_attente'
                         CHECK (statut IN ('en_attente','confirme','refuse')),
            declare_par  VARCHAR(100) NOT NULL,
            traite_par   VARCHAR(100),
            cree_le      TIMESTAMPTZ  NOT NULL DEFAULT now(),
            CHECK (fin > debut)
        )");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_empechement_struct ON garde_empechement (structure_id, debut, fin)");
    } catch (PDOException $e) {
        error_log('garde_schema : ' . $e->getMessage());
    }
}