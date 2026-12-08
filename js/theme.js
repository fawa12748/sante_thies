/* Thème sombre + langue (FR / EN) pour toute l'application.
   Ce fichier est chargé par TOUTES les pages (<script src="js/theme.js"></script> avant </head>).
   Les valeurs viennent de la table « parametres » (theme_sombre, langue) via php/api_parametres.php ;
   un cache navigateur (localStorage) évite le « flash » au chargement.
   Langue : les textes français sont remplacés par leur équivalent anglais (dictionnaire DICT ci-dessous).
   Un texte absent du dictionnaire reste en français : pour en traduire un de plus, ajoute une ligne
   'texte français exact': 'English text', */
(function () {
  /* ================= THÈME SOMBRE ================= */
  var ID = 'theme-sombre-css';
  var CSS = 'html{filter:invert(1) hue-rotate(180deg);background:#fff}' +
            'img,video,iframe,.no-invert{filter:invert(1) hue-rotate(180deg)}';

  function appliquerTheme(actif) {
    var el = document.getElementById(ID);
    if (actif) {
      if (!el) {
        el = document.createElement('style');
        el.id = ID; el.textContent = CSS;
        (document.head || document.documentElement).appendChild(el);
      }
    } else if (el) { el.remove(); }
  }
  window.appliquerTheme = appliquerTheme;   // aperçu immédiat dans Paramètres

  /* ================= LANGUE ================= */
  var DICT = {
    "Géoportail Sanitaire · Thiès": "Health Geoportal · Thiès",
    "Géoportail sanitaire": "Health geoportal",
    "Géoportail sanitaire de Thiès": "Thiès health geoportal",
    "Géoportail des structures sanitaires": "Health facilities geoportal",
    "Géoportail sanitaire · Sénégal": "Health geoportal · Senegal",
    "Accueil": "Home",
    "Carte": "Map",
    "Carte interactive": "Interactive map",
    "Pharmacies de garde": "On-duty pharmacies",
    "Analyses": "Analyses",
    "Tableau de bord": "Dashboard",
    "Analyse spatiale": "Spatial analysis",
    "Signalement": "Report",
    "Signaler un problème": "Report a problem",
    "Suivi des signalements": "Track reports",
    "Contact": "Contact",
    "Connexion": "Log in",
    "Connexion →": "Log in →",
    "Déconnexion": "Log out",
    "Se déconnecter": "Log out",
    "Mon profil": "My profile",
    "Mon espace": "My space",
    "Administration": "Administration",
    "Espace gestionnaire": "Manager area",
    "Ajouter une structure": "Add a facility",
    "Signaler une erreur": "Report an error",
    "Voir la carte": "View the map",
    "Retour à la carte": "Back to the map",
    "← Retour à la carte": "← Back to the map",
    "Espace administration": "Administration area",
    "Administrateur": "Administrator",
    "Gestionnaire": "Manager",
    "Structures": "Facilities",
    "Quartiers": "Neighbourhoods",
    "Communes": "Municipalities",
    "Filtres": "Filters",
    "Garde": "On duty",
    "Outils": "Tools",
    "Recherche": "Search",
    "Type": "Type",
    "Tous les types": "All types",
    "Milieu": "Setting",
    "Tous les milieux": "All settings",
    "Commune": "Municipality",
    "Toutes les communes": "All municipalities",
    "Quartier": "Neighbourhood",
    "Tous les quartiers": "All neighbourhoods",
    "Appliquer": "Apply",
    "Réinitialiser": "Reset",
    "Chargement...": "Loading...",
    "Chargement…": "Loading…",
    "Statistique de zone": "Area statistics",
    "Compter les structures": "Count facilities",
    "Dans le quartier sélectionné": "In the selected neighbourhood",
    "Autour de moi": "Around me",
    "Ma position": "My location",
    "5 plus proches": "5 nearest",
    "Recherche par rayon": "Radius search",
    "Rayon": "Radius",
    "Choisir le centre": "Pick the centre",
    "Statistiques globales": "Overall statistics",
    "Quartiers sans structure": "Neighbourhoods without facilities",
    "Zones non couvertes": "Uncovered areas",
    "Tableau détaillé": "Detailed table",
    "Structures par quartier et par type": "Facilities by neighbourhood and type",
    "Résultats": "Results",
    "Effacer": "Clear",
    "Aucune analyse en cours.": "No analysis running.",
    "De garde maintenant": "On duty now",
    "Actualiser": "Refresh",
    "Les plus proches de moi": "Nearest to me",
    "Liste": "List",
    "Voir le planning des gardes à venir →": "See the upcoming duty schedule →",
    "Itinéraire": "Directions",
    "Destination": "Destination",
    "Sélectionner une structure…": "Select a facility…",
    "Tracer": "Draw route",
    "Google Maps": "Google Maps",
    "Système prêt.": "System ready.",
    "Indisponibilités annoncées": "Announced unavailability",
    "Les gardes changent selon un calendrier établi à l'avance. Heures de Dakar · page mise à jour à chaque ouverture.": "Duty rotas follow a schedule set in advance. Dakar time · page updated each time it is opened.",
    "➜ Voir l'itinéraire": "➜ View route",
    "Signalements": "Reports",
    "Position, fermeture, information erronée": "Location, closure, wrong information",
    "Suivre mes signalements": "Track my reports",
    "Vérifier l'état d'avancement": "Check progress",
    "Légende": "Legend",
    "Afficher ou masquer": "Show or hide",
    "Exporter la carte": "Export the map",
    "Image PNG ou PDF avec titre": "PNG image or PDF with title",
    "L3 Géomatique": "L3 Geomatics",
    "Statistiques": "Statistics",
    "Fermer": "Close",
    "Concernant :": "Regarding:",
    "Cliquer sur la carte": "Click on the map",
    "Type de problème": "Problem type",
    "— Choisir un motif —": "— Choose a reason —",
    "Position incorrecte": "Wrong location",
    "Structure fermée ou déménagée": "Closed or relocated facility",
    "Nom ou type incorrect": "Wrong name or type",
    "Information manquante": "Missing information",
    "Autre problème": "Other problem",
    "Description": "Description",
    "Votre contact": "Your contact",
    "(facultatif)": "(optional)",
    "Déjà signalé ? Suivez vos signalements ici": "Already reported? Track your reports here",
    "Annuler": "Cancel",
    "Envoyer": "Send",
    "Titre de la carte (optionnel)": "Map title (optional)",
    "Image (PNG)": "Image (PNG)",
    "PDF": "PDF",
    "Hopital": "Hospital",
    "Hôpital": "Hospital",
    "Centre de santé": "Health centre",
    "Poste de santé": "Health post",
    "Clinique": "Clinic",
    "Pharmacie": "Pharmacy",
    "Hôpitaux": "Hospitals",
    "Centres": "Centres",
    "Postes": "Posts",
    "Cliniques": "Clinics",
    "Pharmacies": "Pharmacies",
    "Centre": "Centre",
    "Poste": "Post",
    "Tous": "All",
    "Latitude :": "Latitude:",
    "Longitude :": "Longitude:",
    "Milieu :": "Setting:",
    "Commune :": "Municipality:",
    "Quartier :": "Neighbourhood:",
    "Départ": "Start",
    "Arrivée": "Arrival",
    "Vous êtes ici": "You are here",
    "Point de départ": "Starting point",
    "E-mail ou numéro de téléphone": "E-mail or phone number",
    "Ex: Structures sanitaires de Thiès": "E.g. Health facilities of Thiès",
    "Expliquez brièvement le problème rencontré…": "Briefly describe the problem…",
    "Nom de la structure…": "Facility name…",
    "Cartographie interactive et analyse de l’accessibilité aux services de santé à": "Interactive mapping and analysis of access to health services in",
    "Explorer la carte interactive": "Explore the interactive map",
    "Visualisation SIG active": "GIS visualisation active",
    "Cliquez sur un point de la carte": "Click a point on the map",
    "Chargement des structures…": "Loading facilities…",
    "Voir la carte →": "View the map →",
    "Agrandir la carte →": "Enlarge the map →",
    "Structures sanitaires": "Health facilities",
    "Hôpitaux, centres, postes, cliniques et pharmacies": "Hospitals, centres, posts, clinics and pharmacies",
    "Découpage officiel en polygones": "Official boundaries as polygons",
    "Couvertes par le géoportail": "Covered by the geoportal",
    "Types de structures": "Facility types",
    "Catégories affichées sur la carte": "Categories shown on the map",
    "En direct": "Live",
    "Voir les pharmacies de garde": "See on-duty pharmacies",
    "Le projet": "The project",
    "Comprendre où se trouvent les soins": "Understand where care is located",
    "Architecture de l'application": "Application architecture",
    "Interface web": "Web interface",
    "Objectifs du géoportail": "Geoportal objectives",
    "Ce que ce géoportail permet de faire": "What this geoportal lets you do",
    "Cinq objectifs guident la conception de l'outil, de la carte au tableau de bord.": "Five objectives guide the design of the tool, from the map to the dashboard.",
    "Localiser": "Locate",
    "Situer précisément chaque hôpital, centre de santé, poste de santé, clinique et pharmacie, avec ses informations.": "Pinpoint every hospital, health centre, health post, clinic and pharmacy, with its information.",
    "Explorer et filtrer": "Explore and filter",
    "Filtrer par type, commune, quartier et milieu pour trouver rapidement les structures d'une zone.": "Filter by type, municipality, neighbourhood and setting to quickly find the facilities of an area.",
    "Repérer les écarts": "Spot the gaps",
    "Comparer les quartiers et identifier ceux qui sont faiblement ou pas du tout équipés.": "Compare neighbourhoods and identify those that are poorly equipped or have none.",
    "Aider à décider": "Support decisions",
    "Disposer d'indicateurs, de classements et d'exports pour orienter les choix d'implantation.": "Use indicators, rankings and exports to guide siting choices.",
    "Suivre un signalement →": "Track a report →",
    "Fonctionnalités": "Features",
    "Un outil complet, de la carte à l'analyse": "A complete tool, from map to analysis",
    "Quartiers colorés selon leur nombre de structures, marqueurs par type, popups, légende, échelle et mesure.": "Neighbourhoods coloured by number of facilities, markers by type, popups, legend, scale and measurement.",
    "Filtres dynamiques": "Dynamic filters",
    "Type, commune, quartier, milieu : la carte et le compteur se mettent à jour instantanément.": "Type, municipality, neighbourhood, setting: the map and counter update instantly.",
    "Analyses spatiales": "Spatial analyses",
    "Quartiers sans structure, recherche dans un rayon, structures les plus proches de votre position.": "Neighbourhoods without facilities, radius search, facilities nearest to your position.",
    "Calcul du trajet vers une structure et ouverture directe dans Google Maps.": "Route calculation to a facility and direct opening in Google Maps.",
    "Espace réservé aux administrateurs et gestionnaires": "Area reserved for administrators and managers",
    "Identifiant ou Email": "Username or email",
    "Mot de passe": "Password",
    "Se connecter": "Sign in",
    "Ex: admin": "E.g. admin",
    "Nous contacter": "Contact us",
    "Contactez-nous": "Contact us",
    "Ville de Thiès, Sénégal": "City of Thiès, Senegal",
    "E-mail": "E-mail",
    "Envoyez un message": "Send a message",
    "Nom complet": "Full name",
    "Adresse e-mail": "E-mail address",
    "Sujet": "Subject",
    "Message": "Message",
    "Envoyer le message": "Send message",
    "Votre nom": "Your name",
    "vous@exemple.com": "you@example.com",
    "L'objet de votre message": "Subject of your message",
    "Écrivez votre message ici...": "Write your message here...",
    "Une question sur le Géoportail Sanitaire, une suggestion, ou vous souhaitez signaler un problème majeur ? Écrivez-nous.": "A question about the Health Geoportal, a suggestion, or a major problem to report? Write to us.",
    "Suivi de vos signalements": "Tracking your reports",
    "Rechercher": "Search",
    "Aucun signalement trouvé": "No report found",
    "Historique de vos demandes": "History of your requests",
    "Structure concernée": "Facility concerned",
    "Motif": "Reason",
    "Statut": "Status",
    "En attente": "Pending",
    "Traité": "Resolved",
    "Bonne nouvelle !": "Good news!",
    "Information :": "Information:",
    "Paramètres": "Settings",
    "Informations générales": "General information",
    "Apparence": "Appearance",
    "Utilisateurs": "Users",
    "Données": "Data",
    "Sécurité": "Security",
    "Journal": "Log",
    "Mode sombre": "Dark mode",
    "Langue": "Language",
    "Français": "Français",
    "Enregistrer": "Save",
    "Enregistrer le thème": "Save appearance",
    "Équipements": "Equipment",
    "Messages": "Messages",
    "Administrateurs": "Administrators",
    "Gestionnaires": "Managers",
    "Historique": "History",
    "Système": "System",
    "Sauvegarde SQL": "SQL backup",
    "Principal": "Main",
    "Gestion": "Management",
    "Comptes": "Accounts",
    "Analyse": "Analysis",
    "Nouvelle structure": "New facility",
    "Nom de l'application": "Application name",
    "Email de contact": "Contact email",
    "Téléphone": "Phone",
    "Adresse": "Address",
    "Position et zoom de départ de la carte publique.": "Starting position and zoom of the public map.",
    "Latitude (-90 à 90)": "Latitude (-90 to 90)",
    "Longitude (-180 à 180)": "Longitude (-180 to 180)",
    "Zoom (1 à 19)": "Zoom (1 to 19)",
    "Enregistrer la position": "Save position",
    "Identifiant": "Username",
    "Rôle": "Role",
    "Gérer les utilisateurs": "Manage users",
    "Importer des structures (CSV)": "Import facilities (CSV)",
    "Importer": "Import",
    "Sauvegarder la base": "Back up the database",
    "Télécharger": "Download",
    "Changer mon mot de passe": "Change my password",
    "Journal système": "System log",
    "Date": "Date",
    "Utilisateur": "User",
    "Action": "Action",
    "Détails": "Details"
  };

  var LANG = 'fr';
  var orig = new WeakMap();      // nœud texte -> {fr, en}
  var origAttr = new WeakMap();  // élément -> {attribut: {fr, en}}
  var ATTRS = ['placeholder', 'title', 'aria-label'];
  var IGNORE = { SCRIPT: 1, STYLE: 1, TEXTAREA: 1, CODE: 1, PRE: 1 };
  var OPTIONS = { childList: true, subtree: true, characterData: true,
                  attributes: true, attributeFilter: ATTRS };

  function trad(txt) {            // renvoie la traduction (espaces conservés) ou null
    var m = /^(\s*)([\s\S]*?)(\s*)$/.exec(txt);
    var en = Object.prototype.hasOwnProperty.call(DICT, m[2]) ? DICT[m[2]] : undefined;
    return en === undefined ? null : m[1] + en + m[3];
  }

  function traiterTexte(n) {
    var p = n.parentNode;
    if (!p || IGNORE[p.nodeName]) { return; }
    var o = orig.get(n);
    if (LANG === 'en') {
      if (o && n.nodeValue === o.en) { return; }          // déjà traduit
      var t = trad(n.nodeValue);                           // nouveau texte (ou texte modifié)
      if (t !== null) { orig.set(n, { fr: n.nodeValue, en: t }); n.nodeValue = t; }
      else if (o) { orig.delete(n); }
    } else if (o) {
      if (n.nodeValue === o.en) { n.nodeValue = o.fr; }
      orig.delete(n);
    }
  }

  function traiterAttributs(el) {
    if (el.nodeType !== 1 || IGNORE[el.nodeName]) { return; }
    var rec = origAttr.get(el) || {};
    ATTRS.forEach(function (a) {
      if (!el.hasAttribute(a)) { return; }
      var v = el.getAttribute(a), o = rec[a];
      if (LANG === 'en') {
        if (o && v === o.en) { return; }
        var t = trad(v);
        if (t !== null) { rec[a] = { fr: v, en: t }; el.setAttribute(a, t); }
      } else if (o) {
        if (v === o.en) { el.setAttribute(a, o.fr); }
        delete rec[a];
      }
    });
    origAttr.set(el, rec);
  }

  function parcourir(racine) {
    if (!racine) { return; }
    if (racine.nodeType === 3) { traiterTexte(racine); return; }
    if (racine.nodeType !== 1 && racine.nodeType !== 9) { return; }
    var w = document.createTreeWalker(racine, NodeFilter.SHOW_TEXT, null);
    var n;
    while ((n = w.nextNode())) { traiterTexte(n); }
    if (racine.nodeType === 1) { traiterAttributs(racine); }
    var els = racine.querySelectorAll('[placeholder],[title],[aria-label]');
    for (var i = 0; i < els.length; i++) { traiterAttributs(els[i]); }
  }

  var observer = null;
  function surveiller() {
    if (observer || !window.MutationObserver) { return; }
    observer = new MutationObserver(function (muts) {
      observer.disconnect();                       // évite de se déclencher soi-même
      muts.forEach(function (m) {
        if (m.type === 'characterData') { traiterTexte(m.target); }
        else if (m.type === 'attributes') { traiterAttributs(m.target); }
        else { m.addedNodes.forEach(parcourir); }
      });
      observer.observe(document.documentElement, OPTIONS);
    });
    observer.observe(document.documentElement, OPTIONS);
  }

  function appliquerLangue(langue) {
    LANG = (langue === 'en') ? 'en' : 'fr';
    document.documentElement.lang = LANG;
    var go = function () {
      if (observer) { observer.disconnect(); }
      parcourir(document.body || document.documentElement);
      if (observer) { observer.observe(document.documentElement, OPTIONS); } else { surveiller(); }
    };
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', go); } else { go(); }
  }
  window.appliquerLangue = appliquerLangue;   // aperçu immédiat dans Paramètres

  /* ================= DÉMARRAGE ================= */
  try {
    if (localStorage.getItem('theme_sombre') === '1') { appliquerTheme(true); }
    if (localStorage.getItem('langue') === 'en') { appliquerLangue('en'); }
  } catch (e) {}

  fetch('php/api_parametres.php', { cache: 'no-store' })
    .then(function (r) { return r.json(); })
    .then(function (p) {
      var actif = p.theme_sombre === '1';
      var langue = p.langue === 'en' ? 'en' : 'fr';
      try {
        localStorage.setItem('theme_sombre', actif ? '1' : '0');
        localStorage.setItem('langue', langue);
      } catch (e) {}
      appliquerTheme(actif);
      appliquerLangue(langue);
    })
    .catch(function () {});
})();