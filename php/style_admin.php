<?php
// Style commun des pages d'administration : require 'php/style_admin.php';
// N'affiche que du CSS (aucune logique).
?>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root {
  --side:#0b1d2a; --side-2:#13303f; --side-txt:#a9bac7; --accent:#22c3d6; --brand:#0e8f9c; --brand-d:#0b7a85;
  --bg:#f3f6f9; --white:#fff; --ink:#0f1f2e; --muted:#64748b; --border:#e3e9ef;
  --red:#d64545; --green:#16a373; --amber:#d98a06;
  --font:'Plus Jakarta Sans',system-ui,sans-serif; --sw:236px;
}
* { box-sizing:border-box; }
html { font-size:15px; }
body { margin:0; font-family:var(--font); background:var(--bg); color:var(--ink); line-height:1.5; -webkit-font-smoothing:antialiased; }
a { color:var(--brand); }
:focus-visible { outline:2px solid var(--accent); outline-offset:2px; }

/* ===== Mise en page : sans barre latérale, le contenu est centré avec des marges ===== */
body:not(:has(.sidebar)) { max-width:1180px; margin:0 auto; padding:32px 28px 56px; }
.sidebar { position:fixed; inset:0 auto 0 0; width:var(--sw); background:var(--side); display:flex; flex-direction:column; z-index:200; }
.sidebar .brand { display:flex; align-items:center; gap:11px; padding:16px; text-decoration:none; color:#fff; font-weight:800; }
.sidebar .menu { flex:1; overflow-y:auto; padding:4px 10px 10px; }
.sidebar .menu a, .sidebar .menu button { display:flex; align-items:center; gap:11px; width:100%; padding:9px 11px; margin-bottom:1px; border:0; border-radius:9px; background:none; color:var(--side-txt); font:500 .86rem var(--font); text-decoration:none; cursor:pointer; text-align:left; }
.sidebar .menu a:hover, .sidebar .menu button:hover { background:var(--side-2); color:#fff; }
.sidebar .menu .actif { background:var(--accent); color:#04222a; font-weight:700; }
.menu-titre { font-size:.68rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#6a8091; margin:14px 10px 5px; }
.main { margin-left:var(--sw); min-height:100vh; }
.contenu, .container { padding:28px 32px 48px; max-width:1240px; }
@media (max-width:900px) { .sidebar { display:none; } .main { margin-left:0; } .contenu, .container { padding:16px; } body:not(:has(.sidebar)) { padding:20px 16px 40px; } }

/* ===== Titres ===== */
h1 { margin:0 0 6px; font-size:1.6rem; font-weight:800; letter-spacing:-.02em; }
h1 + p, .sous-titre, .subtitle { margin:0 0 24px; color:var(--muted); font-size:.92rem; }
h2 { margin:0 0 16px; font-size:1.05rem; font-weight:800; }
h3 { margin:0 0 10px; font-size:.95rem; font-weight:700; }

/* ===== Cartes ===== */
.carte, .card, .panel, section.box { background:var(--white); border:1px solid var(--border); border-radius:14px; padding:24px 26px; margin:0 0 20px; box-shadow:0 1px 3px rgba(15,31,46,.05); }

/* ===== Formulaires : étiquette au-dessus, champ pleine largeur, espacement régulier ===== */
form { margin:0; }
label { display:block; margin:0 0 6px; font-size:.8rem; font-weight:700; color:#334155; }
form label:not(:first-of-type), form > div + div, form .champ + .champ { margin-top:16px; }
input:not([type=checkbox]):not([type=radio]):not([type=submit]):not([type=button]):not([type=hidden]):not([type=file]),
select, textarea {
  display:block; width:100%; max-width:100%; padding:10px 13px; margin:0 0 4px; border:1px solid #d3dce5; border-radius:10px;
  background:#fff; font:500 .9rem var(--font); color:var(--ink); transition:border-color .15s, box-shadow .15s;
}
input::placeholder, textarea::placeholder { color:#94a3b8; }
input:focus, select:focus, textarea:focus { border-color:var(--accent); outline:0; box-shadow:0 0 0 3px rgba(34,195,214,.2); }
input:-webkit-autofill { -webkit-box-shadow:0 0 0 40px #fff inset; }
input[type=checkbox], input[type=radio] { width:auto; accent-color:var(--brand); margin-right:6px; }
select { appearance:none; cursor:pointer; padding-right:34px;
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
  background-repeat:no-repeat; background-position:right 13px center; }
small, .aide, .note { color:var(--muted); font-size:.8rem; }
.note, .info { display:block; margin-top:14px; padding:11px 14px; background:#fdf6e3; border-left:3px solid var(--amber); border-radius:8px; color:#7a5200; font-size:.84rem; }

/* ===== Boutons ===== */
.btn, button, input[type=submit], a.btn {
  display:inline-flex; align-items:center; justify-content:center; gap:7px; padding:10px 16px; border-radius:10px;
  border:1px solid #d3dce5; background:#fff; color:var(--ink); font:600 .85rem var(--font); text-decoration:none; cursor:pointer;
  transition:background .15s, border-color .15s, color .15s;
}
.btn:hover, button:hover, input[type=submit]:hover { background:#f4f8fa; border-color:#bccad6; }
form button[type=submit]:not(.btn-danger):not(.danger):not(.btn-sec), .btn-p, .btn-primary, input[type=submit] { background:var(--brand); border-color:var(--brand); color:#fff; }
form button[type=submit]:not(.btn-danger):not(.danger):not(.btn-sec):hover, .btn-p:hover, .btn-primary:hover, input[type=submit]:hover { background:var(--brand-d); border-color:var(--brand-d); }
.btn-danger, button.danger, button[name*=suppr], button[value*=suppr], button[class*=suppr] { background:#fff; border-color:#f3c0c0; color:#b42318; }
.btn-danger:hover, button.danger:hover, button[name*=suppr]:hover, button[value*=suppr]:hover { background:#fdeaea; border-color:#e9a0a0; }
form > button[type=submit], form > .btn { margin-top:18px; }
.btn-sm { padding:6px 12px; font-size:.78rem; }

/* ===== Tableaux ===== */
.table-wrapper { overflow-x:auto; border:1px solid var(--border); border-radius:12px; }
table { width:100%; border-collapse:collapse; text-align:left; background:#fff; }
.carte table, .card table { margin-top:4px; }
th { padding:12px 18px; background:#f8fafc; color:var(--muted); font-weight:700; font-size:.74rem; letter-spacing:.04em; text-transform:uppercase; border-bottom:1px solid var(--border); white-space:nowrap; }
td { padding:14px 18px; border-bottom:1px solid var(--border); font-size:.88rem; vertical-align:middle; }
tbody tr:last-child td { border-bottom:0; }
tbody tr:hover td { background:#f9fcfd; }
td form { display:inline-block; margin:0 6px 0 0; }
td form > button, td button, td .btn { margin:0; padding:7px 13px; font-size:.8rem; }

/* ===== Badges et messages ===== */
.badge { display:inline-flex; align-items:center; padding:3px 11px; border-radius:20px; font-size:.74rem; font-weight:700; background:#eef2f6; color:#334155; }
.badge-actif, .b-actif, .vous { background:#e2f6ee; color:#0b7a55; }
.badge-inactif, .b-inactif { background:#fdeaea; color:#b42318; }
.vous { display:inline-block; margin-left:8px; padding:2px 9px; border-radius:20px; font-size:.72rem; font-weight:700; }
.alerte-ok, .alert-success, .succes, .ok { padding:13px 16px; margin:0 0 18px; background:#e5f7f0; color:#0b6b4c; border-radius:10px; font-weight:600; font-size:.88rem; }
.alerte-err, .alert-error, .erreur, .err { padding:13px 16px; margin:0 0 18px; background:#fdeaea; color:#b42318; border-radius:10px; font-weight:600; font-size:.88rem; }
</style>