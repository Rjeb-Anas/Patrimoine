<?php
require_once __DIR__ . '/includes/config.php';

$monumentId  = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$recherche   = isset($_GET['recherche']) ? trim($_GET['recherche']) : "";
$categorieId = isset($_GET['categorie']) ? (int)$_GET['categorie'] : 0;
$paysId      = isset($_GET['pays']) ? (int)$_GET['pays'] : 0;
$villeId     = isset($_GET['ville']) ? (int)$_GET['ville'] : 0;

$motCle = "%" . $recherche . "%";

$sql = "
    SELECT m.id, m.titre, m.description,
           c.nom AS categorie_nom,
           v.nom AS ville_nom,
           p.nom AS pays_nom, p.code_iso AS pays_code
    FROM monument m
    INNER JOIN categorie c ON c.id = m.categorie_id
    INNER JOIN ville v ON v.id = m.ville_id
    INNER JOIN pays p ON p.id = v.pays_id
    WHERE (? = 0 OR m.id = ?)
      AND (? = '' OR m.titre LIKE ? OR m.description LIKE ? OR v.nom LIKE ? OR p.nom LIKE ?)
      AND (? = 0 OR c.id = ?)
      AND (? = 0 OR p.id = ?)
      AND (? = 0 OR v.id = ?)
    ORDER BY m.id DESC
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param(
    $stmt,
    "iisssssiiiiii",
    $monumentId, $monumentId,
    $recherche, $motCle, $motCle, $motCle, $motCle,
    $categorieId, $categorieId,
    $paysId, $paysId,
    $villeId, $villeId
);

mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$monuments = [];
while ($ligne = mysqli_fetch_array($res, MYSQLI_ASSOC)) {
    $monuments[] = $ligne;
}
mysqli_stmt_close($stmt);

header("Content-Type: application/xml; charset=UTF-8");
if (isset($_GET['download']) && $_GET['download'] == "1") {
    header('Content-Disposition: attachment; filename="patrimoine_export.xml"');
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<catalogue total="' . count($monuments) . '">' . "\n";
foreach ($monuments as $m) {
    echo '  <monument id="' . $m['id'] . '">' . "\n";
    echo '    <titre>' . htmlspecialchars($m['titre']) . '</titre>' . "\n";
    echo '    <description>' . htmlspecialchars($m['description']) . '</description>' . "\n";
    echo '    <categorie>' . htmlspecialchars($m['categorie_nom']) . '</categorie>' . "\n";
    echo '    <ville>' . htmlspecialchars($m['ville_nom']) . '</ville>' . "\n";
    echo '    <pays code="' . htmlspecialchars($m['pays_code']) . '">' . htmlspecialchars($m['pays_nom']) . '</pays>' . "\n";
    echo '  </monument>' . "\n";
}
echo '</catalogue>' . "\n";
?>
