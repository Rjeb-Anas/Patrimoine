<?php
require_once __DIR__ . '/includes/config.php';

// =====================================
// 1. FILTRES (alignés sur catalogue.php)
// =====================================

$recherche = trim($_GET['recherche'] ?? '');
if (mb_strlen($recherche) > 100) {
    $recherche = mb_substr($recherche, 0, 100);
}

$monumentId  = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$categorieId = filter_input(INPUT_GET, 'categorie', FILTER_VALIDATE_INT) ?: 0;
$paysId      = filter_input(INPUT_GET, 'pays', FILTER_VALIDATE_INT) ?: 0;
$villeId     = filter_input(INPUT_GET, 'ville', FILTER_VALIDATE_INT) ?: 0;

$triOptions = [
    'recent' => 'm.id DESC',
    'ancien' => 'm.id ASC',
    'az'     => 'm.titre ASC',
    'za'     => 'm.titre DESC',
];
$tri = $_GET['tri'] ?? 'recent';
if (!isset($triOptions[$tri])) {
    $tri = 'recent';
}
$orderBy = $triOptions[$tri];

// =====================================
// 2. REQUETE DES MONUMENTS (requête préparée)
// =====================================

$sql = "
    SELECT
        m.id,
        m.titre,
        m.description,
        c.id AS categorie_id,
        c.nom AS categorie_nom,
        v.id AS ville_id,
        v.nom AS ville_nom,
        p.id AS pays_id,
        p.nom AS pays_nom,
        p.code_iso AS pays_code_iso
    FROM monument m
    INNER JOIN categorie c ON c.id = m.categorie_id
    INNER JOIN ville v ON v.id = m.ville_id
    INNER JOIN pays p ON p.id = v.pays_id
    WHERE 1 = 1
";

$types  = '';
$params = [];

if ($monumentId > 0) {
    $sql .= " AND m.id = ?";
    $types .= 'i';
    $params[] = $monumentId;
}

if ($categorieId > 0) {
    $sql .= " AND c.id = ?";
    $types .= 'i';
    $params[] = $categorieId;
}

if ($paysId > 0) {
    $sql .= " AND p.id = ?";
    $types .= 'i';
    $params[] = $paysId;
}

if ($villeId > 0) {
    $sql .= " AND v.id = ?";
    $types .= 'i';
    $params[] = $villeId;
}

if ($recherche !== '') {
    $sql .= "
        AND (
            m.titre LIKE ?
            OR m.description LIKE ?
            OR v.nom LIKE ?
            OR p.nom LIKE ?
            OR c.nom LIKE ?
        )
    ";
    $motCle = "%{$recherche}%";
    $types .= 'sssss';
    $params[] = $motCle;
    $params[] = $motCle;
    $params[] = $motCle;
    $params[] = $motCle;
    $params[] = $motCle;
}

$sql .= " ORDER BY {$orderBy}";

$stmt = mysqli_prepare($conn, $sql);
$monuments = [];

if ($stmt) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $monuments[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// =====================================
// 3. IMAGES DES MONUMENTS
// =====================================

$imagesByMonument = [];
if (!empty($monuments)) {
    $ids = array_map(static fn($m) => (int)$m['id'], $monuments);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $imgTypes = str_repeat('i', count($ids));

    $imgSql = "
        SELECT id, monument_id, chemin, legende
        FROM image
        WHERE monument_id IN ({$placeholders})
        ORDER BY id ASC
    ";
    $imgStmt = mysqli_prepare($conn, $imgSql);
    if ($imgStmt) {
        mysqli_stmt_bind_param($imgStmt, $imgTypes, ...$ids);
        mysqli_stmt_execute($imgStmt);
        $imgRes = mysqli_stmt_get_result($imgStmt);
        while ($img = mysqli_fetch_assoc($imgRes)) {
            $mId = (int)$img['monument_id'];
            $imagesByMonument[$mId][] = $img;
        }
        mysqli_stmt_close($imgStmt);
    }
}

// =====================================
// 4. GENERATION DU DOCUMENT XML
// =====================================

$dom = new DOMDocument('1.0', 'UTF-8');
$dom->formatOutput = true;

$root = $dom->createElement('catalogue');
$root->setAttribute('date_export', date('c'));
$root->setAttribute('total', (string)count($monuments));
$dom->appendChild($root);

$monumentsNode = $dom->createElement('monuments');
$root->appendChild($monumentsNode);

foreach ($monuments as $m) {
    $mId = (int)$m['id'];

    $monumentNode = $dom->createElement('monument');
    $monumentNode->setAttribute('id', (string)$mId);

    $titreNode = $dom->createElement('titre');
    $titreNode->appendChild($dom->createTextNode((string)$m['titre']));
    $monumentNode->appendChild($titreNode);

    $descNode = $dom->createElement('description');
    $descNode->appendChild($dom->createTextNode((string)$m['description']));
    $monumentNode->appendChild($descNode);

    $catNode = $dom->createElement('categorie');
    $catNode->setAttribute('id', (string)$m['categorie_id']);
    $catNode->appendChild($dom->createTextNode((string)$m['categorie_nom']));
    $monumentNode->appendChild($catNode);

    $villeNode = $dom->createElement('ville');
    $villeNode->setAttribute('id', (string)$m['ville_id']);
    $villeNode->appendChild($dom->createTextNode((string)$m['ville_nom']));
    $monumentNode->appendChild($villeNode);

    $paysNode = $dom->createElement('pays');
    $paysNode->setAttribute('id', (string)$m['pays_id']);
    $paysNode->setAttribute('code_iso', (string)$m['pays_code_iso']);
    $paysNode->appendChild($dom->createTextNode((string)$m['pays_nom']));
    $monumentNode->appendChild($paysNode);

    $imagesNode = $dom->createElement('images');
    foreach ($imagesByMonument[$mId] ?? [] as $img) {
        $imgNode = $dom->createElement('image');
        $imgNode->setAttribute('id', (string)$img['id']);
        $imgNode->setAttribute('chemin', (string)$img['chemin']);
        if (!empty($img['legende'])) {
            $imgNode->appendChild($dom->createTextNode((string)$img['legende']));
        }
        $imagesNode->appendChild($imgNode);
    }
    $monumentNode->appendChild($imagesNode);

    $monumentsNode->appendChild($monumentNode);
}

// =====================================
// 5. EN-TETES HTTP ET SORTIE
// =====================================

header('Content-Type: application/xml; charset=UTF-8');
if (isset($_GET['download']) && $_GET['download'] === '1') {
    if ($monumentId > 0 && !empty($monuments)) {
        $titre = (string)$monuments[0]['titre'];
        $slug = function_exists('iconv')
            ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $titre)
            : $titre;
        if ($slug === false) {
            $slug = $titre;
        }
        $slug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $slug), '-'));
        $filename = ($slug !== '' ? $slug : "monument_{$monumentId}") . '.xml';
    } else {
        $filename = 'patrimoine_monuments.xml';
    }
    header('Content-Disposition: attachment; filename="' . $filename . '"');
}

echo $dom->saveXML();
