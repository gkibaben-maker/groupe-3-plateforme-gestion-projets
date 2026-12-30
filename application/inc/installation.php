<?php
// État de la base : 'ok', 'absente', 'incomplete' ou 'serveur' (MySQL injoignable)
function etat_base(): string {
    try { $pdo = connexion(false); } catch (PDOException $x) { return 'serveur'; }
    $r = $pdo->prepare('SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name = ?');
    $r->execute([config()['base']]);
    if (!$r->fetchColumn()) return 'absente';
    try { bdd()->query('SELECT mot_de_passe, actif FROM utilisateur LIMIT 1'); bdd()->query('SELECT 1 FROM notification LIMIT 1'); }
    catch (PDOException $x) { return 'incomplete'; }
    return 'ok';
}

// Exécute les scripts du dossier sql/ du dépôt, dans l'ordre. Une base existante n'est remplacée que si la personne coche la case prévue.
const SCRIPTS_SQL = ['mpd.sql', 'donnees/test.sql', 'triggers.sql'];
function installer_base(bool $remplacer = false): void {
    $dossier = __DIR__ . '/../../sql/';
    foreach (SCRIPTS_SQL as $f)
        if (!is_readable($dossier . $f)) throw new ErreurMetier("Fichier sql/$f introuvable : copie tout le dépôt, pas seulement le dossier application.");
    $pdo = connexion(false);
    if ($remplacer) $pdo->exec('DROP DATABASE `' . str_replace('`', '', config()['base']) . '`'); // seulement après la case cochée par l'utilisateur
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
    $GLOBALS['titre'] = 'Installation';
    $b = '<b>' . e(config()['base']) . '</b>'; $pma = '<a href="/phpmyadmin/">phpMyAdmin</a>';
    echo '<main class="installation bloc"><p class="marque">' . logo() . 'DIT Projets</p>';
    if ($etat === 'serveur') echo '<h1>MySQL ne répond pas</h1><p>Démarrez MySQL dans XAMPP, puis rechargez cette page. Si MySQL tourne déjà, vérifiez les réglages dans <code>config.php</code>.</p>';
    elseif ($etat === 'incomplete') echo '<h1>Mettre à jour la base</h1><p>La base ' . $b . ' vient d\'une version précédente de l\'application. Cette version a besoin de nouvelles règles.</p><form method="post">' . champ_jeton('installer') . '<label class="interrupteur"><input type="checkbox" name="remplacer" value="1" required><i></i><span><b>Remplacer la base existante</b><small>Tout ce que vous y avez saisi sera effacé et remplacé par les données d\'essai.</small></span></label><button class="btn principal large">Remplacer et installer</button></form><p class="note">Pour garder une copie, exportez-la d\'abord dans ' . $pma . '.</p>';
    else echo '<h1>Installer la base</h1><p>La base ' . $b . ' n\'existe pas encore. L\'installation crée ses 10 tables, ses règles de gestion et des données d\'essai.</p><form method="post">' . champ_jeton('installer') . '<button class="btn principal large">Installer la base</button></form><p class="note">Elle sera ensuite visible dans ' . $pma . '.</p>';
    echo '</main>';
}
