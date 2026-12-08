<?php
// Rubrique publique : pharmacies de garde (aujourd'hui, cette semaine, prochain calendrier)
require 'php/config.php';
require 'php/garde_schema.php';
date_default_timezone_set('Africa/Dakar');

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$JOURS = ['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'];
$MOIS  = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
function dateFr($ts) {
    global $JOURS, $MOIS;
    $d = (new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone('Africa/Dakar'));
    return $JOURS[(int)$d->format('w')] . ' ' . $d->format('j') . ' ' . $MOIS[(int)$d->format('n') - 1] . ' · ' . $d->format('H\hi');
}

$ACTIF = "COALESCE(s.statut::text, 'true') IN ('true', 't', '1')";
$erreur = false;
$enCours = $semaine = $prochaines = $indispos = [];
$EMP = [];

try {
    assurerTablesGarde($pdo);
    $base = "SELECT s.id, s.nom, s.commune, s.quartier, g.telephone,
                    EXTRACT(EPOCH FROM g.debut)::bigint AS debut,
                    EXTRACT(EPOCH FROM g.fin)::bigint   AS fin,
                    ST_Y(ST_Transform(s.geom, 4326)) AS lat,
                    ST_X(ST_Transform(s.geom, 4326)) AS lng
             FROM garde_pharmacie g
             JOIN structure_sanitaire s ON s.id = g.structure_id
             WHERE s.type = 'Pharmacie' AND $ACTIF";
    // Aujourd'hui = de garde en ce moment
    // Une pharmacie dont l'empêchement CONFIRMÉ couvre l'instant présent n'est pas comptée comme de garde
    $enCours    = $pdo->query("$base AND g.debut <= now() AND g.fin > now()
                               AND NOT EXISTS (SELECT 1 FROM garde_empechement e WHERE e.structure_id = s.id AND e.statut = 'confirme'
                                               AND e.debut <= now() AND e.fin > now()) ORDER BY s.nom")->fetchAll();
    // Indisponibilités annoncées (confirmées par l'administrateur, en cours ou à venir)
    $indispos   = $pdo->query("SELECT s.id, s.nom, s.quartier, s.commune,
                                      EXTRACT(EPOCH FROM e.debut)::bigint AS debut, EXTRACT(EPOCH FROM e.fin)::bigint AS fin
                               FROM garde_empechement e JOIN structure_sanitaire s ON s.id = e.structure_id
                               WHERE e.statut = 'confirme' AND e.fin > now() ORDER BY e.debut, s.nom")->fetchAll();
    foreach ($indispos as $i) { $EMP[(int)$i['id']][] = $i; }
    // Cette semaine = gardes qui recouvrent les 7 prochains jours
    $semaine    = $pdo->query("$base AND g.fin > now() AND g.debut < now() + interval '7 days' ORDER BY g.debut, s.nom")->fetchAll();
    // Prochain calendrier = gardes qui commencent après cette semaine
    $prochaines = $pdo->query("$base AND g.debut >= now() + interval '7 days' ORDER BY g.debut, s.nom LIMIT 200")->fetchAll();
} catch (PDOException $e) {
    error_log('pharmacies_garde : ' . $e->getMessage());
    $erreur = true;
}

// Regroupe par période (début → fin) pour afficher un calendrier
function parPeriode($rows) {
    $g = [];
    foreach ($rows as $r) { $g[$r['debut'] . '-' . $r['fin']][] = $r; }
    return $g;
}

function carte($r, $h) {
    global $EMP;
    $tel = trim((string)$r['telephone']);
    $okGps = $r['lat'] !== null && $r['lng'] !== null;
    ob_start(); ?>
    <article class="ph">
      <h3><?= $h($r['nom']) ?></h3>
      <p class="adr">📍 <?= $h(trim($r['quartier'] . ', ' . $r['commune'], ', ')) ?></p>
      <p class="per">🕒 Du <?= $h(dateFr((int)$r['debut'])) ?><br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;au <?= $h(dateFr((int)$r['fin'])) ?></p>
      <?php foreach (($EMP[(int)$r['id']] ?? []) as $e):
              if ($e['debut'] < $r['fin'] && $e['fin'] > $r['debut']): ?>
        <p class="alerte">⚠ Indisponible du <?= $h(dateFr((int)$e['debut'])) ?> au <?= $h(dateFr((int)$e['fin'])) ?></p>
      <?php endif; endforeach; ?>
      <?php if ($okGps): ?><p class="gps">GPS : <?= $h(number_format((float)$r['lat'], 5, '.', '')) ?>, <?= $h(number_format((float)$r['lng'], 5, '.', '')) ?></p><?php endif; ?>
      <div class="acts">
        <?php if ($tel !== ''): ?><a class="b b-t" href="tel:<?= $h(preg_replace('/[^0-9+]/', '', $tel)) ?>">📞 <?= $h($tel) ?></a><?php endif; ?>
        <?php if ($okGps): ?><a class="b b-i" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= $h($r['lat'] . ',' . $r['lng']) ?>&amp;travelmode=driving">➜ Voir l'itinéraire</a><?php endif; ?>
      </div>
    </article>
    <?php return ob_get_clean();
}

function bloc($titre, $sous, $rows, $h, $groupe = false) {
    echo '<section class="sec"><h2>' . $h($titre) . ' <span class="n">' . count($rows) . '</span></h2><p class="sub">' . $h($sous) . '</p>';
    if (!$rows) { echo '<p class="vide">Aucune pharmacie de garde pour cette période.</p></section>'; return; }
    if ($groupe) {
        foreach (parPeriode($rows) as $liste) {
            echo '<h4 class="per-t">Du ' . $h(dateFr((int)$liste[0]['debut'])) . ' au ' . $h(dateFr((int)$liste[0]['fin'])) . '</h4><div class="grid">';
            foreach ($liste as $r) { echo carte($r, $h); }
            echo '</div>';
        }
    } else {
        echo '<div class="grid">';
        foreach ($rows as $r) { echo carte($r, $h); }
        echo '</div>';
    }
    echo '</section>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pharmacies de garde · Santé Thiès</title>
<link rel="icon" type="image/png" href="images/logo.png">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@700;800&display=swap" rel="stylesheet">
<style>
 body{margin:0;background:#f1f5f9;color:#0f172a;font-family:'Inter',system-ui,sans-serif}
 header{background:#0b1b2e;color:#fff;padding:16px 22px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
 header b{font-family:'Outfit',sans-serif;font-size:1.15rem}
 header a{color:#fff;text-decoration:none;border:1px solid rgba(255,255,255,.3);border-radius:10px;padding:8px 14px;font-weight:600;font-size:.88rem}
 header a:hover{background:rgba(255,255,255,.12)}
 main{max-width:1100px;margin:0 auto;padding:24px 18px 60px}
 h1{font-family:'Outfit',sans-serif;margin:0 0 4px}
 .intro{color:#64748b;margin:0 0 22px}
 .sec{margin-bottom:34px}
 .sec h2{font-family:'Outfit',sans-serif;font-size:1.25rem;margin:0}
 .n{display:inline-block;background:#dcfce7;color:#166534;border-radius:999px;padding:2px 11px;font-size:.8rem;font-weight:700;vertical-align:middle}
 .sub{color:#64748b;margin:4px 0 14px;font-size:.9rem}
 .per-t{margin:18px 0 10px;font-size:.95rem;color:#0369a1}
 .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:14px}
 .ph{background:#fff;border:1px solid #e2e8f0;border-left:5px solid #16a34a;border-radius:14px;padding:16px}
 .ph h3{margin:0 0 6px;font-size:1.02rem}
 .ph p{margin:4px 0;font-size:.87rem;color:#334155}
 .ph .gps{color:#64748b;font-size:.78rem}
 .acts{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
 .b{display:inline-block;border-radius:10px;padding:8px 13px;text-decoration:none;font-weight:700;font-size:.84rem}
 .b-t{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}
 .b-i{background:#059669;color:#fff}.b-i:hover{background:#047857}
 .vide,.err{background:#fff;border:1px dashed #cbd5e1;border-radius:12px;padding:18px;text-align:center;color:#64748b}
 .err{border-color:#fecaca;color:#991b1b}
 .alerte{background:#fef2f2;color:#991b1b!important;border-radius:8px;padding:6px 10px;font-weight:700}
 .indispo{background:#fff;border:1px solid #fecaca;border-left:5px solid #dc2626;border-radius:12px;padding:12px 16px;margin-bottom:10px;font-size:.9rem}
 .note{font-size:.8rem;color:#64748b;margin-top:26px}
</style>
<script src="js/theme.js"></script>
<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
<body>
<header><b>SANTÉ THIÈS</b><a href="index.html">← Retour à la carte</a></header>
<main>
  <h1>Pharmacies de garde</h1>
  <p class="intro">Les gardes changent selon un calendrier établi à l'avance. Heures de Dakar · page mise à jour à chaque ouverture.</p>
  <?php if ($erreur): ?>
    <p class="err">Impossible de lire le calendrier de garde pour le moment.</p>
  <?php else:
    bloc("Aujourd'hui", "Pharmacies de garde en ce moment", $enCours, 'h');
    if ($indispos): ?>
      <section class="sec"><h2>Indisponibilités annoncées <span class="n" style="background:#fee2e2;color:#991b1b"><?= count($indispos) ?></span></h2>
        <p class="sub">Ces pharmacies ne seront pas ouvertes sur les périodes indiquées, même si elles figurent au calendrier de garde.</p>
        <?php foreach ($indispos as $i): ?>
          <div class="indispo"><b><?= h($i['nom']) ?></b> (<?= h(trim($i['quartier'] . ', ' . $i['commune'], ', ')) ?>) — fermée du <?= h(dateFr((int)$i['debut'])) ?> au <?= h(dateFr((int)$i['fin'])) ?></div>
        <?php endforeach; ?>
      </section>
    <?php endif;
    bloc("Cette semaine", "Gardes sur les 7 prochains jours", $semaine, 'h', true);
    bloc("Prochain calendrier de garde", "Gardes programmées au-delà de cette semaine", $prochaines, 'h', true);
  endif; ?>
  <p class="note">En cas de doute, appelez la pharmacie avant de vous déplacer. Le bouton « Voir l'itinéraire » ouvre Google Maps vers la pharmacie.</p>
</main>
</body>
</html>