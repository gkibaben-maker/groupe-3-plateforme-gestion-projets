<?php
// Page Rapports : synthèse des projets, rapport d'un projet, bilan par membre et prévision des retards.
const SEUIL_RISQUE = 14; // jours de retard estimé au-delà desquels un projet est signalé

// Fin estimée d'un projet actif : jours écoulés divisés par la part du travail faite, soit la durée totale au rythme actuel.
function prevision(array $p): array {
    $r = function (string $niveau, string $texte, ?string $fin = null) { return ['niveau' => $niveau, 'texte' => $texte, 'fin' => $fin]; };
    if ($p['statut'] === 'Terminé') return $r('', 'Terminé');
    if ($p['statut'] === 'En planification') return $r('', 'Pas encore démarré');
    $av = (float) $p['avancement']; $ecoule = -ecart_jours($p['date_debut']); $duree = max(1, ecart_jours($p['date_fin_prevue']) + $ecoule); $depasse = -ecart_jours($p['date_fin_prevue']);
    $total = $av > 0 && $ecoule > 0 ? (int) ceil($ecoule * 100 / $av) : 0; $retard = $total - $duree;
    $fin = $total && $retard <= 730 && $av < 100 ? date('Y-m-d', strtotime($p['date_debut'] . " +$total days")) : null;
    if ($depasse > 0 && $av < 100) return $r('risque', "Échéance dépassée de $depasse\u{A0}j", $fin);
    if ($av >= 100) return $r('ok', 'Tâches terminées');
    if ($ecoule < 0.1 * $duree) return $r('ok', 'Trop tôt pour prévoir');
    if (!$total) return $r($ecoule >= 0.2 * $duree ? 'risque' : 'surveiller', 'Aucune avancée');
    if ($retard > 730) return $r('risque', 'Avancement très faible');
    return $retard > 0 ? $r($retard > SEUIL_RISQUE ? 'risque' : 'surveiller', "Retard estimé : $retard\u{A0}j", $fin) : $r('ok', 'Dans les temps', $fin);
}
const CLASSES_PREVISION = ['risque' => 'retard', 'surveiller' => 'bientot', 'ok' => '', '' => ''];

function alerte_retard(): void { // accueil
    $l = []; foreach (projets_rapport() as $p) { $v = prevision($p); if ($v['niveau'] === 'risque') $l[] = [$p, $v]; }
    if (!$l) return;
    echo '<section class="bloc alerte-retard"><h2>' . ic('triangle-alert') . (count($l) > 1 ? count($l) . ' projets risquent de finir en retard' : 'Un projet risque de finir en retard') . '</h2><ul>';
    foreach (array_slice($l, 0, 4) as [$p, $v]) echo '<li><a href="' . e(url('projet', ['id' => $p['id_projet']])) . '"><b>' . e($p['titre']) . '</b><span>' . $v['texte'] . ($v['fin'] ? ', fin estimée le ' . date_fr($v['fin']) : '') . '</span></a></li>';
    echo '</ul>' . (count($l) > 4 ? '<a href="' . e(url('rapports')) . '">Voir tous les projets</a>' : '') . '</section>';
}
function avis_prevision(array $p): void { // page d'un projet
    $v = prevision($p); if (!in_array($v['niveau'], ['risque', 'surveiller'], true)) return;
    echo '<p class="avis ' . $v['niveau'] . '">' . ic('triangle-alert') . '<span><b>' . $v['texte'] . '.</b> ' . ($v['fin'] ? 'Au rythme actuel, le projet finirait le ' . date_fr($v['fin']) . ' au lieu du ' . date_fr($p['date_fin_prevue']) . '.' : 'Le projet doit finir le ' . date_fr($p['date_fin_prevue']) . '.') . '</span></p>';
}

// Projets visibles par la personne, avec leurs chiffres. Sert à la page Rapports et au PDF de tous les projets.
function projets_rapport(string $statut = ''): array {
    [$f, $a] = filtre_projets();
    if (in_array($statut, STATUTS_PROJET, true)) { $f .= ' AND p.statut=?'; $a[] = $statut; }
    return lignes("SELECT p.*, e.nom equipe, COALESCE(x.nb,0) nb, COALESCE(x.finies,0) finies, COALESCE(x.retard,0) retard, COALESCE(x.bloquees,0) bloquees, COALESCE(x.av,0) avancement FROM projet p JOIN equipe e ON e.id_equipe=p.id_equipe
        LEFT JOIN (SELECT id_projet, COUNT(*) nb, SUM(statut='Terminé') finies, SUM(statut<>'Terminé' AND date_fin_prevue<CURDATE()) retard, SUM(statut='Bloqué') bloquees, AVG(avancement) av FROM tache GROUP BY id_projet) x ON x.id_projet=p.id_projet
        WHERE $f ORDER BY p.statut='Terminé', p.date_fin_prevue, p.id_projet", $a);
}

// Tâches de chaque participant, dans les projets visibles seulement.
function bilan_membres(array $projets = []): array {
    [$f, $a] = filtre_projets();
    if ($projets) { $f .= ' AND p.id_projet IN (' . implode(',', array_fill(0, count($projets), '?')) . ')'; $a = array_merge($a, $projets); }
    return lignes("SELECT u.id_utilisateur, CONCAT(u.prenom,' ',u.nom) nom, u.role, COUNT(DISTINCT p.id_projet) projets, COUNT(t.id_tache) total, COALESCE(SUM(t.statut='Terminé'),0) finies, COALESCE(SUM(t.statut='En cours'),0) cours, COALESCE(SUM(t.statut='Bloqué'),0) bloquees,
        COALESCE(SUM(t.statut='À faire'),0) afaire, COALESCE(SUM(t.statut<>'Terminé' AND t.date_fin_prevue<CURDATE()),0) retard
        FROM participer pa JOIN projet p ON p.id_projet=pa.id_projet JOIN utilisateur u ON u.id_utilisateur=pa.id_utilisateur
        LEFT JOIN (SELECT x.id_utilisateur, k.* FROM assigner x JOIN tache k ON k.id_tache=x.id_tache) t ON t.id_utilisateur=u.id_utilisateur AND t.id_projet=p.id_projet
        WHERE $f GROUP BY u.id_utilisateur, u.prenom, u.nom, u.role ORDER BY u.nom, u.prenom", $a);
}

function donnees_rapport(array &$p): array {
    $id = (int) $p['id_projet'];
    $ts = lignes("SELECT t.*, (SELECT GROUP_CONCAT(CONCAT(u.prenom,' ',u.nom) ORDER BY u.nom SEPARATOR ', ') FROM assigner x JOIN utilisateur u ON u.id_utilisateur=x.id_utilisateur WHERE x.id_tache=t.id_tache) noms FROM tache t WHERE t.id_projet=? ORDER BY t.date_debut_prevue, t.id_tache", [$id]);
    $gens = lignes("SELECT CONCAT(u.prenom,' ',u.nom) nom, pa.role_dans_projet r FROM participer pa JOIN utilisateur u ON u.id_utilisateur=pa.id_utilisateur WHERE pa.id_projet=? ORDER BY pa.role_dans_projet, u.nom", [$id]);
    $docs = lignes("SELECT d.*, CONCAT(u.prenom,' ',u.nom) auteur FROM document d LEFT JOIN tache t ON t.id_tache=d.id_tache LEFT JOIN utilisateur u ON u.id_utilisateur=d.id_utilisateur WHERE d.id_projet=? OR t.id_projet=? ORDER BY d.date_upload", [$id, $id]);
    $par = array_count_values(array_column($ts, 'statut')) + array_fill_keys(STATUTS_TACHE, 0); $n = count($ts);
    $p['avancement'] = $n ? array_sum(array_column($ts, 'avancement')) / $n : 0;
    $retards = array_filter($ts, 'en_retard'); $bloquees = array_filter($ts, function ($t) { return $t['statut'] === 'Bloqué'; });
    $chefs = implode(', ', array_column(array_filter($gens, function ($g) { return $g['r'] === 'Chef'; }), 'nom'));
    $membres = implode(', ', array_column(array_filter($gens, function ($g) { return $g['r'] !== 'Chef'; }), 'nom'));
    $resume = $n ? pluriel($par['Terminé'], 'tâche terminée', 'tâches terminées') . " sur $n, {$par['En cours']} en cours, {$par['À faire']} à faire et " . pluriel($par['Bloqué'], 'bloquée') . '. ' . ($retards ? pluriel(count($retards), 'tâche est en retard', 'tâches sont en retard') . '.' : 'Aucune tâche n\'est en retard.') : 'Le projet n\'a pas encore de tâche.';
    $attention = [];
    foreach ($retards as $t) $attention[] = [$t['titre'], ', ' . -ecart_jours($t['date_fin_prevue']) . ' j de retard, ' . ($t['noms'] ?: 'personne assignée')];
    foreach ($bloquees as $t) $attention[] = [$t['titre'], ', bloquée. ' . preg_replace('/^Bloqué : /u', 'Motif : ', (string) valeur("SELECT contenu FROM activite WHERE id_tache=? AND contenu LIKE 'Bloqué : %' ORDER BY id_activite DESC LIMIT 1", [$t['id_tache']]))];
    return ['taches' => $ts, 'docs' => $docs, 'chefs' => $chefs, 'membres' => $membres, 'resume' => $resume, 'attention' => $attention];
}

// Boutons de téléchargement : Excel et PDF suivent les filtres affichés.
function actions_rapport(array $filtres, string $pdf, bool $imprimer = false): string {
    return ($imprimer ? '<button type="button" class="btn" data-imprimer>' . ic('printer') . 'Imprimer</button>' : '') . '<a class="btn" data-natif href="' . e(url('rapports_excel', $filtres)) . '">' . ic('file-spreadsheet') . 'Excel</a><a class="btn principal" data-natif href="' . e($pdf) . '">' . ic('download') . 'Télécharger le PDF</a>';
}

function page_rapports(): void {
    $tous = projets_rapport(); $id = (int) ($_GET['projet'] ?? 0); $membres = ($_GET['vue'] ?? '') === 'membres';
    $p = $id ? projet_visible($id) : null;
    $s = !$p && !$membres && in_array($_GET['statut'] ?? '', STATUTS_PROJET, true) ? $_GET['statut'] : '';
    $filtres = ($id ? ['projet' => $id] : []) + ($s ? ['statut' => $s] : []);
    $sous = $membres ? 'Tâches de chaque personne' . ($p ? ' dans « ' . $p['titre'] . ' »' : '') : ($p ? 'Rapport d\'un projet' : ($s ? "Projets au statut « $s »" : (est_admin() ? 'Synthèse de tous les projets' : 'Synthèse de vos projets')));
    $pdf = $membres ? url('membres_pdf', $filtres) : ($p ? url('rapport_pdf', ['id' => $id]) : url('rapports_pdf', $filtres));
    entete('Rapports', e($sous), $tous ? actions_rapport($filtres, $pdf, $p && !$membres) : '');
    if (!$tous) { echo '<section class="bloc">' . vide('file-chart-column', 'Aucun rapport', 'Les rapports apparaissent dès que vous participez à un projet.') . '</section>'; return; }
    $n = array_count_values(array_column($tous, 'statut')); $q = $id ? ['projet' => $id] : []; ?>
<form class="outils filtres choix-rapport" data-auto><input type="hidden" name="page" value="rapports"><?= $membres ? '<input type="hidden" name="vue" value="membres">' : '' ?>
<nav class="onglets" aria-label="Type de rapport"><a href="<?= e(url('rapports', $q)) ?>"<?= $membres ? '' : ' aria-current="true"' ?>>Projets</a><a href="<?= e(url('rapports', ['vue' => 'membres'] + $q)) ?>"<?= $membres ? ' aria-current="true"' : '' ?>>Membres</a></nav>
<label>Projet <select name="projet"><option value="">Tous les projets</option><?php foreach ($tous as $x) echo '<option value="' . $x['id_projet'] . '"' . ($id === (int) $x['id_projet'] ? ' selected' : '') . '>' . e($x['titre']) . '</option>'; ?></select></label>
<?php if (!$p && !$membres): ?><label>Statut <select name="statut"><option value="">Tous</option><?php foreach (STATUTS_PROJET as $x) if (!empty($n[$x])) echo '<option' . ($x === $s ? ' selected' : '') . '>' . e($x) . '</option>'; ?></select></label><?php endif ?><noscript><button class="btn">Appliquer</button></noscript></form>
<?php if ($membres) { tableau_membres(bilan_membres($id ? [$id] : [])); return; }
    if ($p) { article_rapport($p); return; }
    $l = $s ? array_values(array_filter($tous, function ($x) use ($s) { return $x['statut'] === $s; })) : $tous;
    $nb = array_sum(array_column($l, 'nb')); $finies = array_sum(array_column($l, 'finies')); $retard = array_sum(array_column($l, 'retard'));
    $risque = count(array_filter($l, function ($x) { return prevision($x)['niveau'] === 'risque'; })); ?>
<dl class="indicateurs"><?= indicateur('Projets', count($l), 'dont ' . count(array_filter($l, function ($x) { return $x['statut'] === 'En cours'; })) . ' en cours') . indicateur('Projets à risque', $risque, 'Fin estimée après l\'échéance', $risque ? 'mal' : '')
    . indicateur('Tâches terminées', ($nb ? round(100 * $finies / $nb) : 0) . "\u{A0}%", "$finies sur $nb, $retard en retard") . indicateur('Budget', montant_court(array_sum(array_column($l, 'budget'))), 'FCFA alloués') ?></dl>
<section class="bloc sans-marge"><div class="defile"><table id="liste-rapports"><thead><tr><th>Projet</th><th>Statut</th><th>Avancement</th><th>Tâches en retard</th><th>Échéance et prévision</th><th><span class="sr">Rapport</span></th></tr></thead><tbody>
<?php foreach ($l as $x): $lien = url('rapports', ['projet' => $x['id_projet']]); $v = prevision($x); ?><tr><td><a href="<?= e($lien) ?>"><b><?= e($x['titre']) ?></b></a><small><?= e($x['equipe']) ?></small></td><td><?= statut($x['statut']) ?></td><td><?= barre($x['avancement']) ?><small><?= (int) $x['finies'] ?> sur <?= pluriel((int) $x['nb'], 'tâche') ?></small></td>
<td><?= $x['retard'] ? '<b class="retard">' . $x['retard'] . '</b>' : 'Aucune' ?></td><td class="entier"><?= date_fr($x['date_fin_prevue']) . ($v['niveau'] ? '<small class="' . CLASSES_PREVISION[$v['niveau']] . '">' . $v['texte'] . '</small>' : '') ?></td><td class="num"><span class="deux"><a class="btn petit" href="<?= e($lien) ?>" aria-label="Voir le rapport : <?= e($x['titre']) ?>"><?= ic('eye') ?><span>Voir</span></a><a class="btn petit" data-natif href="<?= e(url('rapport_pdf', ['id' => $x['id_projet']])) ?>" aria-label="Télécharger le PDF : <?= e($x['titre']) ?>"><?= ic('download') ?><span>PDF</span></a></span></td></tr><?php endforeach ?></tbody></table></div></section>
<p class="note">La fin estimée prolonge le rythme actuel : jours écoulés divisés par l'avancement. Au-delà de <?= SEUIL_RISQUE ?> jours de retard estimé, ou si l'échéance est passée, le projet est à risque.</p><?php }

function tableau_membres(array $l): void {
    if (!$l) { echo '<section class="bloc">' . vide('users', 'Aucun participant') . '</section>'; return; } ?>
<section class="bloc sans-marge"><div class="defile"><table id="liste-membres"><thead><tr><th>Personne</th><th class="num">Projets</th><th>Tâches terminées</th><th class="num">En cours</th><th class="num">Bloquées</th><th class="num">À faire</th><th class="num">En retard</th></tr></thead><tbody>
<?php foreach ($l as $x): $z = function ($v) { return $v ? $v : '<span class="zero">0</span>'; }; ?><tr><td><span class="personne"><?= avatar($x['nom'], (int) $x['id_utilisateur']) ?><span><b><?= e($x['nom']) ?></b><small><?= e($x['role']) ?></small></span></span></td><td class="num"><?= $x['projets'] ?></td>
<td><?= $x['total'] ? barre(100 * $x['finies'] / $x['total']) . '<small>' . $x['finies'] . ' sur ' . $x['total'] . '</small>' : '<small>Aucune tâche assignée</small>' ?></td><td class="num" data-nom="En cours"><?= $z($x['cours']) ?></td><td class="num" data-nom="Bloquées"><?= $z($x['bloquees']) ?></td><td class="num" data-nom="À faire"><?= $z($x['afaire']) ?></td><td class="num" data-nom="En retard"><?= $x['retard'] ? '<b class="retard">' . $x['retard'] . '</b>' : $z(0) ?></td></tr><?php endforeach ?></tbody></table></div></section>
<p class="note">Une tâche assignée à plusieurs personnes compte pour chacune.</p><?php }

function page_rapport(): void {
    $id = (int) ($_GET['id'] ?? 0); $p = projet_visible($id);
    echo '<p class="fil-ariane"><a href="' . e(url('rapports')) . '">Rapports</a>' . ic('chevron-right') . '<a href="' . e(url('projet', ['id' => $id])) . '">' . e($p['titre']) . '</a></p>';
    entete('Rapport du projet', '', actions_rapport(['projet' => $id], url('rapport_pdf', ['id' => $id]), true));
    article_rapport($p);
}

function article_rapport(array $p): void {
    ['taches' => $ts, 'docs' => $docs, 'chefs' => $chefs, 'membres' => $membres, 'resume' => $resume, 'attention' => $attention] = donnees_rapport($p); ?>
<article class="bloc rapport"><p class="rapport-date">DIT Projets, rapport du <?= date_fr(date('Y-m-d')) ?></p><h2><?= e($p['titre']) ?></h2><?= $p['description'] ? '<p>' . nl2br(e($p['description'])) . '</p>' : '' ?>
<dl class="fiche-projet"><div><dt>Statut</dt><dd><?= statut($p['statut']) ?></dd></div><div><dt>Équipe</dt><dd><?= e($p['equipe']) ?></dd></div><div><dt>Période</dt><dd><?= date_fr($p['date_debut']) ?> au <?= date_fr($p['date_fin_prevue']) ?></dd></div><div><dt>Budget</dt><dd><?= montant($p['budget']) ?></dd></div><div><dt>Chefs de projet</dt><dd><?= e($chefs) ?></dd></div><div><dt>Membres</dt><dd><?= e($membres ?: 'Aucun') ?></dd></div></dl>
<h3>Avancement</h3><?php graphe_avancement([$p]) ?>
<p class="texte"><?= e($resume) ?></p>
<?php if ($attention): ?><h3>Points d'attention</h3><ul class="points"><?php foreach ($attention as [$t, $x]) echo '<li><b>' . e($t) . '</b>' . e($x) . '</li>'; ?></ul><?php endif ?>
<?php if ($ts): ?><h3>Tâches</h3><div class="defile"><table><thead><tr><th>Tâche</th><th>Assignée à</th><th>Période</th><th>Priorité</th><th>Statut</th><th class="num">Avancement</th></tr></thead><tbody><?php foreach ($ts as $t) echo '<tr><td><b>' . e($t['titre']) . '</b></td><td>' . e($t['noms'] ?? 'Backlog') . '</td><td class="entier">' . date_courte($t['date_debut_prevue']) . ' au ' . date_courte($t['date_fin_prevue']) . '</td><td>' . e($t['priorite']) . '</td><td>' . statut($t['statut']) . '</td><td class="num">' . $t['avancement'] . ' %</td></tr>'; ?></tbody></table></div><?php endif ?>
<?php if ($docs): ?><h3>Documents</h3><ul class="points"><?php foreach ($docs as $d) echo '<li>' . e($d['nom_fichier']) . ', ' . taille((int) $d['taille_ko']) . ', ' . e($d['auteur'] ?? 'compte supprimé') . ', ' . date_fr($d['date_upload']) . '</li>'; ?></ul><?php endif ?></article><?php }
