// Navigation fluide, tiroirs, glisser-déposer, recherche et graphiques. Sans JavaScript, chaque page et chaque formulaire fonctionne aussi.
(() => {
'use strict';
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
const vue = $('#vue'), progres = $('#progres'), messages = $('#messages'), tiroir = $('#tiroir');
const ICONE = { ok: '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>', erreur: '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>' };

function annoncer(texte, type = 'ok') {
    const p = document.createElement('p'); p.className = type; p.innerHTML = ICONE[type] || ICONE.ok;
    const s = document.createElement('span'); s.textContent = texte; p.append(s);
    // Un message doit rester visible au-dessus d'une fenêtre ouverte.
    const hote = $$('dialog[open]').pop() || document.body; if (messages.parentNode !== hote) hote.append(messages);
    messages.append(p); partir(p, type === 'erreur' ? 7000 : 4000);
}
function partir(p, ms) { setTimeout(() => { p.classList.add('part'); setTimeout(() => p.remove(), 260); }, ms); }

// ---- Pages : on remplace le contenu sans recharger, avec une transition ----
const cache = new Map(); let numero = 0;
async function charger(url) {
    const r = await fetch(url, { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' });
    if ((r.headers.get('Content-Type') || '').includes('json')) { const d = await r.json(); if (d.complet) location.href = d.aller; throw new Error('redirection'); }
    return new DOMParser().parseFromString(await r.text(), 'text/html');
}
function precharger(url) { if (!cache.has(url)) { const p = charger(url); p.catch(() => {}); cache.set(url, p); setTimeout(() => cache.delete(url), 6000); } }
const cle = u => { const p = new URL(u, location.href).searchParams; return (p.get('page') || 'accueil') + (p.get('id') || ''); };

async function aller(url, { pousser = true, sens = '', garder = false } = {}) {
    const n = ++numero; progres.className = 'va';
    let doc;
    try { doc = await (cache.get(url) || charger(url)); } catch (e) { if (e.message !== 'redirection') location.href = url; return; }
    cache.clear();
    if (n !== numero) return;
    const neuf = $('#vue', doc);
    if (!neuf || !$('#menu', doc)) { location.href = url; return; }
    const surplace = garder || cle(url) === cle(location.href), haut = scrollY;
    const poser = () => {
        vue.innerHTML = neuf.innerHTML; vue.dataset.actif = neuf.dataset.actif; document.title = doc.title;
        $$('#menu [data-menu]').forEach(a => a.dataset.menu === neuf.dataset.actif ? a.setAttribute('aria-current', 'page') : a.removeAttribute('aria-current'));
        const b = $('#non-lues'), b2 = $('#non-lues', doc); b.textContent = b2.textContent; b.hidden = b2.hidden;
        if (pousser && url !== location.href) history.pushState({ i: (history.state?.i || 0) + 1 }, '', url);
        if (!surplace) scrollTo(0, 0); else scrollTo(0, haut);
        installer(vue);
    };
    const h = document.documentElement; h.classList.toggle('retour', sens === 'retour'); h.classList.toggle('surplace', surplace);
    if (document.startViewTransition && !matchMedia('(prefers-reduced-motion:reduce)').matches) { const t = document.startViewTransition(poser); [t.ready, t.finished].forEach(x => x.catch(() => {})); await t.updateCallbackDone; } else poser();
    $$('#messages p', doc).forEach(p => annoncer(p.textContent, p.className));
    if (!surplace) vue.focus({ preventScroll: true });
    progres.style.width = '100%'; setTimeout(() => { progres.className = ''; progres.style.width = ''; }, 200);
}
let position = history.state?.i || 0; if (!history.state) history.replaceState({ i: 0 }, '');
addEventListener('popstate', e => { const i = e.state?.i || 0; if (tiroir?.open) tiroir.close(); aller(location.href, { pousser: false, sens: i < position ? 'retour' : '' }); position = i; });

// ---- Tiroir : les formulaires s'ouvrent sur le côté ----
async function ouvrirTiroir(url) {
    progres.className = 'va';
    let doc; try { doc = await charger(url); } catch (e) { return; } finally { progres.className = ''; }
    const c = $('#vue', doc), f = c && $('.feuille', c);
    if (!f) { annoncer($('.vide b', doc)?.textContent || 'Ce formulaire n\'est pas disponible.', 'erreur'); return; }
    const boite = tiroir.lastElementChild; boite.replaceChildren($('.entete', c), f);
    tiroir.classList.remove('sort'); if (!tiroir.open) tiroir.showModal(); tiroir.scrollTop = 0;
    installer(boite); ($('input:not([type=hidden]):not([type=radio]),textarea', f))?.focus();
}
function fermerTiroir() { if (!tiroir?.open) return Promise.resolve(); document.body.append(messages); tiroir.classList.add('sort'); return new Promise(r => setTimeout(() => { tiroir.close(); tiroir.classList.remove('sort'); r(); }, matchMedia('(prefers-reduced-motion:reduce)').matches ? 0 : 190)); }
tiroir?.addEventListener('cancel', e => { e.preventDefault(); fermerTiroir(); });
tiroir?.addEventListener('mousedown', e => { if (e.target === tiroir && e.clientX < tiroir.getBoundingClientRect().left) fermerTiroir(); });

function confirmer(texte) {
    const d = $('#confirmation'); $('p', d).textContent = texte; d.returnValue = ''; d.showModal();
    return new Promise(r => { const clic = e => { const b = e.target.closest('button'); if (b) d.close(b.value); }; d.addEventListener('click', clic); d.addEventListener('close', () => { d.removeEventListener('click', clic); r(d.returnValue === 'oui'); }, { once: true }); });
}

// ---- Envoi des formulaires : les erreurs s'affichent sous les champs, la saisie est conservée ----
function erreurs(f, champs) {
    $$('.champ', f).forEach(c => { c.classList.remove('faux'); const p = $(':scope > .erreur', c); if (p) p.hidden = true; });
    let premier;
    for (const [n, m] of Object.entries(champs || {})) {
        const c = $(`[data-champ="${CSS.escape(n)}"]`, f), p = c && $(':scope > .erreur', c); if (!p) continue;
        c.hidden = false; c.classList.add('faux'); p.textContent = m; p.hidden = false;
        const i = $('input,select,textarea', c); if (i) { i.setAttribute('aria-invalid', 'true'); premier ??= i; }
    }
    premier?.focus(); return !!premier;
}
async function envoyer(f, donnees = new FormData(f)) {
    const bs = $$('button', f); bs.forEach(b => b.disabled = true); progres.className = 'va';
    try {
        const r = await fetch(location.pathname, { method: 'POST', body: donnees, headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' });
        const d = await r.json();
        if (!r.ok) { const vu = erreurs(f, d.champs); if (!vu) annoncer(d.message, 'erreur'); return false; }
        if (d.recharger || document.body.classList.contains('hors')) { location.href = d.aller; return true; }
        await fermerTiroir(); await aller(new URL(d.aller, location.href).href); return true;
    } catch (e) { annoncer('Le serveur ne répond pas. Vérifiez qu\'Apache et MySQL sont démarrés.', 'erreur'); return false; }
    finally { bs.forEach(b => b.disabled = false); progres.className = ''; }
}
function verifierLocal(f) {
    const e = {};
    for (const i of f.elements) {
        const c = i.closest?.('[data-champ]'); if (!c || c.hidden || !i.willValidate || i.type === 'file' && i.files.length) continue;
        const v = i.validity, avant = i.dataset.apres && f.elements[i.dataset.apres]?.value;
        if (v.valueMissing || i.required && !i.value.trim()) e[c.dataset.champ] = 'Ce champ est obligatoire.';
        else if (v.typeMismatch) e[c.dataset.champ] = 'Cette adresse email n\'est pas valide.';
        else if (v.tooShort || i.minLength > 0 && i.value && i.value.trim().length < i.minLength) e[c.dataset.champ] = `Écrivez au moins ${i.minLength} caractères.`;
        else if (v.rangeUnderflow || v.rangeOverflow) e[c.dataset.champ] = i.type === 'date' ? 'Cette date sort des dates du projet.' : 'Cette valeur est hors limites.';
        else if (avant && i.value < avant) e[c.dataset.champ] = 'La fin doit suivre le début.';
        else if (v.badInput) e[c.dataset.champ] = 'Cette valeur n\'est pas valide.';
    }
    if ($('.motif:not([hidden])', f) && (f.elements.motif?.value.trim().length || 0) < 5) e.motif = 'Expliquez le blocage en quelques mots.';
    return e;
}
document.addEventListener('submit', async e => {
    const f = e.target; if ('natif' in f.dataset || f.method !== 'post') { if ('auto' in f.dataset) { e.preventDefault(); filtrer(f); } return; }
    e.preventDefault();
    const err = verifierLocal(f); if (Object.keys(err).length) { erreurs(f, err); return; }
    if (f.dataset.confirmer && !await confirmer(f.dataset.confirmer)) return;
    envoyer(f);
});
document.addEventListener('input', e => { const c = e.target.closest('.champ.faux'); if (c) { c.classList.remove('faux'); $(':scope > .erreur', c).hidden = true; e.target.removeAttribute('aria-invalid'); } });
const filtrer = f => aller(new URL('index.php?' + new URLSearchParams([...new FormData(f)].filter(x => x[1])), location.href).href);

// ---- Clics ----
document.addEventListener('click', e => {
    $$('.creer[open]').forEach(c => { if (!c.contains(e.target) || !e.target.closest('summary')) c.open = false; });
    if (e.target.closest('[data-imprimer]')) { print(); return; }
    const ferme = e.target.closest('[data-fermer]'); if (ferme && tiroir?.open) { e.preventDefault(); fermerTiroir(); return; }
    const demo = e.target.closest('[data-demo]'); if (demo) { const f = $('#form-connexion'); f.elements.email.value = demo.dataset.demo; f.elements.mot_de_passe.value = 'Projet2026'; envoyer(f); return; }
    const voir = e.target.closest('[data-voir]'); if (voir) { const i = voir.previousElementSibling; i.type = i.type === 'password' ? 'text' : 'password'; return; }
    if ($('#menu')?.classList.contains('ouvert') && e.target.closest('#menu a')) $('#menu').classList.remove('ouvert');
    const a = e.target.closest('a[href]');
    if (!a) { const tr = e.target.closest('tr[data-href]'); if (tr && !getSelection().toString()) aller(new URL(tr.dataset.href, location.href).href); return; }
    if (e.ctrlKey || e.metaKey || e.shiftKey || e.button || 'natif' in a.dataset || a.target || a.origin !== location.origin || !a.pathname.startsWith(location.pathname.replace(/[^/]*$/, '')) || a.getAttribute('href')[0] === '#' || !$('#menu')) return;
    e.preventDefault();
    if ('modale' in a.dataset) { ouvrirTiroir(a.href); return; }
    $('#recherche').close(); aller(a.href);
});
document.addEventListener('pointerover', e => { const a = e.target.closest?.('#menu a[href],.onglets a,.fiche,.rangs a,td a'); if (a && $('#menu') && e.pointerType === 'mouse') { clearTimeout(a._t); a._t = setTimeout(() => a.matches(':hover') && precharger(a.href), 70); } });
$('#theme')?.addEventListener('click', () => { const h = document.documentElement, t = h.dataset.theme === 'dark' ? 'light' : 'dark'; h.dataset.theme = t; try { localStorage.setItem('theme', t); } catch (e) {} });
$('#ouvrir-menu')?.addEventListener('click', () => $('#menu').classList.toggle('ouvert'));

// ---- Recherche (Ctrl+K) ----
const rech = $('#recherche');
if (rech) {
    const champ = $('input', rech), liste = $('ul', rech); let t, k = 0;
    const ouvrir = () => { if (tiroir.open) return; rech.showModal(); champ.select(); };
    $('#ouvrir-recherche').addEventListener('click', ouvrir);
    addEventListener('keydown', e => { if (e.key === 'Escape') { const c = $('.creer[open]'); if (c) { c.open = false; $('summary', c).focus(); } } if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); ouvrir(); } });
    rech.addEventListener('click', e => { if (e.target === rech) rech.close(); });
    champ.addEventListener('input', () => { clearTimeout(t); t = setTimeout(async () => {
        const q = champ.value.trim(); if (q.length < 2) { liste.replaceChildren(); return; }
        const d = await (await fetch('index.php?page=recherche&q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'fetch' } })).json(); if (q !== champ.value.trim()) return; k = 0;
        liste.replaceChildren(...(d.length ? d : [null]).map((r, i) => { const li = document.createElement('li'); if (!r) { const p = document.createElement('p'); p.textContent = 'Aucun résultat pour « ' + q + ' ».'; li.append(p); return li; }
            const a = document.createElement('a'); a.href = r.url; a.innerHTML = r.icone + '<span class="titre"><b></b><small></small></span><small></small>'; $('b', a).textContent = r.titre; $('small', a).textContent = r.sous; a.lastElementChild.textContent = r.type; if (!i) a.className = 'choisi'; li.append(a); return li; }));
    }, 140); });
    champ.addEventListener('keydown', e => { const l = $$('a', liste); if (!l.length) return; if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); l[k].classList.remove('choisi'); k = (k + (e.key === 'ArrowDown' ? 1 : -1) + l.length) % l.length; l[k].classList.add('choisi'); l[k].scrollIntoView({ block: 'nearest' }); } if (e.key === 'Enter') { e.preventDefault(); l[k].click(); } });
}

// ---- Infobulles des graphiques ----
const bulle = $('#bulle');
function montrer(texte, x, y) { bulle.textContent = texte; bulle.hidden = false; const r = bulle.getBoundingClientRect(); bulle.style.transform = `translate(${Math.max(8, Math.min(x + 14, innerWidth - r.width - 8))}px,${y - r.height - 12 < 8 ? y + 18 : y - r.height - 12}px)`; }
document.addEventListener('pointermove', e => { const c = e.target.closest?.('[data-bulle]'); if (c) montrer(c.dataset.bulle, e.clientX, e.clientY); else if (!e.target.closest?.('.courbe')) bulle.hidden = true; });
document.addEventListener('pointerdown', () => { bulle.hidden = true; });

function courbe(el) {
    const p = JSON.parse(el.dataset.points), L = el.clientWidth, H = el.clientHeight; if (!L || p.length < 2) return;
    const g = 28, d = 78, h = 12, b = 26, m = Math.max(4, ...p.map(q => Math.max(q.prevu, q.fait))), pas = Math.max(1, Math.ceil(m / 4)), M = Math.ceil(m / pas) * pas;
    const X = i => g + (L - g - d) * i / (p.length - 1), Y = v => h + (H - h - b) * (1 - v / M), tr = k => p.map((q, i) => (i ? 'L' : 'M') + X(i).toFixed(1) + ' ' + Y(q[k]).toFixed(1)).join('');
    let s = ''; for (let v = 0; v <= M; v += pas) s += `<line x1="${g}" x2="${L - d}" y1="${Y(v)}" y2="${Y(v)}" stroke="var(--trait)"/><text x="${g - 8}" y="${Y(v) + 4}" text-anchor="end">${v}</text>`;
    const n = L < 480 ? 3 : 5; for (let k = 0; k < n; k++) { const i = Math.round((p.length - 1) * k / (n - 1)); s += `<text x="${X(i)}" y="${H - 6}" text-anchor="${k ? (k === n - 1 ? 'end' : 'middle') : 'start'}">${p[i].d}</text>`; }
    const f = p[p.length - 1]; let y1 = Y(f.prevu), y2 = Y(f.fait); if (Math.abs(y1 - y2) < 16) { const c = (y1 + y2) / 2, z = f.prevu >= f.fait ? -8 : 8; y1 = c + z; y2 = c - z; }
    s += `<path d="${tr('fait')}L${X(p.length - 1)} ${Y(0)}L${g} ${Y(0)}Z" fill="var(--serie)" opacity=".12"/><path d="${tr('prevu')}" fill="none" stroke="var(--doux)" stroke-width="2" stroke-dasharray="5 4"/><path d="${tr('fait')}" fill="none" stroke="var(--serie)" stroke-width="2.5" stroke-linejoin="round"/><circle cx="${X(p.length - 1)}" cy="${Y(f.fait)}" r="4.5" fill="var(--serie)" stroke="var(--plan)" stroke-width="2"/><text x="${L - d + 10}" y="${y1 + 4}">Prévu ${f.prevu}</text><text class="fort" x="${L - d + 10}" y="${y2 + 4}">Terminé ${f.fait}</text><g class="viseur" visibility="hidden"><line y1="${h}" y2="${H - b}" stroke="var(--trait2)"/><circle r="4" fill="var(--doux)" stroke="var(--plan)" stroke-width="2"/><circle r="4.5" fill="var(--serie)" stroke="var(--plan)" stroke-width="2"/></g>`;
    el.innerHTML = `<svg viewBox="0 0 ${L} ${H}">${s}</svg>`;
    const v = $('.viseur', el);
    el.onpointermove = e => { const i = Math.max(0, Math.min(p.length - 1, Math.round((e.clientX - el.getBoundingClientRect().left - g) / (L - g - d) * (p.length - 1)))), q = p[i]; v.setAttribute('visibility', 'visible'); v.children[0].setAttribute('x1', X(i)); v.children[0].setAttribute('x2', X(i)); v.children[1].setAttribute('cx', X(i)); v.children[1].setAttribute('cy', Y(q.prevu)); v.children[2].setAttribute('cx', X(i)); v.children[2].setAttribute('cy', Y(q.fait)); montrer(`${q.d}\nPrévu : ${q.prevu}\nTerminé : ${q.fait}`, e.clientX, e.clientY); };
    el.onpointerleave = () => { v.setAttribute('visibility', 'hidden'); bulle.hidden = true; };
}
const taille = new ResizeObserver(l => l.forEach(x => courbe(x.target)));

// ---- Glisser-déposer du tableau ----
let prise = null;
document.addEventListener('dragstart', e => { const f = e.target.closest?.('.fiche[draggable=true]'); if (!f) return; prise = f; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', f.dataset.tache); requestAnimationFrame(() => f.classList.add('prise')); });
document.addEventListener('dragend', () => { prise?.classList.remove('prise'); prise = null; $$('.cible').forEach(c => c.classList.remove('cible')); });
document.addEventListener('dragover', e => { if (!prise) return; const c = e.target.closest?.('.colonne'); $$('.cible').forEach(x => x !== c && x.classList.remove('cible')); if (c && c !== prise.closest('.colonne')) { e.preventDefault(); c.classList.add('cible'); } });
document.addEventListener('drop', e => {
    const c = e.target.closest?.('.colonne'); if (!prise || !c || c === prise.closest('.colonne')) return; e.preventDefault();
    const s = c.dataset.statut, id = prise.dataset.tache, de = prise.closest('.colonne').dataset.statut;
    // Un blocage demande un motif, une réouverture demande un nouvel avancement : on ouvre le formulaire.
    if (s === 'Bloqué' || (de === 'Terminé' && s === 'En cours')) { ouvrirTiroir(`index.php?page=avancer&id=${id}&vers=${encodeURIComponent(s)}&retour=projet`); return; }
    const d = new FormData(); for (const [k, v] of Object.entries({ jeton: c.parentNode.dataset.jeton, action: 'tache_avancer', id_tache: id, statut: s, avancement: prise.dataset.avancement, retour: 'projet' })) d.append(k, v);
    envoyer(c, d);
});

// ---- Réglages propres à chaque page ----
// Filtres immédiats : texte et boutons, sur les listes, les cartes et le tableau d'un projet.
const net = s => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
function trier(r) {
    const q = net($('[data-filtre]', r)?.value.trim() || ''), t = $('.puces [aria-pressed=true]', r)?.dataset.tri || '';
    const l = $$('[data-lignes] > *, .fiche', r); let n = 0;
    l.forEach(x => { x.hidden = !((!q || net(x.textContent).includes(q)) && (!t || (x.dataset.tri || '').split(' ').includes(t))); if (!x.hidden) n++; });
    $$('.colonne', r).forEach(c => { $('h2 > span:last-child', c).textContent = $$('.fiche:not([hidden])', c).length; });
    const v = $('.rien', r); if (v) v.hidden = n > 0;
}

function installer(r) {
    $$('.btn-icone:not([title]), .btn:has(> .sr):not([title])', r).forEach(b => { b.title = b.getAttribute('aria-label') || $('.sr', b)?.textContent || ''; });
    $$('form', r).forEach(f => { if (f.method === 'post') f.noValidate = true; }); // le navigateur se tait : l'application affiche toutes les erreurs sous les champs
    $$('.gantt .g-rang u', r).slice(0, 1).forEach(j => { const d = j.closest('.defile'); d.scrollLeft = j.getBoundingClientRect().left - d.getBoundingClientRect().left - d.clientWidth * .7; });
    $$('.courbe', r).forEach(c => taille.observe(c));
    $$('form.avancer', r).forEach(f => { const g = f.elements.avancement, o = $('output', f), m = $('.motif', f), maj = () => { const s = f.elements.statut.value, fixe = s === 'Terminé' ? 100 : s === 'À faire' ? 0 : null; g.disabled = fixe !== null; o.textContent = (fixe ?? g.value) + ' %'; if (m) m.hidden = !(s === 'Bloqué' && f.dataset.actuel !== 'Bloqué'); }; f.addEventListener('input', maj); maj(); });
    $$('[data-montant]', r).forEach(i => { const m = () => { const v = i.value.replace(/[^\d,.]/g, ''); if (/^\d+$/.test(v)) i.value = v.replace(/\B(?=(\d{3})+$)/g, ' '); }; i.addEventListener('blur', m); m(); });
    $$('[data-apres]', r).forEach(i => { const a = i.form.elements[i.dataset.apres]; const m = () => { if (a.value && (!i.dataset.min || a.value > i.dataset.min)) i.min = a.value; }; i.dataset.min = i.min; a.addEventListener('change', m); });
    $$('[data-envoi]', r).forEach(s => s.addEventListener('change', async () => { const a = [...s.options].findIndex(o => o.defaultSelected); if (!await envoyer(s.form)) s.selectedIndex = a; }));
    $$('form[data-auto] select', r).forEach(s => s.addEventListener('change', () => filtrer(s.form)));
    $$('[data-filtre]', r).forEach(i => i.addEventListener('input', () => trier(r)));
    $$('.puces [data-tri]', r).forEach(b => b.addEventListener('click', () => { $$('.puces [data-tri]', r).forEach(x => x.setAttribute('aria-pressed', x === b)); trier(r); }));
    // Dépôt direct : envoi dès le choix du fichier. Dans un formulaire à bouton, on affiche seulement le nom choisi.
    $$('.zone-fichier', r).forEach(z => { const f = z.closest('form'), l = $('label', z), i = $('input[type=file]', z), nom = $('label > span', z), vide = nom.innerHTML; i.addEventListener('change', () => { nom.innerHTML = vide; l.classList.toggle('choisi', !!i.files.length); if (!i.files.length) return; if (i.files[0].size > 10485760) { erreurs(f, { fichier: 'Le fichier dépasse 10 Mo.' }); i.value = ''; l.classList.remove('choisi'); return; } if ($('.principal', f)) { const b = document.createElement('b'); b.textContent = i.files[0].name; nom.replaceChildren(b); return; } envoyer(f).then(ok => { if (!ok) { i.value = ''; l.classList.remove('choisi'); } }); }); for (const t of ['dragenter', 'dragover']) l.addEventListener(t, () => l.classList.add('survol')); for (const t of ['dragleave', 'drop']) l.addEventListener(t, () => l.classList.remove('survol')); });
}
if (vue) installer(vue);
$$('#messages p').forEach(p => partir(p, p.className === 'erreur' ? 7000 : 4000));
})();
