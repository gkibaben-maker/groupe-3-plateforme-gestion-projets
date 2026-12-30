<?php
const STATUTS_TACHE  = ['À faire', 'En cours', 'Bloqué', 'Terminé'];
const STATUTS_PROJET = ['En planification', 'En cours', 'En pause', 'Terminé'];
const PRIORITES      = ['Haute', 'Moyenne', 'Basse'];
const ROLES          = ['Admin', 'Chef de projet', 'Membre'];
const EXTENSIONS     = ['pdf' => 'PDF', 'doc' => 'Word', 'docx' => 'Word', 'xls' => 'Excel', 'xlsx' => 'Excel',
                        'csv' => 'CSV', 'txt' => 'Texte', 'png' => 'Image', 'jpg' => 'Image', 'jpeg' => 'Image',
                        'ppt' => 'PowerPoint', 'pptx' => 'PowerPoint', 'zip' => 'Archive'];
const TAILLE_MAX     = 10485760; // 10 Mo

class ErreurMetier extends Exception {}

function config(): array {
    static $c = null;
    if ($c === null) $c = require __DIR__ . '/../config.php';
    return $c;
}

function connexion(bool $avecBase = true): PDO {
    $c = config();
    $dsn = "mysql:host={$c['hote']};port={$c['port']};charset=utf8mb4" . ($avecBase ? ";dbname={$c['base']}" : '');
    return new PDO($dsn, $c['utilisateur'], $c['mot_de_passe'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

function bdd(): PDO {
    static $pdo = null;
    if ($pdo === null) $pdo = connexion();
    return $pdo;
}

// Toutes les requêtes passent par ici : requêtes préparées, donc pas d'injection SQL.
function executer(string $sql, array $p = []): PDOStatement {
    $r = bdd()->prepare($sql);
    $r->execute($p);
    return $r;
}
function lignes(string $sql, array $p = []): array { return executer($sql, $p)->fetchAll(); }
function ligne(string $sql, array $p = []) { return executer($sql, $p)->fetch(); }
function valeur(string $sql, array $p = []) { return executer($sql, $p)->fetchColumn(); }

function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function url(string $page, array $p = []): string { return 'index.php?' . http_build_query(['page' => $page] + $p); }
function aller(string $page, array $p = []) { header('Location: ' . url($page, $p)); exit; }
function message(string $texte, string $type = 'ok') { $_SESSION['message'] = [$texte, $type]; }
function date_fr($d, bool $heure = false): string { return $d ? date($heure ? 'd/m/Y H:i' : 'd/m/Y', strtotime($d)) : '—'; }

function jeton(): string {
    if (empty($_SESSION['jeton'])) $_SESSION['jeton'] = bin2hex(random_bytes(24));
    return $_SESSION['jeton'];
}
function champ_jeton(string $action): string {
    return '<input type="hidden" name="jeton" value="' . jeton() . '"><input type="hidden" name="action" value="' . e($action) . '">';
}

function moi(): ?array { return $GLOBALS['moi'] ?? null; }
function est_admin(): bool { return moi()['role'] === 'Admin'; }

// --- Droits ---
function projet_visible(int $id): array {
    $p = ligne('SELECT p.*, e.nom AS equipe FROM projet p JOIN equipe e ON e.id_equipe = p.id_equipe WHERE p.id_projet = ?', [$id]);
    if (!$p) throw new ErreurMetier('Ce projet n\'existe pas.');
    $p['mon_role'] = valeur('SELECT role_dans_projet FROM participer WHERE id_projet = ? AND id_utilisateur = ?', [$id, moi()['id_utilisateur']]);
    if (!est_admin() && !$p['mon_role']) throw new ErreurMetier('Tu ne participes pas à ce projet.');
    $p['gestion'] = est_admin() || $p['mon_role'] === 'Chef';
    return $p;
}
function projet_gere(int $id): array {
    $p = projet_visible($id);
    if (!$p['gestion']) throw new ErreurMetier('Seul un chef du projet ou un administrateur peut faire cette action.');
    return $p;
}
function tache_visible(int $id): array {
    $t = ligne('SELECT * FROM tache WHERE id_tache = ?', [$id]);
    if (!$t) throw new ErreurMetier('Cette tâche n\'existe pas.');
    $t['projet'] = projet_visible((int) $t['id_projet']);
    return $t;
}

// --- Lecture des formulaires ---
function texte(string $nom, int $max, bool $obligatoire = true): ?string {
    $v = isset($_POST[$nom]) && is_string($_POST[$nom]) ? trim($_POST[$nom]) : '';
    if ($v === '') {
        if ($obligatoire) throw new ErreurMetier('Remplis tous les champs obligatoires.');
        return null;
    }
    if (mb_strlen($v) > $max) throw new ErreurMetier("Un champ dépasse $max caractères.");
    return $v;
}
function choix(string $nom, array $permis): string {
    $v = $_POST[$nom] ?? '';
    if (!in_array($v, $permis, true)) throw new ErreurMetier('Choix invalide.');
    return $v;
}
function date_saisie(string $nom): string {
    $v = texte($nom, 10);
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    if (!$d || $d->format('Y-m-d') !== $v) throw new ErreurMetier('Date invalide.');
    return $v;
}
function entier(string $nom): int { return (int) ($_POST[$nom] ?? 0); }

function options(array $valeurs, $actuel = null): string {
    $h = '';
    foreach ($valeurs as $v) $h .= '<option' . ($v === $actuel ? ' selected' : '') . '>' . e($v) . '</option>';
    return $h;
}
function badge(string $v): string {
    $c = ['À faire' => 'gris', 'En planification' => 'gris', 'En cours' => 'bleu', 'Bloqué' => 'rouge', 'En pause' => 'ocre',
          'Terminé' => 'vert', 'Haute' => 'rouge', 'Moyenne' => 'ocre', 'Basse' => 'gris'][$v] ?? 'gris';
    return "<span class=\"badge $c\">" . e($v) . '</span>';
}
function barre($pct): string {
    $pct = (int) round((float) $pct);
    return "<div class=\"barre\" role=\"img\" aria-label=\"$pct %\"><i style=\"width:$pct%\"></i></div><small>$pct %</small>";
}
function en_retard(array $t): bool { return $t['statut'] !== 'Terminé' && $t['date_fin_prevue'] < date('Y-m-d'); }
