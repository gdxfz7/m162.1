<?php
require 'db.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $stmt = $pdo->query("
        SELECT
            id_pontos,
            latitude,
            longitude,
            COD_SIG,
            FRE_AB,
            TPRS_DESC,
            TOP_MOD_1,
            PRSL_LOCAL
        FROM pontos_recolha
        WHERE latitude IS NOT NULL
          AND longitude IS NOT NULL
    ");

    $features = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $features[] = [
            "type" => "Feature",
            "id"   => (int)$row['id_pontos'],
            "geometry" => [
                "type" => "Point",
                "coordinates" => [
                    (float)$row['longitude'],
                    (float)$row['latitude']
                ]
            ],
            "properties" => [
                "OBJECTID"    => (int)$row['id_pontos'],
                "COD_SIG"     => $row['COD_SIG']    ?? null,
                "FRE_AB"      => $row['FRE_AB']     ?? null,
                "TPRS_DESC"   => $row['TPRS_DESC']  ?? null,
                "TOP_MOD_1"   => $row['TOP_MOD_1']  ?? null,
                "PRSL_LOCAL"  => $row['PRSL_LOCAL'] ?? null
            ]
        ];
    }

    echo json_encode([
        "type" => "FeatureCollection",
        "features" => $features
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Exception $e) {
    echo json_encode([
        "type" => "FeatureCollection",
        "features" => []
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}