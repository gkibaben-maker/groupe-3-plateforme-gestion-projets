<?php
// Point d'entrée unique : connexion, actions des formulaires, puis affichage de la page.
ini_set('display_errors', '0');
session_name('groupe3_gestion_projets');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
foreach (['icones', 'fonctions', 'installation', 'actions', 'pages', 'statistiques', 'rapports', 'pdf', 'rapport_pdf', 'export_excel'] as $f) require __DIR__ . "/inc/$f.php";
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

$menu = ['accueil' => ['Accueil', 'layout-dashboard'], 'taches' => ['Mes tâches', 'list-checks'], 'projets' => ['Projets', 'folder-kanban'], 'planning' => ['Planning', 'chart-no-axes-gantt'],
         'statistiques' => ['Statistiques', 'chart-column'], 'rapports' => ['Rapports', 'file-chart-column'], 'documents' => ['Documents', 'folder-open'], 'equipes' => ['Équipes', 'users'], 'utilisateurs' => ['Utilisateurs', 'user-cog']];
$autres = ['projet' => 'projets', 'projet_form' => 'projets', 'tache' => 'projets', 'tache_form' => 'projets', 'avancer' => 'projets', 'equipe_form' => 'equipes', 'equipe' => 'equipes', 'rapport' => 'rapports', 'utilisateur_form' => 'utilisateurs', 'profil' => '', 'notifications' => '', 'document_form' => 'documents'];
$page   = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'accueil';
$erreur = null; $champs = []; $moi = null; $titre = 'Gestion des projets';
$etat   = preparer_base();
$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? (string) ($_POST['action'] ?? '') : '';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(jeton(), (string) ($_POST['jeton'] ?? '')))
        throw new ErreurMetier('Le formulaire a expiré ou le fichier est trop lourd. Rechargez la page et recommencez.');
    if ($etat === 'ok') {
        if (!empty($_SESSION['id'])) $moi = ligne('SELECT * FROM utilisateur WHERE id_utilisateur=? AND actif=1', [$_SESSION['id']]) ?: null;
        if ($moi) {
            executer('SET @id_utilisateur_courant = ' . mon_id()); // lu par les triggers
            if ($action === 'deconnexion') { $_SESSION = []; session_regenerate_id(true); header('Location: index.php'); exit; }
            if ($action !== '') traiter_action($action);
            if ($page === 'telecharger') telecharger((int) ($_GET['id'] ?? 0));
            if ($page === 'rapport_pdf') telecharger_rapport((int) ($_GET['id'] ?? 0));
            if ($page === 'rapports_pdf') telecharger_rapports(texte_url('statut'));
            if ($page === 'membres_pdf') telecharger_membres((int) ($_GET['projet'] ?? 0));
            if ($page === 'rapports_excel') telecharger_excel((int) ($_GET['projet'] ?? 0), texte_url('statut'));
            if ($page === 'recherche') recherche_json();
        } elseif ($action === 'connexion') {
            $u = ligne('SELECT * FROM utilisateur WHERE email=?', [mb_strtolower(trim((string) ($_POST['email'] ?? '')))]);
            if (!$u || !$u['mot_de_passe'] || !password_verify((string) ($_POST['mot_de_passe'] ?? ''), $u['mot_de_passe']))
                throw new ErreurSaisie(['mot_de_passe' => 'Adresse email ou mot de passe incorrect.']);
            if (!$u['actif']) throw new ErreurMetier('Ce compte est désactivé. Contactez un administrateur.');
            session_regenerate_id(true);
            $_SESSION['id'] = $u['id_utilisateur'];
            $_SESSION['jeton'] = null;
            aller('accueil');
        } elseif (est_ajax()) repondre_json(['aller' => 'index.php', 'complet' => true]);
    }
} catch (ErreurSaisie $x) { $erreur = $x->getMessage(); $champs = $x->champs;
} catch (ErreurMetier $x) { $erreur = $x->getMessage();
} catch (PDOException $x) { error_log((string) $x); $erreur = message_base($x); }
if ($etat === 'ok' && bdd()->inTransaction()) bdd()->rollBack();
if ($erreur && $action !== '') {
    if (est_ajax()) repondre_json(['message' => $erreur, 'champs' => (object) $champs], 422);
    message($champs ? implode(' ', array_unique($champs)) : $erreur, 'erreur'); // sans JavaScript : retour au formulaire
    $q = parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_QUERY);
    header('Location: index.php' . ($q ? '?' . $q : ''));
    exit;
}

// Le contenu est préparé avant l'en-tête : une erreur de droits s'affiche proprement.
ob_start();
if ($etat !== 'ok') page_indisponible($etat);
elseif (!$moi) page_connexion();
else {
    try {
        if ($erreur) throw new ErreurMetier($erreur);
        if (!isset($menu[$page]) && !isset($autres[$page])) throw new ErreurMetier('Cette page n\'existe pas.');
        ('page_' . $page)();
    } catch (ErreurMetier $x) { ob_clean(); http_response_code(403); $titre = 'Accès impossible'; echo '<section class="bloc">' . vide('lock', $x->getMessage(), '') . '<p class="centre"><a class="btn" href="index.php">Retour à l\'accueil</a></p></section>'; }
}
$contenu = ob_get_clean();
$msg = $_SESSION['message'] ?? null;
unset($_SESSION['message']);
$nonLues = $moi ? (int) valeur("SELECT COUNT(*) FROM notification WHERE id_utilisateur=? AND statut='Non lu'", [mon_id()]) : 0;
$actif = isset($menu[$page]) ? $page : ($autres[$page] ?? '');
$v = function ($f) { return "assets/$f?v=" . filemtime(__DIR__ . "/assets/$f"); };
?><!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><title><?= e($titre) ?> · DIT Projets</title>
<meta name="theme-color" content="#004455"><link rel="icon" href="assets/icone.svg" type="image/svg+xml"><link rel="manifest" href="assets/application.webmanifest">
<script>try{var t=localStorage.getItem('theme');if(t)document.documentElement.dataset.theme=t}catch(e){}</script>
<link rel="preload" href="assets/fonts/hanken-grotesk-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="<?= $v('application.css') ?>"><script src="<?= $v('application.js') ?>" defer></script></head>
<body class="<?= $moi ? 'app' : 'hors' ?>"><div id="progres"></div>
<?php if ($moi): ?><a class="sr saut" href="#vue">Aller au contenu</a><nav id="menu" aria-label="Menu principal"><a class="marque" href="index.php"><?= logo() ?><span>DIT Projets</span></a>
<div><?php foreach ($menu as $k => [$n, $i]) if ($k !== 'utilisateurs' || est_admin()): ?><a href="<?= e(url($k)) ?>" data-menu="<?= $k ?>"<?= $k === $actif ? ' aria-current="page"' : '' ?>><?= ic($i) ?><span><?= e($n) ?></span></a><?php endif ?></div>
<form method="post" data-natif><?= champ_jeton('deconnexion') ?><button><?= ic('log-out') ?><span>Se déconnecter</span></button></form></nav>
<div id="cadre"><header id="barre"><button class="btn-icone" id="ouvrir-menu" aria-label="Ouvrir le menu"><?= ic('menu') ?></button><button id="ouvrir-recherche"><?= ic('search') ?><span>Rechercher un projet, une tâche, un document</span><kbd>Ctrl K</kbd></button>
<details class="creer"><summary class="btn principal"><?= ic('plus') ?><span>Créer</span></summary><div><?= (peut_creer_projet() ? lien_modale(url('tache_form'), ic('list-checks') . 'Une tâche', '') . lien_modale(url('projet_form'), ic('folder-kanban') . 'Un projet', '') : '') . lien_modale(url('document_form'), ic('upload') . 'Un document', '') . lien_modale(url('equipe_form'), ic('users') . 'Une équipe', '') ?></div></details>
<button class="btn-icone" id="theme" aria-label="Changer de thème"><?= ic('moon', 'i-lune') . ic('sun', 'i-soleil') ?></button><a class="btn-icone" id="cloche" href="<?= e(url('notifications')) ?>" aria-label="Notifications"><?= ic('bell') ?><b id="non-lues"<?= $nonLues ? '' : ' hidden' ?>><?= $nonLues ?></b></a>
<a id="moi" href="<?= e(url('profil')) ?>"><?= avatar($moi['prenom'] . ' ' . $moi['nom'], mon_id()) ?><span><b><?= e($moi['prenom'] . ' ' . $moi['nom']) ?></b><small><?= e($moi['role']) ?></small></span></a></header>
<main id="vue" tabindex="-1" data-actif="<?= e($actif) ?>"><?= $contenu ?></main></div>
<dialog id="tiroir" aria-label="Formulaire"><button class="btn-icone fermer" data-fermer aria-label="Fermer"><?= ic('x') ?></button><div></div></dialog>
<dialog id="confirmation"><h2>Confirmer</h2><p></p><footer><button class="btn" value="non">Annuler</button><button class="btn danger" value="oui">Confirmer</button></footer></dialog>
<dialog id="recherche" aria-label="Recherche"><label><?= ic('search') ?><input type="search" placeholder="Rechercher un projet, une tâche, un document" autocomplete="off" aria-label="Rechercher"></label><ul></ul></dialog>
<?php else: ?><div id="vue"><?= $contenu ?></div><?php endif ?>
<div id="messages" role="status" aria-live="polite"><?php if ($msg) echo '<p class="' . e($msg[1]) . '">' . ic($msg[1] === 'erreur' ? 'circle-alert' : 'circle-check') . '<span>' . e($msg[0]) . '</span></p>'; ?></div><div id="bulle" role="tooltip" hidden></div>
</body></html>
