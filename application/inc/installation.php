<?php
// La base se prépare toute seule : création au premier lancement, mise à niveau si elle vient d'une version précédente.
// Aucune donnée existante n'est effacée. Seul un administrateur peut revenir aux données d'essai, depuis son profil.
const VERSION_BASE = 'version 2'; // écrite en commentaire de la table utilisateur par mpd.sql
const SCRIPTS_SQL = ['mpd.sql', 'donnees/test.sql', 'triggers.sql'];

// Renvoie 'ok', 'serveur' (MySQL injoignable), 'etrangere' (une autre base porte ce nom) ou 'echec'.
function preparer_base(): string {
    try { $pdo = connexion(false); } catch (PDOException $x) { return 'serveur'; }
    $etat = etat_base($pdo);
    if ($etat === 'ok') return $etat;
    // Deux visites en même temps : une seule prépare la base, l'autre attend puis revérifie.
    $pdo->query("SELECT GET_LOCK('dit_projets_installation', 60)")->closeCursor();
    try {
        $etat = etat_base($pdo);
        if ($etat === 'absente') creer_base($pdo);
        elseif ($etat === 'ancienne') mettre_a_niveau();
        return $etat === 'etrangere' ? $etat : 'ok';
    } catch (Throwable $x) { error_log((string) $x); return 'echec'; }
    finally { $pdo->query("SELECT RELEASE_LOCK('dit_projets_installation')")->closeCursor(); }
}

function etat_base(PDO $pdo): string {
    $r = $pdo->prepare('SELECT table_name FROM information_schema.tables WHERE table_schema = ?');
    $r->execute([config()['base']]);
    $t = array_map('strtolower', $r->fetchAll(PDO::FETCH_COLUMN));
    if (!$t) return 'absente';
    if (array_diff(['utilisateur', 'equipe', 'appartenir', 'projet', 'participer', 'tache', 'assigner', 'activite', 'document', 'notification'], $t)) return 'etrangere';
    $r = $pdo->prepare("SELECT (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = ? AND table_name = 'utilisateur' AND column_name IN ('mot_de_passe','actif'))
        + (SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema = ? AND trigger_name = 'trg_activite_apres_ajout')
        + (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ? AND table_name = 'utilisateur' AND table_comment = ?)");
    $r->execute([config()['base'], config()['base'], config()['base'], VERSION_BASE]);
    return (int) $r->fetchColumn() === 4 ? 'ok' : 'ancienne';
}

function creer_base(PDO $pdo): void {
    try { foreach (SCRIPTS_SQL as $f) executer_script($pdo, $f); }
    catch (Throwable $x) { $pdo->exec('DROP DATABASE IF EXISTS ' . nom_base()); throw $x; } // la base était vide : rien n'est perdu
}

// Base d'une version précédente : on ajoute ce qui manque, les données saisies restent.
function mettre_a_niveau(): void {
    $pdo = connexion();
    foreach ($pdo->query('SHOW TRIGGERS')->fetchAll() as $t) if (strpos($t['Trigger'], 'trg_') === 0) $pdo->exec('DROP TRIGGER `' . $t['Trigger'] . '`');
    if (!$pdo->query("SHOW COLUMNS FROM utilisateur LIKE 'actif'")->fetch()) $pdo->exec('ALTER TABLE utilisateur ADD actif TINYINT(1) NOT NULL DEFAULT 1');
    // Contraintes CHECK du script mpd.sql. Une contrainte que d'anciennes données ne respectent pas est laissée de côté : les triggers et l'application gardent la règle.
    $mpd = preg_replace('/^\s*--.*$/m', '', (string) file_get_contents(__DIR__ . '/../../sql/mpd.sql'));
    preg_match_all('/CREATE TABLE (\w+) \((.*?)\n\) ENGINE/s', $mpd, $tables, PREG_SET_ORDER);
    foreach ($tables as [, $table, $corps]) {
        preg_match_all('/CONSTRAINT (ck_\w+)\s+(CHECK \(.*?\))(?=,?\s*(?:\n\s*CONSTRAINT|\n\s*$|$))/s', $corps, $regles, PREG_SET_ORDER);
        foreach ($regles as [, $nom, $regle]) try { $pdo->exec("ALTER TABLE $table ADD CONSTRAINT $nom $regle"); } catch (PDOException $x) { error_log("$nom : " . $x->getMessage()); }
    }
    if (config()['demo']) roles_du_groupe($pdo);
    executer_script($pdo, 'triggers.sql');
    $pdo->exec("ALTER TABLE utilisateur COMMENT = '" . VERSION_BASE . "'"); // en dernier : une mise à niveau interrompue recommence
}

// Version 2, une seule fois : dans les données d'essai, Joseph est administrateur, William chef de projet et Gloria membre.
function roles_du_groupe(PDO $pdo): void {
    $id = $pdo->query("SELECT email, id_utilisateur FROM utilisateur WHERE actif = 1 AND email IN ('joseph@exemple.com','william@exemple.com','gloria@exemple.com')")->fetchAll(PDO::FETCH_KEY_PAIR);
    if (count($id) < 3) return;
    [$joseph, $william, $gloria] = [(int) $id['joseph@exemple.com'], (int) $id['william@exemple.com'], (int) $id['gloria@exemple.com']];
    $pdo->beginTransaction();
    $pdo->exec("UPDATE utilisateur SET role = 'Admin' WHERE id_utilisateur = $joseph");
    $pdo->exec("UPDATE utilisateur SET role = 'Chef de projet' WHERE id_utilisateur = $william OR (email = 'awa.diop@example.org' AND role = 'Admin')");
    // Les projets menés par Gloria passent à William s'il est dans l'équipe, sinon à Joseph : aucun projet ne reste sans chef.
    $pdo->exec("INSERT INTO participer (id_projet, id_utilisateur, role_dans_projet)
        SELECT p.id_projet, IF(EXISTS (SELECT 1 FROM appartenir ap WHERE ap.id_equipe = p.id_equipe AND ap.id_utilisateur = $william), $william, $joseph), 'Chef'
        FROM projet p JOIN participer g ON g.id_projet = p.id_projet AND g.id_utilisateur = $gloria AND g.role_dans_projet = 'Chef'
        ON DUPLICATE KEY UPDATE role_dans_projet = 'Chef'");
    $pdo->exec("UPDATE participer SET role_dans_projet = 'Membre' WHERE id_utilisateur = $gloria");
    $pdo->exec("UPDATE equipe SET id_createur = $william WHERE nom = 'Groupe 3' AND id_createur = $gloria");
    $pdo->exec("UPDATE utilisateur SET role = 'Membre' WHERE id_utilisateur = $gloria");
    $pdo->commit();
}

function reinitialiser_base(): void {
    $pdo = connexion(false);
    $pdo->exec('DROP DATABASE ' . nom_base());
    creer_base($pdo);
    foreach (glob(__DIR__ . '/../uploads/doc_*.bin') as $f) unlink($f);
}

function nom_base(): string { return '`' . str_replace('`', '', config()['base']) . '`'; }

function executer_script(PDO $pdo, string $f): void {
    $chemin = __DIR__ . '/../../sql/' . $f;
    if (!is_readable($chemin)) throw new RuntimeException("Fichier sql/$f introuvable : copiez tout le dépôt, pas seulement le dossier application.");
    $delim = ';'; $req = '';
    foreach (file($chemin) as $l) {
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

// Affichée seulement quand la base ne peut pas répondre.
function page_indisponible(string $etat): void {
    $GLOBALS['titre'] = 'Service indisponible';
    $m = ['serveur' => ['MySQL ne répond pas', 'Démarrez MySQL dans XAMPP, puis réessayez. Si MySQL tourne déjà, vérifiez les réglages dans <code>config.php</code>.'],
        'etrangere' => ['Une autre base porte déjà ce nom', 'La base <b>' . e(config()['base']) . '</b> contient d\'autres tables. Elle n\'a pas été modifiée. Renommez-la dans phpMyAdmin, puis réessayez.'],
        'echec' => ['La base n\'a pas pu être préparée', 'Vérifiez que tout le dépôt est copié, y compris le dossier <code>sql</code>, puis réessayez. Le détail de l\'erreur est dans le journal de PHP.']][$etat];
    echo '<main class="installation bloc"><p class="marque">' . logo() . 'DIT Projets</p><h1>' . $m[0] . '</h1><p>' . $m[1] . '</p><a class="btn principal large" href="index.php">Réessayer</a></main>';
}
