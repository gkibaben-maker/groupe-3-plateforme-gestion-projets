<?php
// Chaque formulaire envoie une « action ». Les droits sont vérifiés ici, côté serveur.
function traiter_action(string $action): void {
    $moi = (int) moi()['id_utilisateur'];

    switch ($action) {
    case 'projet_enregistrer':
        $id = entier('id_projet');
        $v = [texte('titre', 150), texte('description', 5000, false), str_replace([' ', ','], ['', '.'], texte('budget', 20)),
              date_saisie('date_debut'), date_saisie('date_fin_prevue'), choix('statut', STATUTS_PROJET), choix('priorite', PRIORITES)];
        if (!is_numeric($v[2]) || $v[2] < 0) throw new ErreurMetier('Le budget doit être un nombre positif.');
        if ($v[4] < $v[3]) throw new ErreurMetier('La date de fin doit suivre la date de début.');
        if ($id) {
            projet_gere($id);
            executer('UPDATE projet SET titre=?, description=?, budget=?, date_debut=?, date_fin_prevue=?, statut=?, priorite=? WHERE id_projet=?', array_merge($v, [$id]));
        } else {
            if (moi()['role'] === 'Membre') throw new ErreurMetier('Seuls les chefs de projet et les administrateurs créent des projets.');
            $eq = entier('id_equipe');
            if (!est_admin() && !valeur('SELECT 1 FROM appartenir WHERE id_equipe=? AND id_utilisateur=?', [$eq, $moi]))
                throw new ErreurMetier('Choisis une équipe dont tu fais partie.');
            bdd()->beginTransaction();
            executer('INSERT INTO projet (titre, description, budget, date_debut, date_fin_prevue, statut, priorite, id_equipe) VALUES (?,?,?,?,?,?,?,?)', array_merge($v, [$eq]));
            $id = (int) bdd()->lastInsertId();
            executer("INSERT INTO participer (id_projet, id_utilisateur, role_dans_projet) VALUES (?,?,'Chef')", [$id, $moi]);
            bdd()->commit();
        }
        message('Projet enregistré.');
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
        $p = projet_gere($id);
        $u = entier('id_utilisateur');
        if (!valeur('SELECT 1 FROM appartenir WHERE id_equipe=? AND id_utilisateur=?', [$p['id_equipe'], $u]))
            throw new ErreurMetier('Cette personne n\'est pas dans l\'équipe du projet.');
        executer('INSERT INTO participer (id_projet, id_utilisateur, role_dans_projet) VALUES (?,?,?)', [$id, $u, choix('role_dans_projet', ['Chef', 'Membre'])]);
        message('Participant ajouté.');
        aller('projet', ['id' => $id]);

    case 'participant_retirer':
        $id = entier('id_projet');
        projet_gere($id);
        $u = entier('id_utilisateur');
        $role = valeur('SELECT role_dans_projet FROM participer WHERE id_projet=? AND id_utilisateur=?', [$id, $u]);
        if ($role === 'Chef' && valeur("SELECT COUNT(*) FROM participer WHERE id_projet=? AND role_dans_projet='Chef'", [$id]) < 2)
            throw new ErreurMetier('Un projet doit garder au moins un chef.');
        bdd()->beginTransaction();
        executer('DELETE ta FROM assigner ta JOIN tache t ON t.id_tache=ta.id_tache WHERE t.id_projet=? AND ta.id_utilisateur=?', [$id, $u]);
        executer('DELETE FROM participer WHERE id_projet=? AND id_utilisateur=?', [$id, $u]);
        bdd()->commit();
        message('Participant retiré du projet et de ses tâches.');
        aller('projet', ['id' => $id]);

    case 'tache_enregistrer':
        $id = entier('id_tache');
        $idp = $id ? (int) tache_visible($id)['id_projet'] : entier('id_projet');
        projet_gere($idp);
        $v = [texte('titre', 150), texte('description', 5000, false), date_saisie('date_debut_prevue'), date_saisie('date_fin_prevue'), choix('priorite', PRIORITES)];
        if ($v[3] < $v[2]) throw new ErreurMetier('La date de fin doit suivre la date de début.');
        $voulus = array_map('intval', (array) ($_POST['assignes'] ?? []));
        bdd()->beginTransaction();
        if ($id) executer('UPDATE tache SET titre=?, description=?, date_debut_prevue=?, date_fin_prevue=?, priorite=? WHERE id_tache=?', array_merge($v, [$id]));
        else {
            executer('INSERT INTO tache (titre, description, date_debut_prevue, date_fin_prevue, priorite, id_projet) VALUES (?,?,?,?,?,?)', array_merge($v, [$idp]));
            $id = (int) bdd()->lastInsertId();
        }
        $actuels = array_map('intval', array_column(lignes('SELECT id_utilisateur FROM assigner WHERE id_tache=?', [$id]), 'id_utilisateur'));
        foreach (array_diff($voulus, $actuels) as $u) executer('INSERT INTO assigner (id_tache, id_utilisateur) VALUES (?,?)', [$id, $u]);
        foreach (array_diff($actuels, $voulus) as $u) executer('DELETE FROM assigner WHERE id_tache=? AND id_utilisateur=?', [$id, $u]);
        if ($actuels && (array_diff($voulus, $actuels) || array_diff($actuels, $voulus)))
            executer("INSERT INTO activite (type, contenu, id_tache, id_utilisateur) VALUES ('Réassignation','Les personnes assignées ont changé.',?,?)", [$id, $moi]);
        bdd()->commit();
        message('Tâche enregistrée.');
        aller('tache', ['id' => $id]);

    case 'tache_avancer':
        $id = entier('id_tache');
        tache_visible($id);
        $s = choix('statut', STATUTS_TACHE);
        $a = max(0, min(100, entier('avancement')));
        if ($s === 'Terminé') $a = 100;
        executer('UPDATE tache SET statut=?, avancement=? WHERE id_tache=?', [$s, $a, $id]);
        message('Avancement mis à jour.');
        aller('tache', ['id' => $id]);

    case 'tache_supprimer':
        $id = entier('id_tache');
        $t = tache_visible($id);
        projet_gere((int) $t['id_projet']);
        $docs = array_column(lignes('SELECT id_document FROM document WHERE id_tache=?', [$id]), 'id_document');
        executer('DELETE FROM tache WHERE id_tache=?', [$id]);
        effacer_fichiers($docs);
        message('Tâche supprimée.');
        aller('projet', ['id' => $t['id_projet']]);

    case 'commenter':
        $id = entier('id_tache');
        tache_visible($id);
        executer('INSERT INTO activite (contenu, id_tache, id_utilisateur) VALUES (?,?,?)', [texte('contenu', 2000), $id, $moi]);
        aller('tache', ['id' => $id]);

    case 'document_ajouter':
        $idt = entier('id_tache') ?: null;
        $idp = $idt ? null : entier('id_projet');
        if ($idt) tache_visible($idt); else projet_visible($idp);
        $f = $_FILES['fichier'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) throw new ErreurMetier('Le fichier n\'a pas été reçu. Choisis un fichier de 10 Mo au plus.');
        $nom = mb_substr(basename(str_replace('\\', '/', $f['name'])), -200);
        $ext = strtolower(pathinfo($nom, PATHINFO_EXTENSION));
        if (!isset(EXTENSIONS[$ext])) throw new ErreurMetier('Type de fichier refusé. Types acceptés : ' . implode(', ', array_keys(EXTENSIONS)) . '.');
        if ($f['size'] > TAILLE_MAX) throw new ErreurMetier('Le fichier dépasse 10 Mo.');
        bdd()->beginTransaction();
        executer('INSERT INTO document (nom_fichier, type, taille_ko, id_utilisateur, id_projet, id_tache) VALUES (?,?,?,?,?,?)',
            [$nom, EXTENSIONS[$ext], max(1, (int) ceil($f['size'] / 1024)), $moi, $idp, $idt]);
        if (!move_uploaded_file($f['tmp_name'], chemin_document((int) bdd()->lastInsertId()))) {
            bdd()->rollBack();
            throw new ErreurMetier('Le fichier n\'a pas pu être enregistré.');
        }
        bdd()->commit();
        message('Document ajouté.');
        if ($idt) aller('tache', ['id' => $idt]);
        aller('projet', ['id' => $idp]);

    case 'equipe_creer':
        bdd()->beginTransaction();
        executer('INSERT INTO equipe (nom, description, id_createur) VALUES (?,?,?)', [texte('nom', 100), texte('description', 1000, false), $moi]);
        executer('INSERT INTO appartenir (id_equipe, id_utilisateur) VALUES (?,?)', [(int) bdd()->lastInsertId(), $moi]);
        bdd()->commit();
        message('Équipe créée.');
        aller('equipes');

    case 'equipe_rejoindre':
        executer('INSERT INTO appartenir (id_equipe, id_utilisateur) VALUES (?,?)', [entier('id_equipe'), $moi]);
        message('Tu as rejoint l\'équipe.');
        aller('equipes');

    case 'utilisateur_creer':
        if (!est_admin()) throw new ErreurMetier('Action réservée aux administrateurs.');
        $email = texte('email', 150);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new ErreurMetier('Adresse email invalide.');
        $mdp = (string) ($_POST['mot_de_passe'] ?? '');
        if (strlen($mdp) < 8) throw new ErreurMetier('Le mot de passe doit avoir au moins 8 caractères.');
        executer('INSERT INTO utilisateur (nom, prenom, email, telephone, role, mot_de_passe) VALUES (?,?,?,?,?,?)',
            [texte('nom', 80), texte('prenom', 80), $email, texte('telephone', 20, false), choix('role', ROLES), password_hash($mdp, PASSWORD_DEFAULT)]);
        message('Utilisateur créé.');
        aller('utilisateurs');

    case 'utilisateur_role':
        if (!est_admin()) throw new ErreurMetier('Action réservée aux administrateurs.');
        if (entier('id_utilisateur') === $moi) throw new ErreurMetier('Tu ne peux pas changer ton propre rôle.');
        executer('UPDATE utilisateur SET role=? WHERE id_utilisateur=?', [choix('role', ROLES), entier('id_utilisateur')]);
        message('Rôle modifié.');
        aller('utilisateurs');

    case 'notifications_lues':
        executer("UPDATE notification SET statut='Lu' WHERE id_utilisateur=?", [$moi]);
        aller('notifications');
    }
    throw new ErreurMetier('Action inconnue.');
}

// Le nom sur le disque vient de l'identifiant, jamais du nom envoyé par l'utilisateur.
function chemin_document(int $id): string { return __DIR__ . '/../uploads/doc_' . $id . '.bin'; }
function effacer_fichiers(array $ids): void { foreach ($ids as $i) if (is_file(chemin_document((int) $i))) unlink(chemin_document((int) $i)); }

function telecharger(int $id): void {
    $d = ligne('SELECT d.*, COALESCE(d.id_projet, t.id_projet) AS projet FROM document d LEFT JOIN tache t ON t.id_tache=d.id_tache WHERE d.id_document=?', [$id]);
    if (!$d) throw new ErreurMetier('Ce document n\'existe pas.');
    projet_visible((int) $d['projet']);
    if (!is_file(chemin_document($id))) throw new ErreurMetier('Ce document fait partie des données d\'essai : il n\'a pas de vrai fichier.');
    header('Content-Type: application/octet-stream');
    header('X-Content-Type-Options: nosniff');
    header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($d['nom_fichier']));
    header('Content-Length: ' . filesize(chemin_document($id)));
    readfile(chemin_document($id));
    exit;
}
