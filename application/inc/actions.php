<?php
// Chaque formulaire envoie une « action ». Les droits et les saisies sont vérifiés ici ;
// les triggers et les contraintes CHECK de la base appliquent les mêmes règles une seconde fois.
function traiter_action(string $action): void {
    $moi = mon_id();
    $s = new Saisie();

    switch ($action) {
    case 'projet_enregistrer':
        $id = entier('id_projet');
        $ancien = $id ? projet_gere($id) : null;
        if (!$id && !peut_creer_projet()) throw new ErreurMetier('Seuls les chefs de projet et les administrateurs créent des projets.');
        $titre = $s->texte('titre', 3, 150);
        $desc = $s->texte('description', 0, 5000);
        $budget = $s->montant('budget');
        [$d1, $d2] = $s->periode('date_debut', 'date_fin_prevue');
        $prio = $s->choix('priorite', PRIORITES);
        if ($ancien) {
            $s->verifier();
            $h = ligne("SELECT MIN(date_debut_prevue) a, MAX(date_fin_prevue) b FROM tache WHERE id_projet=?", [$id]);
            if ($h['a'] && $d1 > $h['a']) $s->erreur('date_debut', 'Une tâche commence le ' . date_fr($h['a']) . '. Le projet ne peut pas débuter après.');
            if ($h['b'] && $d2 < $h['b']) $s->erreur('date_fin_prevue', 'Une tâche se termine le ' . date_fr($h['b']) . '. Le projet ne peut pas finir avant.');
            $s->verifier();
            executer('UPDATE projet SET titre=?, description=?, budget=?, date_debut=?, date_fin_prevue=?, priorite=? WHERE id_projet=?', [$titre, $desc, $budget, $d1, $d2, $prio, $id]);
        } else {
            $eq = entier('id_equipe');
            if (!valeur('SELECT 1 FROM equipe WHERE id_equipe=?', [$eq]) || (!est_admin() && !valeur('SELECT 1 FROM appartenir WHERE id_equipe=? AND id_utilisateur=?', [$eq, $moi])))
                $s->erreur('id_equipe', 'Choisissez une équipe dont vous faites partie.');
            $s->verifier();
            bdd()->beginTransaction();
            executer('INSERT INTO projet (titre, description, budget, date_debut, date_fin_prevue, priorite, id_equipe) VALUES (?,?,?,?,?,?,?)', [$titre, $desc, $budget, $d1, $d2, $prio, $eq]);
            $id = (int) bdd()->lastInsertId();
            executer("INSERT INTO participer (id_projet, id_utilisateur, role_dans_projet) VALUES (?,?,'Chef')", [$id, $moi]);
            bdd()->commit();
        }
        message($ancien ? 'Projet modifié.' : 'Projet créé. Ajoutez maintenant ses participants et ses tâches.');
        aller('projet', ['id' => $id]);

    case 'projet_statut':
        $id = entier('id_projet');
        $p = projet_gere($id);
        $n = $s->choix('statut', SUITE_PROJET[$p['statut']]);
        $s->verifier();
        if ($n === 'Terminé') {
            $c = ligne("SELECT COUNT(*) n, COALESCE(SUM(statut<>'Terminé'),0) o FROM tache WHERE id_projet=?", [$id]);
            if (!$c['n']) throw new ErreurMetier('Un projet sans tâche ne peut pas être terminé.');
            if ($c['o']) throw new ErreurMetier('Il reste ' . pluriel((int) $c['o'], 'tâche ouverte', 'tâches ouvertes') . '. Terminez-les avant de clôturer le projet.');
        }
        executer('UPDATE projet SET statut=? WHERE id_projet=?', [$n, $id]);
        message("Le projet est maintenant « $n ».");
        aller('projet', ['id' => $id]);

    case 'projet_supprimer':
        $id = entier('id_projet');
        projet_gere($id);
        $docs = array_column(lignes('SELECT d.id_document FROM document d LEFT JOIN tache t ON t.id_tache=d.id_tache WHERE d.id_projet=? OR t.id_projet=?', [$id, $id]), 'id_document');
        executer('DELETE FROM projet WHERE id_projet=?', [$id]);
        effacer_fichiers($docs);
        message('Projet supprimé.');
        aller('projets');

    case 'participant_ajouter':
        $id = entier('id_projet');
        projet_gere($id);
        $u = ligne('SELECT * FROM utilisateur WHERE id_utilisateur=? AND actif=1', [entier('id_utilisateur')]);
        $role = $s->choix('role_dans_projet', ['Chef', 'Membre']);
        if (!$u) $s->erreur('id_utilisateur', 'Choisissez une personne.');
        elseif ($role === 'Chef' && $u['role'] === 'Membre') $s->erreur('role_dans_projet', $u['prenom'] . ' a le rôle Membre sur la plateforme et ne peut pas être chef.');
        $s->verifier();
        executer('INSERT INTO participer (id_projet, id_utilisateur, role_dans_projet) VALUES (?,?,?)', [$id, $u['id_utilisateur'], $role]);
        message($u['prenom'] . ' ' . $u['nom'] . ' participe au projet.');
        aller('projet', ['id' => $id, 'vue' => 'equipe']);

    case 'participant_role':
        $id = entier('id_projet');
        projet_gere($id);
        $role = $s->choix('role_dans_projet', ['Chef', 'Membre']);
        $s->verifier();
        executer('UPDATE participer SET role_dans_projet=? WHERE id_projet=? AND id_utilisateur=?', [$role, $id, entier('id_utilisateur')]);
        message('Rôle dans le projet modifié.');
        aller('projet', ['id' => $id, 'vue' => 'equipe']);

    case 'participant_retirer':
        $id = entier('id_projet');
        projet_gere($id);
        executer('DELETE FROM participer WHERE id_projet=? AND id_utilisateur=?', [$id, entier('id_utilisateur')]);
        message('Participant retiré du projet.');
        aller('projet', ['id' => $id, 'vue' => 'equipe']);

    case 'tache_enregistrer':
        $id = entier('id_tache');
        $idp = $id ? (int) tache_visible($id)['id_projet'] : entier('id_projet');
        $p = projet_gere($idp);
        $titre = $s->texte('titre', 3, 150);
        $desc = $s->texte('description', 0, 5000);
        [$d1, $d2] = $s->periode('date_debut_prevue', 'date_fin_prevue');
        $prio = $s->choix('priorite', PRIORITES);
        if ($d1 && $d1 < $p['date_debut']) $s->erreur('date_debut_prevue', 'Le projet commence le ' . date_fr($p['date_debut']) . '.');
        if ($d2 && $d2 > $p['date_fin_prevue']) $s->erreur('date_fin_prevue', 'Le projet se termine le ' . date_fr($p['date_fin_prevue']) . '.');
        $voulus = array_unique(array_map('intval', (array) ($_POST['assignes'] ?? [])));
        $s->verifier();
        bdd()->beginTransaction();
        if ($id) executer('UPDATE tache SET titre=?, description=?, date_debut_prevue=?, date_fin_prevue=?, priorite=? WHERE id_tache=?', [$titre, $desc, $d1, $d2, $prio, $id]);
        else {
            executer('INSERT INTO tache (titre, description, date_debut_prevue, date_fin_prevue, priorite, id_projet) VALUES (?,?,?,?,?,?)', [$titre, $desc, $d1, $d2, $prio, $idp]);
            $id = (int) bdd()->lastInsertId();
        }
        $actuels = array_map('intval', array_column(lignes('SELECT id_utilisateur FROM assigner WHERE id_tache=?', [$id]), 'id_utilisateur'));
        $plus = array_diff($voulus, $actuels); $moins = array_diff($actuels, $voulus);
        foreach ($plus as $u) executer('INSERT INTO assigner (id_tache, id_utilisateur) VALUES (?,?)', [$id, $u]);
        foreach ($moins as $u) executer('DELETE FROM assigner WHERE id_tache=? AND id_utilisateur=?', [$id, $u]);
        if ($actuels && ($plus || $moins)) {
            $noms = valeur("SELECT GROUP_CONCAT(CONCAT(u.prenom,' ',u.nom) ORDER BY u.nom SEPARATOR ', ') FROM assigner a JOIN utilisateur u ON u.id_utilisateur=a.id_utilisateur WHERE a.id_tache=?", [$id]);
            executer("INSERT INTO activite (type, contenu, id_tache, id_utilisateur) VALUES ('Réassignation',?,?,?)", ['Assignée à : ' . ($noms ?: 'personne (backlog)'), $id, $moi]);
        }
        bdd()->commit();
        message('Tâche enregistrée.');
        aller('tache', ['id' => $id]);

    case 'tache_avancer':
        $id = entier('id_tache');
        $t = tache_visible($id);
        if (!$t['projet']['gestion'] && !$t['assignee']) throw new ErreurMetier('Seules les personnes assignées et les chefs du projet font avancer cette tâche.');
        if ($t['projet']['statut'] !== 'En cours') throw new ErreurMetier('Le projet est « ' . $t['projet']['statut'] . ' ». Ses tâches avancent seulement quand il est En cours.');
        $n = $s->choix('statut', STATUTS_TACHE);
        $a = $n === 'Terminé' ? 100 : ($n === 'À faire' ? 0 : entier('avancement'));
        if ($a < 0 || $a > 100) $s->erreur('avancement', 'L\'avancement va de 0 à 100 %.');
        elseif ($a === 100 && $n !== 'Terminé') $s->erreur('avancement', 'À 100 %, choisissez le statut Terminé.');
        $motif = $n === 'Bloqué' && $t['statut'] !== 'Bloqué' ? $s->texte('motif', 5, 500) : null;
        if ($n !== 'À faire' && !valeur('SELECT 1 FROM assigner WHERE id_tache=? LIMIT 1', [$id])) $s->erreur('statut', 'Assignez la tâche à quelqu\'un avant de la démarrer.');
        $s->verifier();
        bdd()->beginTransaction();
        executer('UPDATE tache SET statut=?, avancement=? WHERE id_tache=?', [$n, $a, $id]);
        if ($motif) executer('INSERT INTO activite (contenu, id_tache, id_utilisateur) VALUES (?,?,?)', ['Bloqué : ' . $motif, $id, $moi]);
        bdd()->commit();
        message($n === $t['statut'] ? "Avancement : $a %." : "« {$t['titre']} » est maintenant « $n ».");
        if (($_POST['retour'] ?? '') === 'projet') aller('projet', ['id' => $t['id_projet']]);
        if (($_POST['retour'] ?? '') === 'taches') aller('taches');
        aller('tache', ['id' => $id]);

    case 'tache_supprimer':
        $id = entier('id_tache');
        $t = tache_visible($id);
        projet_gere((int) $t['id_projet']);
        if ($t['projet']['statut'] === 'Terminé') throw new ErreurMetier('Le projet est terminé. Rouvrez-le pour supprimer une tâche.');
        $docs = array_column(lignes('SELECT id_document FROM document WHERE id_tache=?', [$id]), 'id_document');
        executer('DELETE FROM tache WHERE id_tache=?', [$id]);
        effacer_fichiers($docs);
        message('Tâche supprimée.');
        aller('projet', ['id' => $t['id_projet']]);

    case 'commenter':
        $id = entier('id_tache');
        tache_visible($id);
        $c = $s->texte('contenu', 1, 2000);
        $s->verifier();
        executer('INSERT INTO activite (contenu, id_tache, id_utilisateur) VALUES (?,?,?)', [$c, $id, $moi]);
        message('Commentaire publié.');
        aller('tache', ['id' => $id]);

    case 'document_ajouter':
        // Le formulaire général envoie une destination : « p6 » pour le projet 6, « t15 » pour la tâche 15.
        $dest = (string) ($_POST['destination'] ?? '');
        if (isset($_POST['destination']) && !preg_match('/^[pt][1-9]\d*$/', $dest)) throw new ErreurSaisie(['destination' => 'Choisissez un projet ou une tâche.']);
        $idt = ($dest ? ($dest[0] === 't' ? (int) substr($dest, 1) : 0) : entier('id_tache')) ?: null;
        $idp = $idt ? null : ($dest ? (int) substr($dest, 1) : entier('id_projet'));
        if ($idt) tache_visible($idt); else projet_visible($idp);
        $f = $_FILES['fichier'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) throw new ErreurSaisie(['fichier' => 'Le fichier n\'a pas été reçu. Choisissez un fichier de 10 Mo au plus.']);
        $nom = mb_substr(basename(str_replace('\\', '/', $f['name'])), -200);
        $ext = strtolower(pathinfo($nom, PATHINFO_EXTENSION));
        if (!isset(EXTENSIONS[$ext])) throw new ErreurSaisie(['fichier' => 'Type de fichier refusé. Types acceptés : ' . implode(', ', array_keys(EXTENSIONS)) . '.']);
        if ($f['size'] > TAILLE_MAX) throw new ErreurSaisie(['fichier' => 'Le fichier dépasse 10 Mo.']);
        if (!$f['size']) throw new ErreurSaisie(['fichier' => 'Le fichier est vide.']);
        bdd()->beginTransaction();
        executer('INSERT INTO document (nom_fichier, type, taille_ko, id_utilisateur, id_projet, id_tache) VALUES (?,?,?,?,?,?)',
            [$nom, EXTENSIONS[$ext], max(1, (int) ceil($f['size'] / 1024)), $moi, $idp, $idt]);
        if (!move_uploaded_file($f['tmp_name'], chemin_document((int) bdd()->lastInsertId()))) {
            bdd()->rollBack();
            throw new ErreurMetier('Le fichier n\'a pas pu être enregistré sur le serveur.');
        }
        bdd()->commit();
        message('Document ajouté.');
        if (($_POST['retour'] ?? '') === 'documents') aller('documents');
        if ($idt) aller('tache', ['id' => $idt]);
        aller('projet', ['id' => $idp, 'vue' => 'documents']);

    case 'document_supprimer':
        $d = document_visible(entier('id_document'));
        if (!$d['suppression']) throw new ErreurMetier($d['projet']['statut'] === 'Terminé' ? 'Le projet est terminé : ses documents sont archivés.' : 'Seuls l\'auteur du document et les chefs du projet peuvent le supprimer.');
        bdd()->beginTransaction();
        executer('DELETE FROM document WHERE id_document=?', [$d['id_document']]);
        if ($d['id_tache']) executer("INSERT INTO activite (type, contenu, id_tache, id_utilisateur) VALUES ('Autre',?,?,?)", ['Document supprimé : ' . $d['nom_fichier'], $d['id_tache'], $moi]);
        bdd()->commit();
        effacer_fichiers([$d['id_document']]);
        message('Document supprimé.');
        if ($d['id_tache']) aller('tache', ['id' => $d['id_tache']]);
        aller('projet', ['id' => $d['id_projet'], 'vue' => 'documents']);

    case 'equipe_modifier':
        $eq = equipe_geree(entier('id_equipe'));
        $nom = $s->texte('nom', 3, 100);
        $desc = $s->texte('description', 0, 1000);
        if ($nom && valeur('SELECT 1 FROM equipe WHERE nom=? AND id_equipe<>?', [$nom, $eq['id_equipe']])) $s->erreur('nom', 'Une équipe porte déjà ce nom.');
        $s->verifier();
        executer('UPDATE equipe SET nom=?, description=? WHERE id_equipe=?', [$nom, $desc, $eq['id_equipe']]);
        message('Équipe modifiée.');
        aller('equipe', ['id' => $eq['id_equipe']]);

    case 'equipe_ajouter_membre':
        $eq = equipe_geree(entier('id_equipe'));
        $u = ligne('SELECT * FROM utilisateur WHERE id_utilisateur=? AND actif=1', [entier('id_utilisateur')]);
        if (!$u) $s->erreur('id_utilisateur', 'Choisissez une personne.');
        $s->verifier();
        executer('INSERT INTO appartenir (id_equipe, id_utilisateur) VALUES (?,?)', [$eq['id_equipe'], $u['id_utilisateur']]);
        message($u['prenom'] . ' ' . $u['nom'] . ' fait maintenant partie de l\'équipe.');
        aller('equipe', ['id' => $eq['id_equipe']]);

    case 'equipe_retirer_membre':
        $eq = equipe_geree(entier('id_equipe'));
        executer('DELETE FROM appartenir WHERE id_equipe=? AND id_utilisateur=?', [$eq['id_equipe'], entier('id_utilisateur')]);
        message('Membre retiré de l\'équipe.');
        aller('equipe', ['id' => $eq['id_equipe']]);

    case 'equipe_creer':
        $nom = $s->texte('nom', 3, 100);
        $desc = $s->texte('description', 0, 1000);
        $s->verifier();
        bdd()->beginTransaction();
        executer('INSERT INTO equipe (nom, description, id_createur) VALUES (?,?,?)', [$nom, $desc, $moi]);
        executer('INSERT INTO appartenir (id_equipe, id_utilisateur) VALUES (?,?)', [$id = (int) bdd()->lastInsertId(), $moi]);
        bdd()->commit();
        message('Équipe créée. Ajoutez maintenant ses membres.');
        aller('equipe', ['id' => $id]);

    case 'equipe_rejoindre':
        executer('INSERT INTO appartenir (id_equipe, id_utilisateur) VALUES (?,?)', [entier('id_equipe'), $moi]);
        message('Vous avez rejoint l\'équipe.');
        aller('equipe', ['id' => entier('id_equipe')]);

    case 'equipe_quitter':
        executer('DELETE FROM appartenir WHERE id_equipe=? AND id_utilisateur=?', [entier('id_equipe'), $moi]);
        message('Vous avez quitté l\'équipe.');
        aller('equipes');

    case 'utilisateur_creer':
        if (!est_admin()) throw new ErreurMetier('Action réservée aux administrateurs.');
        $v = [$s->texte('nom', 2, 80), $s->texte('prenom', 2, 80), $s->email('email'), $s->telephone('telephone'), $s->choix('role', ROLES)];
        $mdp = $s->mot_de_passe('mot_de_passe');
        if ($v[2] && valeur('SELECT 1 FROM utilisateur WHERE email=?', [$v[2]])) $s->erreur('email', 'Un compte utilise déjà cette adresse.');
        $s->verifier();
        $v[] = password_hash($mdp, PASSWORD_DEFAULT);
        executer('INSERT INTO utilisateur (nom, prenom, email, telephone, role, mot_de_passe) VALUES (?,?,?,?,?,?)', $v);
        message('Compte créé pour ' . $v[1] . ' ' . $v[0] . '.');
        aller('utilisateurs');

    case 'utilisateur_modifier':
        if (!est_admin()) throw new ErreurMetier('Action réservée aux administrateurs.');
        $u = entier('id_utilisateur');
        $v = [$s->texte('nom', 2, 80), $s->texte('prenom', 2, 80), $s->email('email'), $s->telephone('telephone')];
        // Un administrateur ne change pas son propre rôle et ne se désactive pas lui-même.
        [$role, $actif] = $u === $moi ? ['Admin', 1] : [$s->choix('role', ROLES), empty($_POST['actif']) ? 0 : 1];
        if ($v[2] && valeur('SELECT 1 FROM utilisateur WHERE email=? AND id_utilisateur<>?', [$v[2], $u])) $s->erreur('email', 'Un compte utilise déjà cette adresse.');
        $mdp = ($_POST['mot_de_passe'] ?? '') === '' ? null : $s->mot_de_passe('mot_de_passe');
        $s->verifier();
        executer('UPDATE utilisateur SET nom=?, prenom=?, email=?, telephone=?, role=?, actif=? WHERE id_utilisateur=?', array_merge($v, [$role, $actif, $u]));
        if ($mdp) executer('UPDATE utilisateur SET mot_de_passe=? WHERE id_utilisateur=?', [password_hash($mdp, PASSWORD_DEFAULT), $u]);
        message('Compte mis à jour.');
        aller('utilisateurs');

    case 'profil_enregistrer':
        $tel = $s->telephone('telephone');
        $change = ($_POST['nouveau'] ?? '') !== '' || ($_POST['actuel'] ?? '') !== '';
        if ($change) {
            $mdp = $s->mot_de_passe('nouveau');
            if (!password_verify((string) ($_POST['actuel'] ?? ''), (string) moi()['mot_de_passe'])) $s->erreur('actuel', 'Le mot de passe actuel est incorrect.');
        }
        $s->verifier();
        executer('UPDATE utilisateur SET telephone=? WHERE id_utilisateur=?', [$tel, $moi]);
        if ($change) executer('UPDATE utilisateur SET mot_de_passe=? WHERE id_utilisateur=?', [password_hash($mdp, PASSWORD_DEFAULT), $moi]);
        message($change ? 'Profil et mot de passe enregistrés.' : 'Profil enregistré.');
        aller('profil');

    case 'notifications_lues':
        executer("UPDATE notification SET statut='Lu' WHERE id_utilisateur=?", [$moi]);
        message('Toutes les notifications sont lues.');
        aller('notifications');
    }
    if ($action === 'donnees_essai') {
        if (!est_admin() || !config()['demo']) throw new ErreurMetier('Action réservée aux administrateurs, en mode démonstration.');
        reinitialiser_base();
        $_SESSION = [];
        message('Les données d\'essai sont de nouveau en place. Reconnectez-vous.');
        if (est_ajax()) repondre_json(['aller' => 'index.php', 'recharger' => true]);
        header('Location: index.php'); exit;
    }
    throw new ErreurMetier('Action inconnue.');
}

// Le nom sur le disque vient de l'identifiant, jamais du nom envoyé par l'utilisateur.
function chemin_document(int $id): string { return __DIR__ . '/../uploads/doc_' . $id . '.bin'; }
function effacer_fichiers(array $ids): void { foreach ($ids as $i) if (is_file(chemin_document((int) $i))) unlink(chemin_document((int) $i)); }

function document_visible(int $id): array {
    $d = ligne('SELECT d.*, COALESCE(d.id_projet, t.id_projet) AS du_projet FROM document d LEFT JOIN tache t ON t.id_tache=d.id_tache WHERE d.id_document=?', [$id]);
    if (!$d) throw new ErreurMetier('Ce document n\'existe pas.');
    $d['projet'] = projet_visible((int) $d['du_projet']);
    $d['suppression'] = $d['projet']['statut'] !== 'Terminé' && ($d['projet']['gestion'] || (int) $d['id_utilisateur'] === mon_id());
    return $d;
}

// Fichier à envoyer : celui qui a été déposé, ou le fichier d'exemple quand le document vient des données d'essai.
function fichier_document(array $d): string {
    if (is_file($f = chemin_document((int) $d['id_document']))) return $f;
    if (is_file($f = __DIR__ . '/../exemples/' . basename($d['nom_fichier']))) {
        executer('UPDATE document SET taille_ko=? WHERE id_document=?', [(int) ceil(filesize($f) / 1024), $d['id_document']]); // taille réelle, si la base date d'une version précédente
        return $f;
    }
    throw new ErreurMetier('Le fichier « ' . $d['nom_fichier'] . ' » n\'est plus sur le serveur. Déposez-le à nouveau.');
}

const APERCUS = ['pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'];
function extension(string $nom): string { return strtolower(pathinfo($nom, PATHINFO_EXTENSION)); }

// Un PDF ou une image s'ouvre dans le navigateur avec ?apercu=1. Tout le reste est téléchargé.
function telecharger(int $id): void {
    $d = document_visible($id);
    $type = empty($_GET['apercu']) ? null : (APERCUS[extension($d['nom_fichier'])] ?? null);
    envoyer_fichier($d['nom_fichier'], (string) file_get_contents(fichier_document($d)), $type);
}

function envoyer_fichier(string $nom, string $contenu, ?string $type = null): void {
    while (ob_get_level()) ob_end_clean(); // aucun octet parasite avant le fichier
    $simple = preg_replace('/[^A-Za-z0-9._ -]/', '_', $nom);
    header('Content-Type: ' . ($type ?? 'application/octet-stream'));
    header('Content-Disposition: ' . ($type ? 'inline' : 'attachment') . "; filename=\"$simple\"; filename*=UTF-8''" . rawurlencode($nom));
    header('Content-Length: ' . strlen($contenu));
    echo $contenu;
    exit;
}
