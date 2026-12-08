/* Chatbot Santé Thiès : texte, voix, fichiers, conversations multiples, visite guidée et guidage pas à pas.
   Répond uniquement sur l'application (php/api_chatbot.php). */
(function () {
  if (window.__chatbotSanteThies) { return; }
  window.__chatbotSanteThies = true;

  /* ================= Styles ================= */
  var css = '' +
  '#cb-btn{position:fixed;right:22px;bottom:22px;width:58px;height:58px;border-radius:50%;border:0;background:#0e8f9c;color:#fff;cursor:pointer;box-shadow:0 8px 24px rgba(14,143,156,.45);z-index:2147483000;display:grid;place-items:center;transition:transform .15s}' +
  '#cb-btn:hover{transform:scale(1.07)}#cb-btn svg{width:28px;height:28px}' +
  '#cb-box{position:fixed;right:22px;bottom:94px;width:390px;max-width:calc(100vw - 24px);height:610px;max-height:calc(100vh - 110px);background:#fff;border-radius:18px;box-shadow:0 20px 50px rgba(15,23,42,.28);display:none;flex-direction:column;overflow:hidden;z-index:2147483000;font-family:Inter,system-ui,sans-serif;font-size:14px;color:#0f172a}' +
  '#cb-box.open{display:flex}#cb-box button{font-family:inherit}' +
  '#cb-head{background:linear-gradient(135deg,#0b1b2e,#0e8f9c);color:#fff;padding:12px 10px 12px 16px;display:flex;align-items:center;gap:5px;height:58px;flex:none}' +
  '#cb-head .t{flex:1;min-width:0}#cb-head b{display:block;font-size:15px;white-space:nowrap}#cb-head small{opacity:.8;font-size:11.5px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}' +
  '#cb-head .ib{flex:none;background:rgba(255,255,255,.12);border:0;color:#fff;width:34px;height:34px;border-radius:10px;cursor:pointer;display:grid;place-items:center}#cb-head .ib:hover{background:rgba(255,255,255,.25)}#cb-head .ib.on{background:#22c3d6;color:#04222a}#cb-head .ib svg{width:18px;height:18px}' +
  '#cb-msgs{flex:1;overflow-y:auto;padding:14px;background:#f4f7fa;display:flex;flex-direction:column;gap:8px}' +
  '.cb-sep{align-self:center;font-size:11.5px;color:#64748b;background:#e6ecf2;border-radius:999px;padding:2px 12px;margin:4px 0}' +
  '.cb-m{max-width:88%;padding:10px 13px;border-radius:14px;line-height:1.45;word-wrap:break-word}' +
  '.cb-b{background:#fff;border:1px solid #e2e8f0;align-self:flex-start;border-bottom-left-radius:4px}' +
  '.cb-u{background:#0e8f9c;color:#fff;align-self:flex-end;border-bottom-right-radius:4px}' +
  '.cb-h{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:6px;font-size:11px;opacity:.6}' +
  '.cb-spk{background:none;border:0;padding:2px 4px;color:#0b7a85;cursor:pointer;display:inline-flex;align-items:center;gap:4px;font-size:11.5px;font-weight:600;opacity:1}.cb-spk svg{width:15px;height:15px}.cb-spk.on{color:#d64545}' +
  '.cb-l{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}' +
  '.cb-l a{background:#e6f6f8;color:#0b7a85;padding:6px 11px;border-radius:999px;font-weight:600;font-size:12.5px;text-decoration:none}.cb-l a:hover{background:#cdeef2}' +
  '.cb-f{display:flex;align-items:center;gap:8px;margin-top:6px;padding:8px 10px;border-radius:10px;color:inherit;text-decoration:none;font-size:12.5px;font-weight:600;word-break:break-all}' +
  '.cb-u .cb-f{background:rgba(255,255,255,.2)}.cb-b .cb-f{background:#f1f5f9}.cb-f svg{width:18px;height:18px;flex:none}' +
  '.cb-img{display:block;max-width:100%;max-height:170px;border-radius:10px;margin-top:6px}' +
  '#cb-guide{display:none;align-items:center;gap:5px;padding:8px 10px;background:#fff8e1;border-top:1px solid #f1e2a8;font-size:12.5px;flex:none;flex-wrap:wrap}' +
  '#cb-guide.on{display:flex}#cb-guide b{flex:1 1 100%;color:#7a5200}#cb-guide button{background:#fff;border:1px solid #e5cf86;border-radius:8px;padding:5px 9px;font-size:12px;font-weight:600;color:#7a5200;cursor:pointer}#cb-guide button:hover{background:#fdf0c4}' +
  '#cb-sug{display:flex;flex-wrap:wrap;gap:6px;padding:0 14px 10px;background:#f4f7fa;flex:none}#cb-sug:empty{display:none}' +
  '#cb-sug button{background:#fff;border:1px solid #cfe3e6;color:#0b7a85;border-radius:999px;padding:6px 12px;font-size:12.5px;font-weight:600;cursor:pointer}#cb-sug button:hover{background:#e6f6f8}' +
  '#cb-pend{display:none;align-items:center;gap:8px;padding:6px 12px;background:#eef6f7;border-top:1px solid #d6e8ea;font-size:12.5px;flex:none}#cb-pend.on{display:flex}#cb-pend span{flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}#cb-pend button{border:0;background:none;font-size:18px;cursor:pointer;color:#64748b}' +
  '#cb-form{display:flex;gap:6px;padding:10px 12px;border-top:1px solid #e2e8f0;background:#fff;align-items:center;flex:none}' +
  '#cb-in{flex:1;min-width:0;border:1px solid #d3dce5;border-radius:12px;padding:10px 12px;font:14px Inter,system-ui,sans-serif;outline:0}#cb-in:focus{border-color:#0e8f9c;box-shadow:0 0 0 3px rgba(14,143,156,.18)}' +
  '.cb-ic{flex:none;width:38px;height:38px;border:0;border-radius:11px;background:#eef2f6;color:#334155;cursor:pointer;display:grid;place-items:center}.cb-ic:hover{background:#e0e7ee}.cb-ic svg{width:19px;height:19px}' +
  '#cb-mic.rec{background:#d64545;color:#fff;animation:cbr 1.1s infinite}@keyframes cbr{0%,100%{box-shadow:0 0 0 0 rgba(214,69,69,.5)}50%{box-shadow:0 0 0 8px rgba(214,69,69,0)}}' +
  '#cb-send{flex:none;border:0;background:#0e8f9c;color:#fff;border-radius:11px;height:38px;padding:0 14px;font-weight:700;cursor:pointer}#cb-send:disabled{opacity:.5}' +
  '.cb-dots{display:inline-flex;gap:4px}.cb-dots i{width:7px;height:7px;border-radius:50%;background:#94a3b8;animation:cbp 1s infinite}.cb-dots i:nth-child(2){animation-delay:.15s}.cb-dots i:nth-child(3){animation-delay:.3s}@keyframes cbp{0%,60%,100%{opacity:.3}30%{opacity:1}}' +
  /* Panneau des conversations */
  '#cb-hp{display:none;position:absolute;left:0;right:0;top:58px;bottom:0;background:#fff;z-index:5;flex-direction:column}#cb-hp.on{display:flex}' +
  '#cb-hp .top{display:flex;align-items:center;justify-content:space-between;padding:12px 14px;border-bottom:1px solid #e2e8f0}#cb-hp .top b{font-size:15px}' +
  '#cb-hp .nv{background:#0e8f9c;color:#fff;border:0;border-radius:10px;padding:8px 13px;font-weight:700;font-size:13px;cursor:pointer}' +
  '#cb-hl{flex:1;overflow-y:auto;padding:8px}' +
  '.cb-cv{display:flex;align-items:center;gap:8px;padding:10px 12px;border-radius:12px;cursor:pointer;border:1px solid transparent}.cb-cv:hover{background:#f1f5f9}.cb-cv.cur{background:#e6f6f8;border-color:#bfe6ea}' +
  '.cb-cv .i{flex:1;min-width:0}.cb-cv .i b{display:block;font-size:13.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.cb-cv .i small{color:#64748b;font-size:11.5px}' +
  '.cb-cv .d{flex:none;background:none;border:0;color:#94a3b8;font-size:17px;cursor:pointer;padding:4px 7px;border-radius:8px}.cb-cv .d:hover{background:#fdeaea;color:#d64545}' +
  '#cb-hp .bot{padding:10px 14px;border-top:1px solid #e2e8f0;text-align:center}#cb-hp .bot button{background:none;border:0;color:#d64545;font-weight:600;font-size:12.5px;cursor:pointer}' +
  '.cb-surl{outline:3px solid #22c3d6 !important;outline-offset:3px;border-radius:6px;transition:outline-color .3s}' +
  '@media(max-width:480px){#cb-box{right:8px;bottom:84px;height:calc(100vh - 100px)}#cb-btn{right:14px;bottom:14px}}';
  var st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);

  /* ================= Icônes ================= */
  function ic(p) { return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + p + '</svg>'; }
  var I = {
    chat: ic('<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/><path d="M9 11h.01M12 11h.01M15 11h.01"/>'),
    spk: ic('<path d="M11 5 6 9H2v6h4l5 4z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13"/>'),
    mute: ic('<path d="M11 5 6 9H2v6h4l5 4z"/><path d="m22 9-6 6M16 9l6 6"/>'),
    stop: ic('<rect x="6" y="6" width="12" height="12" rx="2"/>'),
    mic: ic('<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>'),
    clip: ic('<path d="m21 11-9.2 9.2a5 5 0 0 1-7-7L14 4a3.5 3.5 0 0 1 5 5l-9.2 9.2a2 2 0 0 1-3-3L15 7"/>'),
    list: ic('<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>'),
    plus: ic('<path d="M12 5v14M5 12h14"/>'),
    file: ic('<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/>')
  };

  /* ================= Structure ================= */
  var wrap = document.createElement('div');
  wrap.innerHTML =
    '<button id="cb-btn" type="button" aria-label="Ouvrir l\'assistant">' + I.chat + '</button>' +
    '<div id="cb-box" role="dialog" aria-label="Assistant Santé Thiès">' +
      '<div id="cb-head"><div class="t"><b>Assistant Santé Thiès</b><small id="cb-sub">Répond uniquement sur l\'application</small></div>' +
        '<button class="ib" id="cb-auto" type="button" aria-label="Lecture automatique">' + I.spk + '</button>' +
        '<button class="ib" id="cb-hist" type="button" title="Conversations précédentes" aria-label="Conversations précédentes">' + I.list + '</button>' +
        '<button class="ib" id="cb-new" type="button" title="Nouvelle conversation" aria-label="Nouvelle conversation">' + I.plus + '</button>' +
        '<button class="ib" id="cb-x" type="button" title="Fermer" aria-label="Fermer">✕</button></div>' +
      '<div id="cb-hp"><div class="top"><b>Conversations</b><button class="nv" id="cb-hp-new" type="button">+ Nouvelle</button></div><div id="cb-hl"></div><div class="bot"><button id="cb-hp-all" type="button">Tout effacer</button></div></div>' +
      '<div id="cb-msgs" aria-live="polite"></div>' +
      '<div id="cb-guide"><b id="cb-gt"></b><button type="button" data-g="prev">‹ Préc.</button><button type="button" data-g="rep">Répéter</button><button type="button" data-g="next">Suiv. ›</button><button type="button" data-g="stop">Arrêter</button></div>' +
      '<div id="cb-sug"></div>' +
      '<div id="cb-pend"><span id="cb-pn"></span><button type="button" id="cb-pr" aria-label="Retirer le fichier">×</button></div>' +
      '<form id="cb-form" autocomplete="off">' +
        '<button class="cb-ic" id="cb-att" type="button" title="Joindre un fichier" aria-label="Joindre un fichier">' + I.clip + '</button>' +
        '<input type="file" id="cb-file" hidden accept=".jpg,.jpeg,.png,.webp,.pdf,.txt,.docx">' +
        '<input id="cb-in" type="text" maxlength="300" placeholder="Posez votre question…">' +
        '<button class="cb-ic" id="cb-mic" type="button" title="Parler" aria-label="Dicter votre question">' + I.mic + '</button>' +
        '<button id="cb-send" type="submit">Envoyer</button>' +
      '</form></div>';
  document.body.appendChild(wrap);

  function $(id) { return document.getElementById(id); }
  var btn = $('cb-btn'), box = $('cb-box'), msgs = $('cb-msgs'), sug = $('cb-sug'), form = $('cb-form'),
      inp = $('cb-in'), send = $('cb-send'), micB = $('cb-mic'), autoB = $('cb-auto'),
      fileIn = $('cb-file'), pend = $('cb-pend'), guideBar = $('cb-guide'), hp = $('cb-hp');

  /* ================= Utilitaires ================= */
  function esc(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function nrm(s) { return String(s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9 ]+/g, ' ').replace(/\s+/g, ' ').trim(); }
  /* Correction des fautes de frappe avant la détection d'intentions (visite guidée, itinéraire, pages…) */
  var VOCAB = ['aller','allons','rendre','emmene','emmener','conduire','conduis','itineraire','chemin','direction','trajet','guide','guider','guidee','visite','tutoriel','explique','expliquer',
    'hopital','pharmacie','clinique','maternite','dispensaire','structure','centre','cabinet','page','onglet','section','menu','carte','accueil','filtre','filtres','analyse','analyses',
    'horaire','horaires','specialite','specialites','signaler','signalement','suivi','contact','actualite','actualites','connexion','connecter','outil','outils','suivant','precedent',
    'continuer','repeter','arreter','terminer','quitter','marcher','pieton','jusqu','garde'];
  function dist(a, b) {
    var la = a.length, lb = b.length, d = [], i, j;
    if (Math.abs(la - lb) > 2) { return 3; }
    for (i = 0; i <= la; i++) { d[i] = [i]; }
    for (j = 0; j <= lb; j++) { d[0][j] = j; }
    for (i = 1; i <= la; i++) {
      for (j = 1; j <= lb; j++) {
        d[i][j] = Math.min(d[i - 1][j] + 1, d[i][j - 1] + 1, d[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
        if (i > 1 && j > 1 && a[i - 1] === b[j - 2] && a[i - 2] === b[j - 1]) { d[i][j] = Math.min(d[i][j], d[i - 2][j - 2] + 1); }
      }
    }
    return d[la][lb];
  }
  function red(m) { return m.replace(/(.)\1+/g, '$1'); }
  function corriger(n) {
    return n.split(' ').map(function (m) {
      if (m === 'hopitaux') { return 'hopital'; }
      if (m.length < 4 || VOCAB.indexOf(m) !== -1) { return m; }
      for (var i = 0; i < VOCAB.length; i++) {
        var r = VOCAB[i];
        if (r.length >= 5 && m[0] === r[0] && dist(red(m), red(r)) <= (r.length >= 8 ? 2 : 1)) { return r; }
      }
      return m;
    }).join(' ');
  }
  function heure(ts) { var d = new Date(ts); return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2); }
  function jourLib(ts) {
    var d = new Date(ts), t = new Date(), h = new Date(); h.setDate(t.getDate() - 1);
    if (d.toDateString() === t.toDateString()) { return "Aujourd'hui"; }
    if (d.toDateString() === h.toDateString()) { return 'Hier'; }
    return d.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
  }
  function lcfirst(s) { return s.charAt(0).toLowerCase() + s.slice(1); }

  /* ================= Conversations (plusieurs, conservées dans le navigateur) ================= */
  var KEY = 'cb_convs_v2', store = { cur: null, list: [] }, derniereDate = '';
  function sauver() {
    store.list = store.list.slice(0, 40);
    try { localStorage.setItem(KEY, JSON.stringify(store)); } catch (e) {}
  }
  function titreDe(msgs) {
    for (var i = 0; i < msgs.length; i++) {
      if (msgs[i].r === 'u') { var t = msgs[i].t || (msgs[i].f ? msgs[i].f.n : ''); if (t) { return t.length > 42 ? t.slice(0, 42) + '…' : t; } }
    }
    return '';
  }
  function nouvelleConv(msgs) {
    var c = { id: 'c' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6), titre: '', maj: Date.now(), msgs: msgs || [] };
    c.titre = titreDe(c.msgs); store.list.unshift(c); store.cur = c.id; sauver(); return c;
  }
  function conv() { for (var i = 0; i < store.list.length; i++) { if (store.list[i].id === store.cur) { return store.list[i]; } } return store.list[0]; }
  (function charger() {
    try { var s = JSON.parse(localStorage.getItem(KEY) || 'null'); if (s && Array.isArray(s.list)) { store = s; } } catch (e) {}
    if (!store.list.length) {   // reprise de l'ancien historique à conversation unique
      var old = []; try { old = JSON.parse(localStorage.getItem('cb_hist_v1') || '[]'); } catch (e) { old = []; }
      nouvelleConv(Array.isArray(old) ? old : []);
    }
    if (!conv()) { store.cur = store.list[0].id; }
  })();

  /* ================= Voix : lecture (synthèse vocale) ================= */
  var synth = window.speechSynthesis || null, voixFr = null, parle = null, noteBloquee = false;
  function choisirVoix() { if (!synth) { return; } voixFr = (synth.getVoices() || []).filter(function (x) { return /^fr/i.test(x.lang); })[0] || null; }
  if (synth) { choisirVoix(); if (synth.addEventListener) { synth.addEventListener('voiceschanged', choisirVoix); } }
  function textePourVoix(t) { return String(t).replace(/https?:\/\/\S+/g, '').replace(/[•→←›‹«»]/g, ' ').replace(/[\n\r]+/g, '. ').replace(/\s+/g, ' ').trim(); }
  var lectureId = 0, filePar = [], noteVoix = false;
  function arreterLecture() {
    lectureId++;
    if (synth) { try { synth.cancel(); } catch (e) {} }
    filePar = [];
    if (parle) { parle.classList.remove('on'); parle.innerHTML = I.spk + ' Écouter'; parle = null; }
  }
  function lire(texte, bouton, fin) {
    if (!synth) { return; }
    arreterLecture();
    var id = lectureId;
    var morceaux = (textePourVoix(texte).match(/[^.!?:;]+[.!?:;]?/g) || []).map(function (s) { return s.trim(); }).filter(Boolean);
    if (!morceaux.length) { if (fin) { fin(); } return; }
    if (bouton) { parle = bouton; bouton.classList.add('on'); bouton.innerHTML = I.stop + ' Arrêter'; }
    /* Chrome ignore un speak() lancé juste après cancel() : on attend un court instant */
    setTimeout(function () {
      if (id !== lectureId) { return; }
      try { synth.resume(); } catch (e) {}
      if (!voixFr) { choisirVoix(); }
      if (!voixFr && !noteVoix && (synth.getVoices() || []).length) {
        noteVoix = true;
        ajouter({ r: 'b', t: "Aucune voix française n'est installée sur cet appareil : la lecture utilisera la voix par défaut (installez une voix française dans les paramètres de langue du système)." }, false);
      }
      morceaux.forEach(function (m, i) {
        var u = new SpeechSynthesisUtterance(m), dernier = (i === morceaux.length - 1);
        u.lang = 'fr-FR'; if (voixFr) { u.voice = voixFr; } u.rate = 1; u.volume = 1;
        u.onend = function () {
          if (id !== lectureId || !dernier) { return; }
          if (bouton && parle === bouton) { arreterLecture(); }
          if (fin) { fin(); }
        };
        u.onerror = function (e) {
          if (id !== lectureId) { return; }
          var err = e && e.error;
          if (err === 'interrupted' || err === 'canceled') { return; }
          if (bouton && parle === bouton) { arreterLecture(); }
          if (err === 'not-allowed' && !noteBloquee) {
            noteBloquee = true;
            ajouter({ r: 'b', t: "Le navigateur bloque la voix tant que vous n'avez pas cliqué sur la page. Cliquez sur « Écouter » ou « Répéter » pour entendre la consigne." }, false);
          }
        };
        filePar.push(u); /* garde une référence : Chrome peut sinon supprimer la lecture en cours */
        synth.speak(u);
      });
    }, 80);
  }
  var auto = false;
  try { auto = localStorage.getItem('cb_auto') === '1'; } catch (e) {}
  function majAuto() { autoB.classList.toggle('on', auto); autoB.innerHTML = auto ? I.spk : I.mute; autoB.title = auto ? 'Lecture automatique : activée' : 'Lecture automatique : désactivée'; }
  majAuto();
  if (!synth) { autoB.style.display = 'none'; }
  autoB.addEventListener('click', function () {
    auto = !auto; try { localStorage.setItem('cb_auto', auto ? '1' : '0'); } catch (e) {}
    majAuto(); if (!auto) { arreterLecture(); }
  });

  /* ================= Affichage des messages ================= */
  function ajouter(m, sauvegarder) {
    if (!m.h) { m.h = Date.now(); }
    var jl = jourLib(m.h);
    if (jl !== derniereDate) { var sp = document.createElement('div'); sp.className = 'cb-sep'; sp.textContent = jl; msgs.appendChild(sp); derniereDate = jl; }
    var d = document.createElement('div'); d.className = 'cb-m ' + (m.r === 'u' ? 'cb-u' : 'cb-b');
    var html = m.t ? esc(m.t).replace(/\n/g, '<br>') : '';
    if (m.f) {
      if (/^image\//.test(m.f.y || '')) { html += '<a href="' + esc(m.f.u) + '" target="_blank" rel="noopener"><img class="cb-img" src="' + esc(m.f.u) + '" alt="' + esc(m.f.n) + '"></a>'; }
      else { html += '<a class="cb-f" href="' + esc(m.f.u) + '" target="_blank" rel="noopener">' + I.file + '<span>' + esc(m.f.n) + '</span></a>'; }
    }
    d.innerHTML = html;
    if (m.l && m.l.length) {
      var l = document.createElement('div'); l.className = 'cb-l';
      m.l.forEach(function (x) { var a = document.createElement('a'); a.href = x.url; if (/^https?:/.test(x.url)) { a.target = '_blank'; a.rel = 'noopener'; } a.textContent = x.label; l.appendChild(a); });
      d.appendChild(l);
    }
    var pied = document.createElement('div'); pied.className = 'cb-h';
    if (m.r !== 'u' && synth && m.t) {
      var s = document.createElement('button'); s.type = 'button'; s.className = 'cb-spk'; s.innerHTML = I.spk + ' Écouter';
      s.addEventListener('click', function () { if (parle === s) { arreterLecture(); } else { lire(m.t, s); } });
      pied.appendChild(s); d._spk = s;
    } else { pied.appendChild(document.createElement('span')); }
    var hh = document.createElement('span'); hh.textContent = heure(m.h); pied.appendChild(hh);
    d.appendChild(pied);
    msgs.appendChild(d); msgs.scrollTop = msgs.scrollHeight;
    if (sauvegarder !== false) {
      var c = conv(); c.msgs.push(m); if (c.msgs.length > 200) { c.msgs = c.msgs.slice(-200); }
      c.maj = Date.now(); if (!c.titre && m.r === 'u') { c.titre = titreDe(c.msgs); }
      sauver();
    }
    return d;
  }
  function suggestions(liste) {
    sug.innerHTML = '';
    (liste || []).forEach(function (t) {
      var b = document.createElement('button'); b.type = 'button'; b.textContent = t;
      b.addEventListener('click', function () { poser(t, false); }); sug.appendChild(b);
    });
  }
  function bulleAttente() {
    var d = document.createElement('div'); d.className = 'cb-m cb-b'; d.innerHTML = '<span class="cb-dots"><i></i><i></i><i></i></span>';
    msgs.appendChild(d); msgs.scrollTop = msgs.scrollHeight; return d;
  }
  function repondre(m, parVoix) {
    var d = ajouter(m);
    if ((auto || parVoix) && synth && m.t) { lire(m.t, d._spk); }
  }
  var SUGG0 = ['Visite guidée', "Aller à l'hôpital le plus proche", 'Pharmacies de garde', 'Combien de structures ?'];
  var BIENVENUE = "Bonjour ! Je suis l'assistant de Santé Thiès. Posez-moi vos questions sur l'application, ou demandez-moi de vous guider : « visite guidée » ou « guide-moi vers l'hôpital le plus proche ».";

  /* ================= Pages de l'application (visite guidée) ================= */
  var S_FILTRES = { t: "L'onglet Filtres de la carte permet de choisir le type de structure, la commune, le quartier, et le milieu urbain ou rural.", tab: 'filtres' };
  var S_ANALYSES = { t: "L'onglet Analyses permet de trouver les quartiers sans structure, de chercher les structures dans un rayon, d'afficher les plus proches de vous avec la distance par la route, et de voir la répartition par type.", tab: 'analyses' };
  var S_GARDE = { t: "L'onglet Garde affiche sur la carte les pharmacies de garde en ce moment.", tab: 'garde' };
  var S_OUTILS = { t: "L'onglet Outils permet de tracer un itinéraire vers une structure, d'ouvrir Google Maps et d'exporter la carte.", tab: 'outils' };
  var PAGES = {
    accueil: { url: 'accueil.html', nom: "l'accueil", etapes: [
      { t: "Bienvenue sur la page d'accueil de Santé Thiès, un géoportail pour cartographier et analyser l'accessibilité aux services de santé. En haut, le menu donne accès à la carte, aux pharmacies de garde, au tableau de bord, à l'analyse spatiale, aux horaires, au signalement, aux actualités, à la page À propos et au contact.", sel: 'h1' },
      { t: "En faisant défiler, vous trouvez les informations et campagnes de santé, puis ce que permet le géoportail : localiser les structures, filtrer, analyser la couverture et calculer des itinéraires.", sel: '#actus-home' },
      { t: "La section Pharmacies de garde affiche en temps réel les pharmacies ouvertes la nuit et pendant les week-ends.", sel: '[id="garde"]' },
      { t: "Le tableau de bord présente les statistiques : nombre de structures, répartition par type et par quartier.", sel: '[id="dashboard"]' },
      { t: "L'analyse spatiale mesure la couverture sanitaire, par exemple les quartiers qui n'ont aucune structure.", sel: '[id="analyse"]' }
    ] },
    carte: { url: 'index.html', nom: 'la carte interactive', etapes: [
      { t: "Voici la carte interactive. Chaque marqueur est une structure de santé : cliquez dessus pour voir sa fiche. Le panneau de gauche regroupe les filtres, les analyses, les gardes et les outils.", sel: '#map' },
      S_FILTRES, S_ANALYSES, S_GARDE, S_OUTILS
    ] },
    filtres: { url: 'index.html', nom: 'les filtres de la carte', etapes: [S_FILTRES] },
    analyses: { url: 'index.html', nom: "l'analyse spatiale", etapes: [S_ANALYSES] },
    garde: { url: 'index.html', nom: 'les pharmacies de garde', etapes: [S_GARDE] },
    outils: { url: 'index.html', nom: 'les outils de la carte', etapes: [S_OUTILS] },
    horaires: { url: 'specialites.php', nom: 'les horaires et spécialités', etapes: [
      { t: "La page Horaires et spécialités permet de chercher une structure par service ou spécialité, de voir si elle est ouverte maintenant, et de consulter ses horaires de la semaine.", sel: 'h1' } ] },
    signaler: { url: 'signaler.php', nom: 'le signalement', etapes: [
      { t: "Sur la page Signaler un problème, choisissez la structure concernée, décrivez l'erreur : position fausse, structure fermée ou information manquante, puis joignez des photos ou un PDF si besoin avant d'envoyer.", sel: 'h1' } ] },
    suivi: { url: 'suivi.php', nom: 'le suivi des signalements', etapes: [
      { t: "La page Suivi de vos signalements liste vos demandes avec leur statut. La réponse de l'équipe s'y affiche dès qu'un agent a traité votre signalement.", sel: 'h1' } ] },
    actualites: { url: 'actualites.php', nom: 'les actualités', etapes: [
      { t: "La page Actualités publie les informations et campagnes de santé de Thiès, avec des photos et des vidéos.", sel: 'h1' } ] },
    apropos: { url: 'apropos.php', nom: 'la page À propos', etapes: [
      { t: "La page À propos présente le géoportail sanitaire : ses objectifs, ses fonctionnalités et les outils utilisés.", sel: 'h1' } ] },
    contact: { url: 'contact.php', nom: 'le contact', etapes: [
      { t: "La page Contact permet d'écrire à l'équipe : renseignez votre nom, votre e-mail, le sujet et votre message.", sel: 'h1' } ] },
    connexion: { url: 'login.php', nom: 'la connexion', etapes: [
      { t: "Enfin, la page Connexion est réservée aux gestionnaires et aux administrateurs. Le gestionnaire met à jour les structures et envoie des demandes ; l'administrateur gère toute l'application. La consultation de la carte reste libre pour tous.", sel: 'h1' } ] }
  };
  var ORDRE = ['accueil', 'carte', 'horaires', 'signaler', 'suivi', 'actualites', 'apropos', 'contact', 'connexion'];
  var FICHIER_PAGE = { 'accueil.html': 'accueil', 'index.html': 'carte', 'specialites.php': 'horaires', 'signaler.php': 'signaler', 'suivi.php': 'suivi', 'actualites.php': 'actualites', 'apropos.php': 'apropos', 'contact.php': 'contact', 'login.php': 'connexion' };
  function fichierCourant() { return (location.pathname.split('/').pop() || '').toLowerCase(); }

  /* ================= Guidage : visite guidée + navigation ================= */
  var mode = null;            // 'tour' | 'nav' | null
  var tour = { key: null, idx: 0 };
  var nav = null;             // { dest, steps, cur, watch, aPied }
  function majBarre(texte) {
    guideBar.classList.toggle('on', !!mode);
    $('cb-sub').textContent = mode === 'nav' ? 'Navigation vers ' + (nav ? nav.dest.nom : '') : mode === 'tour' ? 'Visite guidée' : "Répond uniquement sur l'application";
    if (!mode) { return; }
    if (texte) { $('cb-gt').textContent = texte; return; }
    if (mode === 'tour') { $('cb-gt').textContent = 'Visite guidée : étape ' + (tour.idx + 1) + '/' + listeTour(tour.key).length; }
    else { $('cb-gt').textContent = 'Vers ' + nav.dest.nom + ' : étape ' + (nav.cur + 1) + '/' + nav.steps.length; }
  }
  function memoriserTour(pending) { try { if (mode === 'tour') { sessionStorage.setItem('cb_tour', JSON.stringify({ key: tour.key, idx: tour.idx, pending: pending ? 1 : 0 })); } else { sessionStorage.removeItem('cb_tour'); } } catch (e) {} }
  function listeTour(key) {
    var r = [];
    (key === 'full' ? ORDRE : [key]).forEach(function (p) { PAGES[p].etapes.forEach(function (e) { r.push({ pg: p, e: e }); }); });
    return r;
  }
  function surligner(sel) {
    var el = null; try { el = document.querySelector(sel); } catch (e) {}
    if (!el) { return; }
    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    el.classList.add('cb-surl'); setTimeout(function () { el.classList.remove('cb-surl'); }, 3500);
  }
  function actionEtape(e) {
    if (e.tab) { var b = document.querySelector('.tab-btn[onclick*="' + e.tab + '"]'); if (b) { b.click(); } }
    if (e.sel) { setTimeout(function () { surligner(e.sel); }, e.tab ? 250 : 0); }
  }
  function etapeTour(i) {
    var L = listeTour(tour.key);
    if (i < 0) { i = 0; }
    if (i >= L.length) { finTour(); return; }
    var st = L[i], page = PAGES[st.pg];
    mode = 'tour'; tour.idx = i;
    if (fichierCourant() !== page.url) {   // la prochaine étape est sur une autre page : on y va, puis on reprend
      memoriserTour(true); majBarre('Direction ' + page.nom + '…');
      ajouter({ r: 'b', t: 'Je vous emmène vers ' + page.nom + '…' }, false);
      setTimeout(function () { location.href = page.url; }, 700); return;
    }
    memoriserTour(false); majBarre();
    var d = ajouter({ r: 'b', t: st.e.t, l: [{ label: 'Ouvrir ' + page.nom, url: page.url }] }, false);
    actionEtape(st.e);
    if (synth) { lire(st.e.t, d._spk); }
  }
  function finTour() {
    var full = tour.key === 'full';
    mode = null; memoriserTour(); majBarre(); arreterLecture();
    var t = full ? "La visite guidée est terminée. Vous connaissez maintenant toute l'application. Posez-moi une question quand vous voulez." : "Voilà pour cette partie. Posez-moi une question ou demandez un autre guide.";
    var d = ajouter({ r: 'b', t: t }); if (synth) { lire(t, d._spk); } suggestions(SUGG0);
  }
  function demarrerTour(key, parVoix) {
    if (mode === 'nav') { arreterNav(true); }
    tour.key = key; suggestions([]);
    var intro = key === 'full' ? "C'est parti pour la visite guidée, de l'accueil jusqu'à la fin. Dites « suivant », « précédent », « répéter » ou « arrêter », ou utilisez les boutons." : 'Je vous guide sur ' + PAGES[key].nom + '.';
    ajouter({ r: 'b', t: intro });
    etapeTour(0);
  }
  function detecterPage(n) {
    if (/\b(cette page|ici|page actuelle)\b/.test(n)) { return FICHIER_PAGE[fichierCourant()] || null; }
    var K = [['suivi', /\bsuivi\b/], ['signaler', /\b(signaler|signalement\w*)\b/], ['filtres', /\bfiltre\w*\b/], ['analyses', /\banalyse\w*\b/],
      ['garde', /\bgarde\b/], ['outils', /\boutil\w*\b/], ['carte', /\bcarte\b/], ['accueil', /\baccueil\b/], ['horaires', /\b(horaire\w*|specialite\w*)\b/],
      ['actualites', /\bactualite\w*\b/], ['apropos', /\ba propos\b/], ['contact', /\bcontact\b/], ['connexion', /\b(connexion|connecter|login)\b/]];
    for (var i = 0; i < K.length; i++) { if (K[i][1].test(n)) { return K[i][0]; } }
    return null;
  }

  /* ---- Navigation pas à pas ---- */
  var CAPS = ['le nord', 'le nord-est', "l'est", 'le sud-est', 'le sud', 'le sud-ouest', "l'ouest", 'le nord-ouest'];
  function cap(b) { return CAPS[Math.round(((b || 0) % 360) / 45) % 8]; }
  function fmtDist(m) { return m < 1000 ? (Math.max(10, Math.round(m / 10) * 10)) + ' mètres' : (m / 1000).toFixed(1).replace('.', ',') + ' kilomètres'; }
  function ordinal(n) { return ['', 'première', 'deuxième', 'troisième', 'quatrième', 'cinquième', 'sixième'][n] || (n + 'e'); }
  var DIRS = { 'left': 'à gauche', 'right': 'à droite', 'slight left': 'légèrement à gauche', 'slight right': 'légèrement à droite', 'sharp left': 'franchement à gauche', 'sharp right': 'franchement à droite', 'straight': 'tout droit' };
  function man(s, dest) {
    var m = s.maneuver, t = m.type, mod = m.modifier || '', nom = s.name ? ' sur ' + s.name : '';
    switch (t) {
      case 'depart': return 'Dirigez-vous vers ' + cap(m.bearing_after) + nom;
      case 'arrive': return 'Vous êtes arrivé à destination : ' + dest.nom + (mod.indexOf('left') > -1 ? '. La destination est sur votre gauche' : mod.indexOf('right') > -1 ? '. La destination est sur votre droite' : '');
      case 'roundabout': case 'rotary': return 'Au rond-point, prenez la ' + (m.exit ? ordinal(m.exit) : 'bonne') + ' sortie' + nom;
      case 'roundabout turn': return 'Au rond-point, tournez ' + (DIRS[mod] || '') + nom;
      case 'fork': return 'À la bifurcation, gardez votre ' + (mod.indexOf('left') > -1 ? 'gauche' : mod.indexOf('right') > -1 ? 'droite' : 'direction') + nom;
      case 'end of road': return 'Au bout de la route, tournez ' + (DIRS[mod] || '') + nom;
      case 'merge': return 'Insérez-vous' + nom;
      case 'on ramp': return 'Prenez la bretelle' + nom;
      case 'off ramp': return 'Prenez la sortie' + nom;
      case 'new name': return 'Continuez' + nom;
      case 'continue': return (!mod || mod === 'straight') ? 'Continuez tout droit' + nom : 'Continuez ' + DIRS[mod] + nom;
      default:
        if (mod === 'uturn') { return 'Faites demi-tour' + nom; }
        if (mod === 'straight' || !mod) { return 'Continuez tout droit' + nom; }
        return 'Tournez ' + (DIRS[mod] || '') + nom;
    }
  }
  function consigne(i) {
    var s = nav.steps[i], t = man(s, nav.dest);
    return (s.maneuver.type === 'arrive' || i >= nav.steps.length - 1) ? t : t + ', puis continuez pendant ' + fmtDist(s.distance);
  }
  function hav(a, b, c, d) {
    var r = 6371000, p = Math.PI / 180, x = Math.sin((c - a) * p / 2), y = Math.sin((d - b) * p / 2);
    var q = x * x + Math.cos(a * p) * Math.cos(c * p) * y * y; return 2 * r * Math.asin(Math.min(1, Math.sqrt(q)));
  }
  /* Position actuelle : on affine pendant quelques secondes pour obtenir la meilleure précision possible */
  function position() {
    return new Promise(function (ok, ko) {
      if (!navigator.geolocation) { ko({ code: 0 }); return; }
      var meilleure = null, fini = false, id = null, minuteur = null;
      function terminer(err) {
        if (fini) { return; } fini = true;
        if (id !== null) { navigator.geolocation.clearWatch(id); }
        clearTimeout(minuteur);
        if (meilleure) { ok(meilleure); } else { ko(err || { code: 3 }); }
      }
      id = navigator.geolocation.watchPosition(function (p) {
        if (!meilleure || p.coords.accuracy < meilleure.accuracy) { meilleure = p.coords; }
        if (meilleure.accuracy <= 40) { terminer(); }          // précision suffisante : on s'arrête
      }, function (e) { if (e && e.code === 1) { terminer(e); } }, { enableHighAccuracy: true, maximumAge: 0, timeout: 15000 });
      minuteur = setTimeout(function () { terminer(); }, 10000); // au plus 10 s d'attente
    });
  }
  function texteMessagePosition(c) {
    var pr = Math.round(c.accuracy || 0);
    if (!pr) { return 'Position détectée.'; }
    if (pr <= 100) { return 'Position détectée (précision d\'environ ' + pr + ' m).'; }
    if (pr <= 1000) { return 'Position détectée, mais peu précise (environ ' + pr + ' m). Sortez à l\'air libre ou activez le GPS pour un guidage plus juste.'; }
    return 'Position très approximative (environ ' + Math.round(pr / 100) / 10 + ' km d\'écart possible). Ce navigateur ne dispose sans doute pas de GPS (ordinateur, Wi-Fi). L\'itinéraire peut être décalé : essayez depuis un téléphone avec le GPS activé.';
  }
  function lienMaps(dest, aPied) { return { label: 'Ouvrir dans Google Maps', url: 'https://www.google.com/maps/dir/?api=1&destination=' + dest.lat + ',' + dest.lng + '&travelmode=' + (aPied ? 'walking' : 'driving') }; }
  function arreterNav(silencieux) {
    if (nav && nav.watch !== null && navigator.geolocation) { navigator.geolocation.clearWatch(nav.watch); }
    nav = null; if (mode === 'nav') { mode = null; } majBarre();
    if (!silencieux) { arreterLecture(); ajouter({ r: 'b', t: 'Guidage arrêté.' }, false); suggestions(SUGG0); }
  }
  function afficherEtapeNav(i, dist, enDirect) {
    nav.cur = i; majBarre();
    var s = nav.steps[i], arrive = s.maneuver.type === 'arrive', c = consigne(i);
    var texte = (dist && !arrive && i > 0) ? 'Dans ' + fmtDist(dist) + ', ' + lcfirst(c) : c;
    var d = ajouter({ r: 'b', t: texte }, false);
    if (synth) { lire(texte, d._spk); }
    if (arrive) { var cible = nav; setTimeout(function () { if (nav === cible) { arreterNav(true); suggestions(SUGG0); } }, 500); }
  }
  function lancerNavigation(dest, coords, aPied, parVoix) {
    var base = aPied ? 'https://routing.openstreetmap.de/routed-foot/route/v1/foot/' : 'https://router.project-osrm.org/route/v1/driving/';
    var url = base + coords.longitude + ',' + coords.latitude + ';' + dest.lng + ',' + dest.lat + '?overview=false&steps=true';
    var attente = bulleAttente();
    fetch(url).then(function (r) { return r.json(); }).then(function (res) {
      attente.remove();
      var rt = res && res.routes && res.routes[0];
      if (!rt) { throw new Error('aucun'); }
      var steps = rt.legs[0].steps.filter(function (s, k, a) { return k === 0 || k === a.length - 1 || s.distance >= 15 || (s.maneuver.type !== 'new name' && s.maneuver.type !== 'continue'); });
      if (mode === 'tour') { mode = null; memoriserTour(); }
      if (nav) { arreterNav(true); }
      nav = { dest: dest, steps: steps, cur: 0, watch: null, aPied: aPied };
      mode = 'nav';
      var min = Math.max(1, Math.round(rt.duration / 60));
      var liste = steps.map(function (s, k) { return (k + 1) + '. ' + consigne(k); }).slice(0, 30).join('\n');
      var t = 'Itinéraire vers ' + dest.nom + ' (' + dest.type + (dest.quartier ? ', ' + dest.quartier : '') + ') : ' + fmtDist(rt.distance) + ', environ ' + min + ' minute(s) ' + (aPied ? 'à pied' : 'en voiture') + ', ' + steps.length + ' étapes.\n' + liste;
      var d = ajouter({ r: 'b', t: t, l: [lienMaps(dest, aPied), { label: 'Voir sur la carte', url: 'index.html' }] });
      majBarre();
      var intro = 'Itinéraire lancé : ' + fmtDist(rt.distance) + ', environ ' + min + ' minutes. ' + consigne(0);
      if (synth) { lire(intro, d._spk); }
      if (navigator.geolocation) {
        var mine = nav;
        mine.watch = navigator.geolocation.watchPosition(function (p) {
          if (nav !== mine) { return; }
          var next = mine.steps[mine.cur + 1]; if (!next) { return; }
          var dd = hav(p.coords.latitude, p.coords.longitude, next.maneuver.location[1], next.maneuver.location[0]);
          if (dd <= Math.max(70, p.coords.accuracy || 0)) { afficherEtapeNav(mine.cur + 1, dd, true); }
        }, function () {}, { enableHighAccuracy: true, maximumAge: 2000, timeout: 20000 });
      }
    }).catch(function () {
      attente.remove();
      ajouter({ r: 'b', t: "Je n'ai pas pu calculer l'itinéraire (service de calcul indisponible ou pas de connexion). Vous pouvez utiliser Google Maps.", l: [lienMaps(dest, aPied)] });
    });
  }
  function demanderNavigation(texte, aPied, parVoix) {
    ajouter({ r: 'b', t: "Je cherche votre position actuelle pour partir de là où vous êtes. Si le navigateur le demande, cliquez sur « Autoriser »." }, false);
    var attente = bulleAttente();
    position().catch(function () { return null; }).then(function (c) {
      var corps = { message: texte, destination: true };
      if (c) { corps.lat = c.latitude; corps.lng = c.longitude; }
      return fetch('php/api_chatbot.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(corps) })
        .then(function (r) { return r.json(); }).then(function (r) { attente.remove(); return { r: r, c: c }; });
    }).then(function (x) {
      var r = x.r;
      if (r.action !== 'itineraire') { repondre({ r: 'b', t: r.texte || 'Destination introuvable.', l: r.liens }, parVoix); suggestions(r.suggestions); return; }
      if (!x.c) {
        repondre({ r: 'b', t: r.texte + " Je n'ai pas pu vous localiser : autorisez la localisation dans le navigateur (le site doit être en HTTPS ou sur localhost) pour que je vous guide pas à pas. En attendant, ouvrez l'itinéraire dans Google Maps.", l: [lienMaps(r.dest, aPied)] }, parVoix);
        return;
      }
      ajouter({ r: 'b', t: texteMessagePosition(x.c) + ' ' + r.texte + ' Je calcule votre itinéraire…' }, false);
      lancerNavigation(r.dest, x.c, aPied, parVoix);
    }).catch(function () { attente.remove(); ajouter({ r: 'b', t: "Impossible de joindre l'assistant pour le moment." }, false); });
  }

  /* Boutons et commandes (écrites ou dites) pendant un guidage */
  function etapeCourante() { return mode === 'tour' ? tour.idx : nav.cur; }
  function allerA(i) {
    if (mode === 'tour') { etapeTour(i); }
    else if (mode === 'nav') { if (i < 0) { i = 0; } if (i >= nav.steps.length) { return; } afficherEtapeNav(i, 0, false); }
  }
  function arreterGuide() { if (mode === 'nav') { arreterNav(false); } else if (mode === 'tour') { mode = null; memoriserTour(); majBarre(); arreterLecture(); ajouter({ r: 'b', t: 'Visite guidée arrêtée.' }, false); suggestions(SUGG0); } }
  guideBar.addEventListener('click', function (e) {
    var g = e.target.getAttribute && e.target.getAttribute('data-g'); if (!g || !mode) { return; }
    if (g === 'next') { allerA(etapeCourante() + 1); } else if (g === 'prev') { allerA(etapeCourante() - 1); } else if (g === 'rep') { allerA(etapeCourante()); } else if (g === 'stop') { arreterGuide(); }
  });
  function commandeGuide(n) {
    if (!mode) { return false; }
    if (/\b(suivant|suite|continue|continuer|prochain|next)\b/.test(n)) { allerA(etapeCourante() + 1); return true; }
    if (/\b(precedent|retour|avant|back)\b/.test(n)) { allerA(etapeCourante() - 1); return true; }
    if (/\b(repete|repeter|encore|repetez)\b/.test(n)) { allerA(etapeCourante()); return true; }
    if (/\b(stop|arrete|arreter|termine|terminer|quitter|fin)\b/.test(n)) { arreterGuide(); return true; }
    return false;
  }

  /* ================= Envoi de messages ================= */
  var enCours = false;
  function appelerApi(texte, parVoix) {
    var attente = bulleAttente();
    return fetch('php/api_chatbot.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ message: texte }) })
      .then(function (r) { return r.json(); })
      .then(function (r) { attente.remove(); repondre({ r: 'b', t: r.texte || 'Aucune réponse.', l: r.liens }, parVoix); suggestions(r.suggestions); })
      .catch(function () { attente.remove(); ajouter({ r: 'b', t: "Impossible de joindre l'assistant pour le moment." }, false); });
  }
  function envoyerFichier(f, texte) {
    var attente = bulleAttente(), fd = new FormData();
    fd.append('fichier', f, f.name); fd.append('message', texte || '');
    return fetch('php/chatbot_upload.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (r) {
        attente.remove();
        if (r.ok) {
          ajouter({ r: 'u', t: texte || '', f: { n: r.nom, u: r.url, y: r.type } });
          repondre({ r: 'b', t: r.texte, l: r.liens });
          return r.extrait ? { q: r.extrait } : true;
        }
        ajouter({ r: 'b', t: r.texte || "Le fichier n'a pas pu être envoyé." }, false); return false;
      })
      .catch(function () { attente.remove(); ajouter({ r: 'b', t: "Impossible d'envoyer le fichier pour le moment." }, false); return false; });
  }
  /* Quelle intention de guidage ? */
  function intention(n) {
    var mv = /\b(aller|allons|rendre|emmen\w*|conduis\w*|conduire|itineraire|chemin|direction|trajet\w*|route|guid\w*|orient\w*|arriver)\b/.test(n);
    var pl = /\b(hopital|pharmacie|clinique|poste de sante|centre de sante|centre|cabinet|structure|maternite|dispensaire|vers|jusqu|chez)\b/.test(n);
    var pg = /\b(page|onglet|section|menu|carte|accueil|filtre\w*|analyse\w*|horaire\w*|specialite\w*|signaler|signalement\w*|suivi|contact|actualite\w*|a propos|connexion|outil\w*|tableau de bord)\b/.test(n);
    var dep = /\b(jusqu|vers|aller|emmen\w*|chemin|itineraire|trajet\w*|rendre|arriver|conduis\w*|conduire)\b/.test(n);
    if (mv && pl && !(pg && !dep)) { return 'nav'; }
    if (/\b(guid\w*|visite\w*|tutoriel)\b/.test(n) || (/\bexplique\w*\b/.test(n) && /\b(page|onglet|section)\b/.test(n))) { return detecterPage(n) ? 'page' : 'tour'; }
    return null;
  }
  function poser(texte, parVoix) {
    texte = (texte || '').trim();
    var f = fichier;
    if ((!texte && !f) || enCours) { return; }
    inp.value = ''; suggestions([]); arreterLecture(); enCours = true; send.disabled = true;
    var fin = function () { enCours = false; send.disabled = false; if (!parVoix) { inp.focus(); } };

    if (f) {
      retirerFichier();
      envoyerFichier(f, texte).then(function (res) {
        if (res && texte) { return appelerApi(texte, parVoix); }
        if (res && res.q) { return appelerApi(res.q, parVoix); }
      }).then(fin, fin);
      return;
    }
    ajouter({ r: 'u', t: texte });
    var n = corriger(nrm(texte));
    if (commandeGuide(n)) { fin(); return; }
    var it = intention(n);
    if (it === 'nav') { demanderNavigation(texte, /\b(a pied|marche|marcher|pieton)\b/.test(n), parVoix); fin(); return; }
    if (it === 'page') { demarrerTour(detecterPage(n), parVoix); fin(); return; }
    if (it === 'tour') { demarrerTour('full', parVoix); fin(); return; }
    appelerApi(texte, parVoix).then(fin, fin);
  }

  /* ================= Fichiers ================= */
  var fichier = null, MAX = 5 * 1024 * 1024, OK_EXT = /\.(jpe?g|png|webp|pdf|txt|docx)$/i;
  function retirerFichier() { fichier = null; fileIn.value = ''; pend.classList.remove('on'); }
  $('cb-att').addEventListener('click', function () { fileIn.click(); });
  $('cb-pr').addEventListener('click', retirerFichier);
  fileIn.addEventListener('change', function () {
    var f = fileIn.files && fileIn.files[0]; if (!f) { return; }
    if (!OK_EXT.test(f.name)) { ajouter({ r: 'b', t: 'Type de fichier non accepté. Formats : JPG, PNG, WEBP, PDF, TXT, DOCX.' }, false); retirerFichier(); return; }
    if (f.size > MAX) { ajouter({ r: 'b', t: 'Fichier trop volumineux (5 Mo maximum).' }, false); retirerFichier(); return; }
    fichier = f; $('cb-pn').textContent = f.name + ' (' + Math.max(1, Math.round(f.size / 1024)) + ' Ko)'; pend.classList.add('on'); inp.focus();
  });

  /* ================= Voix : dictée (reconnaissance vocale) ================= */
  var SR = window.SpeechRecognition || window.webkitSpeechRecognition, rec = null, ecoute = false;
  if (!SR) { micB.title = "Dictée vocale non disponible sur ce navigateur (utilisez Chrome ou Edge)"; micB.style.opacity = '.45'; }
  function arreterEcoute() { if (rec) { try { rec.stop(); } catch (e) {} } }
  function demarrerReco() {
    rec = new SR(); rec.lang = 'fr-FR'; rec.interimResults = true; rec.continuous = false; rec.maxAlternatives = 1;
    var final = '', erreur = false;
    rec.onstart = function () { ecoute = true; micB.classList.add('rec'); inp.placeholder = 'Je vous écoute…'; };
    rec.onresult = function (e) {
      var interim = '';
      for (var i = e.resultIndex; i < e.results.length; i++) { if (e.results[i].isFinal) { final += e.results[i][0].transcript; } else { interim += e.results[i][0].transcript; } }
      inp.value = (final + interim).trim();
    };
    rec.onerror = function (e) {
      var m = {
        'not-allowed': "Accès au micro refusé. Cliquez sur l'icône de cadenas à gauche de l'adresse du site, autorisez le micro, puis réessayez.",
        'service-not-allowed': "Le service de reconnaissance vocale est bloqué par le navigateur ou le système.",
        'audio-capture': "Aucun micro détecté, ou il est utilisé par une autre application.",
        'no-speech': "Je n'ai rien entendu. Parlez plus près du micro et réessayez.",
        'network': "La dictée vocale a besoin d'une connexion internet (le navigateur envoie la voix à un service de reconnaissance).",
        'language-not-supported': "La langue française n'est pas disponible pour la dictée sur cet appareil."
      }[e.error];
      if (e.error !== 'aborted') { erreur = true; ajouter({ r: 'b', t: m || ('Erreur de dictée vocale : ' + e.error) }, false); }
    };
    rec.onend = function () {
      ecoute = false; micB.classList.remove('rec'); inp.placeholder = 'Posez votre question…';
      var t = (final || inp.value).trim();
      if (t) { poser(t, true); } else if (!erreur) { ajouter({ r: 'b', t: "Je n'ai rien compris. Réessayez en parlant distinctement." }, false); }
    };
    try { rec.start(); } catch (e) { ecoute = false; micB.classList.remove('rec'); ajouter({ r: 'b', t: 'Impossible de démarrer le micro : ' + e.message }, false); }
  }
  micB.addEventListener('click', function () {
    if (!SR) { ajouter({ r: 'b', t: "La dictée vocale n'est pas disponible sur ce navigateur. Utilisez Google Chrome ou Microsoft Edge." }, false); return; }
    if (ecoute) { arreterEcoute(); return; }
    if (window.isSecureContext === false) { ajouter({ r: 'b', t: "Le micro ne marche qu'en HTTPS ou sur http://localhost. Ouvrez le site avec l'adresse http://localhost/... (et non l'adresse IP de l'ordinateur)." }, false); return; }
    arreterLecture();
    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
      navigator.mediaDevices.getUserMedia({ audio: true }).then(function (stream) {
        stream.getTracks().forEach(function (t) { t.stop(); }); demarrerReco();
      }).catch(function (e) {
        var n = e && e.name;
        ajouter({ r: 'b', t: (n === 'NotFoundError' || n === 'DevicesNotFoundError') ? 'Aucun micro détecté sur cet appareil.'
          : (n === 'NotAllowedError' || n === 'SecurityError' || n === 'PermissionDeniedError') ? "Accès au micro refusé. Cliquez sur l'icône de cadenas à gauche de l'adresse du site, autorisez le micro, puis réessayez."
          : "Impossible d'accéder au micro : " + (e && e.message || n) }, false);
      });
    } else { demarrerReco(); }
  });

  /* ================= Panneau des conversations ================= */
  function dateCourte(ts) { return jourLib(ts) + ' · ' + heure(ts); }
  function rendreListe() {
    var l = $('cb-hl'); l.innerHTML = '';
    store.list.slice().sort(function (a, b) { return b.maj - a.maj; }).forEach(function (c) {
      var row = document.createElement('div'); row.className = 'cb-cv' + (c.id === store.cur ? ' cur' : '');
      var n = c.msgs.length;
      row.innerHTML = '<div class="i"><b>' + esc(c.titre || 'Nouvelle conversation') + '</b><small>' + esc(dateCourte(c.maj)) + ' · ' + n + ' message' + (n > 1 ? 's' : '') + '</small></div><button class="d" type="button" title="Supprimer" aria-label="Supprimer cette conversation">✕</button>';
      row.addEventListener('click', function (e) { if (e.target.classList.contains('d')) { return; } basculer(c.id); });
      row.querySelector('.d').addEventListener('click', function (e) {
        e.stopPropagation();
        if (!confirm('Supprimer cette conversation ?')) { return; }
        store.list = store.list.filter(function (x) { return x.id !== c.id; });
        if (!store.list.length) { nouvelleConv([]); }
        if (c.id === store.cur) { store.cur = store.list[0].id; restaurer(); }
        sauver(); rendreListe();
      });
      l.appendChild(row);
    });
  }
  function panneau(ouvert) { hp.classList.toggle('on', ouvert); if (ouvert) { rendreListe(); } }
  function toutArreter() { arreterLecture(); arreterEcoute(); if (mode === 'nav') { arreterNav(true); } mode = null; memoriserTour(); majBarre(); }
  function basculer(id) { toutArreter(); store.cur = id; sauver(); restaurer(); panneau(false); }
  function nouvelle() {
    toutArreter();
    if (!conv().msgs.length) { restaurer(); panneau(false); return; }   // la conversation courante est déjà vide
    nouvelleConv([]); restaurer(); panneau(false); inp.focus();
  }
  $('cb-hist').addEventListener('click', function () { panneau(!hp.classList.contains('on')); });
  $('cb-new').addEventListener('click', nouvelle);
  $('cb-hp-new').addEventListener('click', nouvelle);
  $('cb-hp-all').addEventListener('click', function () {
    if (!confirm('Supprimer toutes les conversations ?')) { return; }
    toutArreter(); store = { cur: null, list: [] }; nouvelleConv([]); restaurer(); panneau(false);
  });

  /* ================= Ouverture / fermeture ================= */
  function restaurer() {
    msgs.innerHTML = ''; derniereDate = '';
    var c = conv();
    if (!c.msgs.length) { ajouter({ r: 'b', t: BIENVENUE }, false); }
    else { c.msgs.forEach(function (m) { ajouter(m, false); }); }
    suggestions(SUGG0);
  }
  var initialise = false;
  function ouvrir(etat) {
    var ouvert = etat === undefined ? !box.classList.contains('open') : etat;
    box.classList.toggle('open', ouvert);
    try { sessionStorage.setItem('cb_open', ouvert ? '1' : '0'); } catch (e) {}
    if (ouvert) { if (!initialise) { initialise = true; restaurer(); } msgs.scrollTop = msgs.scrollHeight; inp.focus(); }
    else { arreterLecture(); arreterEcoute(); panneau(false); }
  }
  btn.addEventListener('click', function () { ouvrir(); });
  $('cb-x').addEventListener('click', function () { ouvrir(false); });
  form.addEventListener('submit', function (e) { e.preventDefault(); poser(inp.value, false); });

  /* Reprise de la visite guidée après un changement de page */
  (function reprendre() {
    var s = null; try { s = JSON.parse(sessionStorage.getItem('cb_tour') || 'null'); } catch (e) {}
    if (s && s.pending && s.key && (PAGES[s.key] || s.key === 'full')) {
      tour.key = s.key;
      var L = listeTour(s.key), st = L[s.idx];
      // Si on n'est pas sur la page prévue (l'utilisateur est parti ailleurs), on abandonne la visite
      // au lieu de le renvoyer de force vers cette page (boucle : impossible de quitter la page).
      if (!st || PAGES[st.pg].url !== fichierCourant()) {
        try { sessionStorage.removeItem('cb_tour'); } catch (e) {}
      } else {
        ouvrir(true);
        setTimeout(function () { etapeTour(s.idx); }, 600);
        return;
      }
    }
    try { if (sessionStorage.getItem('cb_open') === '1') { ouvrir(true); } } catch (e) {}
  })();
})();