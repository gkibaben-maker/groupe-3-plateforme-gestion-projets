<?php
// Rapports en PDF (un projet, ou tous les projets visibles), écrits avec la bibliothèque FPDF (bibliotheque/fpdf, licence libre).
require_once __DIR__ . '/../bibliotheque/fpdf/fpdf.php';

class RapportPdf extends FPDF {
    const COULEURS = ['Terminé' => [0, 106, 98], 'En cours' => [135, 84, 0], 'Bloqué' => [166, 43, 34]];
    // Les polices intégrées au PDF utilisent le codage Windows-1252.
    static function t($s): string { return (string) mb_convert_encoding(str_replace("\u{202F}", "\u{A0}", (string) $s), 'Windows-1252', 'UTF-8'); }
    function encre(array $c = [13, 33, 41]): void { $this->SetTextColor(...$c); }
    function Footer() {
        $this->SetY(-14); $this->SetFont('Helvetica', '', 8); $this->encre([84, 103, 111]);
        $this->Cell(0, 6, self::t('DIT Projets, rapport du ' . date_fr(date('Y-m-d'))), 0, 0, 'L');
        $this->SetX(-40); $this->Cell(24, 6, 'Page ' . $this->PageNo() . ' / {nb}', 0, 0, 'R');
    }
    function intertitre(string $s): void {
        if ($this->GetY() > 245) $this->AddPage();
        $this->Ln(5); $this->SetFont('Helvetica', 'B', 12); $this->encre([0, 68, 85]); $this->Cell(0, 7, self::t($s), 0, 1); $this->Ln(1);
    }
    function paragraphe(string $s): void { $this->SetFont('Helvetica', '', 10); $this->encre(); $this->MultiCell(0, 5.2, self::t($s)); }
    function couper(string $s, float $l): array { // découpe un texte codé en lignes de largeur $l
        $lignes = ['']; $k = 0;
        foreach (explode(' ', $s) as $mot) {
            $essai = $lignes[$k] === '' ? $mot : $lignes[$k] . ' ' . $mot;
            if ($this->GetStringWidth($essai) <= $l) { $lignes[$k] = $essai; continue; }
            if ($lignes[$k] !== '') $lignes[++$k] = '';
            foreach (str_split($mot) as $c) { if ($this->GetStringWidth($lignes[$k] . $c) > $l) $lignes[++$k] = ''; $lignes[$k] .= $c; }
        }
        return $lignes;
    }
    function tableau(array $tetes, array $largeurs, array $rangs): void {
        $entete = function () use ($tetes, $largeurs) {
            $this->SetFont('Helvetica', 'B', 9); $this->SetFillColor(0, 68, 85); $this->SetTextColor(255, 255, 255);
            foreach ($tetes as $i => $x) $this->Cell($largeurs[$i], 8, ' ' . self::t($x), 0, 0, 'L', true);
            $this->Ln();
        };
        $entete(); $this->SetDrawColor(219, 227, 230);
        foreach ($rangs as $r) {
            $this->SetFont('Helvetica', '', 9); $h = 0; $cases = [];
            foreach ($r as $i => $x) { $cases[$i] = $this->couper(self::t($x), $largeurs[$i] - 4); $h = max($h, count($cases[$i])); }
            $h = $h * 4.6 + 3.4;
            if ($this->GetY() + $h > 277) { $this->AddPage(); $entete(); $this->SetFont('Helvetica', '', 9); }
            $x0 = $this->GetX(); $y0 = $this->GetY();
            foreach ($cases as $i => $ls) {
                $this->encre(self::COULEURS[$r[$i]] ?? [13, 33, 41]);
                foreach ($ls as $k => $l) { $this->SetXY($x0 + array_sum(array_slice($largeurs, 0, $i)) + 1, $y0 + 1.7 + $k * 4.6); $this->Cell($largeurs[$i] - 2, 4.6, $l); }
            }
            $this->Line($x0, $y0 + $h, $x0 + array_sum($largeurs), $y0 + $h); $this->SetXY($x0, $y0 + $h);
        }
    }
}

function nouveau_rapport(string $titre): RapportPdf {
    $f = new RapportPdf(); $f->AliasNbPages(); $f->SetMargins(16, 16, 16); $f->SetAutoPageBreak(true, 18);
    $f->SetTitle($titre, true); $f->SetCreator('DIT Projets');
    return $f;
}

function telecharger_rapport(int $id): void {
    $p = projet_visible($id); $f = nouveau_rapport($p['titre']);
    ecrire_projet($f, $p);
    envoyer_fichier('Rapport ' . nom_fichier_sur($p['titre']) . '.pdf', $f->Output('S'));
}

// Tous les projets visibles par la personne : une synthèse, puis le détail de chaque projet.
function telecharger_rapports(string $statut): void {
    $statut = in_array($statut, STATUTS_PROJET, true) ? $statut : '';
    $l = projets_rapport($statut);
    if (!$l) throw new ErreurMetier('Aucun projet à mettre dans le rapport.');
    $f = nouveau_rapport('Rapport des projets');
    titre_rapport($f, (est_admin() ? 'Tous les projets' : 'Projets de ' . moi()['prenom'] . ' ' . moi()['nom']) . ($statut ? ', statut « ' . $statut . ' »' : ''), 'Rapport des projets');
    $s = function (string $c) use ($l) { return (int) array_sum(array_column($l, $c)); };
    $f->paragraphe(pluriel(count($l), 'projet') . ', ' . pluriel($s('nb'), 'tâche') . ' dont ' . pluriel($s('finies'), 'terminée') . ', ' . $s('retard') . ' en retard et ' . pluriel($s('bloquees'), 'bloquée') . '. Budget total : ' . montant(array_sum(array_column($l, 'budget'))) . '.');
    $f->Ln(4);
    $f->tableau(['Projet', 'Statut', 'Échéance', 'Prévision', 'Avancé', 'Terminées', 'Budget'], [39, 27, 24, 34, 14, 19, 21], array_map(function ($p) { return [$p['titre'], $p['statut'], date_fr($p['date_fin_prevue']), prevision($p)['niveau'] ? prevision($p)['texte'] : '', round($p['avancement']) . ' %', $p['finies'] . ' sur ' . $p['nb'], nombre($p['budget'])]; }, $l));
    foreach ($l as $p) ecrire_projet($f, $p);
    envoyer_fichier('Rapport des projets' . ($statut ? ' ' . mb_strtolower($statut) : '') . ' ' . date('Y-m-d') . '.pdf', $f->Output('S'));
}

function titre_rapport(RapportPdf $f, string $sur, string $titre): void {
    $f->AddPage(); $f->SetFillColor(0, 68, 85); $f->Rect(0, 0, 210, 4, 'F');
    $f->SetFont('Helvetica', '', 10); $f->encre([84, 103, 111]); $f->MultiCell(0, 6, RapportPdf::t($sur), 0, 'L');
    $f->SetFont('Helvetica', 'B', 20); $f->encre([0, 68, 85]); $f->MultiCell(0, 9, RapportPdf::t($titre), 0, 'L');
    $f->Ln(3);
}

function telecharger_membres(int $projet): void {
    $p = $projet ? projet_visible($projet) : null; $l = bilan_membres($p ? [$projet] : []);
    if (!$l) throw new ErreurMetier('Aucune personne à mettre dans le bilan.');
    $f = nouveau_rapport('Bilan par membre');
    titre_rapport($f, $p ? 'Projet ' . $p['titre'] : (est_admin() ? 'Tous les projets' : 'Projets de ' . moi()['prenom'] . ' ' . moi()['nom']), 'Bilan par membre');
    $f->tableau(['Personne', 'Rôle', 'Projets', 'Tâches', 'Terminées', 'En cours', 'Bloquées', 'À faire', 'En retard'], [38, 27, 15, 14, 19, 16, 17, 14, 18], array_map(function ($m) { return array_map('strval', [$m['nom'], $m['role'], $m['projets'], $m['total'], $m['finies'], $m['cours'], $m['bloquees'], $m['afaire'], $m['retard']]); }, $l));
    $f->Ln(4); $f->paragraphe('Une tâche assignée à plusieurs personnes compte pour chacune.');
    envoyer_fichier('Bilan par membre' . ($p ? ' ' . nom_fichier_sur($p['titre']) : '') . ' ' . date('Y-m-d') . '.pdf', $f->Output('S'));
}

function ecrire_projet(RapportPdf $f, array $p): void {
    $r = donnees_rapport($p); $t = ['RapportPdf', 't']; $v = prevision($p);
    titre_rapport($f, 'Rapport de projet, ' . $p['equipe'], $p['titre']);
    if ($p['description']) $f->paragraphe($p['description']);
    $f->Ln(4);
    foreach (['Statut' => $p['statut'], 'Priorité' => $p['priorite'], 'Période' => date_fr($p['date_debut']) . ' au ' . date_fr($p['date_fin_prevue']), 'Budget' => montant($p['budget']), 'Chefs de projet' => $r['chefs'] ?: 'Aucun', 'Membres' => $r['membres'] ?: 'Aucun'] + ($v['niveau'] ? ['Prévision' => $v['texte'] . ($v['fin'] ? ', fin estimée le ' . date_fr($v['fin']) : '')] : []) as $nom => $v) {
        $f->SetFont('Helvetica', '', 10); $f->encre([84, 103, 111]); $f->Cell(36, 6, $t($nom)); $f->encre(); $f->MultiCell(0, 6, $t($v), 0, 'L');
    }
    $f->intertitre('Avancement : ' . round($p['avancement']) . ' %');
    $y = $f->GetY(); $f->SetFillColor(233, 238, 240); $f->Rect(16, $y, 178, 4, 'F'); $f->SetFillColor(0, 138, 128); if ($p['avancement'] > 0) $f->Rect(16, $y, 178 * $p['avancement'] / 100, 4, 'F');
    $f->SetY($y + 7); $f->paragraphe($r['resume']);
    if ($r['attention']) { $f->intertitre('Points d\'attention'); foreach ($r['attention'] as [$a, $b]) $f->paragraphe("\u{2022} " . $a . $b); }
    if ($r['taches']) {
        $f->intertitre('Tâches');
        $f->tableau(['Tâche', 'Assignée à', 'Période', 'Priorité', 'Statut', 'Avancé'], [48, 42, 36, 18, 19, 15], array_map(function ($x) { return [$x['titre'], $x['noms'] ?? 'Backlog', date_courte($x['date_debut_prevue']) . ' au ' . date_courte($x['date_fin_prevue']), $x['priorite'], $x['statut'], $x['avancement'] . ' %']; }, $r['taches']));
    }
    if ($r['docs']) {
        $f->intertitre('Documents');
        $f->tableau(['Fichier', 'Déposé par', 'Date', 'Taille'], [76, 50, 32, 20], array_map(function ($d) { return [$d['nom_fichier'], $d['auteur'] ?? 'Compte supprimé', date_fr($d['date_upload']), taille((int) $d['taille_ko'])]; }, $r['docs']));
    }
}
