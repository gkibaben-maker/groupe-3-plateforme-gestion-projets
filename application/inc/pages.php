<?php
function entete(string $titre, string $sous = '', string $actions = ''): void {
    $GLOBALS['titre'] = $titre;
    echo '<header class="entete"><div><h1>' . e($titre) . '</h1>' . ($sous ? '<p>' . $sous . '</p>' : '') . '</div>' . ($actions ? '<div class="actions">' . $actions . '</div>' : '') . '</header>';
}
function lien_modale(string $href, string $contenu, string $classe = 'btn'): string { return '<a class="' . $classe . '" data-modale href="' . e($href) . '">' . $contenu . '</a>'; }

function page_connexion(): void { $GLOBALS['titre'] = 'Connexion'; ?>
<div class="seuil"><section class="seuil-image" aria-hidden="true"><p class="marque"><?= logo() ?>DIT Projets</p>
<div class="tableau-anime"><?php
foreach ([[4, 30, 'fini', 0], [22, 34, 'fini', 1], [38, 26, 'cours', 0], [30, 44, 'cours', 1], [56, 22, 'bloque', 0], [62, 32, 'attente', 1], [76, 20, 'attente', 0]] as $k => [$x, $w, $c, $a])
    echo "<div><i class=\"b-$c\" style=\"left:$x%;width:$w%;--d:" . ($k * 70) . 'ms"></i></div>'; ?><span></span></div>
<h2>Chaque projet, chaque tâche, chaque échéance sur une même ligne.</h2></section>
<main class="seuil-form"><h1>Connexion</h1><p>Entrez vos identifiants pour retrouver vos projets.</p>
<form method="post" id="form-connexion"><?= champ_jeton('connexion') ?>
<?= champ('email', 'Adresse email', '<input id="f-email" type="email" name="email" required autocomplete="username" autofocus>') ?>
<?= champ('mot_de_passe', 'Mot de passe', '<div class="avec-bouton"><input id="f-mot_de_passe" type="password" name="mot_de_passe" required autocomplete="current-password"><button type="button" class="btn-icone" data-voir aria-label="Afficher le mot de passe">' . ic('eye') . '</button></div>') ?>
<button class="btn principal large">Se connecter</button></form>
<?php if (config()['demo']): ?><div class="demo"><p>Comptes de démonstration</p><?php
foreach ([['joseph@exemple.com', 'Admin', 'Joseph MUSENGA'], ['william@exemple.com', 'Chef de projet', 'William Ndala'], ['gloria@exemple.com', 'Membre', 'Gloria Kindi BATEIN']] as $k => [$m, $r, $n])
    echo '<button type="button" data-demo="' . e($m) . '">' . avatar($n, $k + 3) . '<span><b>' . e($n) . '</b>' . e($r) . '</span></button>'; ?></div><?php endif ?>
</main></div><?php }

function logo(): string { return '<svg class="logo" viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="7" fill="#fff"/><path d="M7 10h11M12 16h13M9 22h8" stroke="#004455" stroke-width="3.4" stroke-linecap="round"/></svg>'; }

// ---------------------------------------------------------------- Tableau de bord
function page_accueil(): void {
    [$f, $a] = filtre_projets();
    $c = ligne("SELECT COUNT(DISTINCT p.id_projet) projets, COUNT(DISTINCT IF(p.statut='En cours',p.id_projet,NULL)) actifs, COUNT(t.id_tache) total, COALESCE(SUM(t.statut='Terminé'),0) finies,
        COALESCE(SUM(t.statut<>'Terminé'),0) ouvertes, COALESCE(SUM(t.statut='Bloqué'),0) bloquees, COALESCE(SUM(t.statut<>'Terminé' AND t.date_fin_prevue<CURDATE()),0) retard,
        COALESCE(SUM(t.statut<>'Terminé' AND t.date_fin_prevue BETWEEN CURDATE() AND CURDATE()+INTERVAL 7 DAY),0) semaine FROM projet p LEFT JOIN tache t ON t.id_projet=p.id_projet WHERE $f", $a);
    $miennes = lignes("SELECT t.*, p.titre projet FROM tache t JOIN projet p ON p.id_projet=t.id_projet JOIN assigner ta ON ta.id_tache=t.id_tache
        WHERE ta.id_utilisateur=? AND t.statut<>'Terminé' ORDER BY t.date_fin_prevue LIMIT 6", [mon_id()]);
    $alertes = lignes("SELECT t.*, p.titre projet, " . SQL_GENS . " gens FROM tache t JOIN projet p ON p.id_projet=t.id_projet LEFT JOIN assigner ta ON ta.id_tache=t.id_tache LEFT JOIN utilisateur u ON u.id_utilisateur=ta.id_utilisateur
        WHERE $f AND t.statut<>'Terminé' AND (t.date_fin_prevue<CURDATE() OR t.statut='Bloqué') GROUP BY t.id_tache, p.titre ORDER BY t.date_fin_prevue LIMIT 6", $a);
    $projets = lignes("SELECT p.*, COALESCE(AVG(t.avancement),0) avancement FROM projet p LEFT JOIN tache t ON t.id_projet=p.id_projet WHERE $f AND p.statut IN ('En cours','En pause') GROUP BY p.id_projet ORDER BY p.date_fin_prevue LIMIT 6", $a);
    $act = lignes("SELECT a.*, t.titre tache, CONCAT(u.prenom,' ',u.nom) auteur FROM activite a JOIN tache t ON t.id_tache=a.id_tache JOIN projet p ON p.id_projet=t.id_projet
        LEFT JOIN utilisateur u ON u.id_utilisateur=a.id_utilisateur WHERE $f ORDER BY a.date_heure DESC, a.id_activite DESC LIMIT 5", $a);
    $par = array_map('intval', array_column(lignes("SELECT t.statut, COUNT(*) n FROM tache t JOIN projet p ON p.id_projet=t.id_projet WHERE $f GROUP BY t.statut", $a), 'n', 'statut')) + array_fill_keys(STATUTS_TACHE, 0);
    $resume = $c['retard'] ? pluriel((int) $c['retard'], 'tâche est en retard', 'tâches sont en retard') . ($c['bloquees'] ? ' et ' . pluriel((int) $c['bloquees'], 'est bloquée', 'sont bloquées') : '') . '.' : 'Aucune tâche en retard.';
    entete('Bonjour ' . moi()['prenom'], e($resume));
    // Hauteurs estimées des deux colonnes, en pixels : l'activité récente complète la plus courte. Si elles sont proches, elle occupe toute la largeur, en bas.
    $haut = function (int $n, int $ligne, int $base, int $vide) { return $n ? $base + $n * $ligne : $vide; };
    $manque = $haut(count($miennes), 66, 86, 222) + ($c['total'] ? 455 : 180) - $haut(count($alertes), 66, 86, 222) - $haut(count($projets), 52, 172, 222);
    $cote = abs($manque) < 150 ? 'bas' : ($manque > 0 ? 'gauche' : 'droite');
    if ($cote === 'bas') $act = array_slice($act, 0, 3); else $act = array_slice($act, 0, max(2, min(5, (int) round((abs($manque) - 70) / ($cote === 'gauche' ? 95 : 110)))));
    $taux = $c['total'] ? round(100 * $c['finies'] / $c['total']) : 0; ?>
<dl class="indicateurs"><?= indicateur('Projets en cours', $c['actifs'], 'sur ' . pluriel((int) $c['projets'], 'projet')) . indicateur('Tâches terminées', $taux . "\u{A0}%", $c['finies'] . ' sur ' . $c['total'])
    . indicateur('À rendre sous 7 jours', $c['semaine'], pluriel((int) $c['ouvertes'], 'tâche ouverte', 'tâches ouvertes')) . indicateur('En retard', $c['retard'], pluriel((int) $c['bloquees'], 'tâche bloquée', 'tâches bloquées'), $c['retard'] ? 'mal' : '') ?></dl>
<div class="grille g-2-1 colonnes2 accueil"><div><section class="bloc"><header><h2>À débloquer</h2><span><?= count($alertes) ?></span></header><?= $alertes ? '' : vide('circle-check', 'Rien à signaler', 'Aucune tâche bloquée ou en retard.') ?>
<ul class="rangs"><?php foreach ($alertes as $t): ?><li><a href="<?= e(url('tache', ['id' => $t['id_tache']])) ?>"><?= statut($t['statut']) ?><span class="titre"><b><?= e($t['titre']) ?></b><small><?= e($t['projet']) ?></small></span><span class="fin"><?= echeance($t) ?></span><?= avatars($t['gens'], 3) ?></a></li><?php endforeach ?></ul></section>
<section class="bloc"><header><h2>Projets actifs : avancement et temps écoulé</h2><a href="<?= e(url('statistiques')) ?>">Statistiques</a></header><?php graphe_avancement($projets) ?></section><?php if ($cote === 'gauche') activite_recente($act) ?></div>
<div><section class="bloc"><header><h2>Mes prochaines tâches</h2><a href="<?= e(url('taches')) ?>">Tout voir</a></header><?= $miennes ? '' : vide('list-checks', 'Aucune tâche ouverte', 'Vos prochaines tâches s\'afficheront ici.') ?>
<ul class="rangs"><?php foreach ($miennes as $t): ?><li><a href="<?= e(url('tache', ['id' => $t['id_tache']])) ?>"><span class="titre"><b><?= e($t['titre']) ?></b><small><?= e($t['projet']) ?></small></span><span class="fin"><?= echeance($t) ?></span></a></li><?php endforeach ?></ul></section>
<section class="bloc"><header><h2>Répartition des tâches</h2></header><?php graphe_anneau($par, (int) $c['total']) ?></section><?php if ($cote === 'droite') activite_recente($act) ?></div></div><?php if ($cote === 'bas') activite_recente($act, true); }
function activite_recente(array $act, bool $largeur = false): void { echo '<section class="bloc' . ($largeur ? ' en-largeur' : '') . '"><header><h2>Activité récente</h2></header>'; fil($act, true); echo '</section>'; }

function indicateur(string $nom, $val, string $note, string $classe = ''): string { return "<div class=\"$classe\"><dt>" . e($nom) . '</dt><dd>' . $val . '</dd><p>' . e($note) . '</p></div>'; }

const ICONES_ACTIVITE = ['Commentaire' => 'message-square', 'Mise à jour du statut' => 'arrow-right-left', 'Ajout de document' => 'file-text', 'Réassignation' => 'user-plus', 'Autre' => 'history'];
function fil(array $act, bool $avecTache = false): void {
    if (!$act) { echo vide('history', 'Aucune activité', 'Les commentaires et les changements apparaîtront ici.'); return; }
    echo '<ol class="fil">';
    foreach ($act as $a) {
        $statut = $a['type'] === 'Mise à jour du statut' && preg_match('/^Statut : (.+) -> (.+)$/u', $a['contenu'], $m) && isset(CLASSES_STATUT[$m[1]], CLASSES_STATUT[$m[2]]);
        echo '<li class="' . ($a['type'] === 'Commentaire' ? 'com' : '') . '">' . ($a['type'] === 'Commentaire' ? avatar($a['auteur'], (int) $a['id_utilisateur']) : '<span class="puce">' . ic(ICONES_ACTIVITE[$a['type']]) . '</span>') . '<div><p class="qui"><b>' . e($a['auteur'] ?? 'Compte supprimé') . '</b> ';
        if ($avecTache) echo 'sur <a href="' . e(url('tache', ['id' => $a['id_tache']])) . '">' . e($a['tache']) . '</a> ';
        echo '<time title="' . e(date_fr($a['date_heure'], true)) . '">' . il_y_a($a['date_heure']) . '</time></p><p class="quoi">' . ($statut ? statut($m[1]) . ic('chevron-right') . statut($m[2]) : nl2br(e($a['contenu']))) . '</p></div></li>';
    }
    echo '</ol>';
}

// ---------------------------------------------------------------- Mes tâches
function page_taches(): void {
    $l = lignes("SELECT t.*, p.titre projet, p.statut statut_projet FROM tache t JOIN projet p ON p.id_projet=t.id_projet JOIN assigner ta ON ta.id_tache=t.id_tache WHERE ta.id_utilisateur=? ORDER BY t.statut='Terminé', t.date_fin_prevue", [mon_id()]);
    $g = ['En retard' => [], 'Dans les 7 jours' => [], 'Plus tard' => [], 'Terminées' => []];
    foreach ($l as $t) { $j = ecart_jours($t['date_fin_prevue']); $g[$t['statut'] === 'Terminé' ? 'Terminées' : ($j < 0 ? 'En retard' : ($j <= 7 ? 'Dans les 7 jours' : 'Plus tard'))][] = $t; }
    $n = count($l) - count($g['Terminées']);
    entete('Mes tâches', pluriel($n, 'tâche ouverte', 'tâches ouvertes'));
    if (!$l) echo '<section class="bloc">' . vide('list-checks', 'Aucune tâche assignée', 'Quand un chef de projet vous confiera une tâche, elle apparaîtra ici.') . '</section>';
    foreach ($g as $nom => $ts) if ($ts): ?>
<section class="bloc"><header><h2><?= $nom ?></h2><span><?= count($ts) ?></span></header><ul class="rangs large"><?php foreach ($ts as $t): ?><li class="avec-action"><a href="<?= e(url('tache', ['id' => $t['id_tache']])) ?>"><?= statut($t['statut']) ?><span class="titre"><b><?= e($t['titre']) ?></b><small><?= e($t['projet']) ?></small></span><?= priorite($t['priorite']) . barre($t['avancement']) ?><span class="fin"><?= echeance($t) ?></span></a><?= action_rapide($t) ?></li><?php endforeach ?></ul></section><?php endif;
}

// Le geste le plus probable, en un clic : démarrer, reprendre ou terminer.
function action_rapide(array $t): string {
    if ($t['statut'] === 'Terminé') return '';
    if ($t['statut_projet'] !== 'En cours') return '<small class="rapide">Projet ' . ($t['statut_projet'] === 'En pause' ? 'en pause' : 'à démarrer') . '</small>';
    [$vers, $icone, $nom] = ['À faire' => ['En cours', 'circle-play', 'Démarrer'], 'Bloqué' => ['En cours', 'rotate-ccw', 'Reprendre'], 'En cours' => ['Terminé', 'check', 'Terminer']][$t['statut']];
    return bouton_action('tache_avancer', ['id_tache' => $t['id_tache'], 'statut' => $vers, 'avancement' => $t['avancement'], 'retour' => 'taches'], ic($icone) . $nom, 'btn rapide');
}

// ---------------------------------------------------------------- Projets
function page_projets(): void {
    [$f, $a] = filtre_projets();
    if (in_array($_GET['aff'] ?? '', ['cartes', 'liste'], true)) $_SESSION['aff'] = $_GET['aff'];
    $liste = ($_SESSION['aff'] ?? 'cartes') === 'liste';
    $s = in_array($_GET['statut'] ?? '', STATUTS_PROJET, true) ? $_GET['statut'] : '';
    $n = array_column(lignes("SELECT p.statut, COUNT(*) n FROM projet p WHERE $f GROUP BY p.statut", $a), 'n', 'statut');
    if ($s) { $f .= ' AND p.statut=?'; $a[] = $s; }
    $l = lignes("SELECT p.*, e.nom equipe, COALESCE(x.nb,0) nb, COALESCE(x.finies,0) finies, COALESCE(x.retard,0) retard, COALESCE(x.av,0) avancement, (SELECT " . SQL_GENS . " FROM participer pa JOIN utilisateur u ON u.id_utilisateur=pa.id_utilisateur WHERE pa.id_projet=p.id_projet) gens
        FROM projet p JOIN equipe e ON e.id_equipe=p.id_equipe LEFT JOIN (SELECT id_projet, COUNT(*) nb, SUM(statut='Terminé') finies, SUM(statut<>'Terminé' AND date_fin_prevue<CURDATE()) retard, AVG(avancement) av FROM tache GROUP BY id_projet) x ON x.id_projet=p.id_projet
        WHERE $f ORDER BY p.statut='Terminé', p.date_fin_prevue", $a);
    $q = $s ? ['statut' => $s] : [];
    entete('Projets', pluriel(array_sum($n), 'projet'), peut_creer_projet() ? lien_modale(url('projet_form'), ic('plus') . 'Nouveau projet', 'btn principal') : ''); ?>
<div class="outils"><nav class="onglets" aria-label="Filtrer par statut"><a href="<?= e(url('projets')) ?>"<?= $s ? '' : ' aria-current="true"' ?>>Tous</a><?php foreach (STATUTS_PROJET as $x) if (!empty($n[$x])) echo '<a href="' . e(url('projets', ['statut' => $x])) . '"' . ($x === $s ? ' aria-current="true"' : '') . '>' . e($x) . ' <small>' . $n[$x] . '</small></a>'; ?></nav>
<div class="outils-fin"><label class="cherche"><?= ic('search') ?><input type="search" placeholder="Filtrer par titre, équipe, priorité" aria-label="Filtrer les projets" data-filtre="#liste-projets"></label>
<nav class="bascule" aria-label="Affichage"><a href="<?= e(url('projets', $q + ['aff' => 'cartes'])) ?>"<?= $liste ? '' : ' aria-current="true"' ?> title="Cartes"><?= ic('layout-grid') ?><span class="sr">Cartes</span></a><a href="<?= e(url('projets', $q + ['aff' => 'liste'])) ?>"<?= $liste ? ' aria-current="true"' : '' ?> title="Liste"><?= ic('list') ?><span class="sr">Liste</span></a></nav></div></div>
<?php if (!$l) { echo '<section class="bloc">' . vide('folder-kanban', $s ? 'Aucun projet à ce statut' : 'Aucun projet pour le moment', $s ? '' : (peut_creer_projet() ? 'Créez votre premier projet : vous ajouterez ensuite ses participants et ses tâches.' : 'Un chef de projet doit vous ajouter à un projet.')) . '</section>'; return; }
    if ($liste): ?>
<section class="bloc sans-marge"><div class="defile"><table id="liste-projets"><thead><tr><th>Projet</th><th>Statut</th><th>Priorité</th><th>Avancement</th><th class="num">Budget (FCFA)</th><th>Échéance</th><th>Équipe</th></tr></thead><tbody data-lignes>
<?php foreach ($l as $p): ?><tr data-href="<?= e(url('projet', ['id' => $p['id_projet']])) ?>"><td><a href="<?= e(url('projet', ['id' => $p['id_projet']])) ?>"><b><?= e($p['titre']) ?></b></a><small><?= e($p['equipe']) ?></small></td><td><?= statut($p['statut']) ?></td><td><?= priorite($p['priorite']) ?></td>
<td><?= barre($p['avancement']) ?><small><?= (int) $p['finies'] ?> sur <?= pluriel((int) $p['nb'], 'tâche') ?></small></td><td class="num"><?= nombre($p['budget']) ?></td><td><?= date_fr($p['date_fin_prevue']) ?><?= en_retard($p) || ($p['statut'] !== 'Terminé' && ecart_jours($p['date_fin_prevue']) <= 7) ? '<small>' . echeance($p) . '</small>' : '' ?></td><td><?= avatars($p['gens'], 3) ?></td></tr><?php endforeach ?>
</tbody></table></div></section>
<?php else: ?><div class="cartes" id="liste-projets" data-lignes><?php foreach ($l as $p): $av = (int) round($p['avancement']); ?>
<a class="carte" href="<?= e(url('projet', ['id' => $p['id_projet']])) ?>"><span class="haut"><?= statut($p['statut']) . priorite($p['priorite']) ?></span>
<span class="milieu"><span class="titre"><b><?= e($p['titre']) ?></b><small><?= e($p['equipe']) ?></small></span><?= jauge_ronde($av) ?></span>
<span class="faits"><span><small>Tâches</small><?= $p['finies'] ?> sur <?= $p['nb'] ?></span><span><small>Budget</small><?= montant_court($p['budget']) ?> FCFA</span><span><small>Échéance</small><?= en_retard($p) ? echeance($p) : date_courte($p['date_fin_prevue']) . (substr($p['date_fin_prevue'], 0, 4) !== date('Y') ? ' ' . substr($p['date_fin_prevue'], 0, 4) : '') ?></span></span>
<span class="bas"><?= avatars($p['gens'], 4) ?><?= $p['retard'] ? '<b class="retard">' . ic('clock') . pluriel((int) $p['retard'], 'tâche') . ' en retard</b>' : '' ?></span></a><?php endforeach ?></div><?php endif; echo '<p class="rien" hidden>Aucun projet ne correspond à ce texte.</p>';
}
function jauge_ronde(int $v): string {
    $c = 2 * M_PI * 20;
    return '<svg class="ronde" viewBox="0 0 48 48" role="img" aria-label="Avancement : ' . $v . ' %"><circle cx="24" cy="24" r="20"/><circle class="plein" cx="24" cy="24" r="20" stroke-dasharray="' . round($c * $v / 100, 1) . ' ' . round($c, 1) . '"' . ($v ? '' : ' visibility="hidden"') . '/><text x="24" y="28" text-anchor="middle">' . $v . '%</text></svg>';
}

function page_projet_form(): void {
    $id = (int) ($_GET['id'] ?? 0);
    $p = $id ? projet_gere($id) : ['titre' => '', 'description' => '', 'budget' => '', 'date_debut' => date('Y-m-d'), 'date_fin_prevue' => date('Y-m-d', strtotime('+3 months')), 'priorite' => 'Moyenne'];
    if (!$id && !peut_creer_projet()) throw new ErreurMetier('Seuls les chefs de projet et les administrateurs créent des projets.');
    $eq = est_admin() ? lignes('SELECT id_equipe, nom FROM equipe ORDER BY nom') : lignes('SELECT e.id_equipe, e.nom FROM equipe e JOIN appartenir m ON m.id_equipe=e.id_equipe WHERE m.id_utilisateur=? ORDER BY e.nom', [mon_id()]);
    entete($id ? 'Modifier le projet' : 'Nouveau projet', $id ? '' : 'Il démarre au statut « En planification ».'); ?>
<form method="post" class="feuille"><?= champ_jeton('projet_enregistrer', ['id_projet' => $id]) ?>
<?= champ('titre', 'Titre', '<input id="f-titre" name="titre" minlength="3" maxlength="150" required value="' . e($p['titre']) . '">') ?>
<?= champ('description', 'Objectifs', '<textarea id="f-description" name="description" rows="4" maxlength="5000">' . e($p['description']) . '</textarea>') ?>
<?php if (!$id) { $o = ''; foreach ($eq as $x) $o .= '<option value="' . $x['id_equipe'] . '">' . e($x['nom']) . '</option>'; echo champ('id_equipe', 'Équipe', '<select id="f-id_equipe" name="id_equipe" required>' . $o . '</select>', $eq ? 'L\'équipe ne pourra plus être changée.' : 'Rejoignez d\'abord une équipe.'); } ?>
<div class="cote"><?= champ('budget', 'Budget alloué (FCFA)', '<input id="f-budget" name="budget" inputmode="decimal" required data-montant value="' . e($p['budget'] === '' ? '' : (string) (float) $p['budget']) . '">') ?>
<?= champ('priorite', 'Priorité', '<select id="f-priorite" name="priorite">' . options(PRIORITES, $p['priorite']) . '</select>') ?></div>
<div class="cote"><?= champ('date_debut', 'Début', '<input id="f-date_debut" type="date" name="date_debut" required value="' . e($p['date_debut']) . '">') ?>
<?= champ('date_fin_prevue', 'Fin prévue', '<input id="f-date_fin_prevue" type="date" name="date_fin_prevue" data-apres="date_debut" required value="' . e($p['date_fin_prevue']) . '">') ?></div>
<footer><a class="btn" data-fermer href="<?= e($id ? url('projet', ['id' => $id]) : url('projets')) ?>">Annuler</a><button class="btn principal"><?= $id ? 'Enregistrer' : 'Créer le projet' ?></button></footer></form><?php }

function page_projet(): void {
    $id = (int) ($_GET['id'] ?? 0);
    $p = projet_visible($id);
    if (!empty($_GET['lu'])) executer("UPDATE notification SET statut='Lu' WHERE id_notification=? AND id_utilisateur=?", [(int) $_GET['lu'], mon_id()]);
    $vues = ['tableau' => ['Tableau', 'square-kanban'], 'planning' => ['Planning', 'chart-no-axes-gantt'], 'equipe' => ['Participants', 'users'], 'documents' => ['Documents', 'file-text'], 'historique' => ['Historique', 'history']];
    $vue = isset($vues[$_GET['vue'] ?? '']) ? $_GET['vue'] : 'tableau';
    $taches = lignes("SELECT t.*, " . SQL_GENS . " gens, (SELECT COUNT(*) FROM activite a WHERE a.id_tache=t.id_tache AND a.type='Commentaire') coms, (SELECT COUNT(*) FROM document d WHERE d.id_tache=t.id_tache) docs
        FROM tache t LEFT JOIN assigner ta ON ta.id_tache=t.id_tache LEFT JOIN utilisateur u ON u.id_utilisateur=ta.id_utilisateur WHERE t.id_projet=? GROUP BY t.id_tache ORDER BY t.date_fin_prevue", [$id]);
    $gens = lignes("SELECT u.id_utilisateur, u.prenom, u.nom, u.role, u.actif, pa.role_dans_projet, (SELECT COUNT(*) FROM assigner a JOIN tache t ON t.id_tache=a.id_tache WHERE a.id_utilisateur=u.id_utilisateur AND t.id_projet=pa.id_projet AND t.statut<>'Terminé') ouvertes
        FROM participer pa JOIN utilisateur u ON u.id_utilisateur=pa.id_utilisateur WHERE pa.id_projet=? ORDER BY pa.role_dans_projet, u.nom", [$id]);
    $finies = count(array_filter($taches, function ($t) { return $t['statut'] === 'Terminé'; }));
    $av = $taches ? array_sum(array_column($taches, 'avancement')) / count($taches) : 0;
    $act = ''; $plus = ''; $ouvert = in_array($p['statut'], ['En cours', 'En pause'], true);
    if ($p['gestion']) {
        $noms = ['En cours' => $p['statut'] === 'En planification' ? ['circle-play', 'Démarrer'] : ['rotate-ccw', $p['statut'] === 'Terminé' ? 'Rouvrir' : 'Reprendre'], 'En pause' => ['circle-pause', 'Mettre en pause'], 'Terminé' => ['circle-check', 'Clôturer']];
        if ($p['statut'] !== 'En planification') foreach (SUITE_PROJET[$p['statut']] as $n) {
            $b = bouton_action('projet_statut', ['id_projet' => $id, 'statut' => $n], ic($noms[$n][0]) . $noms[$n][1], $n === 'En cours' ? 'btn' : '', $n === 'Terminé' ? 'Clôturer ce projet ? Ses tâches ne pourront plus être modifiées.' : '');
            if ($n === 'En cours') $act .= $b; else $plus .= $b;
        }
        $plus = lien_modale(url('projet_form', ['id' => $id]), ic('pencil') . 'Modifier le projet', '') . $plus;
    }
    $plus .= '<a href="' . e(url('rapport', ['id' => $id])) . '">' . ic('eye') . 'Voir le rapport</a><a data-natif href="' . e(url('rapport_pdf', ['id' => $id])) . '">' . ic('download') . 'Rapport en PDF</a>';
    $act = '<details class="creer"><summary class="btn">' . ic('ellipsis') . 'Plus</summary><div>' . $plus . '</div></details>' . $act . lien_modale(url('document_form', ['projet' => $id]), ic('upload') . 'Ajouter un fichier');
    if ($p['gestion']) {
        if ($ouvert) $act .= lien_modale(url('tache_form', ['projet' => $id]), ic('plus') . 'Nouvelle tâche', 'btn principal');
    }
    echo '<p class="fil-ariane"><a href="' . e(url('projets')) . '">Projets</a>' . ic('chevron-right') . e($p['equipe']) . '</p>';
    entete($p['titre'], $p['description'] ? nl2br(e($p['description'])) : '', $act); ?>
<dl class="fiche-projet"><div><dt>Statut</dt><dd><?= statut($p['statut']) ?></dd></div><div><dt>Priorité</dt><dd><?= priorite($p['priorite']) ?></dd></div><div><dt>Période</dt><dd><?= date_courte($p['date_debut']) ?> au <?= date_fr($p['date_fin_prevue']) ?></dd></div>
<div><dt>Budget</dt><dd><?= montant($p['budget']) ?></dd></div><div><dt>Tâches terminées</dt><dd><?= $finies ?> sur <?= count($taches) ?></dd></div><div class="long"><dt>Avancement</dt><dd><?= barre($av) ?></dd></div></dl>
<?php if ($p['statut'] === 'En planification' && $p['gestion']) guide_demarrage($p, $gens, $taches);
elseif ($p['statut'] !== 'En cours') echo '<p class="avis">' . ic('lock') . ['En planification' => 'Projet en planification : préparez ses tâches, elles pourront avancer après le démarrage.', 'En pause' => 'Projet en pause : le statut et l\'avancement des tâches sont figés.', 'Terminé' => 'Projet terminé : ses tâches sont en lecture seule.'][$p['statut']] . '</p>'; ?>
<nav class="onglets soulignes" aria-label="Vues du projet"><?php foreach ($vues as $k => [$n, $i]) echo '<a href="' . e(url('projet', ['id' => $id, 'vue' => $k])) . '"' . ($k === $vue ? ' aria-current="true"' : '') . '>' . ic($i) . $n . '</a>'; ?></nav>
<?php if ($vue === 'tableau') vue_tableau($p, $taches);
    elseif ($vue === 'planning') { echo '<section class="bloc">'; gantt($taches, $p['date_debut'], $p['date_fin_prevue']); echo '</section>'; }
    elseif ($vue === 'equipe') vue_participants($p, $gens);
    elseif ($vue === 'documents') {
        $docs = lignes("SELECT d.*, t.titre tache, CONCAT(u.prenom,' ',u.nom) auteur FROM document d LEFT JOIN tache t ON t.id_tache=d.id_tache LEFT JOIN utilisateur u ON u.id_utilisateur=d.id_utilisateur WHERE d.id_projet=? OR t.id_projet=? ORDER BY d.date_upload DESC", [$id, $id]);
        echo '<section class="bloc"><header><h2>Documents du projet et de ses tâches</h2><span>' . count($docs) . '</span></header>'; form_document('id_projet', $id); liste_documents($docs, $p['statut'] === 'Terminé' ? null : $p['gestion']); echo '</section>';
    } else {
        echo '<section class="bloc"><header><h2>Historique du projet</h2></header>';
        fil(lignes("SELECT a.*, t.titre tache, CONCAT(u.prenom,' ',u.nom) auteur FROM activite a JOIN tache t ON t.id_tache=a.id_tache LEFT JOIN utilisateur u ON u.id_utilisateur=a.id_utilisateur WHERE t.id_projet=? ORDER BY a.date_heure DESC, a.id_activite DESC LIMIT 60", [$id]), true);
        echo '</section>';
        if ($p['gestion']) echo '<section class="bloc zone-danger"><div><h2>Supprimer le projet</h2><p>Ses tâches, son historique et ses documents seront effacés définitivement.</p></div>' . bouton_action('projet_supprimer', ['id_projet' => $id], ic('trash-2') . 'Supprimer', 'btn danger', 'Supprimer ce projet, ses tâches et ses documents ? Cette action est définitive.') . '</section>';
    }
}

// Un projet en planification montre ce qu'il reste à faire avant de démarrer.
function guide_demarrage(array $p, array $gens, array $taches): void {
    $id = $p['id_projet']; $assignees = count(array_filter($taches, function ($t) { return $t['gens']; }));
    $etapes = [
        [count($gens) > 1, 'Ajouter les participants', count($gens) > 1 ? pluriel(count($gens), 'participant') : 'Choisissez-les parmi les membres de l\'équipe.', '<a class="btn" href="' . e(url('projet', ['id' => $id, 'vue' => 'equipe'])) . '">' . ic('user-plus') . 'Participants</a>'],
        [(bool) $taches, 'Créer les tâches', $taches ? pluriel(count($taches), 'tâche') . ', dont ' . pluriel($assignees, 'assignée') : 'Découpez le travail, avec des dates et des personnes.', lien_modale(url('tache_form', ['projet' => $id]), ic('plus') . 'Tâche')],
        [false, 'Démarrer le projet', 'Les tâches pourront alors avancer.', bouton_action('projet_statut', ['id_projet' => $id, 'statut' => 'En cours'], ic('circle-play') . 'Démarrer', $taches ? 'btn principal' : 'btn')],
    ];
    echo '<section class="guide"><h2>Préparer le projet</h2><ol>';
    foreach ($etapes as $k => [$fait, $nom, $note, $bouton]) echo '<li class="' . ($fait ? 'fait' : '') . '"><span class="num-etape">' . ($fait ? ic('check') : $k + 1) . '</span><div><b>' . $nom . '</b><small>' . e($note) . '</small></div>' . $bouton . '</li>';
    echo '</ol></section>';
}

function vue_tableau(array $p, array $taches): void {
    $moi = '/(^|;;)' . mon_id() . '\|/';
    $f = ['' => count($taches), 'moi' => 0, 'retard' => 0, 'haute' => 0];
    foreach ($taches as $t) { $f['moi'] += preg_match($moi, (string) $t['gens']); $f['retard'] += en_retard($t) ? 1 : 0; $f['haute'] += $t['priorite'] === 'Haute' ? 1 : 0; }
    if ($taches) { echo '<div class="onglets puces" role="group" aria-label="Filtrer les tâches">'; foreach (['' => 'Toutes', 'moi' => 'Mes tâches', 'retard' => 'En retard', 'haute' => 'Priorité haute'] as $k => $nom) if ($k === '' || $f[$k]) echo '<button type="button" data-tri="' . $k . '" aria-pressed="' . ($k === '' ? 'true' : 'false') . '">' . $nom . ' <small>' . $f[$k] . '</small></button>'; echo '</div>'; } ?>
<div class="kanban" data-jeton="<?= e(jeton()) ?>"><?php foreach (STATUTS_TACHE as $s): $col = array_filter($taches, function ($t) use ($s) { return $t['statut'] === $s; }); ?>
<section class="colonne c-<?= CLASSES_STATUT[$s] ?>" data-statut="<?= e($s) ?>"><h2><?= statut($s) ?><span><?= count($col) ?></span></h2><div class="pile"><?php foreach ($col as $t):
    $bouge = $p['statut'] === 'En cours' && ($p['gestion'] || preg_match($moi, (string) $t['gens'])); ?>
<a class="fiche" data-tri="<?= (preg_match($moi, (string) $t['gens']) ? 'moi ' : '') . (en_retard($t) ? 'retard ' : '') . ($t['priorite'] === 'Haute' ? 'haute' : '') ?>" style="view-transition-name:t<?= $t['id_tache'] ?>" data-tache="<?= $t['id_tache'] ?>" data-avancement="<?= $t['avancement'] ?>" draggable="<?= $bouge ? 'true' : 'false' ?>" href="<?= e(url('tache', ['id' => $t['id_tache']])) ?>"><b><?= e($t['titre']) ?></b>
<?php if ($t['avancement'] > 0 && $s !== 'Terminé') echo barre($t['avancement'], 'fine'); ?>
<span class="bas"><?= priorite($t['priorite']) ?><span class="fin"><?= echeance($t) ?></span></span><span class="bas"><span class="compte"><?= $t['coms'] ? ic('message-square') . $t['coms'] : '' ?><?= $t['docs'] ? ic('file-text') . $t['docs'] : '' ?></span><?= $t['gens'] ? avatars($t['gens'], 3) : '<small>Backlog</small>' ?></span></a>
<?php endforeach ?><p class="depot">Déposer ici</p></div></section><?php endforeach ?></div><?php }

function vue_participants(array $p, array $gens): void {
    $id = $p['id_projet']; ?>
<section class="bloc"><header><h2>Participants</h2><span><?= count($gens) ?></span></header><ul class="gens"><?php foreach ($gens as $g): $n = $g['prenom'] . ' ' . $g['nom']; ?><li><?= avatar($n, (int) $g['id_utilisateur']) ?><span class="titre"><b><?= e($n) ?></b><small><?= e($g['role']) ?>, <?= pluriel((int) $g['ouvertes'], 'tâche ouverte', 'tâches ouvertes') ?></small></span>
<?php if ($p['gestion']): ?><form method="post"><?= champ_jeton('participant_role', ['id_projet' => $id, 'id_utilisateur' => $g['id_utilisateur']]) ?><select name="role_dans_projet" aria-label="Rôle de <?= e($n) ?>" data-envoi><?= options(['Chef', 'Membre'], $g['role_dans_projet']) ?></select><noscript><button class="btn">Changer</button></noscript></form><?= bouton_action('participant_retirer', ['id_projet' => $id, 'id_utilisateur' => $g['id_utilisateur']], ic('user-minus') . '<span class="sr">Retirer ' . e($n) . '</span>', 'btn-icone', "Retirer $n du projet ?") ?>
<?php else: ?><span><?= e($g['role_dans_projet']) ?></span><?php endif ?></li><?php endforeach ?></ul>
<?php if ($p['gestion']):
    $libres = lignes('SELECT u.id_utilisateur, u.prenom, u.nom, u.role FROM appartenir m JOIN utilisateur u ON u.id_utilisateur=m.id_utilisateur WHERE m.id_equipe=? AND u.actif=1 AND u.id_utilisateur NOT IN (SELECT id_utilisateur FROM participer WHERE id_projet=?) ORDER BY u.nom', [$p['id_equipe'], $id]);
    if (!$libres) echo '<p class="note">Tous les membres de l\'équipe ' . e($p['equipe']) . ' participent déjà au projet.</p>';
    else { $o = ''; foreach ($libres as $u) $o .= '<option value="' . $u['id_utilisateur'] . '">' . e($u['prenom'] . ' ' . $u['nom'] . ' (' . $u['role'] . ')') . '</option>'; ?>
<form method="post" class="ligne-form"><?= champ_jeton('participant_ajouter', ['id_projet' => $id]) . champ('id_utilisateur', 'Ajouter un membre de l\'équipe', '<select id="f-id_utilisateur" name="id_utilisateur">' . $o . '</select>') . champ('role_dans_projet', 'Rôle dans le projet', '<select id="f-role_dans_projet" name="role_dans_projet"><option>Membre</option><option>Chef</option></select>') ?><button class="btn"><?= ic('user-plus') ?>Ajouter</button></form><?php } endif ?></section><?php }

// $gestion : la personne peut supprimer tous les documents de la liste ; sinon, seulement les siens. null : projet terminé, documents archivés.
function liste_documents(array $docs, ?bool $gestion = false): void {
    if (!$docs) { echo '<p class="note">Aucun document pour le moment.</p>'; return; }
    echo '<ul class="docs">';
    foreach ($docs as $d) echo '<li>' . ic(ICONES_DOCUMENT[$d['type']] ?? 'file-text') . '<span class="titre"><b>' . nom_document($d) . '</b><small>' . e($d['type']) . ', ' . taille((int) $d['taille_ko']) . ', ' . e($d['auteur'] ?? 'Compte supprimé') . ', ' . date_fr($d['date_upload']) . (!empty($d['tache']) ? ', tâche « ' . e($d['tache']) . ' »' : '') . '</small></span>' . bouton_telecharger($d) . ($gestion || ($gestion === false && (int) $d['id_utilisateur'] === mon_id()) ? bouton_action('document_supprimer', ['id_document' => $d['id_document']], ic('trash-2') . '<span class="sr">Supprimer ' . e($d['nom_fichier']) . '</span>', 'btn-icone', 'Supprimer « ' . $d['nom_fichier'] . ' » ? Cette action est définitive.') : '') . '</li>';
    echo '</ul>';
}
function bouton_telecharger(array $d): string { return '<a class="btn petit" data-natif href="' . e(url('telecharger', ['id' => $d['id_document']])) . '" aria-label="Télécharger ' . e($d['nom_fichier']) . '">' . ic('download') . '<span>Télécharger</span></a>'; }
// Le nom ouvre les PDF et les images dans un nouvel onglet, et télécharge les autres fichiers.
function nom_document(array $d): string {
    $voir = isset(APERCUS[extension($d['nom_fichier'])]);
    return '<a data-natif href="' . e(url('telecharger', ['id' => $d['id_document']] + ($voir ? ['apercu' => 1] : []))) . '"' . ($voir ? ' target="_blank" rel="noopener" title="Ouvrir"' : ' title="Télécharger"') . '>' . e($d['nom_fichier']) . '</a>';
}
function zone_fichier(): string { return '<div class="champ zone-fichier" data-champ="fichier"><label>' . ic('upload') . '<span><b>Choisir un fichier</b> ou le déposer ici</span><small>PDF, Word, Excel, PowerPoint, image, CSV, texte ou zip, 10 Mo au plus</small><input type="file" name="fichier" required accept=".' . implode(',.', array_keys(EXTENSIONS)) . '"></label><p class="erreur" role="alert" hidden></p></div>'; }

// Ajout d'un document depuis n'importe quelle page : on choisit le projet ou la tâche, puis le fichier.
function page_document_form(): void {
    [$f, $a] = filtre_projets(); $choix = (int) ($_GET['projet'] ?? 0);
    if ($choix) { $f .= ' AND p.id_projet=?'; $a[] = $choix; projet_visible($choix); }
    $l = lignes("SELECT p.id_projet, p.titre projet, t.id_tache, t.titre tache FROM projet p LEFT JOIN tache t ON t.id_projet=p.id_projet WHERE $f ORDER BY p.statut='Terminé', p.titre, p.id_projet, t.date_fin_prevue", $a);
    entete('Ajouter un document', 'Il sera visible par les participants du projet.');
    if (!$l) { echo '<div class="feuille">' . vide('folder-kanban', 'Aucun projet', 'Un document se range dans un projet. Demandez à un chef de projet de vous ajouter au sien.') . '</div>'; return; }
    $o = $choix ? '' : '<option value="">Choisir un projet ou une tâche</option>'; $vu = 0;
    foreach ($l as $x) {
        if ($vu !== $x['id_projet']) { $o .= ($vu ? '</optgroup>' : '') . '<optgroup label="' . e($x['projet']) . '"><option value="p' . $x['id_projet'] . '">Tout le projet ' . e($x['projet']) . '</option>'; $vu = $x['id_projet']; }
        if ($x['id_tache']) $o .= '<option value="t' . $x['id_tache'] . '">Tâche : ' . e($x['tache']) . '</option>';
    } ?>
<form method="post" enctype="multipart/form-data" class="feuille"><?= champ_jeton('document_ajouter', $choix ? [] : ['retour' => 'documents']) . champ('destination', 'Ranger dans', '<select id="f-destination" name="destination" required>' . $o . '</optgroup></select>') ?>
<?= zone_fichier() ?><footer><a class="btn" data-fermer href="<?= e($choix ? url('projet', ['id' => $choix, 'vue' => 'documents']) : url('documents')) ?>">Annuler</a><button class="btn principal"><?= ic('upload') ?>Ajouter le document</button></footer></form><?php }
function form_document(string $champ, int $id): void { ?>
<form method="post" enctype="multipart/form-data" class="depot-fichier"><?= champ_jeton('document_ajouter', [$champ => $id]) ?><?= zone_fichier() ?><noscript><button class="btn">Envoyer</button></noscript></form><?php }

// Tous les documents que la personne peut lire, classés par projet.
function page_documents(): void {
    [$f, $a] = filtre_projets();
    $l = lignes("SELECT d.*, p.id_projet du_projet, p.titre projet, t.titre tache, CONCAT(u.prenom,' ',u.nom) auteur FROM document d LEFT JOIN tache t ON t.id_tache=d.id_tache JOIN projet p ON p.id_projet=COALESCE(d.id_projet,t.id_projet)
        LEFT JOIN utilisateur u ON u.id_utilisateur=d.id_utilisateur WHERE $f ORDER BY d.date_upload DESC, d.id_document DESC", $a);
    $ko = array_sum(array_column($l, 'taille_ko'));
    entete('Documents', $l ? pluriel(count($l), 'document') . ', ' . taille($ko) . ' au total' : 'Les documents de vos projets et de leurs tâches', lien_modale(url('document_form'), ic('upload') . 'Ajouter un document', 'btn principal'));
    if (!$l) { echo '<section class="bloc">' . vide('folder-open', 'Aucun document', 'Cliquez sur « Ajouter un document » pour déposer le premier.') . '</section>'; return; }
    $types = array_count_values(array_column($l, 'type')); ksort($types); ?>
<div class="outils"><div class="onglets puces" role="group" aria-label="Filtrer par type"><button type="button" data-tri="" aria-pressed="true">Tous <small><?= count($l) ?></small></button><?php foreach ($types as $x => $n) echo '<button type="button" data-tri="' . e($x) . '" aria-pressed="false">' . e($x) . ' <small>' . $n . '</small></button>'; ?></div>
<label class="cherche"><?= ic('search') ?><input type="search" placeholder="Filtrer par nom, projet, auteur" aria-label="Filtrer les documents" data-filtre="#liste-docs"></label></div>
<section class="bloc sans-marge"><div class="defile"><table id="liste-docs"><thead><tr><th>Document</th><th>Projet et tâche</th><th>Déposé par</th><th>Date</th><th><span class="sr">Télécharger</span></th></tr></thead><tbody data-lignes>
<?php foreach ($l as $d): ?><tr data-tri="<?= e($d['type']) ?>"><td><span class="personne"><span class="puce"><?= ic(ICONES_DOCUMENT[$d['type']] ?? 'file-text') ?></span><span class="titre-doc"><b><?= nom_document($d) ?></b><small><?= e($d['type']) ?>, <?= taille((int) $d['taille_ko']) ?></small></span></span></td>
<td><a href="<?= e(url('projet', ['id' => $d['du_projet'], 'vue' => 'documents'])) ?>"><?= e($d['projet']) ?></a><?= $d['tache'] ? '<small><a href="' . e(url('tache', ['id' => $d['id_tache']])) . '">' . e($d['tache']) . '</a></small>' : '' ?></td>
<td><?= e($d['auteur'] ?? 'Compte supprimé') ?></td><td class="entier"><?= date_fr($d['date_upload']) ?></td><td class="num"><?= bouton_telecharger($d) ?></td></tr><?php endforeach ?></tbody></table></div></section><p class="rien" hidden>Aucun document ne correspond.</p><?php }
const ICONES_DOCUMENT = ['Excel' => 'file-spreadsheet', 'CSV' => 'file-spreadsheet', 'Image' => 'file-image', 'Archive' => 'file-archive'];
function taille(int $ko): string { return $ko >= 1024 ? str_replace('.', ',', (string) round($ko / 1024, 1)) . ' Mo' : nombre($ko) . ' Ko'; }

// ---------------------------------------------------------------- Tâches
function page_tache_form(): void {
    $id = (int) ($_GET['id'] ?? 0);
    $t = $id ? tache_visible($id) : null;
    $idp = $id ? (int) $t['id_projet'] : (int) ($_GET['projet'] ?? 0);
    if (!$idp) { choisir_projet(); return; }
    $p = projet_gere($idp);
    if ($p['statut'] === 'Terminé') throw new ErreurMetier('Le projet est terminé. Rouvrez-le pour modifier ses tâches.');
    if (!$t) { $d = max(date('Y-m-d'), $p['date_debut']); if ($d > $p['date_fin_prevue']) $d = $p['date_debut']; $t = ['titre' => '', 'description' => '', 'date_debut_prevue' => $d, 'date_fin_prevue' => min(date('Y-m-d', strtotime($d . ' +14 days')), $p['date_fin_prevue']), 'priorite' => 'Moyenne']; }
    $gens = lignes('SELECT u.id_utilisateur, u.prenom, u.nom, ta.id_tache IS NOT NULL coche FROM participer pu JOIN utilisateur u ON u.id_utilisateur=pu.id_utilisateur AND u.actif=1 LEFT JOIN assigner ta ON ta.id_utilisateur=u.id_utilisateur AND ta.id_tache=? WHERE pu.id_projet=? ORDER BY u.nom', [$id, $idp]);
    $lim = 'min="' . $p['date_debut'] . '" max="' . $p['date_fin_prevue'] . '"';
    entete($id ? 'Modifier la tâche' : 'Nouvelle tâche', e($p['titre'])); ?>
<form method="post" class="feuille"><?= champ_jeton('tache_enregistrer', ['id_tache' => $id, 'id_projet' => $idp]) ?>
<?= champ('titre', 'Titre', '<input id="f-titre" name="titre" minlength="3" maxlength="150" required value="' . e($t['titre']) . '">') ?>
<?= champ('description', 'Description', '<textarea id="f-description" name="description" rows="4" maxlength="5000">' . e($t['description']) . '</textarea>') ?>
<div class="cote"><?= champ('date_debut_prevue', 'Début prévu', '<input id="f-date_debut_prevue" type="date" name="date_debut_prevue" required ' . $lim . ' value="' . e($t['date_debut_prevue']) . '">') ?>
<?= champ('date_fin_prevue', 'Fin prévue', '<input id="f-date_fin_prevue" type="date" name="date_fin_prevue" data-apres="date_debut_prevue" required ' . $lim . ' value="' . e($t['date_fin_prevue']) . '">') ?></div>
<p class="note">Le projet va du <?= date_fr($p['date_debut']) ?> au <?= date_fr($p['date_fin_prevue']) ?>.</p>
<?= champ('priorite', 'Priorité', '<select id="f-priorite" name="priorite">' . options(PRIORITES, $t['priorite']) . '</select>') ?>
<fieldset><legend>Personnes assignées</legend><div class="choix-gens"><?php foreach ($gens as $g): $n = $g['prenom'] . ' ' . $g['nom']; ?><label><input type="checkbox" name="assignes[]" value="<?= $g['id_utilisateur'] ?>"<?= $g['coche'] ? ' checked' : '' ?>><?= avatar($n, (int) $g['id_utilisateur']) ?><span><?= e($n) ?></span><?= ic('check') ?></label><?php endforeach ?></div><p class="aide">Sans personne assignée, la tâche reste dans le backlog et ne peut pas démarrer.</p></fieldset>
<footer><a class="btn" data-fermer href="<?= e($id ? url('tache', ['id' => $id]) : url('projet', ['id' => $idp])) ?>">Annuler</a><button class="btn principal"><?= $id ? 'Enregistrer' : 'Créer la tâche' ?></button></footer></form><?php }

function choisir_projet(): void {
    $l = est_admin() ? lignes("SELECT p.id_projet, p.titre, p.statut, e.nom equipe FROM projet p JOIN equipe e ON e.id_equipe=p.id_equipe WHERE p.statut<>'Terminé' ORDER BY p.titre")
        : lignes("SELECT p.id_projet, p.titre, p.statut, e.nom equipe FROM projet p JOIN equipe e ON e.id_equipe=p.id_equipe JOIN participer pa ON pa.id_projet=p.id_projet WHERE pa.id_utilisateur=? AND pa.role_dans_projet='Chef' AND p.statut<>'Terminé' ORDER BY p.titre", [mon_id()]);
    entete('Nouvelle tâche', 'Dans quel projet ?'); ?>
<div class="feuille"><?= $l ? '' : vide('folder-kanban', 'Aucun projet ouvert', 'Créez d\'abord un projet, ou demandez à en devenir chef.') ?><ul class="rangs"><?php foreach ($l as $p): ?><li><a data-modale href="<?= e(url('tache_form', ['projet' => $p['id_projet']])) ?>"><span class="titre"><b><?= e($p['titre']) ?></b><small><?= e($p['equipe']) ?></small></span><?= statut($p['statut']) . ic('chevron-right') ?></a></li><?php endforeach ?></ul></div><?php }

function page_avancer(): void {
    $id = (int) ($_GET['id'] ?? 0);
    $t = tache_visible($id);
    if (!$t['avancer']) throw new ErreurMetier($t['projet']['statut'] !== 'En cours' ? 'Le projet est « ' . $t['projet']['statut'] . ' ». Ses tâches avancent seulement quand il est En cours.' : 'Seules les personnes assignées et les chefs du projet font avancer cette tâche.');
    $vers = in_array($_GET['vers'] ?? '', STATUTS_TACHE, true) ? $_GET['vers'] : $t['statut'];
    entete('Faire avancer la tâche', e($t['titre']));
    form_avancer($t, $vers, ($_GET['retour'] ?? '') === 'projet');
}
function form_avancer(array $t, string $vers, bool $retour = false): void { ?>
<form method="post" class="feuille avancer" data-actuel="<?= e($t['statut']) ?>"><?= champ_jeton('tache_avancer', ['id_tache' => $t['id_tache']] + ($retour ? ['retour' => 'projet'] : [])) ?>
<fieldset class="champ" data-champ="statut"><legend>Statut</legend><div class="segments"><?php foreach (STATUTS_TACHE as $s) echo '<label class="s-' . CLASSES_STATUT[$s] . '"><input type="radio" name="statut" value="' . e($s) . '"' . ($s === $vers ? ' checked' : '') . '><span>' . ic(ICONES_STATUT[$s]) . e($s) . '</span></label>'; ?></div><p class="erreur" role="alert" hidden></p></fieldset>
<div class="champ" data-champ="avancement"><label for="f-avancement">Avancement <output><?= $t['avancement'] ?> %</output></label><input id="f-avancement" type="range" name="avancement" min="0" max="99" step="1" value="<?= min(99, $t['avancement']) ?>"><p class="erreur" role="alert" hidden></p></div>
<div class="champ motif" data-champ="motif"<?= $vers === 'Bloqué' && $t['statut'] !== 'Bloqué' ? '' : ' hidden' ?>><label for="f-motif">Qu'est-ce qui bloque ?</label><textarea id="f-motif" name="motif" rows="2" maxlength="500"></textarea><p class="aide">Le motif est publié dans l'historique et les autres personnes assignées sont prévenues.</p><p class="erreur" role="alert" hidden></p></div>
<footer><button class="btn principal">Mettre à jour</button></footer></form><?php }

function page_tache(): void {
    $id = (int) ($_GET['id'] ?? 0);
    $t = tache_visible($id);
    $p = $t['projet'];
    if (!empty($_GET['lu'])) executer("UPDATE notification SET statut='Lu' WHERE id_notification=? AND id_utilisateur=?", [(int) $_GET['lu'], mon_id()]);
    $gens = lignes("SELECT u.id_utilisateur, CONCAT(u.prenom,' ',u.nom) nom FROM assigner ta JOIN utilisateur u ON u.id_utilisateur=ta.id_utilisateur WHERE ta.id_tache=? ORDER BY u.nom", [$id]);
    $act = lignes("SELECT a.*, CONCAT(u.prenom,' ',u.nom) auteur FROM activite a LEFT JOIN utilisateur u ON u.id_utilisateur=a.id_utilisateur WHERE a.id_tache=? ORDER BY a.date_heure DESC, a.id_activite DESC", [$id]);
    $docs = lignes("SELECT d.*, CONCAT(u.prenom,' ',u.nom) auteur FROM document d LEFT JOIN utilisateur u ON u.id_utilisateur=d.id_utilisateur WHERE d.id_tache=? ORDER BY d.date_upload DESC", [$id]);
    $a = $p['gestion'] && $p['statut'] !== 'Terminé' ? lien_modale(url('tache_form', ['id' => $id]), ic('pencil') . 'Modifier') . bouton_action('tache_supprimer', ['id_tache' => $id], ic('trash-2') . '<span class="sr">Supprimer la tâche</span>', 'btn', 'Supprimer cette tâche, son historique et ses documents ? Cette action est définitive.') : '';
    echo '<p class="fil-ariane"><a href="' . e(url('projets')) . '">Projets</a>' . ic('chevron-right') . '<a href="' . e(url('projet', ['id' => $p['id_projet']])) . '">' . e($p['titre']) . '</a></p>';
    entete($t['titre'], '', $a); ?>
<div class="grille g-2-1 colonnes2"><div><section class="bloc"><header><h2>Description</h2></header><p class="texte"><?= $t['description'] ? nl2br(e($t['description'])) : '<span class="note">Aucune description.</span>' ?></p></section>
<section class="bloc"><header><h2>Documents</h2><span><?= count($docs) ?></span></header><?php form_document('id_tache', $id); if ($docs) liste_documents($docs, $p['statut'] === 'Terminé' ? null : $p['gestion']) ?></section>
<section class="bloc"><header><h2>Discussion et historique</h2><span><?= count($act) ?></span></header>
<form method="post" class="commenter"><?= avatar(moi()['prenom'] . ' ' . moi()['nom'], mon_id()) . champ_jeton('commenter', ['id_tache' => $id]) ?><div class="champ" data-champ="contenu"><textarea name="contenu" rows="1" maxlength="2000" required placeholder="Écrire un commentaire" aria-label="Commentaire"></textarea><p class="erreur" role="alert" hidden></p></div><button class="btn principal"><?= ic('send') ?>Publier</button></form><?php fil($act) ?></section></div>
<aside><section class="bloc"><?php if ($t['avancer']) form_avancer($t, $t['statut']); else echo '<div class="fige">' . statut($t['statut']) . barre($t['avancement']) . '<p class="note">' . ($p['statut'] !== 'En cours' ? 'Le projet est « ' . e($p['statut']) . ' » : la tâche est figée.' : 'Seules les personnes assignées et les chefs du projet font avancer cette tâche.') . '</p></div>'; ?></section>
<section class="bloc"><dl class="props"><div><dt>Échéance</dt><dd><?= date_fr($t['date_fin_prevue']) ?><?= en_retard($t) ? '<br>' . echeance($t) : '' ?></dd></div><div><dt>Début prévu</dt><dd><?= date_fr($t['date_debut_prevue']) ?></dd></div><div><dt>Priorité</dt><dd><?= priorite($t['priorite']) ?></dd></div>
<div><dt>Assignée à</dt><dd><?php foreach ($gens as $g) echo '<span class="personne">' . avatar($g['nom'], (int) $g['id_utilisateur']) . e($g['nom']) . '</span>'; if (!$gens) echo 'Personne (backlog)'; ?></dd></div></dl></section></aside></div><?php }

// ---------------------------------------------------------------- Planning
function page_planning(): void {
    [$f, $a] = filtre_projets();
    $cal = ($_GET['vue'] ?? '') === 'calendrier';
    entete('Planning', $cal ? 'Échéances des tâches et des projets' : 'Projets non terminés et leurs tâches');
    echo '<nav class="onglets soulignes" aria-label="Vues du planning"><a href="' . e(url('planning')) . '"' . ($cal ? '' : ' aria-current="true"') . '>' . ic('chart-no-axes-gantt') . 'Frise</a><a href="' . e(url('planning', ['vue' => 'calendrier'])) . '"' . ($cal ? ' aria-current="true"' : '') . '>' . ic('calendar-days') . 'Calendrier</a></nav>';
    if ($cal) { calendrier($f, $a); return; }
    $ps = lignes("SELECT p.* FROM projet p WHERE $f AND p.statut<>'Terminé' ORDER BY p.date_debut", $a);
    if (!$ps) { echo '<section class="bloc">' . vide('calendar-days', 'Aucun projet à planifier') . '</section>'; return; }
    $ts = lignes("SELECT t.* FROM tache t JOIN projet p ON p.id_projet=t.id_projet WHERE $f AND p.statut<>'Terminé' ORDER BY t.date_debut_prevue", $a);
    $r = [];
    foreach ($ps as $p) { $r[] = $p; foreach ($ts as $t) if ($t['id_projet'] === $p['id_projet']) $r[] = $t; }
    echo '<section class="bloc">'; gantt($r, min(array_column($ps, 'date_debut')), max(array_column($ps, 'date_fin_prevue'))); echo '</section>';
}
const MOIS_LONGS = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
function calendrier(string $f, array $a): void {
    $m = preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', (string) ($_GET['mois'] ?? '')) ? $_GET['mois'] : date('Y-m');
    $un = strtotime("$m-01 12:00"); $debut = strtotime('-' . (date('N', $un) - 1) . ' days', $un); $fin = strtotime('+' . (7 - date('N', strtotime(date('Y-m-t', $un)))) . ' days', strtotime(date('Y-m-t', $un) . ' 12:00'));
    $bornes = [date('Y-m-d', $debut), date('Y-m-d', $fin)]; $j = [];
    foreach (lignes("SELECT p.id_projet, p.titre, p.statut, p.date_fin_prevue FROM projet p WHERE $f AND p.date_fin_prevue BETWEEN ? AND ?", array_merge($a, $bornes)) as $x) $j[$x['date_fin_prevue']][] = $x + ['type' => 'projet'];
    foreach (lignes("SELECT t.id_tache, t.titre, t.statut, t.date_fin_prevue, p.titre projet FROM tache t JOIN projet p ON p.id_projet=t.id_projet WHERE $f AND t.date_fin_prevue BETWEEN ? AND ? ORDER BY t.statut='Terminé', t.titre", array_merge($a, $bornes)) as $x) $j[$x['date_fin_prevue']][] = $x + ['type' => 'tache'];
    $vers = function (string $d) use ($un) { return e(url('planning', ['vue' => 'calendrier', 'mois' => date('Y-m', strtotime($d, $un))])); }; ?>
<section class="bloc"><header class="cal-tete"><h2><?= MOIS_LONGS[date('n', $un) - 1] . ' ' . date('Y', $un) ?></h2><nav><a class="btn-icone retourne" href="<?= $vers('-1 month') ?>" aria-label="Mois précédent"><?= ic('chevron-right') ?></a><a class="btn" href="<?= e(url('planning', ['vue' => 'calendrier'])) ?>">Aujourd'hui</a><a class="btn-icone" href="<?= $vers('+1 month') ?>" aria-label="Mois suivant"><?= ic('chevron-right') ?></a></nav></header>
<ol class="calendrier"><?php foreach (['Lun.', 'Mar.', 'Mer.', 'Jeu.', 'Ven.', 'Sam.', 'Dim.'] as $x) echo "<li class=\"jour-nom\">$x</li>";
    for ($d = $debut; $d <= $fin; $d = strtotime('+1 day', $d)) { $k = date('Y-m-d', $d); $l = $j[$k] ?? [];
        echo '<li class="' . (date('Y-m', $d) !== $m ? 'hors-mois ' : '') . ($k === date('Y-m-d') ? 'auj ' : '') . ($l ? '' : 'libre') . '"><time datetime="' . $k . '"><span>' . date('j', $d) . '</span><em>' . date_courte($k) . '</em></time>';
        foreach ($l as $x) { $pr = $x['type'] === 'projet'; echo '<a class="' . ($pr ? 'cal-projet' : 's-' . CLASSES_STATUT[$x['statut']]) . '" href="' . e(url($x['type'], ['id' => $pr ? $x['id_projet'] : $x['id_tache']])) . '" data-bulle="' . e(($pr ? 'Fin du projet ' : '') . $x['titre'] . "\n" . ($pr ? '' : $x['projet'] . "\n") . $x['statut']) . '">' . ic($pr ? 'flag' : ICONES_STATUT[$x['statut']]) . '<span>' . e($x['titre']) . '</span></a>'; }
        echo '</li>'; } ?></ol><p class="note">Chaque tâche est placée à sa date de fin prévue. Le drapeau marque la fin d'un projet.</p></section><?php }

function gantt(array $l, string $debut, string $fin): void {
    if (!$l) { echo vide('chart-no-axes-gantt', 'Aucune tâche à planifier', 'Créez une tâche pour la voir sur la frise.'); return; }
    $a = strtotime($debut . ' 12:00'); $b = strtotime($fin . ' 12:00') + 86400; $d = max(1, $b - $a);
    $pos = function (string $x, int $plus = 0) use ($a, $d) { return round(100 * (strtotime($x . ' 12:00') + $plus * 86400 - $a) / $d, 2); };
    $m = strtotime(date('Y-m-01', $a) . ' +1 month 12:00'); $ticks = []; $pas = $d > 86400 * 330 ? 2 : 1;
    if ($d < 86400 * 75) for ($x = $a; $x < $b; $x += 7 * 86400) $ticks[] = [round(100 * ($x - $a) / $d, 2), date_courte(date('Y-m-d', $x))];
    else for ($k = 0; $m < $b; $m = strtotime('+1 month', $m), $k++) if ($k % $pas === 0) $ticks[] = [round(100 * ($m - $a) / $d, 2), date('n', $m) == 1 ? date('Y', $m) : MOIS[date('n', $m) - 1]];
    $auj = $pos(date('Y-m-d')); ?>
<ul class="legende"><li><i class="b-fini"></i>Terminé</li><li><i class="b-cours"></i>En cours</li><li><i class="b-bloque"></i>Bloqué</li><li><i class="b-attente"></i>À faire</li></ul>
<div class="defile"><div class="gantt"><div class="g-tete"><span></span><div><?php foreach ($ticks as [$x, $n]) if ($x < 95) echo "<em style=\"left:$x%\">" . e($n) . '</em>'; ?></div></div>
<?php foreach ($l as $t): $proj = !isset($t['id_tache']); $x = $pos($proj ? $t['date_debut'] : $t['date_debut_prevue']); $w = max(.6, $pos($t['date_fin_prevue'], 1) - $x); $lien = url($proj ? 'projet' : 'tache', ['id' => $proj ? $t['id_projet'] : $t['id_tache']]);
    $bulle = $t['titre'] . "\n" . date_fr($proj ? $t['date_debut'] : $t['date_debut_prevue']) . ' au ' . date_fr($t['date_fin_prevue']) . "\n" . $t['statut'] . ($proj ? '' : ', ' . $t['avancement'] . ' %'); ?>
<a class="g-rang<?= $proj ? ' g-projet' : '' ?>" href="<?= e($lien) ?>" data-bulle="<?= e($bulle) ?>"><span><em><?= e($t['titre']) ?></em><?= !$proj && en_retard($t) ? ic('clock', 'retard') : '' ?></span><div><?php foreach ($ticks as [$tx]) echo "<s style=\"left:$tx%\"></s>"; if ($auj >= 0 && $auj <= 100) echo "<u style=\"left:$auj%\"></u>"; ?><i class="<?= $proj ? 'b-projet' : 'b-' . CLASSES_STATUT[$t['statut']] ?>" style="left:<?= $x ?>%;width:<?= $w ?>%"><?php if (!$proj && $t['avancement'] < 100 && $t['avancement'] > 0) echo '<b style="width:' . $t['avancement'] . '%"></b>'; ?></i></div></a><?php endforeach ?></div></div>
<?php if ($auj >= 0 && $auj <= 100) echo '<p class="note">Le trait vertical marque la date du jour.</p>';
}

// ---------------------------------------------------------------- Équipes, comptes, notifications
function page_equipes(): void {
    $l = lignes("SELECT e.*, (SELECT COUNT(*) FROM projet p WHERE p.id_equipe=e.id_equipe AND p.statut<>'Terminé') ouverts, (SELECT COUNT(*) FROM projet p WHERE p.id_equipe=e.id_equipe) projets, (SELECT COALESCE(SUM(budget),0) FROM projet p WHERE p.id_equipe=e.id_equipe) budget,
        " . SQL_GENS . " membres, COUNT(DISTINCT m.id_utilisateur) nb, COALESCE(MAX(m.id_utilisateur=?),0) dedans
        FROM equipe e LEFT JOIN appartenir m ON m.id_equipe=e.id_equipe LEFT JOIN utilisateur u ON u.id_utilisateur=m.id_utilisateur GROUP BY e.id_equipe ORDER BY e.nom", [mon_id()]);
    entete('Équipes', pluriel(count($l), 'équipe'), lien_modale(url('equipe_form'), ic('plus') . 'Nouvelle équipe', 'btn principal')); ?>
<div class="grille g-equipes"><?php foreach ($l as $x): ?><section class="bloc equipe"><h2><a href="<?= e(url('equipe', ['id' => $x['id_equipe']])) ?>"><?= e($x['nom']) ?></a></h2><p><?= e($x['description'] ?: 'Aucune description.') ?></p><div><?= avatars($x['membres'], 6) ?><small><?= pluriel((int) $x['nb'], 'membre') ?></small></div>
<dl><div><dt>Projets ouverts</dt><dd><?= $x['ouverts'] ?> sur <?= $x['projets'] ?></dd></div><div><dt>Budget total</dt><dd><?= montant_court($x['budget']) ?> FCFA</dd></div></dl>
<footer><a class="btn" href="<?= e(url('equipe', ['id' => $x['id_equipe']])) ?>">Ouvrir<?= ic('chevron-right') ?></a><?= $x['dedans'] ? bouton_action('equipe_quitter', ['id_equipe' => $x['id_equipe']], ic('door-open') . 'Quitter', 'btn', 'Quitter l\'équipe ' . $x['nom'] . ' ?') : bouton_action('equipe_rejoindre', ['id_equipe' => $x['id_equipe']], ic('user-plus') . 'Rejoindre', 'btn') ?></footer></section><?php endforeach ?></div><?php }
function page_equipe_form(): void {
    $id = (int) ($_GET['id'] ?? 0); $q = $id ? equipe_geree($id) : ['nom' => '', 'description' => ''];
    entete($id ? 'Modifier l\'équipe' : 'Nouvelle équipe', $id ? '' : 'Vous en serez le premier membre.'); ?>
<form method="post" class="feuille"><?= champ_jeton($id ? 'equipe_modifier' : 'equipe_creer', $id ? ['id_equipe' => $id] : []) . champ('nom', 'Nom', '<input id="f-nom" name="nom" minlength="3" maxlength="100" required value="' . e($q['nom']) . '">') . champ('description', 'Description', '<textarea id="f-description" name="description" rows="3" maxlength="1000">' . e($q['description']) . '</textarea>') ?>
<footer><a class="btn" data-fermer href="<?= e($id ? url('equipe', ['id' => $id]) : url('equipes')) ?>">Annuler</a><button class="btn principal"><?= $id ? 'Enregistrer' : 'Créer l\'équipe' ?></button></footer></form><?php }

function page_equipe(): void {
    $id = (int) ($_GET['id'] ?? 0); $q = equipe_visible($id);
    [$f, $a] = filtre_projets();
    $gens = lignes("SELECT u.*, m.date_adhesion, (SELECT COUNT(*) FROM participer pa JOIN projet p ON p.id_projet=pa.id_projet WHERE pa.id_utilisateur=u.id_utilisateur AND p.id_equipe=m.id_equipe) projets,
        (SELECT COUNT(*) FROM assigner x JOIN tache t ON t.id_tache=x.id_tache JOIN projet p ON p.id_projet=t.id_projet WHERE x.id_utilisateur=u.id_utilisateur AND p.id_equipe=m.id_equipe AND t.statut<>'Terminé') ouvertes
        FROM appartenir m JOIN utilisateur u ON u.id_utilisateur=m.id_utilisateur WHERE m.id_equipe=? ORDER BY u.nom, u.prenom", [$id]);
    $projets = lignes("SELECT p.*, COALESCE(AVG(t.avancement),0) avancement FROM projet p LEFT JOIN tache t ON t.id_projet=p.id_projet WHERE p.id_equipe=? AND $f GROUP BY p.id_projet ORDER BY p.statut='Terminé', p.date_fin_prevue", array_merge([$id], $a));
    $total = (int) valeur('SELECT COUNT(*) FROM projet WHERE id_equipe=?', [$id]);
    $act = ($q['dedans'] ? bouton_action('equipe_quitter', ['id_equipe' => $id], ic('door-open') . 'Quitter', 'btn', 'Quitter l\'équipe ' . $q['nom'] . ' ?') : bouton_action('equipe_rejoindre', ['id_equipe' => $id], ic('user-plus') . 'Rejoindre', 'btn'))
        . ($q['gestion'] ? lien_modale(url('equipe_form', ['id' => $id]), ic('pencil') . 'Modifier') : '');
    echo '<p class="fil-ariane"><a href="' . e(url('equipes')) . '">Équipes</a></p>';
    entete($q['nom'], e($q['description'] ?: 'Aucune description.'), $act); ?>
<div class="grille g-2-1 colonnes2"><div><section class="bloc"><header><h2>Membres</h2><span><?= count($gens) ?></span></header><ul class="gens"><?php foreach ($gens as $g): $n = $g['prenom'] . ' ' . $g['nom']; ?><li><?= avatar($n, (int) $g['id_utilisateur']) ?><span class="titre"><b><?= e($n) ?></b><small><?= e($g['role']) ?>, <?= pluriel((int) $g['projets'], 'projet') ?>, <?= pluriel((int) $g['ouvertes'], 'tâche ouverte', 'tâches ouvertes') ?></small></span>
<?php if ((int) $g['id_utilisateur'] === (int) $q['id_createur']) echo '<small>Créateur</small>'; if ($q['gestion']) echo bouton_action('equipe_retirer_membre', ['id_equipe' => $id, 'id_utilisateur' => $g['id_utilisateur']], ic('user-minus') . '<span class="sr">Retirer ' . e($n) . '</span>', 'btn-icone', "Retirer $n de l'équipe ?"); ?></li><?php endforeach ?></ul>
<?php if ($q['gestion'] && $libres = lignes('SELECT id_utilisateur, prenom, nom, role FROM utilisateur WHERE actif=1 AND id_utilisateur NOT IN (SELECT id_utilisateur FROM appartenir WHERE id_equipe=?) ORDER BY nom', [$id])): $o = ''; foreach ($libres as $u) $o .= '<option value="' . $u['id_utilisateur'] . '">' . e($u['prenom'] . ' ' . $u['nom'] . ' (' . $u['role'] . ')') . '</option>'; ?>
<form method="post" class="ligne-form"><?= champ_jeton('equipe_ajouter_membre', ['id_equipe' => $id]) . champ('id_utilisateur', 'Ajouter une personne', '<select id="f-id_utilisateur" name="id_utilisateur">' . $o . '</select>') ?><button class="btn"><?= ic('user-plus') ?>Ajouter</button></form><?php endif ?></section></div>
<div><section class="bloc"><header><h2>Projets</h2><span><?= $total ?></span></header><?= $projets ? '' : vide('folder-kanban', $total ? 'Aucun projet visible' : 'Aucun projet', $total ? 'Vous ne participez pas aux projets de cette équipe.' : 'Les projets de l\'équipe apparaîtront ici.') ?>
<ul class="rangs"><?php foreach ($projets as $p): ?><li><a href="<?= e(url('projet', ['id' => $p['id_projet']])) ?>"><span class="titre"><b><?= e($p['titre']) ?></b><small><?= round($p['avancement']) ?> % avancé, fin le <?= date_fr($p['date_fin_prevue']) ?></small></span><?= statut($p['statut']) ?></a></li><?php endforeach ?></ul></section>
<section class="bloc"><dl class="props"><div><dt>Créée par</dt><dd><?= e($q['createur']) ?></dd></div><div><dt>Date de création</dt><dd><?= date_fr($q['date_creation']) ?></dd></div></dl></section></div></div><?php }

function page_utilisateurs(): void {
    if (!est_admin()) throw new ErreurMetier('Page réservée aux administrateurs.');
    $l = lignes("SELECT u.*, (SELECT COUNT(*) FROM participer p WHERE p.id_utilisateur=u.id_utilisateur) projets, (SELECT COUNT(*) FROM assigner a JOIN tache t ON t.id_tache=a.id_tache WHERE a.id_utilisateur=u.id_utilisateur AND t.statut<>'Terminé') ouvertes FROM utilisateur u ORDER BY u.actif DESC, u.nom, u.prenom");
    entete('Utilisateurs', pluriel(count(array_filter($l, function ($u) { return $u['actif']; })), 'compte actif', 'comptes actifs'), lien_modale(url('utilisateur_form'), ic('user-plus') . 'Nouveau compte', 'btn principal')); ?>
<div class="outils"><label class="cherche"><?= ic('search') ?><input type="search" placeholder="Filtrer la liste" aria-label="Filtrer la liste" data-filtre="#liste-comptes"></label></div>
<section class="bloc sans-marge"><div class="defile"><table id="liste-comptes"><thead><tr><th>Nom</th><th>Rôle</th><th>Téléphone</th><th class="num">Projets</th><th class="num">Tâches</th><th>Inscription</th><th><span class="sr">Actions</span></th></tr></thead><tbody data-lignes>
<?php foreach ($l as $u): $n = $u['prenom'] . ' ' . $u['nom']; ?><tr class="<?= $u['actif'] ? '' : 'inactif' ?>"><td><span class="personne"><?= avatar($n, (int) $u['id_utilisateur']) ?><span><b><?= e($n) ?></b><small><?= e($u['email']) ?></small></span></span></td><td class="entier"><?= e($u['role']) ?><?= $u['actif'] ? '' : '<small>Compte désactivé</small>' ?></td><td class="entier"><?= e($u['telephone'] ?? 'Non renseigné') ?></td><td class="num"><?= $u['projets'] ?></td><td class="num"><?= $u['ouvertes'] ?></td><td class="entier"><?= date_fr($u['date_inscription']) ?></td>
<td><?= lien_modale(url('utilisateur_form', ['id' => $u['id_utilisateur']]), ic('pencil') . '<span class="sr">Modifier ' . e($n) . '</span>', 'btn-icone') ?></td></tr><?php endforeach ?></tbody></table></div></section><?php }
function page_utilisateur_form(): void {
    if (!est_admin()) throw new ErreurMetier('Page réservée aux administrateurs.');
    $id = (int) ($_GET['id'] ?? 0);
    $u = $id ? ligne('SELECT * FROM utilisateur WHERE id_utilisateur=?', [$id]) : ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '', 'role' => 'Membre', 'actif' => 1];
    if (!$u) throw new ErreurMetier('Ce compte n\'existe pas.');
    entete($id ? 'Modifier le compte' : 'Nouveau compte', $id ? e($u['prenom'] . ' ' . $u['nom']) . ', inscription le ' . date_fr($u['date_inscription']) : ''); ?>
<form method="post" class="feuille"><?= champ_jeton($id ? 'utilisateur_modifier' : 'utilisateur_creer', $id ? ['id_utilisateur' => $id] : []) ?><div class="cote"><?= champ('prenom', 'Prénom', '<input id="f-prenom" name="prenom" minlength="2" maxlength="80" required value="' . e($u['prenom']) . '">') . champ('nom', 'Nom', '<input id="f-nom" name="nom" minlength="2" maxlength="80" required value="' . e($u['nom']) . '">') ?></div>
<?= champ('email', 'Adresse email', '<input id="f-email" type="email" name="email" maxlength="150" required autocomplete="off" value="' . e($u['email']) . '">') . champ('telephone', 'Téléphone (facultatif)', '<input id="f-telephone" type="tel" name="telephone" maxlength="20" placeholder="+221 77 000 00 00" value="' . e($u['telephone']) . '">') ?>
<?php if ($id !== mon_id() || !$id) echo champ('role', 'Rôle sur la plateforme', '<select id="f-role" name="role">' . options(ROLES, $u['role']) . '</select>', $id ? 'Un chef d\'un projet non terminé ne peut pas redevenir Membre.' : ''); ?>
<?= champ('mot_de_passe', $id ? 'Nouveau mot de passe (facultatif)' : 'Mot de passe provisoire', '<input id="f-mot_de_passe" type="password" name="mot_de_passe" minlength="8" maxlength="72" ' . ($id ? '' : 'required ') . 'autocomplete="new-password">', $id ? 'Laissez vide pour garder le mot de passe actuel.' : 'Au moins 8 caractères, avec une lettre et un chiffre.') ?>
<?php if ($id && $id !== mon_id()): ?><label class="interrupteur"><input type="checkbox" name="actif" value="1"<?= $u['actif'] ? ' checked' : '' ?>><i></i><span><b>Compte actif</b><small>Un compte désactivé ne peut plus se connecter. Son historique est conservé.</small></span></label><?php endif ?>
<footer><a class="btn" data-fermer href="<?= e(url('utilisateurs')) ?>">Annuler</a><button class="btn principal"><?= $id ? 'Enregistrer' : 'Créer le compte' ?></button></footer></form><?php }

function page_profil(): void {
    $u = moi(); entete('Mon profil', e($u['prenom'] . ' ' . $u['nom'] . ', ' . $u['role'])); ?>
<section class="bloc"><form method="post" class="feuille"><?= champ_jeton('profil_enregistrer') ?><div class="cote deux-parts"><div class="feuille"><h2>Coordonnées</h2>
<?= champ('email', 'Adresse email', '<input id="f-email" type="email" value="' . e($u['email']) . '" disabled>', 'Un administrateur gère les adresses email.') . champ('telephone', 'Téléphone', '<input id="f-telephone" type="tel" name="telephone" maxlength="20" value="' . e($u['telephone']) . '" placeholder="+221 77 000 00 00">') ?>
</div><div class="feuille"><h2>Changer le mot de passe</h2><?= champ('actuel', 'Mot de passe actuel', '<input id="f-actuel" type="password" name="actuel" autocomplete="current-password">') . champ('nouveau', 'Nouveau mot de passe', '<input id="f-nouveau" type="password" name="nouveau" maxlength="72" autocomplete="new-password">', 'Laissez vide pour garder le mot de passe actuel.') ?></div></div>
<footer><button class="btn principal">Enregistrer</button></footer></form></section>
<?php if (est_admin() && config()['demo']) echo '<section class="bloc zone-danger"><div><h2>Données d\'essai</h2><p>Remet la base dans son état de départ. Tout ce qui a été saisi depuis est effacé.</p></div>' . bouton_action('donnees_essai', [], ic('rotate-ccw') . 'Réinitialiser', 'btn danger', 'Effacer toutes les données saisies et remettre les données d\'essai ? Cette action est définitive.') . '</section>'; }

function page_notifications(): void {
    $l = lignes('SELECT * FROM notification WHERE id_utilisateur=? ORDER BY date_heure DESC, id_notification DESC LIMIT 100', [mon_id()]);
    $n = count(array_filter($l, function ($x) { return $x['statut'] === 'Non lu'; }));
    $ic = ['Nouvelle tâche' => 'list-checks', 'Changement de statut' => 'arrow-right-left', 'Nouveau commentaire' => 'message-square', 'Nouveau document' => 'file-text'];
    entete('Notifications', $n ? pluriel($n, 'non lue', 'non lues') : 'Tout est lu', $n ? bouton_action('notifications_lues', [], ic('check') . 'Tout marquer comme lu') : ''); ?>
<section class="bloc"><?= $l ? '' : vide('bell', 'Aucune notification', 'Vous serez prévenu des nouvelles tâches, commentaires et documents.') ?><ul class="notifs"><?php foreach ($l as $x): $cible = cible_notification($x); ?><li class="<?= $x['statut'] === 'Non lu' ? 'neuf' : '' ?>"><?= $cible ? '<a href="' . e($cible) . '">' : '<div>' ?><span class="puce"><?= ic($ic[$x['type']]) ?></span><span class="titre"><b><?= e(str_replace(' -> ', ' vers ', $x['message'])) ?></b><small><?= e($x['type']) ?></small></span><time><?= il_y_a($x['date_heure']) ?></time><?= $x['statut'] === 'Non lu' ? '<span class="point"><span class="sr">Non lue</span></span>' : '' ?><?= $cible ? '</a>' : '</div>' ?></li><?php endforeach ?></ul></section><?php }

// Le message contient le titre de la tâche ou le nom du document : on retrouve la page à ouvrir.
function cible_notification(array $x): string {
    [$f, $a] = filtre_projets();
    if ($x['type'] === 'Nouveau document') {
        $d = ligne("SELECT d.id_tache, d.id_projet FROM document d LEFT JOIN tache t ON t.id_tache=d.id_tache JOIN projet p ON p.id_projet=COALESCE(d.id_projet,t.id_projet) WHERE $f AND CONCAT('Nouveau document : ', d.nom_fichier)=? ORDER BY d.id_document DESC LIMIT 1", array_merge($a, [$x['message']]));
        return !$d ? '' : ($d['id_tache'] ? url('tache', ['id' => $d['id_tache'], 'lu' => $x['id_notification']]) : url('projet', ['id' => $d['id_projet'], 'vue' => 'documents', 'lu' => $x['id_notification']]));
    }
    $id = valeur("SELECT t.id_tache FROM tache t JOIN projet p ON p.id_projet=t.id_projet WHERE $f AND INSTR(?, t.titre)>0 ORDER BY CHAR_LENGTH(t.titre) DESC, t.id_tache DESC LIMIT 1", array_merge($a, [$x['message']]));
    return $id ? url('tache', ['id' => $id, 'lu' => $x['id_notification']]) : '';
}

// ---------------------------------------------------------------- Rapport à l'écran et en PDF (voir rapport_pdf.php)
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

function page_rapport(): void {
    $id = (int) ($_GET['id'] ?? 0); $p = projet_visible($id);
    ['taches' => $ts, 'docs' => $docs, 'chefs' => $chefs, 'membres' => $membres, 'resume' => $resume, 'attention' => $attention] = donnees_rapport($p);
    echo '<p class="fil-ariane"><a href="' . e(url('projets')) . '">Projets</a>' . ic('chevron-right') . '<a href="' . e(url('projet', ['id' => $id])) . '">' . e($p['titre']) . '</a></p>';
    entete('Rapport du projet', '', '<button type="button" class="btn" data-imprimer>' . ic('printer') . 'Imprimer</button><a class="btn principal" data-natif href="' . e(url('rapport_pdf', ['id' => $id])) . '">' . ic('download') . 'Télécharger le PDF</a>'); ?>
<article class="bloc rapport"><p class="rapport-date">DIT Projets, rapport du <?= date_fr(date('Y-m-d')) ?></p><h2><?= e($p['titre']) ?></h2><?= $p['description'] ? '<p>' . nl2br(e($p['description'])) . '</p>' : '' ?>
<dl class="fiche-projet"><div><dt>Statut</dt><dd><?= statut($p['statut']) ?></dd></div><div><dt>Équipe</dt><dd><?= e($p['equipe']) ?></dd></div><div><dt>Période</dt><dd><?= date_fr($p['date_debut']) ?> au <?= date_fr($p['date_fin_prevue']) ?></dd></div><div><dt>Budget</dt><dd><?= montant($p['budget']) ?></dd></div><div><dt>Chefs de projet</dt><dd><?= e($chefs) ?></dd></div><div><dt>Membres</dt><dd><?= e($membres ?: 'Aucun') ?></dd></div></dl>
<h3>Avancement</h3><?php graphe_avancement([$p]) ?>
<p class="texte"><?= e($resume) ?></p>
<?php if ($attention): ?><h3>Points d'attention</h3><ul class="points"><?php foreach ($attention as [$t, $x]) echo '<li><b>' . e($t) . '</b>' . e($x) . '</li>'; ?></ul><?php endif ?>
<?php if ($ts): ?><h3>Tâches</h3><div class="defile"><table><thead><tr><th>Tâche</th><th>Assignée à</th><th>Période</th><th>Priorité</th><th>Statut</th><th class="num">Avancement</th></tr></thead><tbody><?php foreach ($ts as $t) echo '<tr><td><b>' . e($t['titre']) . '</b></td><td>' . e($t['noms'] ?? 'Backlog') . '</td><td class="entier">' . date_courte($t['date_debut_prevue']) . ' au ' . date_courte($t['date_fin_prevue']) . '</td><td>' . e($t['priorite']) . '</td><td>' . statut($t['statut']) . '</td><td class="num">' . $t['avancement'] . ' %</td></tr>'; ?></tbody></table></div><?php endif ?>
<?php if ($docs): ?><h3>Documents</h3><ul class="points"><?php foreach ($docs as $d) echo '<li>' . e($d['nom_fichier']) . ', ' . taille((int) $d['taille_ko']) . ', ' . e($d['auteur'] ?? 'compte supprimé') . ', ' . date_fr($d['date_upload']) . '</li>'; ?></ul><?php endif ?></article><?php }

// Recherche globale (Ctrl+K) : projets, tâches et documents visibles par la personne.
function recherche_json(): void {
    $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
    if (mb_strlen($q) < 2) repondre_json([]);
    [$f, $a] = filtre_projets();
    $m = '%' . addcslashes($q, '%_\\') . '%';
    $r = [];
    foreach (lignes("SELECT p.id_projet id, p.titre, e.nom sous FROM projet p JOIN equipe e ON e.id_equipe=p.id_equipe WHERE $f AND p.titre LIKE ? ORDER BY p.titre LIMIT 5", array_merge($a, [$m])) as $x) $r[] = ['type' => 'Projet', 'icone' => ic('folder-kanban'), 'titre' => $x['titre'], 'sous' => $x['sous'], 'url' => url('projet', ['id' => $x['id']])];
    foreach (lignes("SELECT t.id_tache id, t.titre, p.titre sous FROM tache t JOIN projet p ON p.id_projet=t.id_projet WHERE $f AND (t.titre LIKE ? OR t.description LIKE ?) ORDER BY t.titre LIMIT 7", array_merge($a, [$m, $m])) as $x) $r[] = ['type' => 'Tâche', 'icone' => ic('list-checks'), 'titre' => $x['titre'], 'sous' => $x['sous'], 'url' => url('tache', ['id' => $x['id']])];
    foreach (lignes('SELECT id_equipe id, nom titre FROM equipe WHERE nom LIKE ? ORDER BY nom LIMIT 3', [$m]) as $x) $r[] = ['type' => 'Équipe', 'icone' => ic('users'), 'titre' => $x['titre'], 'sous' => '', 'url' => url('equipe', ['id' => $x['id']])];
    foreach (lignes("SELECT p.id_projet id, d.nom_fichier titre, p.titre sous FROM document d LEFT JOIN tache t ON t.id_tache=d.id_tache JOIN projet p ON p.id_projet=COALESCE(d.id_projet,t.id_projet) WHERE $f AND d.nom_fichier LIKE ? LIMIT 4", array_merge($a, [$m])) as $x) $r[] = ['type' => 'Document', 'icone' => ic('file-text'), 'titre' => $x['titre'], 'sous' => $x['sous'], 'url' => url('projet', ['id' => $x['id'], 'vue' => 'documents'])];
    repondre_json($r);
}
