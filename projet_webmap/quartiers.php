<?php
require 'php/config.php';
require 'php/auth.php';
if (!estAdmin()) { header('Location: login.php'); exit; }

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$ACT = "COALESCE(s.statut::text, 'true') IN ('true', 't', '1')";
$q = []; $erreur = '';
try {
    $q = $pdo->query("SELECT q.id, q.quartier, q.commune, q.departement, q.milieu, q.cav,
            ROUND((ST_Area(ST_Transform(q.geom, 4326)::geography) / 1000000)::numeric, 2) AS km2,
            COUNT(s.id) AS nb
        FROM quartiers q
        LEFT JOIN structure_sanitaire s ON ST_Within(ST_Transform(s.geom, 4326), ST_Transform(q.geom, 4326)) AND $ACT
        GROUP BY q.id, q.quartier, q.commune, q.departement, q.milieu, q.cav, q.geom
        ORDER BY q.commune, q.quartier")->fetchAll();
} catch (PDOException $e) { error_log('quartiers : ' . $e->getMessage()); $erreur = "Impossible de lire la table des quartiers."; }
$communes = array_values(array_unique(array_column($q, 'commune'))); sort($communes);
$total = count($q); $sans = count(array_filter($q, function ($r) { return (int)$r['nb'] === 0; }));
$nbBien = count(array_filter($q, function ($r) { return (int)$r['nb'] >= 3; }));
$nbFaible = count(array_filter($q, function ($r) { return (int)$r['nb'] >= 1 && (int)$r['nb'] < 3; }));
$maxNb = $q ? max(array_map(function ($r) { return (int)$r['nb']; }, $q)) : 1; if ($maxNb < 1) { $maxNb = 1; }
$pageActive = 'quartiers';
?>
<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Gestion des quartiers · Administration · Santé Thiès</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<?php require 'php/style_admin.php'; ?>
<style>
.qt { max-width:1240px; margin:0 auto; padding:28px 28px 48px; font-family:'Inter',system-ui,sans-serif; color:#0f172a; }
.qt-head { display:flex; align-items:flex-end; justify-content:space-between; gap:16px; flex-wrap:wrap; margin-bottom:22px; }
.qt-head h1 { margin:0; font-size:1.75rem; font-weight:800; letter-spacing:-.02em; }
.qt-head p { margin:4px 0 0; color:#64748b; font-size:.95rem; }
.qt-cta { display:inline-flex; align-items:center; gap:9px; padding:11px 18px; border-radius:12px; background:#1d6df2; border:0; color:#fff; font:600 .88rem 'Inter',sans-serif; text-decoration:none; box-shadow:0 6px 16px rgba(29,109,242,.25); transition:transform .15s, box-shadow .15s; }
.qt-cta:hover { background:#1859c9; transform:translateY(-1px); color:#fff; }
.qt-cta svg { width:17px; height:17px; }

.qt-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:20px; }
.qt-stat { display:flex; align-items:center; gap:14px; padding:16px 18px; background:#fff; border:1px solid #e2e8f0; border-radius:16px; cursor:pointer; text-align:left; font-family:inherit; transition:box-shadow .15s, transform .15s, border-color .15s; }
.qt-stat:hover { transform:translateY(-2px); box-shadow:0 10px 24px rgba(15,23,42,.08); }
.qt-stat.on { border-color:#1d6df2; box-shadow:0 0 0 3px rgba(29,109,242,.15); }
.qt-ico { flex:none; width:44px; height:44px; border-radius:12px; display:grid; place-items:center; }
.qt-ico svg { width:22px; height:22px; }
.qt-stat b { display:block; font-size:1.55rem; line-height:1.1; font-weight:800; }
.qt-stat span { color:#64748b; font-size:.8rem; font-weight:500; }
.i-all { background:#e8f0fe; color:#1d6df2; } .i-ok { background:#e2f6ee; color:#0b7a55; } .i-mid { background:#fef3dc; color:#b7791f; } .i-no { background:#fdeaea; color:#c0352b; }

.qt-card { background:#fff; border:1px solid #e2e8f0; border-radius:20px; box-shadow:0 2px 10px rgba(15,23,42,.04); overflow:hidden; }
.qt-bar { display:grid; grid-template-columns:minmax(220px,1.6fr) minmax(170px,1fr) minmax(190px,1fr); gap:12px; padding:18px 20px; border-bottom:1px solid #eef2f6; }
.qt-champ { position:relative; }
.qt-champ svg { position:absolute; left:14px; top:50%; transform:translateY(-50%); width:18px; height:18px; color:#94a3b8; pointer-events:none; }
.qt-bar input, .qt-bar select { width:100%; margin:0; padding:12px 14px; border:1px solid #e2e8f0; border-radius:12px; background-color:#f8fafc; font:500 .92rem 'Inter',sans-serif; color:#0f172a; transition:border-color .15s, box-shadow .15s, background .15s; }
.qt-bar input { padding-left:42px; }
.qt-bar input:focus, .qt-bar select:focus { outline:0; background-color:#fff; border-color:#1d6df2; box-shadow:0 0 0 3px rgba(29,109,242,.15); }
.qt-sub { display:flex; align-items:center; justify-content:space-between; padding:12px 22px; color:#64748b; font-size:.84rem; background:#fbfcfe; border-bottom:1px solid #eef2f6; }
.qt-sub b { color:#0f172a; }
.qt-reset { background:none; border:0; padding:0; color:#1d6df2; font:600 .84rem 'Inter',sans-serif; cursor:pointer; }
.qt-reset:hover { text-decoration:underline; background:none; }

.qt-tw { overflow-x:auto; }
.qt table { width:100%; border-collapse:separate; border-spacing:0; }
.qt th { padding:13px 22px; text-align:left; background:#fff; color:#94a3b8; font-size:.72rem; font-weight:700; letter-spacing:.07em; text-transform:uppercase; border-bottom:1px solid #eef2f6; white-space:nowrap; }
.qt td { padding:14px 22px; border-bottom:1px solid #f1f5f9; font-size:.9rem; vertical-align:middle; }
.qt tbody tr { transition:background .12s; }
.qt tbody tr:hover td { background:#f6f9ff; }
.qt tbody tr:last-child td { border-bottom:0; }
.qt .r { text-align:right; }
.qt-nom { display:flex; align-items:center; gap:13px; }
.qt-av { flex:none; width:38px; height:38px; border-radius:11px; display:grid; place-items:center; font-weight:800; font-size:.9rem; }
.qt-nom b { display:block; font-weight:700; font-size:.92rem; letter-spacing:.01em; }
.qt-nom small { color:#94a3b8; font-size:.76rem; }
.qt-pill { display:inline-block; padding:3px 11px; border-radius:999px; background:#f1f5f9; color:#475569; font-size:.74rem; font-weight:700; letter-spacing:.03em; }
.qt-pill.urb { background:#e8f0fe; color:#1d6df2; } .qt-pill.rur { background:#e2f6ee; color:#0b7a55; }
.qt-surf { color:#475569; font-variant-numeric:tabular-nums; white-space:nowrap; }
.qt-nb { display:flex; align-items:center; justify-content:flex-end; gap:12px; }
.qt-nb b { min-width:18px; text-align:right; font-weight:800; font-variant-numeric:tabular-nums; }
.qt-jauge { width:90px; height:7px; border-radius:99px; background:#eef2f6; overflow:hidden; }
.qt-jauge i { display:block; height:100%; border-radius:99px; }
.bdg { display:inline-flex; align-items:center; gap:7px; padding:5px 13px; border-radius:999px; font-size:.78rem; font-weight:700; white-space:nowrap; }
.bdg::before { content:''; width:7px; height:7px; border-radius:50%; background:currentColor; }
.b-ok { background:#e2f6ee; color:#0b7a55; } .b-info { background:#fef3dc; color:#b7791f; } .b-no { background:#fdeaea; color:#c0352b; }
.vide { padding:44px 20px; text-align:center; color:#64748b; }
.qt .msg.ko { padding:13px 16px; margin-bottom:16px; background:#fdeaea; color:#b42318; border-radius:12px; font-weight:600; }
@media (max-width:1000px) { .qt-stats { grid-template-columns:repeat(2,1fr); } .qt-bar { grid-template-columns:1fr; } }
@media (max-width:560px) { .qt { padding:18px 14px 36px; } .qt-stats { grid-template-columns:1fr; } .qt-jauge { display:none; } .qt td, .qt th { padding:12px 14px; } }
</style>
<script src="js/theme.js"></script>
<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head><body>
<?php require 'php/menu.php'; ?>
<main class="qt">
  <div class="qt-head">
    <div><h1>Gestion des quartiers</h1><p><?= $total ?> quartier(s), dont <?= $sans ?> sans structure sanitaire active.</p></div>
    <a class="qt-cta" href="index.html?analyse=sans_structure"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3 3 6v15l6-3 6 3 6-3V3l-6 3-6-3z"/><path d="M9 3v15M15 6v15"/></svg>Voir les quartiers sans structure sur la carte</a>
  </div>
  <?php if ($erreur): ?><div class="msg ko"><?= h($erreur) ?></div><?php endif; ?>

  <div class="qt-stats">
    <button type="button" class="qt-stat on" data-s=""><span class="qt-ico i-all"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3 3 6v15l6-3 6 3 6-3V3l-6 3-6-3z"/></svg></span><div><b><?= $total ?></b><span>Quartiers</span></div></button>
    <button type="button" class="qt-stat" data-s="3"><span class="qt-ico i-ok"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span><div><b><?= $nbBien ?></b><span>Bien équipés</span></div></button>
    <button type="button" class="qt-stat" data-s="1"><span class="qt-ico i-mid"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg></span><div><b><?= $nbFaible ?></b><span>Couverture faible</span></div></button>
    <button type="button" class="qt-stat" data-s="0"><span class="qt-ico i-no"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/></svg></span><div><b><?= $sans ?></b><span>Sans structure</span></div></button>
  </div>

  <div class="qt-card">
    <div class="qt-bar">
      <div class="qt-champ"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg><input type="search" id="rech" placeholder="Rechercher un quartier…" autocomplete="off"></div>
      <select id="fc"><option value="">Toutes les communes</option><?php foreach ($communes as $c): ?><option><?= h($c) ?></option><?php endforeach; ?></select>
      <select id="fs"><option value="">Toutes les couvertures</option><option value="0">Sans structure</option><option value="1">1 à 2 structures</option><option value="3">3 structures ou plus</option></select>
    </div>
    <div class="qt-sub"><span id="cpt"></span><button type="button" class="qt-reset" id="raz">Réinitialiser les filtres</button></div>
    <div class="qt-tw"><table>
      <thead><tr><th>Quartier</th><th>Commune</th><th>Milieu</th><th class="r">Surface</th><th class="r">Structures actives</th><th>Couverture</th></tr></thead>
      <tbody id="tb">
      <?php foreach ($q as $r): $n = (int)$r['nb']; $cl = $n >= 3 ? 'b-ok' : ($n >= 1 ? 'b-info' : 'b-no'); $lb = $n >= 3 ? 'Bien équipé' : ($n >= 1 ? 'Faible' : 'Aucune structure'); $cat = $n >= 3 ? '3' : ($n >= 1 ? '1' : '0');
            $col = $n >= 3 ? '#16a373' : ($n >= 1 ? '#d98a06' : '#d64545'); $av = $n >= 3 ? 'background:#e2f6ee;color:#0b7a55' : ($n >= 1 ? 'background:#fef3dc;color:#b7791f' : 'background:#fdeaea;color:#c0352b');
            $mil = strtolower((string)$r['milieu']); $mc = $mil === 'urbain' ? 'urb' : ($mil === 'rural' ? 'rur' : ''); ?>
        <tr data-r="<?= h($r['quartier'] . ' ' . $r['commune']) ?>" data-c="<?= h($r['commune']) ?>" data-s="<?= $cat ?>">
          <td><div class="qt-nom"><span class="qt-av" style="<?= $av ?>"><?= h(mb_strtoupper(mb_substr((string)$r['quartier'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span><div><b><?= h($r['quartier']) ?></b></div></div></td>
          <td><?= h($r['commune']) ?></td>
          <td><span class="qt-pill <?= $mc ?>"><?= h($r['milieu'] ?: '—') ?></span></td>
          <td class="r qt-surf"><?= number_format((float)$r['km2'], 2, ',', ' ') ?> km²</td>
          <td class="r"><div class="qt-nb"><div class="qt-jauge"><i style="width:<?= round($n / $maxNb * 100) ?>%;background:<?= $col ?>"></i></div><b><?= $n ?></b></div></td>
          <td><span class="bdg <?= $cl ?>"><?= $lb ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <div class="vide" id="vide" style="display:none">Aucun quartier ne correspond.</div>
  </div>
</main>
</div>
<script>
const rech=document.getElementById('rech'),fc=document.getElementById('fc'),fs=document.getElementById('fs'),cards=document.querySelectorAll('.qt-stat');
function norm(s){return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');}
function filtrer(){const t=norm(rech.value).trim();let n=0;const l=document.querySelectorAll('#tb tr');
 l.forEach(tr=>{const ok=norm(tr.dataset.r).includes(t)&&(!fc.value||tr.dataset.c===fc.value)&&(!fs.value||tr.dataset.s===fs.value);tr.style.display=ok?'':'none';if(ok)n++;});
 document.getElementById('cpt').innerHTML='<b>'+n+'</b> / '+l.length+' résultat(s)';document.getElementById('vide').style.display=n?'none':'';
 cards.forEach(c=>c.classList.toggle('on',c.dataset.s===fs.value));
 document.getElementById('raz').style.visibility=(rech.value||fc.value||fs.value)?'visible':'hidden';}
[rech,fc,fs].forEach(e=>e.addEventListener('input',filtrer));
cards.forEach(c=>c.addEventListener('click',()=>{fs.value=c.dataset.s;filtrer();}));
document.getElementById('raz').addEventListener('click',()=>{rech.value='';fc.value='';fs.value='';filtrer();});
filtrer();
</script>
</body></html>