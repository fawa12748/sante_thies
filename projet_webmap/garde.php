<?php
require 'php/config.php';
require 'php/auth.php';
require 'php/garde_schema.php';
date_default_timezone_set('Africa/Dakar');

// Accès : administrateur ou gestionnaire
if (!estGestionnaire()) {
    header('Location: login.php');
    exit;
}

$fmt = "to_char(g.%s AT TIME ZONE 'Africa/Dakar', 'DD/MM/YYYY HH24:MI')";
$base = "SELECT g.id, g.structure_id, s.nom, s.quartier, g.telephone,
                " . sprintf($fmt, 'debut') . " AS debut_txt,
                " . sprintf($fmt, 'fin') . " AS fin_txt
         FROM garde_pharmacie g
         JOIN structure_sanitaire s ON s.id = g.structure_id";

$F = '';
$enCours = $aVenir = $terminees = $pharmacies = [];
$erreurTable = false;

// Création automatique des tables (gardes et empêchements) si elles n'existent pas
assurerTablesGarde($pdo);
$empeche = [];
$nbAttente = 0;

try {
    $enCours   = $pdo->query("$base WHERE g.debut <= now() AND g.fin > now()$F ORDER BY g.fin, s.nom")->fetchAll();
    $aVenir    = $pdo->query("$base WHERE g.debut > now()$F ORDER BY g.debut, s.nom")->fetchAll();
    $terminees = $pdo->query("$base WHERE g.fin <= now()$F ORDER BY g.fin DESC LIMIT 15")->fetchAll();
    $fmtE = "to_char(e.%s AT TIME ZONE 'Africa/Dakar', 'DD/MM/YYYY HH24:MI')";
    $empeche = $pdo->query("SELECT e.id, s.nom, s.quartier, e.motif, e.statut, e.declare_par,
                                   " . sprintf($fmtE, 'debut') . " AS debut_txt, " . sprintf($fmtE, 'fin') . " AS fin_txt
                            FROM garde_empechement e JOIN structure_sanitaire s ON s.id = e.structure_id
                            WHERE e.statut = 'en_attente' OR (e.statut = 'confirme' AND e.fin > now())
                            ORDER BY (e.statut = 'en_attente') DESC, e.debut")->fetchAll();
    foreach ($empeche as $e) { if ($e['statut'] === 'en_attente') { $nbAttente++; } }
    $pharmacies = $pdo->query("SELECT s.id, s.nom, s.quartier FROM structure_sanitaire s
                               WHERE s.type = 'Pharmacie'$F
                                 AND COALESCE(s.statut::text, 'true') IN ('true', 't', '1')
                               ORDER BY s.nom")->fetchAll();
} catch (PDOException $e) {
    error_log('garde.php : ' . $e->getMessage());
    $erreurTable = ($e->getCode() === '42P01');
    if (!$erreurTable) {
        http_response_code(500);
        die("Erreur : impossible de charger le planning de garde.");
    }
}

$message = $_SESSION['message_succes'] ?? null;
unset($_SESSION['message_succes']);
$csrf = csrfToken();
$h = fn($v) => htmlspecialchars(html_entity_decode((string)$v), ENT_QUOTES);

// Tableau d'une liste de gardes ($actions : 'terminer' | 'supprimer')
function tableauGardes($lignes, $actions, $h, $csrf) {
    if (!$lignes) { echo '<p class="vide">Aucune garde.</p>'; return; }
    ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Pharmacie</th><th>Quartier</th><th>Début</th><th>Fin</th><th>Téléphone</th><?php if ($actions): ?><th>Actions</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($lignes as $g): ?>
            <tr>
                <td data-label="Pharmacie"><strong><?= $h($g['nom']) ?></strong></td>
                <td data-label="Quartier"><?= $h($g['quartier']) ?></td>
                <td data-label="Début"><?= $h($g['debut_txt']) ?></td>
                <td data-label="Fin"><?= $h($g['fin_txt']) ?></td>
                <td data-label="Téléphone"><?= $h($g['telephone'] ?: '—') ?></td>
                <?php if ($actions): ?>
                <td data-label="Actions"><div style="display:flex;gap:6px;flex-wrap:wrap">
                    <?php if ($actions === 'terminer'): ?>
                    <form method="POST" action="php/garde_action.php">
                        <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                        <input type="hidden" name="op" value="terminer">
                        <input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
                        <button type="submit" class="btn btn-o btn-s"><i class="fa-solid fa-stop"></i> Terminer maintenant</button>
                    </form>
                    <?php endif; ?>
                    <form method="POST" action="php/garde_action.php" onsubmit="return confirm('Supprimer cette garde ?');">
                        <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                        <input type="hidden" name="op" value="supprimer">
                        <input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
                        <button type="submit" class="btn btn-o btn-s" style="color:#b91c1c"><i class="fa-solid fa-trash-can"></i> Supprimer</button>
                    </form>
                </div></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pharmacies de garde · Santé Thiès</title>
<link rel="icon" type="image/png" href="images/logo.png">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="css/espace.css">
<style>.fg{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;align-items:end}.pre{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:14px;font-size:.85rem;color:var(--muted)}.pre button{border:1px solid var(--bord);background:#fff;border-radius:999px;padding:6px 14px;cursor:pointer;font:inherit;font-weight:600}.pre button:hover{background:#f1f5f9}</style>
<script src="js/theme.js"></script>

<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
<body>
<button class="menu-btn" onclick="document.getElementById('sb').classList.toggle('ouvert')" aria-label="Menu">☰</button>
<aside class="sb" id="sb">
    <a href="<?= estAdmin() ? 'admin.php' : 'gestionnaire.php' ?>" class="logo"><img src="images/logo.png" alt="Logo"><span>SANTÉ THIÈS<small><?= estAdmin() ? 'Administration' : 'Espace gestionnaire' ?></small></span></a>
    <div class="sb-titre">Gestion</div>
    <?php if (estAdmin()): ?>
    <a class="item" href="admin.php"><i class="fa-solid fa-gauge"></i> Administration</a>
    <?php else: ?>
    <a class="item" href="gestionnaire.php?p=dashboard"><i class="fa-solid fa-gauge"></i> Tableau de bord</a>
    <a class="item" href="gestionnaire.php?p=structures"><i class="fa-solid fa-hospital"></i> Consulter les structures</a>
    <a class="item" href="gestionnaire.php?p=signaler"><i class="fa-solid fa-flag"></i> Signaler une erreur</a>
    <a class="item" href="gestionnaire.php?p=suivi"><i class="fa-solid fa-clipboard-check"></i> Suivi des demandes</a>
    <?php endif; ?>
    <div class="sb-titre">Liens</div>
    <a class="item actif" href="garde.php"><i class="fa-solid fa-moon"></i> Pharmacies de garde</a>
    <a class="item" href="index.html"><i class="fa-solid fa-map"></i> Carte publique</a>
    <a class="item" href="profil.php"><i class="fa-regular fa-user"></i> Mon profil</a>
    <a class="item out" href="logout.php" style="margin-top:auto"><i class="fa-solid fa-arrow-right-from-bracket"></i> Déconnexion</a>
</aside>

<div class="main">
  <div class="top">
    <div><h1>Pharmacies de garde</h1><small>Les visiteurs voient ces pharmacies sur la carte, mises à jour chaque minute · heures de Dakar</small></div>
    <div class="chips">
      <?php if (estAdmin() && $nbAttente > 0): ?><a class="chip" style="background:#fee2e2;color:#991b1b;text-decoration:none" href="#empechements"><i class="fa-solid fa-triangle-exclamation"></i> <?= (int)$nbAttente ?> empêchement(s) à valider</a><?php endif; ?>
      <a class="btn btn-o btn-s" href="<?= estAdmin() ? 'admin.php' : 'gestionnaire.php' ?>"><i class="fa-solid fa-arrow-left"></i> Retour</a>
      <span class="chip"><i class="fa-solid fa-user"></i> <?= $h($_SESSION['utilisateur']) ?></span>
    </div>
  </div>
  <div class="contenu">
    <?php if ($message): ?><div class="flash ok"><?= $h($message) ?></div><?php endif; ?>
    <?php if ($erreurTable): ?>
        <div class="flash err">La table <code>garde_pharmacie</code> n'a pas pu être créée. Vérifiez les droits de l'utilisateur PostgreSQL.</div>
    <?php else: ?>

    <div class="card">
        <h2>Programmer une garde</h2><p class="sous">Choisissez la pharmacie et la période.</p>
        <form method="POST" action="php/garde_action.php" id="form-garde">
            <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
            <input type="hidden" name="op" value="ajouter">
            <div class="fg">
                <div><label for="g-pharmacie">Pharmacie</label>
                    <select name="structure_id" id="g-pharmacie" required>
                        <option value="">Choisir une pharmacie…</option>
                        <?php foreach ($pharmacies as $p): ?>
                            <option value="<?= (int)$p['id'] ?>"><?= $h($p['nom']) ?><?= $p['quartier'] ? ' — ' . $h($p['quartier']) : '' ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div><label for="g-debut">Début</label><input type="datetime-local" name="debut" id="g-debut" required></div>
                <div><label for="g-fin">Fin</label><input type="datetime-local" name="fin" id="g-fin" required></div>
                <div><label for="g-tel">Téléphone (facultatif)</label><input type="text" name="telephone" id="g-tel" maxlength="30" placeholder="77 000 00 00"></div>
                <div><button type="submit" class="btn btn-p"><i class="fa-solid fa-floppy-disk"></i> Enregistrer la garde</button></div>
            </div>
            <div class="pre"><span>Raccourcis :</span>
                <button type="button" data-preset="nuit">Cette nuit (20h → 8h)</button>
                <button type="button" data-preset="24h">24 heures</button>
                <button type="button" data-preset="semaine">Une semaine</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Publier le calendrier de la semaine</h2>
        <p class="sous">Cochez toutes les pharmacies de garde d'une même période (par exemple du samedi au samedi suivant), puis publiez en une fois.</p>
        <form method="POST" action="php/garde_action.php" id="form-calendrier">
            <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
            <input type="hidden" name="op" value="calendrier">
            <div class="fg">
                <div><label for="c-debut">Début</label><input type="datetime-local" name="debut" id="c-debut" required></div>
                <div><label for="c-fin">Fin</label><input type="datetime-local" name="fin" id="c-fin" required></div>
                <div><button type="button" class="btn btn-o" id="c-sam">Samedi → samedi suivant</button></div>
            </div>
            <label style="margin-top:16px">Pharmacies de garde sur cette période
                <button type="button" class="btn btn-o btn-s" id="c-tout" style="margin-left:10px">Tout cocher / décocher</button></label>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:6px 16px;max-height:260px;overflow:auto;border:1px solid var(--bord);border-radius:10px;padding:12px">
                <?php foreach ($pharmacies as $p): ?>
                    <label style="display:flex;gap:8px;align-items:center;font-weight:500;margin:0"><input type="checkbox" name="structure_ids[]" value="<?= (int)$p['id'] ?>" style="width:auto"> <?= $h($p['nom']) ?><?= $p['quartier'] ? ' — ' . $h($p['quartier']) : '' ?></label>
                <?php endforeach; ?>
            </div>
            <button type="submit" class="btn btn-p" style="margin-top:14px"><i class="fa-solid fa-calendar-check"></i> Publier le calendrier</button>
        </form>
    </div>

    <div class="card" id="empechements">
        <h2>Déclarer un empêchement</h2>
        <p class="sous"><?= estAdmin()
            ? "Une pharmacie ne pourra pas ouvrir sur une période : en tant qu'administrateur, l'indisponibilité est publiée immédiatement."
            : "Une pharmacie ne pourra pas ouvrir sur une période : la demande est envoyée à l'administrateur, qui la valide avant publication." ?></p>
        <form method="POST" action="php/garde_action.php">
            <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
            <input type="hidden" name="op" value="empechement">
            <div class="fg">
                <div><label for="e-pharmacie">Pharmacie</label>
                    <select name="structure_id" id="e-pharmacie" required>
                        <option value="">Choisir une pharmacie…</option>
                        <?php foreach ($pharmacies as $p): ?><option value="<?= (int)$p['id'] ?>"><?= $h($p['nom']) ?><?= $p['quartier'] ? ' — ' . $h($p['quartier']) : '' ?></option><?php endforeach; ?>
                    </select></div>
                <div><label for="e-debut">Indisponible de</label><input type="datetime-local" name="debut" id="e-debut" required></div>
                <div><label for="e-fin">À</label><input type="datetime-local" name="fin" id="e-fin" required></div>
                <div><label for="e-motif">Motif</label><input type="text" name="motif" id="e-motif" maxlength="200" required placeholder="Ex. : panne, décès, congé…"></div>
                <div><button type="submit" class="btn btn-p"><i class="fa-solid fa-ban"></i> <?= estAdmin() ? 'Publier l\'empêchement' : 'Envoyer à l\'administrateur' ?></button></div>
            </div>
        </form>
    </div>

    <div class="card"><h2>Empêchements <span class="badge b-att"><?= count($empeche) ?></span></h2>
        <p class="sous">En attente de validation, et indisponibilités confirmées à venir ou en cours.</p>
        <?php if (!$empeche): ?><p class="vide">Aucun empêchement.</p><?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Pharmacie</th><th>Indisponible du</th><th>Au</th><th>Motif</th><th>Déclaré par</th><th>État</th><th>Actions</th></tr></thead><tbody>
            <?php foreach ($empeche as $e): ?>
            <tr>
                <td><strong><?= $h($e['nom']) ?></strong><br><small style="color:#64748b"><?= $h($e['quartier']) ?></small></td>
                <td><?= $h($e['debut_txt']) ?></td><td><?= $h($e['fin_txt']) ?></td>
                <td><?= $h($e['motif']) ?></td><td><?= $h($e['declare_par']) ?></td>
                <td><?= $e['statut'] === 'en_attente' ? '<span class="badge b-att">En attente</span>' : '<span class="badge b-no">Publié</span>' ?></td>
                <td><div style="display:flex;gap:6px;flex-wrap:wrap">
                <?php if (estAdmin() && $e['statut'] === 'en_attente'): ?>
                    <form method="POST" action="php/garde_action.php"><input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="op" value="emp_confirmer"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>"><button class="btn btn-p btn-s" type="submit">Confirmer</button></form>
                    <form method="POST" action="php/garde_action.php"><input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="op" value="emp_refuser"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>"><button class="btn btn-o btn-s" type="submit">Refuser</button></form>
                <?php endif; ?>
                <?php if (estAdmin() || ($e['statut'] === 'en_attente' && $e['declare_par'] === $_SESSION['utilisateur'])): ?>
                    <form method="POST" action="php/garde_action.php" onsubmit="return confirm('Supprimer cet empêchement ?');"><input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="op" value="emp_supprimer"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>"><button class="btn btn-o btn-s" style="color:#b91c1c" type="submit">Supprimer</button></form>
                <?php endif; ?>
                </div></td>
            </tr>
            <?php endforeach; ?></tbody></table></div>
        <?php endif; ?>
    </div>

    <div class="card"><h2>De garde en ce moment <span class="badge b-ok"><?= count($enCours) ?></span></h2><p class="sous">Pharmacies actuellement de garde</p>
        <?php tableauGardes($enCours, 'terminer', $h, $csrf); ?></div>

    <div class="card"><h2>À venir <span class="badge b-att"><?= count($aVenir) ?></span></h2><p class="sous">Gardes programmées</p>
        <?php tableauGardes($aVenir, 'supprimer', $h, $csrf); ?></div>

    <div class="card"><h2>Dernières gardes terminées</h2><p class="sous">15 dernières</p>
        <?php tableauGardes($terminees, null, $h, $csrf); ?></div>
    <?php endif; ?>
  </div>
</div>

<script>
(function(){
  var d=document.getElementById('g-debut'), f=document.getElementById('g-fin');
  if(!d||!f) return;
  function fmt(x){var p=function(n){return String(n).padStart(2,'0');};return x.getFullYear()+'-'+p(x.getMonth()+1)+'-'+p(x.getDate())+'T'+p(x.getHours())+':'+p(x.getMinutes());}
  document.querySelectorAll('[data-preset]').forEach(function(b){
    b.addEventListener('click',function(){
      var a=new Date(), e;
      if(b.dataset.preset==='nuit'){a.setHours(20,0,0,0);e=new Date(a);e.setDate(e.getDate()+1);e.setHours(8,0,0,0);}
      else if(b.dataset.preset==='24h'){a.setMinutes(0,0,0);e=new Date(a.getTime()+24*3600*1000);}
      else{a.setMinutes(0,0,0);e=new Date(a.getTime()+7*24*3600*1000);}
      d.value=fmt(a); f.value=fmt(e);
    });
  });
})();
(function(){
  var cd=document.getElementById('c-debut'), cf=document.getElementById('c-fin');
  if(!cd||!cf) return;
  function fmt(x){var p=function(n){return String(n).padStart(2,'0');};return x.getFullYear()+'-'+p(x.getMonth()+1)+'-'+p(x.getDate())+'T'+p(x.getHours())+':'+p(x.getMinutes());}
  document.getElementById('c-sam').addEventListener('click',function(){
    var a=new Date(); a.setHours(8,0,0,0);
    var jour=a.getDay(); // 6 = samedi
    a.setDate(a.getDate()+((6-jour+7)%7));
    var e=new Date(a); e.setDate(e.getDate()+7);
    cd.value=fmt(a); cf.value=fmt(e);
  });
  var coche=false;
  document.getElementById('c-tout').addEventListener('click',function(){
    coche=!coche;
    document.querySelectorAll('#form-calendrier input[type=checkbox]').forEach(function(c){c.checked=coche;});
  });
})();
</script>
<script src="js/chatbot.js?v=3" defer></script>
</body>
</html>