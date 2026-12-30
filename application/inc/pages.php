<?php
function page_connexion(): void { ?>
<main class="carte etroite"><h1>Gestion des projets</h1><p>Connecte-toi pour suivre tes projets et tes tâches.</p>
<form method="post" class="pile"><?= champ_jeton('connexion') ?>
<label>Email <input type="email" name="email" required autofocus></label>
<label>Mot de passe <input type="password" name="mot_de_passe" required></label>
<button>Se connecter</button></form>
<?php if (config()['demo']): ?><p class="note">Comptes d'essai, mot de passe <code>Projet2026</code> :<br>
<code>awa.diop@example.org</code> (Admin)<br><code>moussa.ndiaye@example.org</code> (Chef de projet)<br><code>mariama.ba@example.org</code> (Membre)</p><?php endif ?>
</main><?php }

// Condition SQL : l'admin voit tout, les autres voient les projets auxquels ils participent.
function filtre_projets(): array {
    if (est_admin()) return ['1=1', []];
    return ['p.id_projet IN (SELECT id_projet FROM participer WHERE id_utilisateur=?)', [moi()['id_utilisateur']]];
}

function page_accueil(): void {
    [$f, $a] = filtre_projets();
    $c = ligne("SELECT COUNT(DISTINCT p.id_projet) projets, COALESCE(SUM(t.statut<>'Terminé'),0) ouvertes, COALESCE(SUM(t.statut='Bloqué'),0) bloquees,
        COALESCE(SUM(t.statut<>'Terminé' AND t.date_fin_prevue<CURDATE()),0) retard FROM projet p LEFT JOIN tache t ON t.id_projet=p.id_projet WHERE $f", $a);
    $miennes = lignes("SELECT t.*, p.titre projet FROM tache t JOIN projet p ON p.id_projet=t.id_projet JOIN assigner ta ON ta.id_tache=t.id_tache
        WHERE ta.id_utilisateur=? AND t.statut<>'Terminé' ORDER BY t.date_fin_prevue", [moi()['id_utilisateur']]);
    $retards = lignes("SELECT t.*, p.titre projet, DATEDIFF(CURDATE(), t.date_fin_prevue) jours FROM tache t JOIN projet p ON p.id_projet=t.id_projet
        WHERE $f AND t.statut<>'Terminé' AND t.date_fin_prevue<CURDATE() ORDER BY jours DESC", $a);
    $act = lignes("SELECT a.*, t.titre tache, CONCAT(u.prenom,' ',u.nom) auteur FROM activite a JOIN tache t ON t.id_tache=a.id_tache JOIN projet p ON p.id_projet=t.id_projet
        LEFT JOIN utilisateur u ON u.id_utilisateur=a.id_utilisateur WHERE $f ORDER BY a.date_heure DESC, a.id_activite DESC LIMIT 6", $a); ?>
<h1>Bonjour <?= e(moi()['prenom']) ?></h1>
<dl class="chiffres"><div><dt>Projets</dt><dd><?= $c['projets'] ?></dd></div><div><dt>Tâches ouvertes</dt><dd><?= $c['ouvertes'] ?></dd></div>
<div><dt>Tâches bloquées</dt><dd><?= $c['bloquees'] ?></dd></div><div class="alerte"><dt>Tâches en retard</dt><dd><?= $c['retard'] ?></dd></div></dl>
<div class="deux"><section class="carte"><h2>Mes tâches</h2><?php if (!$miennes) echo '<p class="vide">Aucune tâche ouverte ne t\'est assignée.</p>'; ?>
<ul class="liste"><?php foreach ($miennes as $t): ?><li><a href="<?= e(url('tache', ['id' => $t['id_tache']])) ?>"><?= e($t['titre']) ?></a> <?= badge($t['statut']) ?><small><?= e($t['projet']) ?>, fin prévue le <?= date_fr($t['date_fin_prevue']) ?></small></li><?php endforeach ?></ul></section>
<section class="carte"><h2>En retard</h2><?php if (!$retards) echo '<p class="vide">Aucun retard.</p>'; ?>
<ul class="liste"><?php foreach ($retards as $t): ?><li><a href="<?= e(url('tache', ['id' => $t['id_tache']])) ?>"><?= e($t['titre']) ?></a> <b class="retard"><?= $t['jours'] ?> j de retard</b><small><?= e($t['projet']) ?></small></li><?php endforeach ?></ul></section></div>
<section class="carte"><h2>Activité récente</h2><?php liste_activites($act, true) ?></section><?php }

function liste_activites(array $act, bool $avecTache = false): void {
    if (!$act) { echo '<p class="vide">Aucune activité.</p>'; return; }
    echo '<ul class="liste">';
    foreach ($act as $a) {
        echo '<li>' . nl2br(e($a['contenu'])) . '<small>' . e($a['auteur'] ?? 'Utilisateur supprimé') . ', ' . date_fr($a['date_heure'], true) . ', ' . e($a['type']);
        if ($avecTache) echo ', <a href="' . e(url('tache', ['id' => $a['id_tache']])) . '">' . e($a['tache']) . '</a>';
        echo '</small></li>';
    }
    echo '</ul>';
}

function page_projets(): void {
    [$f, $a] = filtre_projets();
    $s = in_array($_GET['statut'] ?? '', STATUTS_PROJET, true) ? $_GET['statut'] : '';
    if ($s) { $f .= ' AND p.statut=?'; $a[] = $s; }
    $l = lignes("SELECT p.*, e.nom equipe, COUNT(t.id_tache) nb, COALESCE(AVG(t.avancement),0) avancement FROM projet p JOIN equipe e ON e.id_equipe=p.id_equipe
        LEFT JOIN tache t ON t.id_projet=p.id_projet WHERE $f GROUP BY p.id_projet, e.nom ORDER BY p.date_fin_prevue", $a); ?>
<header class="titre"><h1>Projets</h1><?php if (moi()['role'] !== 'Membre'): ?><a class="bouton" href="<?= e(url('projet_form')) ?>">Nouveau projet</a><?php endif ?></header>
<form class="filtre"><input type="hidden" name="page" value="projets"><label>Statut <select name="statut" onchange="this.form.submit()"><option value="">Tous</option><?= options(STATUTS_PROJET, $s) ?></select></label></form>
<div class="carte defile"><table><thead><tr><th>Projet</th><th>Équipe</th><th>Statut</th><th>Priorité</th><th class="num">Budget (FCFA)</th><th>Fin prévue</th><th>Avancement</th></tr></thead><tbody>
<?php foreach ($l as $p): ?><tr><td><a href="<?= e(url('projet', ['id' => $p['id_projet']])) ?>"><?= e($p['titre']) ?></a><small><?= $p['nb'] ?> tâche<?= $p['nb'] > 1 ? 's' : '' ?></small></td><td><?= e($p['equipe']) ?></td><td><?= badge($p['statut']) ?></td><td><?= badge($p['priorite']) ?></td>
<td class="num"><?= number_format((float) $p['budget'], 0, ',', ' ') ?></td><td class="<?= en_retard($p) ? 'retard' : '' ?>"><?= date_fr($p['date_fin_prevue']) ?></td><td><?= barre($p['avancement']) ?></td></tr><?php endforeach ?>
</tbody></table><?php if (!$l) echo '<p class="vide">Aucun projet à afficher.</p>'; ?></div><?php }

function page_projet_form(): void {
    $id = (int) ($_GET['id'] ?? 0);
    $p = $id ? projet_gere($id) : ['titre' => '', 'description' => '', 'budget' => '0', 'date_debut' => date('Y-m-d'), 'date_fin_prevue' => date('Y-m-d', strtotime('+3 months')), 'statut' => 'En planification', 'priorite' => 'Moyenne'];
    if (!$id && moi()['role'] === 'Membre') throw new ErreurMetier('Seuls les chefs de projet et les administrateurs créent des projets.');
    $eq = est_admin() ? lignes('SELECT id_equipe, nom FROM equipe ORDER BY nom') : lignes('SELECT e.id_equipe, e.nom FROM equipe e JOIN appartenir m ON m.id_equipe=e.id_equipe WHERE m.id_utilisateur=? ORDER BY e.nom', [moi()['id_utilisateur']]); ?>
<h1><?= $id ? 'Modifier le projet' : 'Nouveau projet' ?></h1>
<form method="post" class="carte pile moyen"><?= champ_jeton('projet_enregistrer') ?><input type="hidden" name="id_projet" value="<?= $id ?>">
<label>Titre <input name="titre" maxlength="150" required value="<?= e($p['titre']) ?>"></label>
<label>Description <textarea name="description" rows="4"><?= e($p['description']) ?></textarea></label>
<?php if (!$id): ?><label>Équipe <select name="id_equipe" required><?php foreach ($eq as $x) echo '<option value="' . $x['id_equipe'] . '">' . e($x['nom']) . '</option>' ?></select></label><?php endif ?>
<label>Budget en FCFA <input type="number" name="budget" min="0" step="0.01" required value="<?= e($p['budget']) ?>"></label>
<div class="deux"><label>Début <input type="date" name="date_debut" required value="<?= e($p['date_debut']) ?>"></label><label>Fin prévue <input type="date" name="date_fin_prevue" required value="<?= e($p['date_fin_prevue']) ?>"></label>
<label>Statut <select name="statut"><?= options(STATUTS_PROJET, $p['statut']) ?></select></label><label>Priorité <select name="priorite"><?= options(PRIORITES, $p['priorite']) ?></select></label></div>
<div><button>Enregistrer</button> <a href="<?= e($id ? url('projet', ['id' => $id]) : url('projets')) ?>">Annuler</a></div></form><?php }

function page_projet(): void {
    $id = (int) ($_GET['id'] ?? 0);
    $p = projet_visible($id);
    $taches = lignes("SELECT t.*, GROUP_CONCAT(CONCAT(u.prenom,' ',u.nom) ORDER BY u.nom SEPARATOR ', ') assignes FROM tache t LEFT JOIN assigner ta ON ta.id_tache=t.id_tache
        LEFT JOIN utilisateur u ON u.id_utilisateur=ta.id_utilisateur WHERE t.id_projet=? GROUP BY t.id_tache ORDER BY t.date_fin_prevue", [$id]);
    $gens = lignes('SELECT u.id_utilisateur, u.prenom, u.nom, pu.role_dans_projet FROM participer pu JOIN utilisateur u ON u.id_utilisateur=pu.id_utilisateur WHERE pu.id_projet=? ORDER BY pu.role_dans_projet, u.nom', [$id]);
    $libres = $p['gestion'] ? lignes('SELECT u.id_utilisateur, u.prenom, u.nom FROM appartenir m JOIN utilisateur u ON u.id_utilisateur=m.id_utilisateur WHERE m.id_equipe=? AND u.id_utilisateur NOT IN (SELECT id_utilisateur FROM participer WHERE id_projet=?) ORDER BY u.nom', [$p['id_equipe'], $id]) : [];
    $docs = lignes("SELECT d.*, t.titre tache, CONCAT(u.prenom,' ',u.nom) auteur FROM document d LEFT JOIN tache t ON t.id_tache=d.id_tache LEFT JOIN utilisateur u ON u.id_utilisateur=d.id_utilisateur WHERE d.id_projet=? OR t.id_projet=? ORDER BY d.date_upload DESC", [$id, $id]); ?>
<header class="titre"><h1><?= e($p['titre']) ?></h1><?php if ($p['gestion']): ?><a class="bouton" href="<?= e(url('tache_form', ['projet' => $id])) ?>">Nouvelle tâche</a><a href="<?= e(url('projet_form', ['id' => $id])) ?>">Modifier</a><?php endif ?></header>
<p><?= badge($p['statut']) ?> <?= badge($p['priorite']) ?> <?= e($p['equipe']) ?>, du <?= date_fr($p['date_debut']) ?> au <?= date_fr($p['date_fin_prevue']) ?>, budget <?= number_format((float) $p['budget'], 0, ',', ' ') ?> FCFA</p>
<?php if ($p['description']) echo '<p>' . nl2br(e($p['description'])) . '</p>'; ?>
<div class="kanban"><?php foreach (STATUTS_TACHE as $s): $col = array_filter($taches, function ($t) use ($s) { return $t['statut'] === $s; }); ?>
<section><h2><?= e($s) ?> <span><?= count($col) ?></span></h2><?php foreach ($col as $t): ?>
<a class="fiche" href="<?= e(url('tache', ['id' => $t['id_tache']])) ?>"><b><?= e($t['titre']) ?></b><?= badge($t['priorite']) ?><small class="<?= en_retard($t) ? 'retard' : '' ?>"><?= en_retard($t) ? 'En retard, fin prévue' : 'Fin prévue' ?> le <?= date_fr($t['date_fin_prevue']) ?></small><small><?= e($t['assignes'] ?? 'Personne (backlog)') ?></small><?= barre($t['avancement']) ?></a>
<?php endforeach ?></section><?php endforeach ?></div>
<div class="deux"><section class="carte"><h2>Participants</h2><ul class="liste"><?php foreach ($gens as $g): ?><li class="ligne"><span><?= e($g['prenom'] . ' ' . $g['nom']) ?><small><?= e($g['role_dans_projet']) ?></small></span>
<?php if ($p['gestion']): ?><form method="post" onsubmit="return confirm('Retirer cette personne du projet et de ses tâches ?')"><?= champ_jeton('participant_retirer') ?><input type="hidden" name="id_projet" value="<?= $id ?>"><input type="hidden" name="id_utilisateur" value="<?= $g['id_utilisateur'] ?>"><button class="lien">Retirer</button></form><?php endif ?></li><?php endforeach ?></ul>
<?php if ($libres): ?><form method="post" class="ligne"><?= champ_jeton('participant_ajouter') ?><input type="hidden" name="id_projet" value="<?= $id ?>">
<select name="id_utilisateur" aria-label="Personne"><?php foreach ($libres as $u) echo '<option value="' . $u['id_utilisateur'] . '">' . e($u['prenom'] . ' ' . $u['nom']) . '</option>' ?></select>
<select name="role_dans_projet" aria-label="Rôle"><option>Membre</option><option>Chef</option></select><button>Ajouter</button></form><?php endif ?></section>
<section class="carte"><h2>Documents</h2><?php liste_documents($docs); form_document('id_projet', $id) ?></section></div>
<?php if ($p['gestion']): ?><form method="post" onsubmit="return confirm('Supprimer ce projet, ses tâches et ses documents ? Cette action est définitive.')"><?= champ_jeton('projet_supprimer') ?><input type="hidden" name="id_projet" value="<?= $id ?>"><button class="danger">Supprimer le projet</button></form><?php endif;
}

function liste_documents(array $docs): void {
    if (!$docs) { echo '<p class="vide">Aucun document.</p>'; return; }
    echo '<ul class="liste">';
    foreach ($docs as $d) echo '<li><a href="' . e(url('telecharger', ['id' => $d['id_document']])) . '">' . e($d['nom_fichier']) . '</a><small>' . e($d['type']) . ', ' . number_format((float) $d['taille_ko'], 0, ',', ' ') . ' Ko, ' . e($d['auteur'] ?? 'Utilisateur supprimé') . ', ' . date_fr($d['date_upload']) . (!empty($d['tache']) ? ', tâche : ' . e($d['tache']) : '') . '</small></li>';
    echo '</ul>';
}
function form_document(string $champ, int $id): void { ?>
<form method="post" enctype="multipart/form-data" class="ligne"><?= champ_jeton('document_ajouter') ?><input type="hidden" name="<?= $champ ?>" value="<?= $id ?>"><input type="file" name="fichier" required aria-label="Fichier"><button>Déposer</button></form><?php }

function page_tache_form(): void {
    $id = (int) ($_GET['id'] ?? 0);
    $t = $id ? tache_visible($id) : ['titre' => '', 'description' => '', 'date_debut_prevue' => date('Y-m-d'), 'date_fin_prevue' => date('Y-m-d', strtotime('+2 weeks')), 'priorite' => 'Moyenne'];
    $idp = $id ? (int) $t['id_projet'] : (int) ($_GET['projet'] ?? 0);
    $p = projet_gere($idp);
    $gens = lignes('SELECT u.id_utilisateur, u.prenom, u.nom, ta.id_tache IS NOT NULL coche FROM participer pu JOIN utilisateur u ON u.id_utilisateur=pu.id_utilisateur LEFT JOIN assigner ta ON ta.id_utilisateur=u.id_utilisateur AND ta.id_tache=? WHERE pu.id_projet=? ORDER BY u.nom', [$id, $idp]); ?>
<h1><?= $id ? 'Modifier la tâche' : 'Nouvelle tâche' ?></h1><p>Projet : <?= e($p['titre']) ?></p>
<form method="post" class="carte pile moyen"><?= champ_jeton('tache_enregistrer') ?><input type="hidden" name="id_tache" value="<?= $id ?>"><input type="hidden" name="id_projet" value="<?= $idp ?>">
<label>Titre <input name="titre" maxlength="150" required value="<?= e($t['titre']) ?>"></label><label>Description <textarea name="description" rows="4"><?= e($t['description']) ?></textarea></label>
<div class="deux"><label>Début prévu <input type="date" name="date_debut_prevue" required value="<?= e($t['date_debut_prevue']) ?>"></label><label>Fin prévue <input type="date" name="date_fin_prevue" required value="<?= e($t['date_fin_prevue']) ?>"></label></div>
<label>Priorité <select name="priorite"><?= options(PRIORITES, $t['priorite']) ?></select></label>
<fieldset><legend>Assignée à</legend><?php foreach ($gens as $g): ?><label class="coche"><input type="checkbox" name="assignes[]" value="<?= $g['id_utilisateur'] ?>"<?= $g['coche'] ? ' checked' : '' ?>> <?= e($g['prenom'] . ' ' . $g['nom']) ?></label><?php endforeach ?><small>Sans personne cochée, la tâche va dans le backlog.</small></fieldset>
<div><button>Enregistrer</button> <a href="<?= e($id ? url('tache', ['id' => $id]) : url('projet', ['id' => $idp])) ?>">Annuler</a></div></form><?php }

function page_tache(): void {
    $id = (int) ($_GET['id'] ?? 0);
    $t = tache_visible($id);
    $p = $t['projet'];
    $gens = valeur("SELECT GROUP_CONCAT(CONCAT(u.prenom,' ',u.nom) ORDER BY u.nom SEPARATOR ', ') FROM assigner ta JOIN utilisateur u ON u.id_utilisateur=ta.id_utilisateur WHERE ta.id_tache=?", [$id]);
    $act = lignes("SELECT a.*, CONCAT(u.prenom,' ',u.nom) auteur FROM activite a LEFT JOIN utilisateur u ON u.id_utilisateur=a.id_utilisateur WHERE a.id_tache=? ORDER BY a.date_heure DESC, a.id_activite DESC", [$id]);
    $docs = lignes("SELECT d.*, CONCAT(u.prenom,' ',u.nom) auteur FROM document d LEFT JOIN utilisateur u ON u.id_utilisateur=d.id_utilisateur WHERE d.id_tache=? ORDER BY d.date_upload DESC", [$id]); ?>
<p><a href="<?= e(url('projet', ['id' => $p['id_projet']])) ?>"><?= e($p['titre']) ?></a></p>
<header class="titre"><h1><?= e($t['titre']) ?></h1><?php if ($p['gestion']): ?><a href="<?= e(url('tache_form', ['id' => $id])) ?>">Modifier</a><?php endif ?></header>
<p><?= badge($t['statut']) ?> <?= badge($t['priorite']) ?> du <?= date_fr($t['date_debut_prevue']) ?> au <?= date_fr($t['date_fin_prevue']) ?><?= en_retard($t) ? ' <b class="retard">En retard</b>' : '' ?><br>Assignée à : <?= e($gens ?: 'personne (backlog)') ?></p>
<?php if ($t['description']) echo '<p>' . nl2br(e($t['description'])) . '</p>'; ?>
<div class="deux"><section class="carte"><h2>Avancement</h2><form method="post" class="pile"><?= champ_jeton('tache_avancer') ?><input type="hidden" name="id_tache" value="<?= $id ?>">
<label>Statut <select name="statut"><?= options(STATUTS_TACHE, $t['statut']) ?></select></label><label>Pourcentage <input type="number" name="avancement" min="0" max="100" required value="<?= $t['avancement'] ?>"></label><button>Mettre à jour</button></form></section>
<section class="carte"><h2>Documents</h2><?php liste_documents($docs); form_document('id_tache', $id) ?></section></div>
<section class="carte"><h2>Commentaires et historique</h2><form method="post" class="pile"><?= champ_jeton('commenter') ?><input type="hidden" name="id_tache" value="<?= $id ?>"><label>Nouveau commentaire <textarea name="contenu" rows="2" maxlength="2000" required></textarea></label><div><button>Publier</button></div></form><?php liste_activites($act) ?></section>
<?php if ($p['gestion']): ?><form method="post" onsubmit="return confirm('Supprimer cette tâche et son historique ? Cette action est définitive.')"><?= champ_jeton('tache_supprimer') ?><input type="hidden" name="id_tache" value="<?= $id ?>"><button class="danger">Supprimer la tâche</button></form><?php endif;
}

function page_equipes(): void {
    $l = lignes("SELECT e.*, (SELECT COUNT(*) FROM projet p WHERE p.id_equipe=e.id_equipe) projets, GROUP_CONCAT(CONCAT(u.prenom,' ',u.nom) ORDER BY u.nom SEPARATOR ', ') membres, COALESCE(MAX(m.id_utilisateur=?),0) dedans
        FROM equipe e LEFT JOIN appartenir m ON m.id_equipe=e.id_equipe LEFT JOIN utilisateur u ON u.id_utilisateur=m.id_utilisateur GROUP BY e.id_equipe ORDER BY e.nom", [moi()['id_utilisateur']]); ?>
<h1>Équipes</h1><div class="deux"><?php foreach ($l as $x): ?><section class="carte"><h2><?= e($x['nom']) ?></h2><p><?= e($x['description']) ?></p><p><b>Membres :</b> <?= e($x['membres'] ?? 'aucun') ?><small><?= $x['projets'] ?> projet<?= $x['projets'] > 1 ? 's' : '' ?></small></p>
<?php if (!$x['dedans']): ?><form method="post"><?= champ_jeton('equipe_rejoindre') ?><input type="hidden" name="id_equipe" value="<?= $x['id_equipe'] ?>"><button>Rejoindre</button></form><?php endif ?></section><?php endforeach ?></div>
<form method="post" class="carte pile moyen"><h2>Créer une équipe</h2><?= champ_jeton('equipe_creer') ?><label>Nom <input name="nom" maxlength="100" required></label><label>Description <input name="description" maxlength="1000"></label><div><button>Créer</button></div></form><?php }

function page_utilisateurs(): void {
    if (!est_admin()) throw new ErreurMetier('Page réservée aux administrateurs.');
    $l = lignes('SELECT * FROM utilisateur ORDER BY nom, prenom'); ?>
<h1>Utilisateurs</h1><div class="carte defile"><table><thead><tr><th>Nom</th><th>Email</th><th>Téléphone</th><th>Inscription</th><th>Rôle</th></tr></thead><tbody>
<?php foreach ($l as $u): ?><tr><td><?= e($u['nom'] . ' ' . $u['prenom']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['telephone'] ?? '—') ?></td><td><?= date_fr($u['date_inscription']) ?></td><td>
<?php if ($u['id_utilisateur'] == moi()['id_utilisateur']) echo e($u['role']); else { ?><form method="post" class="ligne"><?= champ_jeton('utilisateur_role') ?><input type="hidden" name="id_utilisateur" value="<?= $u['id_utilisateur'] ?>"><select name="role" aria-label="Rôle"><?= options(ROLES, $u['role']) ?></select><button class="lien">Changer</button></form><?php } ?></td></tr><?php endforeach ?></tbody></table></div>
<form method="post" class="carte pile moyen"><h2>Ajouter un utilisateur</h2><?= champ_jeton('utilisateur_creer') ?><div class="deux"><label>Prénom <input name="prenom" maxlength="80" required></label><label>Nom <input name="nom" maxlength="80" required></label>
<label>Email <input type="email" name="email" maxlength="150" required></label><label>Téléphone <input name="telephone" maxlength="20"></label><label>Rôle <select name="role"><?= options(ROLES, 'Membre') ?></select></label><label>Mot de passe <input type="password" name="mot_de_passe" minlength="8" required autocomplete="new-password"></label></div><div><button>Ajouter</button></div></form><?php }

function page_notifications(): void {
    $l = lignes('SELECT * FROM notification WHERE id_utilisateur=? ORDER BY date_heure DESC, id_notification DESC LIMIT 100', [moi()['id_utilisateur']]); ?>
<header class="titre"><h1>Notifications</h1><?php if ($l): ?><form method="post"><?= champ_jeton('notifications_lues') ?><button>Tout marquer comme lu</button></form><?php endif ?></header>
<section class="carte"><?php if (!$l) echo '<p class="vide">Aucune notification.</p>'; ?><ul class="liste"><?php foreach ($l as $n): ?><li><?= $n['statut'] === 'Non lu' ? '<b>' . e($n['message']) . '</b> <span class="badge bleu">Non lu</span>' : e($n['message']) ?><small><?= e($n['type']) ?>, <?= date_fr($n['date_heure'], true) ?></small></li><?php endforeach ?></ul></section><?php }
