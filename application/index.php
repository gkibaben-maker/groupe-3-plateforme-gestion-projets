<?php
// Point d'entrée unique : connexion, actions des formulaires, puis affichage de la page.
ini_set('display_errors', '0');
session_name('groupe3_gestion_projets');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
require __DIR__ . '/inc/fonctions.php';
require __DIR__ . '/inc/installation.php';
require __DIR__ . '/inc/actions.php';
require __DIR__ . '/inc/pages.php';
header('X-Frame-Options: DENY');

$pages  = ['accueil' => 'Accueil', 'projets' => 'Projets', 'equipes' => 'Équipes', 'utilisateurs' => 'Utilisateurs', 'notifications' => 'Notifications',
           'projet' => 0, 'projet_form' => 0, 'tache' => 0, 'tache_form' => 0];
$page   = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'accueil';
$erreur = null;
$etat   = etat_base();
$moi    = null;
$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? (string) ($_POST['action'] ?? '') : '';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(jeton(), (string) ($_POST['jeton'] ?? '')))
        throw new ErreurMetier('Le formulaire a expiré ou le fichier est trop lourd. Recommence.');

    if ($etat !== 'ok') {
        if ($action === 'installer' && $etat === 'absente') { installer_base(); message('Base installée. Tu peux te connecter.'); aller('accueil'); }
    } else {
        if (!empty($_SESSION['id'])) $moi = ligne('SELECT * FROM utilisateur WHERE id_utilisateur=?', [$_SESSION['id']]) ?: null;
        if ($moi) {
            executer('SET @id_utilisateur_courant = ' . (int) $moi['id_utilisateur']); // lu par les triggers
            if ($action === 'deconnexion') { session_destroy(); aller('accueil'); }
            if ($action !== '') traiter_action($action);
            if ($page === 'telecharger') telecharger((int) ($_GET['id'] ?? 0));
        } elseif ($action === 'connexion') {
            $u = ligne('SELECT * FROM utilisateur WHERE email=?', [(string) ($_POST['email'] ?? '')]);
            if (!$u || !$u['mot_de_passe'] || !password_verify((string) ($_POST['mot_de_passe'] ?? ''), $u['mot_de_passe']))
                throw new ErreurMetier('Email ou mot de passe incorrect.');
            session_regenerate_id(true);
            $_SESSION['id'] = $u['id_utilisateur'];
            aller('accueil');
        }
    }
} catch (ErreurMetier $x) {
    $erreur = $x->getMessage();
} catch (PDOException $x) {
    error_log((string) $x);
    $code = $x->errorInfo[1] ?? 0;
    // 1062 : doublon ; 1644 : règle de gestion refusée par un trigger ; 4025/3819 : contrainte CHECK
    $erreur = $code == 1062 ? 'Cette valeur existe déjà.' : ($code == 1644 ? $x->errorInfo[2] : (in_array($code, [4025, 3819]) ? 'Une valeur ne respecte pas les règles de la base.' : 'La base de données a refusé l\'opération.'));
}
if ($etat === 'ok' && bdd()->inTransaction()) bdd()->rollBack();
if ($erreur && $action !== '' && $moi) { // retour au formulaire d'origine
    message($erreur, 'erreur');
    $q = parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_QUERY);
    header('Location: index.php' . ($q ? '?' . $q : ''));
    exit;
}

// Le contenu est préparé avant l'en-tête : une erreur de droits s'affiche proprement.
ob_start();
if ($etat !== 'ok') page_installation($etat);
elseif (!$moi) page_connexion();
elseif (!$erreur) {
    try {
        if (!isset($pages[$page])) throw new ErreurMetier('Page introuvable.');
        ('page_' . $page)();
    } catch (ErreurMetier $x) { ob_clean(); $erreur = $x->getMessage(); }
}
$contenu = ob_get_clean();
$msg = $_SESSION['message'] ?? null;
unset($_SESSION['message']);
$nonLues = $moi ? (int) valeur("SELECT COUNT(*) FROM notification WHERE id_utilisateur=? AND statut='Non lu'", [$moi['id_utilisateur']]) : 0;
?><!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Gestion des projets</title><link rel="stylesheet" href="style.css"></head><body>
<?php if ($moi): ?><nav><a class="marque" href="index.php">Gestion des projets</a>
<?php foreach ($pages as $k => $n) if ($n && ($k !== 'utilisateurs' || est_admin())): ?><a href="<?= e(url($k)) ?>"<?= $k === $page ? ' aria-current="page"' : '' ?>><?= e($n) ?><?= $k === 'notifications' && $nonLues ? " <i>$nonLues</i>" : '' ?></a><?php endif ?>
<form method="post" class="compte"><?= champ_jeton('deconnexion') ?><span><?= e($moi['prenom'] . ' ' . $moi['nom']) ?> (<?= e($moi['role']) ?>)</span><button class="lien">Se déconnecter</button></form></nav><?php endif ?>
<?php if ($msg) echo '<p class="message ' . e($msg[1]) . '" role="status">' . e($msg[0]) . '</p>'; if ($erreur) echo '<p class="message erreur" role="alert">' . e($erreur) . '</p>'; ?>
<?= $moi ? "<main>$contenu</main>" : $contenu ?>
</body></html>
