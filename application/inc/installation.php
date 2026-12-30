<?php
// État de la base : 'ok', 'absente', 'incomplete' ou 'serveur' (MySQL injoignable)
function etat_base(): string {
    try { $pdo = connexion(false); } catch (PDOException $x) { return 'serveur'; }
    $r = $pdo->prepare('SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name = ?');
    $r->execute([config()['base']]);
    if (!$r->fetchColumn()) return 'absente';
    try { bdd()->query('SELECT mot_de_passe FROM utilisateur LIMIT 1'); bdd()->query('SELECT 1 FROM notification LIMIT 1'); }
    catch (PDOException $x) { return 'incomplete'; }
    return 'ok';
}

// Exécute les scripts du dossier sql/ du dépôt, dans l'ordre. N'est appelé que si la base n'existe pas : rien ne peut être écrasé.
const SCRIPTS_SQL = ['mpd.sql', 'donnees/test.sql', 'triggers.sql'];
function installer_base(): void {
    $dossier = __DIR__ . '/../../sql/';
    foreach (SCRIPTS_SQL as $f)
        if (!is_readable($dossier . $f)) throw new ErreurMetier("Fichier sql/$f introuvable : copie tout le dépôt, pas seulement le dossier application.");
    $pdo = connexion(false);
    foreach (SCRIPTS_SQL as $f) {
        $delim = ';';
        $req = '';
        foreach (file($dossier . $f) as $l) {
            $t = trim($l);
            if ($t === '' || strpos($t, '--') === 0) continue;
            if (preg_match('/^DELIMITER\s+(\S+)$/i', $t, $m)) { $delim = $m[1]; continue; }
            $req .= $l;
            if (substr($t, -strlen($delim)) === $delim) {
                $r = $pdo->query(substr(rtrim($req), 0, -strlen($delim)));
                if ($r) $r->closeCursor();
                $req = '';
            }
        }
    }
}

function page_installation(string $etat): void {
    $pma = '/phpmyadmin/';
    echo '<main class="carte etroite"><h1>Gestion des projets</h1>';
    if ($etat === 'serveur') {
        echo '<p>MySQL ne répond pas. Démarre MySQL dans XAMPP, puis recharge cette page.</p><p class="note">Si MySQL tourne déjà, vérifie les réglages dans <code>config.php</code>.</p>';
    } elseif ($etat === 'incomplete') {
        echo '<p>La base <b>' . e(config()['base']) . '</b> existe, mais elle ne correspond pas à cette version de l\'application.</p><p>Dans <a href="' . $pma . '">phpMyAdmin</a>, supprime cette base si tu n\'y as rien à garder, puis recharge cette page pour la réinstaller.</p>';
    } else {
        echo '<p>La base <b>' . e(config()['base']) . '</b> n\'existe pas encore. Ce bouton crée ses 10 tables et des données d\'essai.</p>
        <form method="post">' . champ_jeton('installer') . '<button>Installer la base</button></form>
        <p class="note">Tu la verras ensuite dans <a href="' . $pma . '">phpMyAdmin</a>.</p>';
    }
    echo '</main>';
}
