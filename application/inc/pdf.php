<?php
// Mise en page des rapports PDF : en-tête, parties numérotées, tableaux et figures, avec la bibliothèque FPDF (bibliotheque/fpdf, licence libre).
require_once __DIR__ . '/../bibliotheque/fpdf/fpdf.php';
const ETABLISSEMENT = 'Dakar Institute of Technology';
const PAGES_RAPPORT = 3; // un rapport ne dépasse jamais ce nombre de pages

class RapportPdf extends FPDF {
    const BLEU = [0, 68, 85], NOIR = [25, 25, 25], GRIS = [100, 100, 100], FILET = [150, 150, 150], CLAIR = [205, 210, 212], ROUGE = [166, 43, 34];
    const G = 22, L = 166, BAS = 272;
    public $sujet = ''; private $attente = ''; private $section = 0; public $ligne = 6.6; // hauteur d'une barre
    private $figure = 0; private $table = 0; public $vide = 0; public $coupures = 0; // tableaux courts coupés par un changement de page

    static function t($s): string { return (string) mb_convert_encoding(strtr((string) $s, ["\u{202F}" => "\u{A0}", "'" => '’']), 'Windows-1252', 'UTF-8'); }
    static function nouveau(string $sujet): self {
        $f = new self(); $f->sujet = $sujet; $f->AliasNbPages(); $f->SetMargins(self::G, 20, self::G); $f->cMargin = 0; $f->SetAutoPageBreak(true, 297 - self::BAS); $f->SetTitle($sujet, true); $f->SetAuthor(moi()['prenom'] . ' ' . moi()['nom'], true); $f->SetCreator('DIT Projets');
        return $f;
    }
    function Footer() {
        $this->filet(self::G, 280, self::G + self::L, self::FILET, .15); $this->police('', 9, self::GRIS);
        $this->SetXY(self::G, 281.5); $this->Cell(120, 5, $this->ajuster(self::t($this->sujet), 118)); $this->SetX(self::G + self::L - 40); $this->Cell(43.4, 5, 'Page ' . $this->PageNo() . ' sur {nb}', 0, 0, 'R');
    }
    function police(string $style = '', float $taille = 11, array $c = self::NOIR): void { $this->SetFont('Times', $style, $taille); $this->SetTextColor(...$c); }
    function filet(float $x1, float $y, float $x2, array $c = self::FILET, float $e = .2): void { $this->SetDrawColor(...$c); $this->SetLineWidth($e); $this->Line($x1, $y, $x2, $y); }
    function ajuster(string $s, float $max): string { if ($this->GetStringWidth($s) <= $max) return $s; while ($s !== '' && $this->GetStringWidth($s . "\x85") > $max) $s = substr($s, 0, -1); return rtrim($s) . "\x85"; }
    function reste(float $h): void { // garde un bloc entier sur la même page, avec le titre de section qui le précède
        $titre = $this->attente; $this->attente = ''; if ($this->GetY() + $h + ($titre ? 12.5 : 0) > self::BAS) { $this->vide += self::BAS - $this->GetY(); $this->AddPage(); }
        if ($titre) { if ($this->GetY() > 21) $this->Ln(4.5); $this->police('B', 13, self::BLEU); $this->MultiCell(0, 6.5, self::t($titre), 0, 'L'); $this->Ln(1.2); }
    }

    // ---- En-tête du document : établissement, date, titre, puis tableau d'identification ----
    function entete_rapport(string $titre, string $sous, array $fiche): void {
        $this->AddPage(); $this->police('B', 11, self::BLEU); $this->Cell(100, 5.2, self::t(ETABLISSEMENT)); $this->police('', 11); $this->Cell(0, 5.2, self::t('Le ' . date_longue(date('Y-m-d'))), 0, 1, 'R');
        $this->police('', 10, self::GRIS); $this->Cell(0, 5, self::t('DIT Projets, plateforme de gestion de projets'), 0, 1); $this->filet(self::G, $this->GetY() + 2, self::G + self::L, self::BLEU, .5); $this->Ln(9);
        $this->police('B', 19, self::BLEU); $this->MultiCell(0, 8.5, self::t($titre), 0, 'C'); $this->police('', 13); $this->MultiCell(0, 6.5, self::t($sous), 0, 'C'); $this->Ln(5);
        $this->grille(array_map(function ($k, $v) { return [$k, $v]; }, array_keys($fiche), $fiche), [38, self::L - 38]); $this->Ln(2);
    }
    function section(string $titre): void { $this->attente = ++$this->section . '. ' . $titre; } // écrit avec le premier bloc de la section
    function legende(string $quoi, string $s): void { $n = $quoi === 'Figure' ? ++$this->figure : ++$this->table; $this->police('I', 10, self::GRIS); $this->MultiCell(0, 4.8, self::t("$quoi $n : $s"), 0, 'C'); $this->Ln(1.5); }
    function decouper(string $s, float $l): array { // lignes d'un texte dans une largeur, avec la police en cours
        $r = ['']; $k = 0;
        foreach (explode(' ', self::t($s)) as $m) {
            $e = $r[$k] === '' ? $m : $r[$k] . ' ' . $m; if ($this->GetStringWidth($e) <= $l) { $r[$k] = $e; continue; }
            if ($r[$k] !== '') $r[++$k] = ''; foreach (str_split($m) as $c) { if ($this->GetStringWidth($r[$k] . $c) > $l) $r[++$k] = ''; $r[$k] .= $c; }
        }
        return $r;
    }
    function rang(array $vals, array $larg, array $sens, string $style, float $taille, float $marge = 1.3): float { // écrit un rang, sans filet, et renvoie sa hauteur
        $this->police($style, $taille); $cases = []; foreach (array_values($vals) as $i => $v) $cases[$i] = $this->decouper((string) (is_array($v) ? $v[0] : $v), $larg[$i] - 3); $pas = $taille * .42; $h = max(array_map('count', $cases)) * $pas + 2 * $marge;
        if ($this->GetY() + $h > self::BAS) return 0;
        $x = self::G; $y = $this->GetY(); foreach ($cases as $i => $ls) { $this->SetTextColor(...(is_array($vals[$i]) ? $vals[$i][1] : self::NOIR)); foreach ($ls as $k => $t) { $w = $this->GetStringWidth($t); $this->Text($sens[$i] === 'R' ? $x + $larg[$i] - 1.5 - $w : ($sens[$i] === 'C' ? $x + ($larg[$i] - $w) / 2 : $x + 1.5), $y + $marge + $k * $pas + $pas * .78, $t); } $x += $larg[$i]; }
        $this->SetXY(self::G, $y + $h); return $h;
    }
    function grille(array $rangs, array $larg): void { // fiche d'identification, encadrée de filets fins
        $this->SetDrawColor(...self::FILET); $this->SetLineWidth(.2);
        foreach ($rangs as [$k, $v]) { $y = $this->GetY(); $h = $this->rang(["", $v], $larg, ['L', 'L'], '', 10.5); $this->police('B', 10.5); $this->Text(self::G + 1.5, $y + 1.3 + 10.5 * .42 * .78, self::t($k)); $this->SetDrawColor(...self::FILET); $this->SetLineWidth(.2); $this->Rect(self::G, $y, $larg[0], $h); $this->Rect(self::G + $larg[0], $y, $larg[1], $h); $this->SetXY(self::G, $y + $h); }
    }
    // Tableau classique à filets fins. Colonnes : [titre, largeur, sens]. Les textes longs passent à la ligne, l'en-tête est repris sur chaque page.
    function tableau(string $legende, array $cols, array $rangs, int $max): void {
        $larg = array_column($cols, 1); $sens = array_column($cols, 2); $n = count($rangs); $rangs = array_slice($rangs, 0, $max); $this->reste(16 + 6.5 * min(4, count($rangs))); $this->Ln(1); $this->legende('Tableau', $legende . ($n > $max ? " ($max lignes sur $n)" : ''));
        $tete = function () use ($cols, $larg, $sens) { $this->filet(self::G, $this->GetY(), self::G + self::L, self::BLEU, .4); $this->rang(array_column($cols, 0), $larg, $sens, 'B', 10); $this->filet(self::G, $this->GetY(), self::G + self::L, self::BLEU, .25); };
        $tete(); foreach ($rangs as $i => $r) { if (!$this->rang($r, $larg, $sens, '', 10)) { $this->AddPage(); if (count($rangs) <= 12) $this->coupures++; $tete(); $this->rang($r, $larg, $sens, '', 10); } $this->filet(self::G, $this->GetY(), self::G + self::L, $i + 1 === count($rangs) ? self::BLEU : self::CLAIR, $i + 1 === count($rangs) ? .4 : .15); }
        $this->Ln(3.5);
    }

    function chiffres(string $legende, array $v): void { $this->police('B', 10); $l = array_map(function ($k) { return max(array_map(function ($m) { return $this->GetStringWidth(self::t($m)); }, explode(' ', $k))) + 3.2; }, array_keys($v)); $plus = (self::L - array_sum($l)) / count($v); $this->tableau($legende, array_map(function ($k, $x) use ($plus) { return [$k, $x + $plus, 'C']; }, array_keys($v), $l), [array_values($v)], 1); }

    // ---- Figures ----
    function trace(array $pts, array $c, float $e, string $tirets = ''): void { $this->SetDrawColor(...$c); $this->SetLineWidth($e); $s = ''; foreach ($pts as $i => [$x, $y]) $s .= sprintf('%.2F %.2F %s ', $x * $this->k, ($this->h - $y) * $this->k, $i ? 'l' : 'm'); $this->_out(($tirets ? "[$tirets] 0 d " : '') . $s . 'S [] 0 d'); }
    function mot(float $x, float $y, string $s, string $sens = 'L', array $c = self::NOIR, string $style = '', float $taille = 9.5, float $max = 0): void { $this->police($style, $taille, $c); $s = self::t($s); if ($max) $s = $this->ajuster($s, $max); $w = $this->GetStringWidth($s); $this->Text($sens === 'R' ? $x - $w : ($sens === 'C' ? $x - $w / 2 : $x), $y, $s); }
    // Nombre cumulé de tâches prévues et terminées, de $debut à $fin.
    function courbe(string $legende, array $taches, string $debut, string $fin, float $h = 58): void {
        $this->reste($h + 9); $auj = date('Y-m-d'); $y = $this->GetY() + 7; $gx = self::G + 10; $gl = self::L - 34; $gh = $h - 14; $bas = $y + $gh; $j0 = strtotime($debut); $jours = max(1, (int) round((strtotime($fin) - $j0) / 86400)); $n = count($taches); $pas = max(1, (int) ceil($n / 5)); $haut = (int) ceil($n / $pas) * $pas;
        $px = function ($d) use ($gx, $gl, $j0, $jours) { return $gx + $gl * min(1, max(0, (strtotime($d) - $j0) / 86400 / $jours)); }; $py = function ($v) use ($bas, $gh, $haut) { return $bas - $gh * $v / $haut; };
        for ($v = 0; $v <= $haut; $v += $pas) { if ($v) $this->filet($gx, $py($v), $gx + $gl, self::CLAIR, .12); $this->mot($gx - 2, $py($v) + 1.2, (string) $v, 'R'); }
        $this->filet($gx, $bas, $gx + $gl, self::NOIR, .25); $this->trace([[$gx, $y - 2], [$gx, $bas]], self::NOIR, .25);
        $saut = (int) max(1, ceil($jours / 30.4 / 7)); $m = strtotime(date('Y-m-01', $j0)); if ($m < $j0) $m = strtotime('+1 month', $m); for ($k = 0; $m <= strtotime($fin); $m = strtotime('+1 month', $m), $k++) { $a = $px(date('Y-m-d', $m)); $this->trace([[$a, $bas], [$a, $bas + 1.2]], self::NOIR, .25); if ($k % $saut === 0) $this->mot($a, $bas + 5, MOIS[date('n', $m) - 1] . ' ' . date('Y', $m), 'C'); }
        $serie = function (array $dates, string $max) use ($debut, $px, $py) { sort($dates); $v = count(array_filter($dates, function ($d) use ($debut) { return $d < $debut; })); $p = [[$px($debut), $py($v)]]; foreach (array_count_values($dates) as $d => $q) if ($d >= $debut && $d <= $max) { $p[] = [$px($d), $py($v)]; $v += $q; $p[] = [$px($d), $py($v)]; } $p[] = [$px($max), $py($v)]; return [$p, $v]; };
        $finies = array_map(function ($t) use ($auj) { return min($auj, $t['fini_le'] ?: $t['date_fin_prevue']); }, array_values(array_filter($taches, function ($t) { return $t['statut'] === 'Terminé'; })));
        [$p, $v] = $serie(array_column($taches, 'date_fin_prevue'), $fin); $this->trace($p, self::GRIS, .35, '3 2'); $bout = end($p);
        if ($auj >= $debut) { [$q, $w] = $serie($finies, min($auj, $fin)); $this->trace($q, self::BLEU, .75); $b = end($q); $this->mot($b[0] + 1.5, $b[1] + ($auj >= $fin ? 1.2 : ($bas - $b[1] < 5 ? -1.5 : 4)), "Terminées : $w", 'L', self::BLEU, 'B'); if ($auj >= $fin && abs($b[1] - $bout[1]) < 4) $bout[1] -= 4.5; }
        if ($auj > $debut && $auj < $fin) { $a = $px($auj); $this->trace([[$a, $y - 2], [$a, $bas]], self::GRIS, .15, '1 1.5'); $this->mot($a, $y - 3, 'aujourd\'hui', 'C', self::GRIS, 'I', 9); }
        $this->mot($bout[0] + 1.5, $bout[1] + 1.2, "Prévues : $v", 'L', self::GRIS); $this->SetY($bas + 7.5); $this->legende('Figure', $legende);
    }
    // Barres horizontales : une part pleine et, à la suite, une part grise. $rangs : [nom, plein, gris, texte, couleur du texte]. $repere : position d'un trait, ou null.
    function barres(string $legende, array $rangs, float $max, float $nom = 46, float $fin = 34): void {
        $p = $this->ligne; $this->reste(count($rangs) * $p + 10); $y = $this->GetY() + 1; $x = self::G + $nom; $gl = self::L - $nom - $fin; $h = count($rangs) * $p;
        foreach ($rangs as $i => $r) { [$n, $a, $b, $t, $c, $rep] = $r + [4 => self::NOIR, 5 => null]; $yy = $y + $i * $p; $this->mot($x - 2.5, $yy + $p / 2 + 1.1, $n, 'R', self::NOIR, '', 10, $nom - 3); $u = $gl * $a / $max; $v = $gl * $b / $max; if ($u > 0) { $this->SetFillColor(...self::BLEU); $this->Rect($x, $yy + 1.1, $u, $p - 2.4, 'F'); } if ($v > 0) { $this->SetFillColor(...self::CLAIR); $this->Rect($x + $u, $yy + 1.1, $v, $p - 2.4, 'F'); }
            if ($rep !== null) { $this->SetFillColor(...self::NOIR); $this->Rect($x + $gl * $rep / $max - .3, $yy + .3, .6, $p - .8, 'F'); } $this->mot($x + ($rep === null ? $u + $v : $gl) + 2, $yy + $p / 2 + 1.1, $t, 'L', $c, '', 10, self::L - $nom - ($rep === null ? $u + $v : $gl) - 2); }
        $this->trace([[$x, $y], [$x, $y + $h]], self::NOIR, .25); $this->SetY($y + $h + 2); $this->legende('Figure', $legende);
    }
}

// Compose le rapport avec plusieurs réglages et garde le meilleur : pas plus de PAGES_RAPPORT pages, pas de tableau court coupé, peu de vide en bas des pages, pas de dernière page presque vide.
// $ecrire($f, $max, $h) : $max rangs par liste au plus, figures de hauteur $h. Les listes ne sont réduites que si le rapport est trop long.
function composer_rapport(string $sujet, callable $ecrire): string {
    $f = null;
    foreach ([40, 24, 15, 10, 6, 4] as $max) {
        $mieux = null; $note = INF;
        foreach ([60, 54, 48, 42, 38] as $i => $h) {
            $f = RapportPdf::nouveau($sujet); $f->ligne = max(5.2, 6.6 - .45 * $i); $ecrire($f, $max, $h); if ($f->PageNo() > PAGES_RAPPORT) continue;
            $n = 2 * $f->coupures + ($f->PageNo() > 1 && $f->GetY() < 110 ? 3 : 0) + $f->vide / 40 + $i / 10; if ($n < $note) { $note = $n; $mieux = $f; }
        }
        if ($mieux) return $mieux->Output('S');
    }
    return $f->Output('S');
}

// ---- Dates et textes ----
function date_longue(string $d): string { $t = strtotime($d); return (date('j', $t) === '1' ? '1er' : date('j', $t)) . "\u{A0}" . mb_strtolower(MOIS_LONGS[date('n', $t) - 1]) . ' ' . date('Y', $t); }
function date_num(string $d): string { return date('d/m/Y', strtotime($d)); }
function enumerer(array $l, int $max = 99): string { $l = array_values($l); if (count($l) > $max) { $k = count($l) - $max + 1; $l = array_merge(array_slice($l, 0, $max - 1), [$k . ' autres']); } $d = array_pop($l); return $l ? implode(', ', $l) . ' et ' . $d : (string) $d; }
function resserrer(?string $s, int $max): string { $s = trim((string) preg_replace('/\s+/u', ' ', (string) $s)); if (mb_strlen($s) > $max) $s = preg_replace('/\s+\S*$/u', '', mb_substr($s, 0, $max)) . '…'; return $s; }
function temps_ecoule(array $p): float { // part de la durée prévue déjà passée, en %
    $duree = max(1, (strtotime($p['date_fin_prevue']) - strtotime($p['date_debut'])) / 86400);
    return min(100, max(0, -100 * ecart_jours($p['date_debut']) / $duree));
}
