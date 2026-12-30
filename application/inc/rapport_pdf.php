<?php
// Contenu des rapports PDF : un projet, tous les projets visibles, bilan par membre. Uniquement les données de la plateforme, sans texte généré. La mise en page est dans pdf.php.
const SQL_TACHES_RAPPORT = "SELECT t.*, p.titre projet, (SELECT GROUP_CONCAT(CONCAT(u.prenom,' ',u.nom) ORDER BY u.nom SEPARATOR ';;') FROM assigner x JOIN utilisateur u ON u.id_utilisateur=x.id_utilisateur WHERE x.id_tache=t.id_tache) noms,
    (SELECT DATE(MAX(z.date_heure)) FROM activite z WHERE z.id_tache=t.id_tache AND z.type='Mise à jour du statut' AND z.contenu LIKE '%-> Terminé') fini_le,
    (SELECT DATE(MAX(z.date_heure)) FROM activite z WHERE z.id_tache=t.id_tache AND z.type='Mise à jour du statut' AND z.contenu LIKE '%-> Bloqué') bloque_le,
    (SELECT z.contenu FROM activite z WHERE z.id_tache=t.id_tache AND z.contenu LIKE 'Bloqué : %' ORDER BY z.id_activite DESC LIMIT 1) motif
    FROM tache t JOIN projet p ON p.id_projet=t.id_projet WHERE ";

function taches_rapport(array $ids): array { return $ids ? lignes(SQL_TACHES_RAPPORT . 't.id_projet IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY t.date_fin_prevue, t.id_tache', $ids) : []; }
function noms(?string $brut, int $max = 3): string { return $brut ? enumerer(explode(';;', $brut), $max) : ''; }
function auteur_rapport(): string { return moi()['prenom'] . ' ' . moi()['nom'] . ', ' . ['Admin' => 'administrateur', 'Chef de projet' => 'chef de projet', 'Membre' => 'membre'][moi()['role']]; }
function perimetre(string $statut = ''): string { return (est_admin() ? 'Tous les projets de la plateforme' : 'Projets auxquels participe ' . moi()['prenom'] . ' ' . moi()['nom']) . ($statut ? ', au statut « ' . $statut . ' »' : ''); }
function a_debloquer(array $ts): array { return array_values(array_filter($ts, function ($t) { return en_retard($t) || $t['statut'] === 'Bloqué'; })); }


// ---- Parties communes aux rapports ----
function chiffres_taches(array $ts): array {
    $c = array_count_values(array_column($ts, 'statut')) + array_fill_keys(STATUTS_TACHE, 0); $r = count(array_filter($ts, 'en_retard'));
    return ['Tâches' => (string) count($ts), 'Terminées' => (string) $c['Terminé'], 'En cours' => (string) $c['En cours'], 'Bloquées' => (string) $c['Bloqué'], 'À faire' => (string) $c['À faire'], 'En retard' => $r ? [(string) $r, RapportPdf::ROUGE] : '0'];
}
function a_temps(array $ts): array { $d = array_filter($ts, function ($t) { return $t['statut'] === 'Terminé' && $t['fini_le']; }); return $d ? ['Finies à temps' => count(array_filter($d, function ($t) { return $t['fini_le'] <= $t['date_fin_prevue']; })) . ' sur ' . count($d)] : []; }
function tableau_retards(RapportPdf $f, array $pb, int $max, bool $projet): void { // tâches en retard ou bloquées, avec le motif saisi par l'équipe
    if (!$pb) return;
    $f->section('Retards et blocages');
    $f->tableau('tâches en retard ou bloquées', array_merge([['Tâche', $projet ? 36 : 46, 'L']], $projet ? [['Projet', 29, 'L']] : [], [['Responsables', $projet ? 31 : 38, 'L'], ['Fin prévue', 20, 'L'], ['Retard', 14, 'C'], ['Motif du blocage', $projet ? 36 : 48, 'L']]), array_map(function ($t) use ($projet) {
        $m = trim((string) preg_replace('/^Bloqué : /u', '', (string) $t['motif'])); $m = mb_strtoupper(mb_substr($m, 0, 1)) . mb_substr($m, 1); $j = -ecart_jours($t['date_fin_prevue']);
        return array_merge([resserrer($t['titre'], 90)], $projet ? [resserrer($t['projet'], 80)] : [], [noms($t['noms']) ?: 'Non assignée', date_num($t['date_fin_prevue']), en_retard($t) ? ["$j\u{A0}j", RapportPdf::ROUGE] : '-', $t['statut'] === 'Bloqué' ? (resserrer($m, 140) ?: 'Non précisé') : '-']);
    }, $pb), $max);
}
function figure_equipe(RapportPdf $f, array $eq, int $max): void {
    $f->barres('tâches terminées (bleu) et restantes (gris) par personne' . (count($eq) > $max ? " ($max personnes sur " . count($eq) . ')' : ''), array_map(function ($m) { return [$m['nom'], (int) $m['finies'], $m['total'] - $m['finies'], $m['finies'] . ' sur ' . $m['total'] . ($m['retard'] ? ', ' . $m['retard'] . ' en retard' : ''), $m['retard'] ? RapportPdf::ROUGE : RapportPdf::NOIR]; }, array_slice($eq, 0, $max)), max(array_column($eq, 'total')));
}
function plus_charges(array $l): array { usort($l, function ($a, $b) { return [$b['total'], $a['nom']] <=> [$a['total'], $b['nom']]; }); return $l; }
function avec_taches(array $l): array { return array_values(array_filter($l, function ($m) { return $m['total'] > 0; })); }
function fin_courbe(array $ts, string $fin): string { return max($fin, max(array_column($ts, 'date_fin_prevue'))); }

function telecharger_rapport(int $id): void {
    $p = projet_visible($id); $ts = taches_rapport([$id]); $r = donnees_rapport($p); $eq = avec_taches(plus_charges(bilan_membres([$id]))); $auj = date('Y-m-d'); $actif = in_array($p['statut'], ['En cours', 'En pause'], true); $v = prevision($p);
    $actions = lignes("SELECT z.date_heure, z.type, z.contenu, t.titre, CONCAT(u.prenom,' ',u.nom) auteur FROM activite z JOIN tache t ON t.id_tache=z.id_tache LEFT JOIN utilisateur u ON u.id_utilisateur=z.id_utilisateur WHERE t.id_projet=? ORDER BY z.date_heure DESC, z.id_activite DESC", [$id]);
    $pdf = composer_rapport('Rapport d\'avancement, ' . $p['titre'], function (RapportPdf $f, int $max, float $h) use ($p, $ts, $r, $eq, $auj, $actif, $v, $actions) {
        $fiche = ['Description' => resserrer($p['description'], $max > 10 ? 700 : 300) ?: 'Non renseignée', 'Équipe' => $p['equipe'], 'Chef de projet' => resserrer($r['chefs'], 160) ?: 'Non désigné', 'Membres' => resserrer($r['membres'], $max > 10 ? 400 : 160) ?: 'Aucun', 'Période prévue' => 'Du ' . date_longue($p['date_debut']) . ' au ' . date_longue($p['date_fin_prevue'])];
        if ($v['fin']) $fiche['Fin estimée'] = date_longue($v['fin']);
        $f->entete_rapport('Rapport d\'avancement', 'Projet «' . "\u{A0}" . resserrer($p['titre'], 150) . "\u{A0}»", $fiche + ['Budget' => montant($p['budget']), 'Statut, priorité' => $p['statut'] . ', priorité ' . mb_strtolower($p['priorite']), 'Établi par' => auteur_rapport()]);
        $f->section('Avancement'); $f->chiffres('chiffres du projet', chiffres_taches($ts) + a_temps($ts) + ['Avancement' => round($p['avancement']) . ' %'] + ($actif ? ['Durée écoulée' => round(temps_ecoule($p)) . ' %'] : []));
        if (count($ts) > 1 && $p['statut'] !== 'En planification') $f->courbe('tâches prévues et tâches terminées', $ts, min($p['date_debut'], min(array_column($ts, 'date_debut_prevue'))), fin_courbe($ts, max($p['date_fin_prevue'], $actif ? $auj : '')), $h);
        if ($ts) { $f->section('Tâches'); $f->tableau('liste des tâches', [['Tâche', 40, 'L'], ['Responsables', 32, 'L'], ['Priorité', 16, 'L'], ['Début', 20, 'L'], ['Fin prévue', 20, 'L'], ['État', 16, 'L'], ['Avancement', 22, 'R']], array_map(function ($t) { return [resserrer($t['titre'], 90), noms($t['noms']) ?: 'Non assignée', $t['priorite'], date_num($t['date_debut_prevue']), en_retard($t) ? [date_num($t['date_fin_prevue']), RapportPdf::ROUGE] : date_num($t['date_fin_prevue']), $t['statut'], $t['avancement'] . ' %']; }, $ts), $max); }
        tableau_retards($f, a_debloquer($ts), min($max, 10), false);
        if (count($eq) > 1) { $f->section('Répartition des tâches'); figure_equipe($f, $eq, min($max, 10)); }
        if ($r['docs']) { $f->section('Documents'); $f->tableau('documents du projet', [['Fichier', 76, 'L'], ['Type', 22, 'L'], ['Ajouté par', 44, 'L'], ['Date', 24, 'L']], array_map(function ($d) { return [resserrer($d['nom_fichier'], 90), $d['type'], $d['auteur'] ?: 'Compte supprimé', date_num($d['date_upload'])]; }, array_reverse($r['docs'])), min($max, 6)); }
        if ($actions) { $f->section('Activités'); $f->tableau('dernières activités sur les tâches', [['Date', 20, 'L'], ['Auteur', 31, 'L'], ['Tâche', 38, 'L'], ['Type', 28, 'L'], ['Contenu', 49, 'L']], array_map(function ($m) { return [date_num($m['date_heure']), $m['auteur'] ?: 'Compte supprimé', resserrer($m['titre'], 60), $m['type'] === 'Mise à jour du statut' ? 'Statut' : $m['type'], resserrer(str_replace(['Statut : ', ' -> '], ['', ', puis '], $m['contenu']), 200)]; }, $actions), min($max, 12)); }
    });
    envoyer_fichier('Rapport ' . nom_fichier_sur($p['titre']) . '.pdf', $pdf);
}

// Tous les projets visibles, ou ceux qui ont le statut choisi. Le détail d'un projet est dans son propre rapport.
function telecharger_rapports(string $statut): void {
    $statut = in_array($statut, STATUTS_PROJET, true) ? $statut : ''; $l = projets_rapport($statut); $auj = date('Y-m-d');
    if (!$l) throw new ErreurMetier('Aucun projet à mettre dans le rapport.');
    $ids = array_map('intval', array_column($l, 'id_projet')); $ts = taches_rapport($ids); $eq = avec_taches(plus_charges(bilan_membres($ids)));
    $chefs = array_column(lignes("SELECT pa.id_projet, GROUP_CONCAT(CONCAT(u.prenom,' ',u.nom) ORDER BY u.nom SEPARATOR ';;') c FROM participer pa JOIN utilisateur u ON u.id_utilisateur=pa.id_utilisateur WHERE pa.role_dans_projet='Chef' GROUP BY pa.id_projet"), 'c', 'id_projet');
    $rang = ['risque' => 0, 'surveiller' => 1, 'ok' => 2, '' => 3]; $actifs = array_values(array_filter($l, function ($p) { return in_array($p['statut'], ['En cours', 'En pause'], true); })); usort($actifs, function ($a, $b) use ($rang) { return $rang[prevision($a)['niveau']] <=> $rang[prevision($b)['niveau']]; });
    $pdf = composer_rapport('Rapport d\'activité des projets', function (RapportPdf $f, int $max, float $h) use ($l, $ts, $eq, $chefs, $actifs, $statut, $auj) {
        $f->entete_rapport('Rapport d\'activité des projets', 'Situation au ' . date_longue($auj), ['Projets concernés' => perimetre($statut), 'Budget total' => montant(array_sum(array_column($l, 'budget'))), 'Établi par' => auteur_rapport()]);
        $c = array_count_values(array_column($l, 'statut')); $f->section('Chiffres clés'); $f->chiffres('nombre de projets par statut', ['Projets' => (string) count($l), 'En planification' => (string) ($c['En planification'] ?? 0), 'En cours' => (string) ($c['En cours'] ?? 0), 'En pause' => (string) ($c['En pause'] ?? 0), 'Terminés' => (string) ($c['Terminé'] ?? 0)]);
        $f->chiffres('nombre de tâches par état', chiffres_taches($ts) + a_temps($ts));
        $f->section('État des projets'); $f->tableau('situation de chaque projet', [['Projet', 33, 'L'], ['Équipe', 28, 'L'], ['Chef de projet', 28, 'L'], ['Statut', 21, 'L'], ['Fin prévue', 20, 'L'], ['Tâches', 14, 'R'], ['Avancement', 22, 'R']], array_map(function ($p) use ($chefs, $auj) { return [resserrer($p['titre'], 90), $p['equipe'], noms($chefs[$p['id_projet']] ?? '', 2) ?: 'Non désigné', $p['statut'], $p['statut'] !== 'Terminé' && $p['date_fin_prevue'] < $auj ? [date_num($p['date_fin_prevue']), RapportPdf::ROUGE] : date_num($p['date_fin_prevue']), $p['finies'] . ' sur ' . $p['nb'], round($p['avancement']) . ' %']; }, $l), $max);
        if ($actifs) $f->barres('avancement (barre bleue) et durée écoulée (trait noir) des projets actifs', array_map(function ($p) { $v = prevision($p); return [$p['titre'], round($p['avancement']), 100 - round($p['avancement']), $v['texte'], $v['niveau'] === 'risque' ? RapportPdf::ROUGE : RapportPdf::NOIR, temps_ecoule($p)]; }, array_slice($actifs, 0, min($max, 12))), 100, 50, 46);
        if (count($ts) > 1) $f->courbe('tâches prévues et tâches terminées, tous projets du rapport', $ts, min(array_column($ts, 'date_debut_prevue')), fin_courbe($ts, ''), $h);
        $b = array_values(array_filter($l, function ($p) { return $p['budget'] > 0; })); usort($b, function ($x, $y) { return $y['budget'] <=> $x['budget']; }); $b = array_slice($b, 0, min($max, 10));
        if (count($b) > 1) $f->barres('budget par projet', array_map(function ($p) { return [$p['titre'], (float) $p['budget'], 0, montant($p['budget'])]; }, $b), (float) $b[0]['budget'], 50, 36);
        tableau_retards($f, a_debloquer($ts), min($max, 12), true);
        if (count($eq) > 1) { $f->section('Répartition des tâches'); figure_equipe($f, $eq, min($max, 10)); }
        $suite = array_values(array_filter($ts, function ($t) use ($auj) { return !in_array($t['statut'], ['Terminé', 'Bloqué'], true) && $t['date_fin_prevue'] >= $auj; }));
        if ($suite) { $f->section('Prochaines échéances'); $f->tableau('tâches ouvertes, par date de fin', [['Fin prévue', 23, 'L'], ['Tâche', 52, 'L'], ['Projet', 47, 'L'], ['Responsables', 44, 'L']], array_map(function ($t) { return [date_num($t['date_fin_prevue']), resserrer($t['titre'], 90), resserrer($t['projet'], 80), noms($t['noms'], 2) ?: 'Non assignée']; }, $suite), min($max, 10)); }
    });
    envoyer_fichier('Rapport des projets' . ($statut ? ' ' . mb_strtolower($statut) : '') . ' ' . $auj . '.pdf', $pdf);
}

function telecharger_membres(int $projet): void {
    $p = $projet ? projet_visible($projet) : null; $tous = plus_charges(bilan_membres($p ? [$projet] : []));
    if (!$tous) throw new ErreurMetier('Aucune personne à mettre dans le bilan.');
    $ts = taches_rapport($p ? [$projet] : array_map('intval', array_column(projets_rapport(), 'id_projet'))); $eq = avec_taches($tous);
    $ouvertes = []; foreach ($tous as $m) foreach ($ts as $t) if ($t['statut'] !== 'Terminé' && in_array($m['nom'], explode(';;', (string) $t['noms']), true)) $ouvertes[] = [$m['nom'], resserrer($t['titre'], 90), resserrer($t['projet'], 80), en_retard($t) ? [date_num($t['date_fin_prevue']), RapportPdf::ROUGE] : date_num($t['date_fin_prevue']), $t['statut'], $t['avancement'] . ' %'];
    $pdf = composer_rapport('Bilan par membre', function (RapportPdf $f, int $max, float $h) use ($p, $tous, $ts, $eq, $ouvertes) {
        $f->entete_rapport('Bilan par membre', 'Situation au ' . date_longue(date('Y-m-d')), ['Projets concernés' => $p ? $p['titre'] : perimetre(), 'Établi par' => auteur_rapport()]);
        $f->section('Chiffres clés'); $f->chiffres('nombre de tâches par état', ['Personnes' => (string) count($tous)] + chiffres_taches($ts) + ['Non assignées' => (string) count(array_filter($ts, function ($t) { return !$t['noms']; }))]);
        if ($eq) { $f->section('Répartition des tâches'); figure_equipe($f, $eq, min($max, 14)); }
        $f->section('Détail par personne'); $f->tableau('tâches de chaque personne', [['Personne', 39, 'L'], ['Rôle', 26, 'L'], ['Projets', 15, 'R'], ['Terminées', 19, 'R'], ['En cours', 18, 'R'], ['Bloquées', 17, 'R'], ['À faire', 14, 'R'], ['En retard', 18, 'R']], array_map(function ($m) { return [$m['nom'], $m['role'], $m['projets'], $m['finies'], $m['cours'], $m['bloquees'], $m['afaire'], $m['retard'] ? [$m['retard'], RapportPdf::ROUGE] : '0']; }, $tous), $max);
        if ($ouvertes) { $f->section('Tâches ouvertes'); $f->tableau('tâches ouvertes de chaque personne', [['Personne', 36, 'L'], ['Tâche', 41, 'L'], ['Projet', 31, 'L'], ['Fin prévue', 20, 'L'], ['État', 16, 'L'], ['Avancement', 22, 'R']], $ouvertes, $max); }
        tableau_retards($f, a_debloquer($ts), min($max, 12), !$p);
    });
    envoyer_fichier('Bilan par membre' . ($p ? ' ' . nom_fichier_sur($p['titre']) : '') . ' ' . date('Y-m-d') . '.pdf', $pdf);
}
