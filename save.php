<?php
/**
 * save.php — Sauvegarde partagée multi-services pour Gestion des Congés
 * Gère : services.json (liste des services) + conges_*.json (données par service)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Méthode non autorisée']); exit;
}

$body = file_get_contents('php://input');
if (!$body) { echo json_encode(['ok' => false, 'error' => 'Corps vide']); exit; }

$decoded = json_decode($body, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['ok' => false, 'error' => 'JSON invalide']); exit;
}

// ── Sauvegarde de la liste des services ──
if (!empty($decoded['__services'])) {
    $data = $decoded['data'];
    if (!is_array($data)) { echo json_encode(['ok' => false, 'error' => 'Données services invalides']); exit; }
    $target = __DIR__ . '/services.json';
    $ok = file_put_contents($target . '.tmp', json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    if ($ok !== false) rename($target . '.tmp', $target);
    echo json_encode(['ok' => $ok !== false, 'saved' => date('Y-m-d H:i:s')]); exit;
}

// ── Sauvegarde des données d'un service ──
if (!empty($decoded['__file'])) {
    $filename = basename($decoded['__file']); // sécurité : basename only
    // Autoriser uniquement les fichiers conges_*.json et conges_data.json
    if (!preg_match('/^conges(_[a-z0-9_]+)?\.json$/', $filename)) {
        echo json_encode(['ok' => false, 'error' => 'Nom de fichier non autorisé']); exit;
    }
    $data = $decoded['data'];
    if (!isset($data['users']) || !is_array($data['users'])) {
        echo json_encode(['ok' => false, 'error' => 'Structure de données inattendue']); exit;
    }
    $target = __DIR__ . '/' . $filename;
    $tmp = $target . '.tmp';
    $written = file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    if ($written === false) { echo json_encode(['ok' => false, 'error' => 'Impossible d\'écrire le fichier']); exit; }
    if (!rename($tmp, $target)) { @unlink($tmp); file_put_contents($target, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)); }
    echo json_encode(['ok' => true, 'saved' => date('Y-m-d H:i:s'), 'file' => $filename]); exit;
}

echo json_encode(['ok' => false, 'error' => 'Requête non reconnue']);
