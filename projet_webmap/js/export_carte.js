/* Export de la carte en page (PNG ou PDF) : largeur A4 paysage, hauteur adaptée au contenu.
   Ce fichier remplace les fonctions composerPage(), genererExport() et preparerImpression()
   de index.html (il est chargé après le script principal).

   Contenu de la page : titre, carte, flèche nord, barre d'échelle, légende, source, auteur. Rien d'autre.

   Pourquoi 3 passes ? html2canvas décale les couches vectorielles de Leaflet (polygones des quartiers).
   On capture donc séparément : 1) le fond de carte, 2) les marqueurs ; puis on dessine les polygones
   nous-mêmes à leur position exacte (SVG -> image), entre les deux. */

(function () {
  var st = document.createElement('style');
  st.textContent =
    '#map.exp-tuiles .leaflet-marker-pane,#map.exp-tuiles .leaflet-shadow-pane,#map.exp-tuiles .leaflet-popup-pane,' +
    '#map.exp-tuiles .leaflet-tooltip-pane,#map.exp-tuiles svg.leaflet-zoom-animated{visibility:hidden !important}' +
    '#map.exp-marqueurs .leaflet-tile-pane,#map.exp-marqueurs svg.leaflet-zoom-animated{visibility:hidden !important}' +
    '#map.exp-marqueurs{background:transparent !important}';
  document.head.appendChild(st);
})();

/* Fond de carte par défaut : OpenStreetMap (au cas où index.html n'a pas été modifié) */
(function () {
  try {
    if (typeof osm !== 'undefined' && typeof clair !== 'undefined' && map.hasLayer(clair) && !map.hasLayer(osm)) {
      map.removeLayer(clair);
      osm.addTo(map);
    }
  } catch (e) {}
})();

/* Texte de la source selon le fond de carte affiché */
function sourceFondDeCarte() {
  var fond = '© OpenStreetMap contributors';
  try {
    if (map.hasLayer(satellite)) { fond = 'Imagerie : Esri, Maxar, Earthstar Geographics'; }
    else if (map.hasLayer(topo_map)) { fond = 'Fond de carte : Esri'; }
    else if (map.hasLayer(clair)) { fond = '© OpenStreetMap, © CARTO'; }
  } catch (e) {}
  return 'Données : structures sanitaires et quartiers de Thiès. Fond de carte : ' + fond + '.';
}

function preparerImpression() {
  document.getElementById('sourceExport').value = sourceFondDeCarte();
  document.getElementById('modalExport').style.display = 'flex';
}

/* Dessine les couches vectorielles (SVG de Leaflet) à leur position exacte sur le canevas */
async function dessinerVecteurs(ctx, carte, k) {
  var cr = carte.getBoundingClientRect();
  var svgs = carte.querySelectorAll('.leaflet-pane svg.leaflet-zoom-animated');
  for (var i = 0; i < svgs.length; i++) {
    var s = svgs[i], r = s.getBoundingClientRect();
    if (!r.width || !r.height) { continue; }
    var copie = s.cloneNode(true);
    copie.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
    copie.setAttribute('width', r.width);
    copie.setAttribute('height', r.height);
    copie.style.transform = ''; copie.style.visibility = 'visible';
    copie.style.position = ''; copie.style.left = ''; copie.style.top = '';
    var xml = new XMLSerializer().serializeToString(copie);
    var img = await chargerImage('data:image/svg+xml;charset=utf-8,' + encodeURIComponent(xml));
    if (img) { ctx.drawImage(img, (r.left - cr.left) * k, (r.top - cr.top) * k, r.width * k, r.height * k); }
  }
}

async function composerPage(carteCanvas, o) {
  var W = 2339, M = 48, GAP = 28, TOP = 180, STRIP_MIN = 190, PANNEAU_MIN = 930;

  // La carte occupe toute la largeur disponible ; la hauteur de la page s'adapte ensuite au contenu
  var ratio = carteCanvas.width / carteCanvas.height;
  var fw = W - 2 * M - GAP - 520, fh = fw / ratio;
  if (fh > 1100) { fh = 1100; fw = fh * ratio; }
  var bodyH = Math.max(fh + GAP + STRIP_MIN, PANNEAU_MIN);   // le bloc source/auteur absorbe le surplus éventuel
  var stripH = bodyH - fh - GAP;
  var H = TOP + bodyH + M;
  var top = TOP, stripY = top + fh + GAP;
  var panelX = M + fw + GAP, panelW = W - M - panelX;

  var page = document.createElement('canvas');
  page.width = W; page.height = H;
  var ctx = page.getContext('2d');
  ctx.textBaseline = 'alphabetic';

  ctx.fillStyle = '#eef2f6'; ctx.fillRect(0, 0, W, H);

  // Titre
  var g = ctx.createLinearGradient(0, 0, W, 0);
  g.addColorStop(0, '#03141e'); g.addColorStop(0.6, '#061d28'); g.addColorStop(1, '#0b4a5d');
  ctx.fillStyle = g; ctx.fillRect(0, 0, W, 150);
  var g2 = ctx.createLinearGradient(0, 0, W, 0);
  g2.addColorStop(0, '#059669'); g2.addColorStop(0.5, '#34d399'); g2.addColorStop(1, '#fbbf24');
  ctx.fillStyle = g2; ctx.fillRect(0, 144, W, 6);
  ctx.fillStyle = '#ffffff'; ctx.textAlign = 'center';
  var taille = 74;
  ctx.font = '800 ' + taille + 'px Outfit, sans-serif';
  while (ctx.measureText(o.titre).width > (W - 2 * M) && taille > 30) { taille -= 2; ctx.font = '800 ' + taille + 'px Outfit, sans-serif'; }
  ctx.fillText(o.titre, W / 2, 98);

  // Carte
  ctx.save();
  ctx.shadowColor = 'rgba(15,23,42,.25)'; ctx.shadowBlur = 20; ctx.shadowOffsetY = 5;
  ctx.fillStyle = '#fff'; ctx.fillRect(M, top, fw, fh);
  ctx.restore();
  ctx.drawImage(carteCanvas, M, top, fw, fh);
  ctx.strokeStyle = '#0f172a'; ctx.lineWidth = 5; ctx.strokeRect(M, top, fw, fh);

  // Flèche nord et barre d'échelle
  var k = fw / o.mapCssW;
  var mppCss = 40075016.686 * Math.cos(o.lat * Math.PI / 180) / (256 * Math.pow(2, o.zoom));
  flecheNord(ctx, M + fw - 104 - 22, top + 22);
  barreEchelle(ctx, M + 22, top + fh - 92 - 22, mppCss / k);

  // Légende
  carteBlanche(ctx, panelX, top, panelW, bodyH, 20, true);
  var px = panelX + 38, py = top + 64;
  ctx.textAlign = 'left'; ctx.fillStyle = '#061d28'; ctx.font = '800 38px Outfit, sans-serif';
  ctx.fillText('LÉGENDE', px, py);
  ctx.fillStyle = '#fbbf24'; ctx.fillRect(px, py + 14, 70, 6);

  py += 74;
  ctx.fillStyle = '#475569'; ctx.font = '800 22px Outfit, sans-serif';
  ctx.fillText('STRUCTURES SANITAIRES', px, py);
  py += 22;
  [['Hopital', 'Hôpital'], ['Centre de santé', 'Centre de santé'], ['Poste de santé', 'Poste de santé'], ['Clinique', 'Clinique'], ['Pharmacie', 'Pharmacie']].forEach(function (t) {
    py += 58;
    ctx.beginPath(); ctx.arc(px + 20, py - 10, 18, 0, Math.PI * 2);
    ctx.fillStyle = getColor(t[0]); ctx.fill();
    ctx.lineWidth = 4; ctx.strokeStyle = '#ffffff'; ctx.stroke();
    ctx.lineWidth = 1; ctx.strokeStyle = 'rgba(15,23,42,.35)'; ctx.beginPath(); ctx.arc(px + 20, py - 10, 20, 0, Math.PI * 2); ctx.stroke();
    ctx.fillStyle = '#0f172a'; ctx.font = '600 30px Inter, sans-serif';
    ctx.fillText(t[1], px + 58, py);
  });

  py += 70;
  ctx.fillStyle = '#475569'; ctx.font = '800 22px Outfit, sans-serif';
  ctx.fillText('STRUCTURES PAR QUARTIER', px, py);
  py += 18;
  [[0, '0'], [1, '1 à 2'], [3, '3 à 4'], [5, '5 à 7'], [8, '8 et plus']].forEach(function (c) {
    py += 52;
    ctx.fillStyle = getColorNb(c[0]); ctx.fillRect(px, py - 30, 76, 36);
    ctx.strokeStyle = '#0f172a'; ctx.lineWidth = 2; ctx.strokeRect(px, py - 30, 76, 36);
    ctx.fillStyle = '#0f172a'; ctx.font = '600 28px Inter, sans-serif';
    ctx.fillText(c[1], px + 100, py);
  });
  py += 64;
  ctx.strokeStyle = '#111111'; ctx.lineWidth = 4;
  ctx.beginPath(); ctx.moveTo(px, py - 10); ctx.lineTo(px + 76, py - 10); ctx.stroke();
  ctx.fillStyle = '#0f172a'; ctx.font = '600 28px Inter, sans-serif';
  ctx.fillText('Limite de quartier', px + 100, py);

  // Source et auteur
  carteBlanche(ctx, M, stripY, fw, stripH, 20, true);
  var moitie = fw * 0.62;
  ctx.strokeStyle = '#e2e8f0'; ctx.lineWidth = 2;
  ctx.beginPath(); ctx.moveTo(M + moitie, stripY + 24); ctx.lineTo(M + moitie, stripY + stripH - 24); ctx.stroke();
  function bloc(x, largeur, titre, texte) {
    var y = stripY + 52;
    ctx.fillStyle = '#059669'; ctx.font = '800 22px Outfit, sans-serif'; ctx.textAlign = 'left';
    ctx.fillText(titre, x, y);
    ctx.fillStyle = '#0f172a'; ctx.font = '500 26px Inter, sans-serif';
    texteLignes(ctx, texte, x, y + 40, largeur, 34);
  }
  bloc(M + 30, moitie - 60, 'SOURCE DES DONNÉES', o.source);
  bloc(M + moitie + 30, fw - moitie - 60, 'AUTEUR', o.auteur || '—');

  return page;
}

async function genererExport(format) {
  var titre = document.getElementById('titreExport').value.trim() || 'Structures sanitaires de la ville de Thiès';
  var auteur = document.getElementById('auteurExport').value.trim();
  var source = document.getElementById('sourceExport').value.trim() || sourceFondDeCarte();
  var carte = document.getElementById('map');

  document.getElementById('modalExport').style.display = 'none';
  map.closePopup();
  carte.classList.add('export-en-cours');
  await new Promise(function (r) { setTimeout(r, 500); });

  try {
    if (document.fonts && document.fonts.load) {
      await Promise.all([document.fonts.load('800 40px Outfit'), document.fonts.load('900 40px Outfit'), document.fonts.load('600 24px Inter')]);
    }
    var opt = { useCORS: true, allowTaint: false, scale: 2, logging: false };

    // Passe 1 : fond de carte seul
    carte.classList.add('exp-tuiles');
    var cTuiles = await html2canvas(carte, Object.assign({ backgroundColor: '#ffffff' }, opt));
    carte.classList.remove('exp-tuiles');

    // Passe 2 : marqueurs et regroupements, sur fond transparent
    carte.classList.add('exp-marqueurs');
    var cMarq = await html2canvas(carte, Object.assign({ backgroundColor: null }, opt));
    carte.classList.remove('exp-marqueurs');

    // Assemblage : fond de carte, puis polygones, puis marqueurs
    var k = cTuiles.width / carte.clientWidth;
    var cc = document.createElement('canvas');
    cc.width = cTuiles.width; cc.height = cTuiles.height;
    var cx = cc.getContext('2d');
    cx.drawImage(cTuiles, 0, 0);
    await dessinerVecteurs(cx, carte, k);
    cx.drawImage(cMarq, 0, 0);

    var centre = map.getCenter();
    var page = await composerPage(cc, {
      titre: titre, auteur: auteur, source: source,
      mapCssW: carte.clientWidth, lat: centre.lat, zoom: map.getZoom()
    });

    var nomFichier = titre.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/gi, '_').replace(/^_|_$/g, '') || 'carte_thies';
    if (format === 'image') {
      var lien = document.createElement('a');
      lien.download = nomFichier + '.png';
      lien.href = page.toDataURL('image/png');
      lien.click();
    } else {
      var jsPDF = window.jspdf.jsPDF;
      var hmm = 297 * page.height / page.width;           // hauteur adaptée au contenu : pas de blanc en bas
      var pdf = new jsPDF({ orientation: 'landscape', unit: 'mm', format: [297, hmm] });
      pdf.addImage(page.toDataURL('image/jpeg', 0.93), 'JPEG', 0, 0, 297, hmm);
      pdf.save(nomFichier + '.pdf');
    }
  } catch (err) {
    console.error(err);
    alert("Une erreur est survenue lors de l'exportation.");
  } finally {
    carte.classList.remove('exp-tuiles', 'exp-marqueurs', 'export-en-cours');
  }
}