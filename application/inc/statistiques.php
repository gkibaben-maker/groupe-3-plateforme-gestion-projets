<?php
const PERIODES = [30 => '30 jours', 90 => '3 mois', 180 => '6 mois'];

function page_statistiques(): void {
    [$f, $a] = filtre_projets();
    $equipes = lignes("SELECT DISTINCT e.id_equipe, e.nom FROM equipe e JOIN projet p ON p.id_equipe=e.id_equipe WHERE $f ORDER BY e.nom", $a);
    $j = isset(PERIODES[(int) ($_GET['jours'] ?? 0)]) ? (int) $_GET['jours'] : 90;
    $eq = in_array((int) ($_GET['equipe'] ?? 0), array_map('intval', array_column($equipes, 'id_equipe')), true) ? (int) $_GET['equipe'] : 0;
    if ($eq) { $f .= ' AND p.id_equipe=?'; $a[] = $eq; }
    $taches = lignes("SELECT t.*, (SELECT DATE(MAX(x.date_heure)) FROM activite x WHERE x.id_tache=t.id_tache AND x.type='Mise à jour du statut' AND x.contenu LIKE '%-> Terminé') fini_le FROM tache t JOIN projet p ON p.id_projet=t.id_projet WHERE $f", $a);
    $projets = lignes("SELECT p.*, e.nom equipe, COALESCE(AVG(t.avancement),0) avancement FROM projet p JOIN equipe e ON e.id_equipe=p.id_equipe LEFT JOIN tache t ON t.id_projet=p.id_projet WHERE $f GROUP BY p.id_projet, e.nom ORDER BY p.date_fin_prevue", $a);
    $actifs = array_filter($projets, function ($p) { return in_array($p['statut'], ['En cours', 'En pause'], true); });
    $par = array_count_values(array_column($taches, 'statut')) + array_fill_keys(STATUTS_TACHE, 0);
    $finies = array_filter($taches, function ($t) { return $t['statut'] === 'Terminé'; });
    $datees = array_filter($finies, function ($t) { return $t['fini_le']; });
    $temps = count(array_filter($datees, function ($t) { return $t['fini_le'] <= $t['date_fin_prevue']; }));
    $retard = count(array_filter($taches, 'en_retard'));
    $n = count($taches);
    entete('Statistiques', e($eq ? array_column($equipes, 'nom', 'id_equipe')[$eq] : (est_admin() ? 'Tous les projets' : 'Vos projets'))); ?>
<form class="outils filtres" data-auto><input type="hidden" name="page" value="statistiques"><nav class="onglets" aria-label="Période"><?php foreach (PERIODES as $k => $nom) echo '<a href="' . e(url('statistiques', ['jours' => $k] + ($eq ? ['equipe' => $eq] : []))) . '"' . ($k === $j ? ' aria-current="true"' : '') . ">$nom</a>"; ?></nav><input type="hidden" name="jours" value="<?= $j ?>">
<label>Équipe <select name="equipe"><option value="">Toutes</option><?php foreach ($equipes as $x) echo '<option value="' . $x['id_equipe'] . '"' . ($eq === (int) $x['id_equipe'] ? ' selected' : '') . '>' . e($x['nom']) . '</option>'; ?></select></label><noscript><button class="btn">Appliquer</button></noscript></form>
<dl class="indicateurs"><?= indicateur('Tâches terminées', ($n ? round(100 * count($finies) / $n) : 0) . "\u{A0}%", count($finies) . ' sur ' . $n) . indicateur('Terminées à temps', count($datees) ? round(100 * $temps / count($datees)) . "\u{A0}%" : 'Aucune', $temps . ' sur ' . count($datees) . ' datées')
    . indicateur('En retard aujourd\'hui', $retard, pluriel($n - count($finies), 'tâche ouverte', 'tâches ouvertes'), $retard ? 'mal' : '') . indicateur('Budget des projets ouverts', montant_court(array_sum(array_map(function ($p) { return $p['statut'] === 'Terminé' ? 0 : $p['budget']; }, $projets))), 'FCFA alloués') ?></dl>
<div class="grille g-2-1"><section class="bloc"><header><h2>Tâches terminées face au prévu</h2></header><?php graphe_cumul($taches, $j) ?></section>
<section class="bloc"><header><h2>Répartition des tâches</h2></header><?php graphe_anneau($par, $n) ?></section></div>
<div class="grille g-2"><section class="bloc"><header><h2>Avancement et temps écoulé</h2></header><?php graphe_avancement($actifs) ?></section>
<section class="bloc"><header><h2>Charge par personne</h2></header><?php graphe_charge($f, $a) ?></section></div>
<div class="grille g-2"><section class="bloc"><header><h2>Actions par semaine</h2></header><?php graphe_semaines($f, $a, $j) ?></section>
<section class="bloc"><header><h2>Budget par projet</h2></header><?php graphe_budget($projets) ?></section></div><?php }

function donnees(array $tetes, array $lignes): void {
    echo '<details class="donnees"><summary>Voir les données</summary><div class="defile"><table><thead><tr>';
    foreach ($tetes as $k => $t) echo '<th' . ($k ? ' class="num"' : '') . '>' . e($t) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($lignes as $l) { echo '<tr>'; foreach (array_values($l) as $k => $v) echo '<td' . ($k ? ' class="num"' : '') . '>' . e($v) . '</td>'; echo '</tr>'; }
    echo '</tbody></table></div></details>';
}

// Deux courbes cumulées : ce qui devait être terminé à chaque date, et ce qui l'a été.
function graphe_cumul(array $taches, int $jours): void {
    $pas = $jours > 90 ? 7 : ($jours > 30 ? 3 : 1); $pts = [];
    for ($k = $jours; $k > -$pas; $k -= $pas) {
        $d = date('Y-m-d', strtotime('-' . max(0, $k) . ' days'));
        $pts[] = ['d' => date_courte($d), 'prevu' => count(array_filter($taches, function ($t) use ($d) { return $t['date_fin_prevue'] <= $d; })), 'fait' => count(array_filter($taches, function ($t) use ($d) { return $t['fini_le'] && $t['statut'] === 'Terminé' && $t['fini_le'] <= $d; }))];
        if ($k <= 0) break;
    }
    if (!$taches) { echo vide('chart-column', 'Aucune donnée', 'Les courbes apparaîtront avec les premières tâches.'); return; }
    $f = end($pts); $ec = $f['prevu'] - $f['fait'];
    echo '<p class="constat">' . ($ec > 0 ? pluriel($ec, 'tâche terminée', 'tâches terminées') . ' de moins que prévu à ce jour.' : ($ec < 0 ? pluriel(-$ec, 'tâche terminée', 'tâches terminées') . ' de plus que prévu à ce jour.' : 'Le rythme suit le planning à ce jour.')) . '</p>';
    echo '<ul class="legende"><li><i class="t-prevu"></i>Prévu</li><li><i class="t-fait"></i>Terminé</li></ul><div class="courbe" role="img" aria-label="Courbes cumulées des tâches prévues et terminées" data-points="' . e(json_encode($pts, JSON_UNESCAPED_UNICODE)) . '"></div>';
    donnees(['Date', 'Prévu', 'Terminé'], $pts);
}
function graphe_anneau(array $par, int $n): void {
    if (!$n) { echo vide('chart-column', 'Aucune tâche'); return; }
    $r = 54; $c = 2 * M_PI * $r; $x = 0; $jeu = 3;
    echo '<div class="anneau"><svg viewBox="0 0 140 140" role="img" aria-label="Répartition des tâches par statut">';
    foreach (['Terminé', 'En cours', 'Bloqué', 'À faire'] as $s) if ($par[$s]) { $l = $c * $par[$s] / $n; echo '<circle class="f-' . CLASSES_STATUT[$s] . '" cx="70" cy="70" r="' . $r . '" fill="none" stroke-width="18" stroke-dasharray="' . round(max(1, $l - ($par[$s] < $n ? $jeu : 0)), 2) . ' ' . round($c, 2) . '" stroke-dashoffset="' . round(-$x, 2) . '" transform="rotate(-90 70 70)" data-bulle="' . e("$s\n" . pluriel($par[$s], 'tâche') . ', ' . round(100 * $par[$s] / $n) . ' %') . '"/>'; $x += $l; }
    echo '<text x="70" y="72" text-anchor="middle" class="gros">' . $n . '</text><text x="70" y="88" text-anchor="middle">' . ($n > 1 ? 'tâches' : 'tâche') . '</text></svg><ul>';
    foreach (['Terminé', 'En cours', 'Bloqué', 'À faire'] as $s) echo '<li>' . statut($s) . '<b>' . $par[$s] . '</b><small>' . round(100 * $par[$s] / $n) . ' %</small></li>';
    echo '</ul></div>';
}
// Barre : avancement réel. Trait : part du temps déjà écoulée. La barre doit dépasser le trait.
function graphe_avancement(array $projets): void {
    if (!$projets) { echo vide('target', 'Aucun projet actif', 'Démarrez un projet pour suivre son avancement.'); return; }
    echo '<ul class="legende"><li><i class="b-fini"></i>Avancement</li><li><i class="t-trait"></i>Temps écoulé</li></ul><ul class="barres">';
    $l = [];
    foreach ($projets as $p) {
        $av = (int) round($p['avancement']); $duree = max(1, (strtotime($p['date_fin_prevue']) - strtotime($p['date_debut'])) / 86400);
        $tps = (int) round(min(100, max(0, -100 * ecart_jours($p['date_debut']) / $duree))); $v = prevision($p);
        $l[] = [$p['titre'], "$av %", "$tps %", $v['fin'] ? date_fr($v['fin']) : ''];
        echo '<li data-bulle="' . e($p['titre'] . "\nAvancement : $av %\nTemps écoulé : $tps %" . ($v['fin'] ? "\nFin estimée : " . date_fr($v['fin']) : '')) . '"><a href="' . e(url('projet', ['id' => $p['id_projet']])) . '">' . e($p['titre']) . '</a><span class="ecart ' . CLASSES_PREVISION[$v['niveau']] . '">' . $v['texte'] . '</span><div class="piste"><i class="b-fini" style="width:' . $av . '%"></i><u style="left:' . $tps . '%"></u></div></li>';
    }
    echo '</ul>'; donnees(['Projet', 'Avancement', 'Temps écoulé', 'Fin estimée'], $l);
}
function graphe_charge(string $f, array $a): void {
    $l = lignes("SELECT CONCAT(u.prenom,' ',u.nom) nom, SUM(t.date_fin_prevue>=CURDATE()) ok, SUM(t.date_fin_prevue<CURDATE()) retard FROM assigner x JOIN tache t ON t.id_tache=x.id_tache JOIN projet p ON p.id_projet=t.id_projet JOIN utilisateur u ON u.id_utilisateur=x.id_utilisateur WHERE $f AND t.statut<>'Terminé' GROUP BY u.id_utilisateur, u.prenom, u.nom ORDER BY COUNT(*) DESC, u.nom LIMIT 10", $a);
    if (!$l) { echo vide('users', 'Aucune tâche ouverte assignée'); return; }
    $m = max(array_map(function ($x) { return $x['ok'] + $x['retard']; }, $l));
    echo '<ul class="legende"><li><i class="b-petrole"></i>Dans les temps</li><li><i class="b-bloque"></i>En retard</li></ul><ul class="barres simples">';
    foreach ($l as $x) echo '<li data-bulle="' . e($x['nom'] . "\nDans les temps : {$x['ok']}\nEn retard : {$x['retard']}") . '"><span>' . e($x['nom']) . '</span><div class="piste nue">' . ($x['ok'] ? '<i class="b-petrole" style="width:' . round(90 * $x['ok'] / $m, 1) . '%"></i>' : '') . ($x['retard'] ? '<i class="b-bloque" style="width:' . round(90 * $x['retard'] / $m, 1) . '%"></i>' : '') . '<b>' . ($x['ok'] + $x['retard']) . '</b></div></li>';
    echo '</ul>'; donnees(['Personne', 'Dans les temps', 'En retard'], $l);
}
function graphe_semaines(string $f, array $a, int $jours): void {
    $nb = (int) ceil($jours / 7);
    $r = array_column(lignes("SELECT FLOOR(DATEDIFF(CURDATE(), a.date_heure)/7) s, COUNT(*) n FROM activite a JOIN tache t ON t.id_tache=a.id_tache JOIN projet p ON p.id_projet=t.id_projet WHERE $f AND a.date_heure >= CURDATE() - INTERVAL " . ($nb * 7 - 1) . " DAY GROUP BY s", $a), 'n', 's');
    if (!$r) { echo vide('history', 'Aucune action sur la période'); return; }
    $m = max($r); $l = [];
    echo '<p class="constat">' . pluriel(array_sum($r), 'action enregistrée', 'actions enregistrées') . ' en ' . PERIODES[$jours] . '.</p><div class="colonnes">';
    for ($k = $nb - 1; $k >= 0; $k--) { $v = (int) ($r[$k] ?? 0); $d = date_courte(date('Y-m-d', strtotime('-' . ($k * 7 + 6) . ' days'))); $l[] = ["Semaine du $d", $v];
        echo '<div data-bulle="' . e("Semaine du $d\n" . pluriel($v, 'action')) . '"><i class="b-petrole" style="height:' . ($v ? max(3, round(100 * $v / $m)) : 0) . '%">' . ($v === (int) $m ? "<b>$v</b>" : '') . '</i>' . (($k === $nb - 1 || $k === 0 || $k === intdiv($nb, 2)) ? "<em>$d</em>" : '') . '</div>'; }
    echo '</div>'; donnees(['Semaine', 'Actions'], $l);
}
function graphe_budget(array $projets): void {
    if (!$projets) { echo vide('wallet', 'Aucun projet'); return; }
    usort($projets, function ($x, $y) { return $y['budget'] <=> $x['budget']; });
    $m = max(1, (float) $projets[0]['budget']);
    echo '<p class="constat">' . montant(array_sum(array_column($projets, 'budget'))) . ' au total.</p><ul class="barres simples">';
    foreach (array_slice($projets, 0, 8) as $p) echo '<li data-bulle="' . e($p['titre'] . "\n" . montant($p['budget']) . "\n" . $p['equipe']) . '"><span>' . e($p['titre']) . '</span><div class="piste nue"><i class="b-petrole" style="width:' . round(82 * $p['budget'] / $m, 1) . '%"></i><b>' . montant_court($p['budget']) . '</b></div></li>';
    echo '</ul>'; donnees(['Projet', 'Budget (FCFA)'], array_map(function ($p) { return [$p['titre'], nombre($p['budget'])]; }, $projets));
}
