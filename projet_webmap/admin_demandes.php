<?php
// Administration : traitement des demandes envoyées par les gestionnaires
require 'php/config.php';
require 'php/auth.php';
if (!estAdmin()) { header('Location: login.php'); exit; }

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$MOTIFS = [
    'position'        => 'Position incorrecte',
    'fermee'          => 'Structure fermée ou déménagée',
    'info_incorrecte' => 'Nom ou type incorrect',
    'info_manquante'  => 'Information manquante',
    'autre'           => 'Autre problème'
];
$STATUTS = ['en_attente' => ['En attente', 'b-att'], 'approuvee' => ['Acceptée', 'b-ok'], 'refusee' => ['Refusée', 'b-no']];
$csrf = csrfToken();
$flash = null; $erreur = '';

/* ---------- Traitement d'une demande ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $id  = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
    $dec = (string)($_POST['decision'] ?? '');
    $rep = trim((string)($_POST['reponse'] ?? ''));
    if ($id && isset($STATUTS[$dec]) && $dec !== 'en_attente' && mb_strlen($rep) <= 1000) {
        $maj = function () use ($pdo, $dec, $rep, $id) {
            $st = $pdo->prepare("UPDATE demandes SET statut = :s, reponse = :r, traite_par = :p WHERE id = :id AND statut = 'en_attente'");
            $st->execute([':s' => $dec, ':r' => $rep !== '' ? $rep : null, ':p' => $_SESSION['utilisateur'], ':id' => $id]);
            return $st->rowCount();
        };
        try {
            try { $n = $maj(); }
            catch (PDOException $e1) {
                // Colonnes manquantes dans une ancienne base : on les ajoute puis on réessaie
                $pdo->exec("ALTER TABLE demandes ADD COLUMN IF NOT EXISTS reponse TEXT");
                $pdo->exec("ALTER TABLE demandes ADD COLUMN IF NOT EXISTS traite_par VARCHAR(100)");
                $n = $maj();
            }
            if ($n) { logAction($pdo, 'Traitement demande', "Demande #$id : $dec"); $_SESSION['flash'] = ['ok', 'Demande traitée.']; }
            else { $_SESSION['flash'] = ['err', 'Cette demande a déjà été traitée.']; }
        } catch (PDOException $e) {
            error_log('admin_demandes : ' . $e->getMessage());
            $_SESSION['flash'] = ['err', 'Erreur lors du traitement : ' . $e->getMessage()];
        }
    } else { $_SESSION['flash'] = ['err', 'Données invalides.']; }
    header('Location: admin_demandes.php' . (isset($_GET['etat']) ? '?etat=' . urlencode($_GET['etat']) : '')); exit;
}
if (!empty($_SESSION['flash'])) { $flash = $_SESSION['flash']; unset($_SESSION['flash']); }

/* ---------- Lecture ---------- */
$etat = $_GET['etat'] ?? 'en_attente';
if (!isset($STATUTS[$etat]) && $etat !== 'toutes') { $etat = 'en_attente'; }
$nb = ['en_attente' => 0, 'approuvee' => 0, 'refusee' => 0]; $demandes = [];
try {
    foreach ($pdo->query("SELECT statut, COUNT(*) n FROM demandes GROUP BY statut") as $r) { $nb[$r['statut']] = (int)$r['n']; }
    $sql = "SELECT d.*, s.nom AS structure_nom FROM demandes d LEFT JOIN structure_sanitaire s ON s.id = d.structure_id";
    $p = [];
    if ($etat !== 'toutes') { $sql .= " WHERE d.statut = :e"; $p[':e'] = $etat; }
    $st = $pdo->prepare($sql . " ORDER BY d.cree_le DESC"); $st->execute($p); $demandes = $st->fetchAll();
} catch (PDOException $e) { error_log('admin_demandes : ' . $e->getMessage()); $erreur = "Impossible de lire la table des demandes (migration_gestionnaire.sql exécuté ?)."; }
$pageActive = 'signalements';
?>
<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Demandes gestionnaires · Administration · Santé Thiès</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<?php require 'php/style_admin.php'; ?>
<style>
.dm { max-width:1000px; margin:0 auto; padding:28px 28px 48px; font-family:'Inter',system-ui,sans-serif; }
.dm h1 { margin:0; font-size:1.75rem; font-weight:800; letter-spacing:-.02em; } .dm .sub { color:#64748b; margin:4px 0 20px; }
.dm-tabs { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:18px; }
.dm-tabs a { padding:9px 16px; border-radius:999px; background:#fff; border:1px solid #e2e8f0; color:#475569; font-weight:600; font-size:.86rem; text-decoration:none; }
.dm-tabs a.on { background:#1d6df2; border-color:#1d6df2; color:#fff; }
.dm-c { background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:20px 22px; margin-bottom:14px; box-shadow:0 2px 10px rgba(15,23,42,.04); }
.dm-t { display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:center; margin-bottom:8px; }
.dm-t b { font-size:1rem; } .dm-m { color:#64748b; font-size:.82rem; }
.dm-msg { margin:10px 0 0; padding:12px 14px; background:#f8fafc; border-radius:10px; white-space:pre-wrap; }
.dm-f { margin-top:14px; display:grid; gap:10px; }
.dm-f textarea { width:100%; min-height:60px; padding:10px 12px; border:1px solid #e2e8f0; border-radius:10px; font:500 .9rem 'Inter',sans-serif; }
.dm-b { display:flex; gap:10px; flex-wrap:wrap; }
.dm-b button { padding:9px 18px; border-radius:10px; border:0; font:700 .85rem 'Inter',sans-serif; cursor:pointer; color:#fff; }
.dm-b .ok { background:#16a373; } .dm-b .no { background:#d64545; }
.b-att,.b-ok,.b-no { display:inline-block; padding:4px 12px; border-radius:999px; font-size:.76rem; font-weight:700; }
.b-att { background:#fef3dc; color:#b7791f; } .b-ok { background:#e2f6ee; color:#0b7a55; } .b-no { background:#fdeaea; color:#c0352b; }
.dm-rep { margin-top:10px; padding:10px 14px; border-left:3px solid #1d6df2; background:#eef4ff; border-radius:8px; font-size:.88rem; }
.dm-vide { text-align:center; padding:40px; color:#64748b; background:#fff; border:1px dashed #cbd5e1; border-radius:16px; }
.dm .ok-m,.dm .ko-m { padding:12px 16px; margin-bottom:16px; border-radius:10px; font-weight:600; } .dm .ok-m { background:#e5f7f0; color:#0b6b4c; } .dm .ko-m { background:#fdeaea; color:#b42318; }
</style>
<script src="js/theme.js"></script>
<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head><body>
<?php require 'php/menu.php'; ?>
<main class="dm">
  <h1>Demandes des gestionnaires</h1>
  <p class="sub"><?= $nb['en_attente'] ?> demande(s) en attente de traitement.</p>
  <?php if ($flash): ?><div class="<?= $flash[0] === 'ok' ? 'ok-m' : 'ko-m' ?>"><?= h($flash[1]) ?></div><?php endif; ?>
  <?php if ($erreur): ?><div class="ko-m"><?= h($erreur) ?></div><?php endif; ?>
  <div class="dm-tabs">
    <a href="?etat=en_attente" class="<?= $etat === 'en_attente' ? 'on' : '' ?>">En attente (<?= $nb['en_attente'] ?>)</a>
    <a href="?etat=approuvee" class="<?= $etat === 'approuvee' ? 'on' : '' ?>">Acceptées (<?= $nb['approuvee'] ?>)</a>
    <a href="?etat=refusee" class="<?= $etat === 'refusee' ? 'on' : '' ?>">Refusées (<?= $nb['refusee'] ?>)</a>
    <a href="?etat=toutes" class="<?= $etat === 'toutes' ? 'on' : '' ?>">Toutes</a>
  </div>
  <?php if (!$demandes && !$erreur): ?><div class="dm-vide">Aucune demande dans cette catégorie.</div><?php endif; ?>
  <?php foreach ($demandes as $r): [$lib, $cl] = $STATUTS[$r['statut']] ?? [$r['statut'], 'b-att']; ?>
  <div class="dm-c">
    <div class="dm-t"><b><?= h($r['structure_nom'] ?: 'Structure #' . $r['structure_id']) ?></b><span class="<?= $cl ?>"><?= h($lib) ?></span></div>
    <div class="dm-m"><?= h($MOTIFS[$r['motif']] ?? $r['motif']) ?> · par <b><?= h($r['gestionnaire']) ?></b> · <?= h(date('d/m/Y H:i', strtotime((string)$r['cree_le']))) ?></div>
    <div class="dm-msg"><?= h($r['message']) ?></div>
    <?php if ($r['statut'] === 'en_attente'): ?>
    <form class="dm-f" method="post" action="admin_demandes.php?etat=<?= h($etat) ?>">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <textarea name="reponse" maxlength="1000" placeholder="Réponse au gestionnaire (facultatif)"></textarea>
      <div class="dm-b"><button class="ok" name="decision" value="approuvee">Accepter</button><button class="no" name="decision" value="refusee">Refuser</button></div>
    </form>
    <?php elseif ($r['reponse'] || $r['traite_par']): ?>
    <div class="dm-rep"><b>Traitée par <?= h($r['traite_par'] ?: '—') ?> :</b> <?= $r['reponse'] ? h($r['reponse']) : 'Aucun commentaire.' ?></div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</main>
</div>
</body></html>