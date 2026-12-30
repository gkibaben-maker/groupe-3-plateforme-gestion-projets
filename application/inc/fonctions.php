<?php
const STATUTS_TACHE  = ['À faire', 'En cours', 'Bloqué', 'Terminé'];
const STATUTS_PROJET = ['En planification', 'En cours', 'En pause', 'Terminé'];
const PRIORITES      = ['Haute', 'Moyenne', 'Basse'];
const ROLES          = ['Admin', 'Chef de projet', 'Membre'];
// Cycle de vie d'un projet : la même règle est imposée par le trigger trg_projet_avant_modif.
const SUITE_PROJET   = ['En planification' => ['En cours'], 'En cours' => ['En pause', 'Terminé'], 'En pause' => ['En cours'], 'Terminé' => ['En cours']];
const EXTENSIONS     = ['pdf' => 'PDF', 'doc' => 'Word', 'docx' => 'Word', 'xls' => 'Excel', 'xlsx' => 'Excel',
                        'csv' => 'CSV', 'txt' => 'Texte', 'png' => 'Image', 'jpg' => 'Image', 'jpeg' => 'Image',
                        'ppt' => 'PowerPoint', 'pptx' => 'PowerPoint', 'zip' => 'Archive'];
const TAILLE_MAX     = 10485760; // 10 Mo

class ErreurMetier extends Exception {}
// Erreurs de saisie : un message par champ, affiché sous le champ.
class ErreurSaisie extends ErreurMetier {
    public $champs;
    function __construct(array $champs) { $this->champs = $champs; parent::__construct(count($champs) > 1 ? 'Corrigez les champs signalés.' : reset($champs)); }
}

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

// Traduit une erreur de la base en message clair.
function message_base(PDOException $x): string {
    $code = $x->errorInfo[1] ?? 0;
    $txt = (string) ($x->errorInfo[2] ?? '');
    if ($code == 1644) return $txt; // règle de gestion refusée par un trigger
    if (in_array($code, [4025, 3819])) {
        $regles = ['ck_projet_dates' => 'La fin du projet doit suivre son début.', 'ck_projet_budget' => 'Le budget ne peut pas être négatif.', 'ck_projet_titre' => 'Le titre doit avoir au moins 3 caractères.',
            'ck_tache_dates' => 'La fin de la tâche doit suivre son début.', 'ck_tache_titre' => 'Le titre doit avoir au moins 3 caractères.', 'ck_tache_avancement' => 'L\'avancement va de 0 à 100 %.',
            'ck_tache_coherence' => 'Le statut et l\'avancement ne vont pas ensemble.', 'ck_utilisateur_email' => 'L\'adresse email n\'est pas valide.', 'ck_utilisateur_telephone' => 'Le numéro de téléphone n\'est pas valide.',
            'ck_utilisateur_nom' => 'Le nom et le prénom doivent avoir au moins 2 caractères.', 'ck_document_taille' => 'Un document fait 10 Mo au plus.'];
        foreach ($regles as $nom => $m) if (strpos($txt, $nom) !== false) return $m;
        return 'Une valeur ne respecte pas les règles de la base.';
    }
    if ($code == 1062) return strpos($txt, 'email') !== false ? 'Un compte utilise déjà cette adresse email.' : (strpos($txt, 'equipe_nom') !== false ? 'Une équipe porte déjà ce nom.' : 'Cet élément existe déjà.');
    if ($code == 1451) return 'Cet élément est encore utilisé ailleurs, il ne peut pas être supprimé.';
    return 'La base de données a refusé l\'opération.';
}

function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function url(string $page, array $p = []): string { return 'index.php?' . http_build_query(['page' => $page] + $p); }
function texte_url(string $nom): string { return is_string($_GET[$nom] ?? null) ? $_GET[$nom] : ''; }
function nom_fichier_sur(string $s): string { return trim((string) preg_replace('/[\\\\\/:*?"<>|\x00-\x1f]+/', ' ', $s)); }
function est_ajax(): bool { return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'; }
function repondre_json(array $d, int $code = 200) { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
function aller(string $page, array $p = []) {
    if (est_ajax()) repondre_json(['aller' => url($page, $p)]);
    header('Location: ' . url($page, $p));
    exit;
}
function message(string $texte, string $type = 'ok') { $_SESSION['message'] = [$texte, $type]; }

const MOIS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
function date_fr($d, bool $heure = false): string {
    if (!$d) return 'Non renseigné';
    $t = strtotime($d);
    return (int) date('j', $t) . ' ' . MOIS[date('n', $t) - 1] . (date('Y', $t) !== date('Y') || !$heure ? ' ' . date('Y', $t) : '') . ($heure ? ' à ' . date('H:i', $t) : '');
}
function date_courte($d): string { $t = strtotime($d); return (int) date('j', $t) . ' ' . MOIS[date('n', $t) - 1]; }
function il_y_a($d): string {
    $s = max(0, time() - strtotime($d));
    if ($s < 60) return 'à l\'instant';
    if ($s < 3600) return 'il y a ' . intdiv($s, 60) . ' min';
    if ($s < 86400) return 'il y a ' . intdiv($s, 3600) . ' h';
    if ($s < 7 * 86400) return 'il y a ' . intdiv($s, 86400) . ' j';
    return 'le ' . date_fr($d);
}
function ecart_jours(string $d): int { return (int) round((strtotime($d) - strtotime(date('Y-m-d'))) / 86400); }
function echeance(array $t): string {
    if ($t['statut'] === 'Terminé') return date_courte($t['date_fin_prevue']);
    $j = ecart_jours($t['date_fin_prevue']);
    if ($j < 0) return '<b class="retard">' . -$j . ' j de retard</b>';
    if ($j === 0) return '<b class="bientot">Aujourd\'hui</b>';
    if ($j === 1) return '<b class="bientot">Demain</b>';
    return $j <= 7 ? "Dans $j jours" : date_courte($t['date_fin_prevue']);
}
function nombre($n): string { return number_format((float) $n, 0, ',', "\u{202F}"); }
function montant($n): string { return nombre($n) . ' FCFA'; }
function montant_court($n): string { return $n >= 1e6 ? str_replace('.', ',', (string) round($n / 1e6, 1)) . ' M' : nombre($n); }
function pluriel(int $n, string $mot, ?string $pl = null): string { return $n . ' ' . ($n > 1 ? ($pl ?? $mot . 's') : $mot); }

function jeton(): string {
    if (empty($_SESSION['jeton'])) $_SESSION['jeton'] = bin2hex(random_bytes(24));
    return $_SESSION['jeton'];
}
function champ_jeton(string $action, array $caches = []): string {
    $h = '<input type="hidden" name="jeton" value="' . jeton() . '"><input type="hidden" name="action" value="' . e($action) . '">';
    foreach ($caches as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    return $h;
}

function moi(): ?array { return $GLOBALS['moi'] ?? null; }
function mon_id(): int { return (int) moi()['id_utilisateur']; }
function est_admin(): bool { return moi()['role'] === 'Admin'; }
function peut_creer_projet(): bool { return moi()['role'] !== 'Membre'; }

// --- Droits : vérifiés à chaque lecture et à chaque action, côté serveur ---
function filtre_projets(): array {
    if (est_admin()) return ['1=1', []];
    return ['p.id_projet IN (SELECT id_projet FROM participer WHERE id_utilisateur=?)', [mon_id()]];
}
function projet_visible(int $id): array {
    $p = ligne('SELECT p.*, e.nom AS equipe FROM projet p JOIN equipe e ON e.id_equipe = p.id_equipe WHERE p.id_projet = ?', [$id]);
    if (!$p) throw new ErreurMetier('Ce projet n\'existe pas.');
    $p['mon_role'] = valeur('SELECT role_dans_projet FROM participer WHERE id_projet = ? AND id_utilisateur = ?', [$id, mon_id()]);
    if (!est_admin() && !$p['mon_role']) throw new ErreurMetier('Vous ne participez pas à ce projet.');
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
    $t['assignee'] = (bool) valeur('SELECT 1 FROM assigner WHERE id_tache=? AND id_utilisateur=?', [$id, mon_id()]);
    $t['avancer'] = ($t['projet']['gestion'] || $t['assignee']) && $t['projet']['statut'] === 'En cours';
    return $t;
}

// Une équipe est gérée par la personne qui l'a créée et par les administrateurs.
function equipe_visible(int $id): array {
    $q = ligne("SELECT e.*, CONCAT(u.prenom,' ',u.nom) createur, (SELECT COUNT(*) FROM appartenir m WHERE m.id_equipe=e.id_equipe AND m.id_utilisateur=?) dedans FROM equipe e JOIN utilisateur u ON u.id_utilisateur=e.id_createur WHERE e.id_equipe=?", [mon_id(), $id]);
    if (!$q) throw new ErreurMetier('Cette équipe n\'existe pas.');
    $q['gestion'] = est_admin() || (int) $q['id_createur'] === mon_id();
    return $q;
}
function equipe_geree(int $id): array {
    $q = equipe_visible($id);
    if (!$q['gestion']) throw new ErreurMetier('Seuls le créateur de l\'équipe et les administrateurs peuvent la gérer.');
    return $q;
}

// --- Lecture des formulaires : toutes les erreurs sont rassemblées avant d'être affichées ---
class Saisie {
    private $err = [];
    function erreur(string $champ, string $m): void { if (!isset($this->err[$champ])) $this->err[$champ] = $m; }
    private function brut(string $n): string { return isset($_POST[$n]) && is_string($_POST[$n]) ? trim($_POST[$n]) : ''; }
    function texte(string $n, int $min, int $max): ?string {
        $v = $this->brut($n);
        if ($v === '') { if ($min) $this->erreur($n, 'Ce champ est obligatoire.'); return null; }
        if (mb_strlen($v) < $min) $this->erreur($n, "Écrivez au moins $min caractères.");
        if (mb_strlen($v) > $max) $this->erreur($n, "Ce champ est limité à $max caractères.");
        return $v;
    }
    function choix(string $n, array $permis): string {
        $v = $this->brut($n);
        if (!in_array($v, $permis, true)) $this->erreur($n, 'Choisissez une valeur de la liste.');
        return $v;
    }
    function date(string $n): string {
        $v = $this->brut($n);
        $d = DateTime::createFromFormat('!Y-m-d', $v);
        if (!$d || $d->format('Y-m-d') !== $v) $this->erreur($n, $v === '' ? 'Indiquez une date.' : 'Cette date n\'existe pas.');
        elseif ($v < '2000-01-01' || $v > '2100-12-31') $this->erreur($n, 'Cette date est hors limites.');
        return $v;
    }
    function periode(string $a, string $b): array {
        $x = $this->date($a); $y = $this->date($b);
        if (!isset($this->err[$a]) && !isset($this->err[$b]) && $y < $x) $this->erreur($b, 'La fin doit suivre le début.');
        return [$x, $y];
    }
    function montant(string $n): string {
        $v = str_replace([' ', "\u{202F}", "\u{A0}", ','], ['', '', '', '.'], $this->brut($n));
        if (!preg_match('/^\d{1,13}(\.\d{1,2})?$/', $v)) $this->erreur($n, 'Indiquez un montant positif, par exemple 5000000.');
        return $v;
    }
    function email(string $n): ?string {
        $v = $this->texte($n, 1, 150);
        if ($v !== null && !filter_var($v, FILTER_VALIDATE_EMAIL)) $this->erreur($n, 'Cette adresse email n\'est pas valide.');
        return $v === null ? null : mb_strtolower($v);
    }
    function telephone(string $n): ?string {
        $v = $this->brut($n);
        if ($v === '') return null;
        if (!preg_match('/^\+?[0-9][0-9 ]{6,18}[0-9]$/', $v)) $this->erreur($n, 'Écrivez le numéro avec des chiffres, par exemple +221 77 000 00 00.');
        return $v;
    }
    function mot_de_passe(string $n): string {
        $v = (string) ($_POST[$n] ?? '');
        if (strlen($v) < 8 || strlen($v) > 72 || !preg_match('/\p{L}/u', $v) || !preg_match('/\d/', $v)) $this->erreur($n, 'Il faut au moins 8 caractères, avec une lettre et un chiffre.');
        return $v;
    }
    function verifier(): void { if ($this->err) throw new ErreurSaisie($this->err); }
}
function entier(string $nom): int { return (int) ($_POST[$nom] ?? 0); }

// --- Petits composants d'affichage ---
function options(array $valeurs, $actuel = null): string {
    $h = '';
    foreach ($valeurs as $v) $h .= '<option' . ($v === $actuel ? ' selected' : '') . '>' . e($v) . '</option>';
    return $h;
}
function champ(string $nom, string $label, string $controle, string $aide = ''): string {
    return '<div class="champ" data-champ="' . e($nom) . '"><label for="f-' . e($nom) . '">' . e($label) . '</label>' . $controle
        . ($aide ? '<p class="aide">' . e($aide) . '</p>' : '') . '<p class="erreur" role="alert" hidden></p></div>';
}
const ICONES_STATUT = ['À faire' => 'circle-dashed', 'En planification' => 'circle-dashed', 'En cours' => 'circle-play', 'Bloqué' => 'octagon-x', 'En pause' => 'circle-pause', 'Terminé' => 'circle-check'];
const CLASSES_STATUT = ['À faire' => 'attente', 'En planification' => 'attente', 'En cours' => 'cours', 'Bloqué' => 'bloque', 'En pause' => 'pause', 'Terminé' => 'fini'];
function statut(string $v): string { return '<span class="statut s-' . CLASSES_STATUT[$v] . '">' . ic(ICONES_STATUT[$v]) . e($v) . '</span>'; }
function priorite(string $v): string {
    $n = ['Haute' => 3, 'Moyenne' => 2, 'Basse' => 1][$v];
    return '<span class="prio p' . $n . '" title="Priorité ' . mb_strtolower($v) . '"><i></i><i></i><i></i><span>' . e($v) . '</span></span>';
}
function barre($pct, string $classe = ''): string {
    $pct = (int) round((float) $pct);
    return '<div class="jauge ' . $classe . '"><div><i style="width:' . $pct . '%"></i></div><b>' . $pct . "\u{A0}%</b></div>";
}
function avatar(?string $nom, int $id = 0): string {
    if (!$nom) return '<span class="avatar vide" title="Personne">' . ic('user-round') . '</span>';
    $i = '';
    foreach (preg_split('/\s+/', $nom) as $m) if (mb_strlen($i) < 2) $i .= mb_strtoupper(mb_substr($m, 0, 1));
    return '<span class="avatar a' . ($id % 6) . '" title="' . e($nom) . '">' . e($i) . '</span>';
}
// $brut : « id|nom;id|nom » construit par GROUP_CONCAT
function avatars(?string $brut, int $max = 4): string {
    if (!$brut) return '<span class="avatars">' . avatar(null) . '</span>';
    $l = explode(';;', $brut); $h = '<span class="avatars">';
    foreach (array_slice($l, 0, $max) as $x) { [$i, $n] = explode('|', $x, 2); $h .= avatar($n, (int) $i); }
    if (count($l) > $max) $h .= '<span class="avatar plus">+' . (count($l) - $max) . '</span>';
    return $h . '</span>';
}
const SQL_GENS = "GROUP_CONCAT(DISTINCT CONCAT(u.id_utilisateur,'|',u.prenom,' ',u.nom) ORDER BY u.nom SEPARATOR ';;')";
function vide(string $icone, string $titre, string $texte = ''): string { return '<div class="vide">' . ic($icone) . '<b>' . e($titre) . '</b>' . ($texte ? '<p>' . e($texte) . '</p>' : '') . '</div>'; }
function en_retard(array $t): bool { return $t['statut'] !== 'Terminé' && $t['date_fin_prevue'] < date('Y-m-d'); }
function bouton_action(string $action, array $caches, string $contenu, string $classe = 'btn', string $confirmer = ''): string {
    return '<form method="post"' . ($confirmer ? ' data-confirmer="' . e($confirmer) . '"' : '') . '>' . champ_jeton($action, $caches) . '<button class="' . $classe . '">' . $contenu . '</button></form>';
}
