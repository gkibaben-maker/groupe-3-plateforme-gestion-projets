<?php
// Export Excel (.xlsx) sans extension PHP particulière : un .xlsx est une archive ZIP de fichiers XML.
// Types de colonne : t texte, n nombre, m montant, p pourcentage, d date.
const STYLES_EXCEL = ['t' => 0, 'n' => 0, 'm' => 2, 'p' => 3, 'd' => 4];

function telecharger_excel(int $projet, string $statut): void {
    if ($projet) projet_visible($projet);
    $projets = array_values(array_filter(projets_rapport($projet ? '' : $statut), function ($p) use ($projet) { return !$projet || (int) $p['id_projet'] === $projet; }));
    if (!$projets) throw new ErreurMetier('Aucun projet à exporter.');
    $ids = array_map('intval', array_column($projets, 'id_projet'));
    $taches = lignes("SELECT p.titre projet, t.*, (SELECT GROUP_CONCAT(CONCAT(u.prenom,' ',u.nom) ORDER BY u.nom SEPARATOR ', ') FROM assigner x JOIN utilisateur u ON u.id_utilisateur=x.id_utilisateur WHERE x.id_tache=t.id_tache) noms
        FROM tache t JOIN projet p ON p.id_projet=t.id_projet WHERE t.id_projet IN (" . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY p.titre, t.date_debut_prevue, t.id_tache', $ids);
    $x = classeur([
        ['Projets', [['Projet', 32, 't'], ['Équipe', 24, 't'], ['Statut', 17, 't'], ['Priorité', 11, 't'], ['Début', 13, 'd'], ['Fin prévue', 13, 'd'], ['Fin estimée', 13, 'd'], ['Prévision', 30, 't'], ['Avancement', 13, 'p'], ['Tâches', 10, 'n'], ['Terminées', 12, 'n'], ['En retard', 12, 'n'], ['Bloquées', 11, 'n'], ['Budget (FCFA)', 17, 'm']],
            array_map(function ($p) { $v = prevision($p); return [$p['titre'], $p['equipe'], $p['statut'], $p['priorite'], $p['date_debut'], $p['date_fin_prevue'], $v['fin'], $v['texte'], round($p['avancement']) / 100, $p['nb'], $p['finies'], $p['retard'], $p['bloquees'], $p['budget']]; }, $projets)],
        ['Tâches', [['Projet', 32, 't'], ['Tâche', 36, 't'], ['Assignée à', 34, 't'], ['Statut', 13, 't'], ['Priorité', 11, 't'], ['Début', 13, 'd'], ['Fin prévue', 13, 'd'], ['Avancement', 13, 'p'], ['Jours de retard', 16, 'n']],
            array_map(function ($t) { return [$t['projet'], $t['titre'], $t['noms'] ?? 'Backlog', $t['statut'], $t['priorite'], $t['date_debut_prevue'], $t['date_fin_prevue'], $t['avancement'] / 100, en_retard($t) ? -ecart_jours($t['date_fin_prevue']) : 0]; }, $taches)],
        ['Membres', [['Personne', 30, 't'], ['Rôle', 17, 't'], ['Projets', 10, 'n'], ['Tâches', 10, 'n'], ['Terminées', 12, 'n'], ['En cours', 11, 'n'], ['Bloquées', 11, 'n'], ['À faire', 10, 'n'], ['En retard', 12, 'n']],
            array_map(function ($m) { return [$m['nom'], $m['role'], $m['projets'], $m['total'], $m['finies'], $m['cours'], $m['bloquees'], $m['afaire'], $m['retard']]; }, bilan_membres($ids))],
    ]);
    envoyer_fichier(($projet ? 'Projet ' . nom_fichier_sur($projets[0]['titre']) : 'Projets') . ' ' . date('Y-m-d') . '.xlsx', $x);
}

function classeur(array $feuilles): string {
    $tete = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"; $ns = 'http://schemas.openxmlformats.org/'; $f = []; $types = $liens = $noms = '';
    foreach ($feuilles as $k => [$nom, $cols, $rangs]) {
        $n = $k + 1; $der = chr(64 + count($cols)); $larg = $ligne = '';
        foreach ($cols as $i => [$t, $w]) { $c = $i + 1; $larg .= "<col min=\"$c\" max=\"$c\" width=\"$w\" customWidth=\"1\"/>"; $ligne .= cellule(chr(65 + $i) . '1', $t, 't', 1); }
        $xml = "<row r=\"1\" ht=\"22\" customHeight=\"1\">$ligne</row>";
        foreach ($rangs as $r => $vals) { $ligne = ''; foreach ($vals as $i => $v) $ligne .= cellule(chr(65 + $i) . ($r + 2), $v, $cols[$i][2]); $xml .= '<row r="' . ($r + 2) . "\">$ligne</row>"; }
        $f["xl/worksheets/sheet$n.xml"] = $tete . "<worksheet xmlns=\"{$ns}spreadsheetml/2006/main\"><sheetViews><sheetView workbookViewId=\"0\"" . ($k ? '' : ' tabSelected="1"') . '><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>' . $larg . "</cols><sheetData>$xml</sheetData><autoFilter ref=\"A1:$der" . (count($rangs) + 1) . '"/></worksheet>';
        $types .= "<Override PartName=\"/xl/worksheets/sheet$n.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
        $liens .= "<Relationship Id=\"rId$n\" Type=\"{$ns}officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet$n.xml\"/>";
        $noms  .= '<sheet name="' . texte_xml($nom) . "\" sheetId=\"$n\" r:id=\"rId$n\"/>";
    }
    $s = count($feuilles) + 1;
    return archive_zip(['[Content_Types].xml' => $tete . "<Types xmlns=\"{$ns}package/2006/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/><Override PartName=\"/xl/workbook.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml\"/><Override PartName=\"/xl/styles.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml\"/>$types</Types>",
        '_rels/.rels' => $tete . "<Relationships xmlns=\"{$ns}package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"{$ns}officeDocument/2006/relationships/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>",
        'xl/workbook.xml' => $tete . "<workbook xmlns=\"{$ns}spreadsheetml/2006/main\" xmlns:r=\"{$ns}officeDocument/2006/relationships\"><sheets>$noms</sheets></workbook>",
        'xl/_rels/workbook.xml.rels' => $tete . "<Relationships xmlns=\"{$ns}package/2006/relationships\">$liens<Relationship Id=\"rId$s\" Type=\"{$ns}officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/></Relationships>",
        'xl/styles.xml' => $tete . "<styleSheet xmlns=\"{$ns}spreadsheetml/2006/main\"><numFmts count=\"1\"><numFmt numFmtId=\"164\" formatCode=\"dd/mm/yyyy\"/></numFmts><fonts count=\"2\"><font><sz val=\"11\"/><name val=\"Calibri\"/></font><font><b/><sz val=\"11\"/><color rgb=\"FFFFFFFF\"/><name val=\"Calibri\"/></font></fonts><fills count=\"3\"><fill><patternFill patternType=\"none\"/></fill><fill><patternFill patternType=\"gray125\"/></fill><fill><patternFill patternType=\"solid\"><fgColor rgb=\"FF004455\"/></patternFill></fill></fills><borders count=\"1\"><border/></borders><cellStyleXfs count=\"1\"><xf/></cellStyleXfs>"
            . '<cellXfs count="5"><xf xfId="0"/><xf xfId="0" fontId="1" fillId="2" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf><xf xfId="0" numFmtId="3" applyNumberFormat="1"/><xf xfId="0" numFmtId="9" applyNumberFormat="1"/><xf xfId="0" numFmtId="164" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>'] + $f);
}
function cellule(string $ref, $v, string $type, ?int $style = null): string {
    $s = $style ?? STYLES_EXCEL[$type];
    if ($v === null || $v === '') return '';
    if ($type === 't') return "<c r=\"$ref\" s=\"$s\" t=\"inlineStr\"><is><t xml:space=\"preserve\">" . texte_xml((string) $v) . '</t></is></c>';
    return "<c r=\"$ref\" s=\"$s\"><v>" . ($type === 'd' ? (int) round(strtotime(substr($v, 0, 10) . ' UTC') / 86400) + 25569 : $v + 0) . '</v></c>';
}
function texte_xml(string $s): string { return htmlspecialchars((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]|\x{FFFE}|\x{FFFF}/u', '', $s), ENT_QUOTES | ENT_XML1, 'UTF-8'); }

function archive_zip(array $fichiers): string {
    $corps = $index = ''; [$h, $d] = [(int) date('H') << 11 | (int) date('i') << 5, ((int) date('Y') - 1980) << 9 | (int) date('n') << 5 | (int) date('j')];
    foreach ($fichiers as $nom => $x) {
        $z = function_exists('gzdeflate') ? gzdeflate($x) : $x;
        $infos = pack('vvvvvVVVvv', 20, 0, $z === $x ? 0 : 8, $h, $d, crc32($x), strlen($z), strlen($x), strlen($nom), 0);
        $index .= "PK\x01\x02" . pack('v', 20) . $infos . pack('vvvVV', 0, 0, 0, 0, strlen($corps)) . $nom;
        $corps .= "PK\x03\x04" . $infos . $nom . $z;
    }
    return $corps . $index . "PK\x05\x06" . pack('vvvvVVv', 0, 0, count($fichiers), count($fichiers), strlen($index), strlen($corps), 0);
}
