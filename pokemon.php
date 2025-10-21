<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

function f($u) {
    $c = curl_init();
    curl_setopt($c, CURLOPT_URL, $u);
    curl_setopt($c, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($c, CURLOPT_TIMEOUT, 10);
    
    $r = curl_exec($c);
    $h = curl_getinfo($c, CURLINFO_HTTP_CODE);
    curl_close($c);
    
    return ($h === 200 && $r) ? json_decode($r, true) : null;
}

function fd($d) {
    return $d && isset($d['name']) ? [
        'name' => $d['name'],
        'type' => $d['types'][0]['type']['name'] ?? 'unknown',
        'image' => $d['sprites']['front_default'] ?? ''
    ] : null;
}

function fdd($d) {
    if (!$d || !isset($d['name'])) return null;
    
    $a = array_map(fn($ab) => $ab['ability']['name'], $d['abilities'] ?? []);
    
    return [
        'name' => $d['name'],
        'type' => $d['types'][0]['type']['name'] ?? 'unknown',
        'image' => $d['sprites']['front_default'] ?? '',
        'height' => $d['height'] ?? 0,
        'weight' => $d['weight'] ?? 0,
        'abilities' => $a
    ];
}

function se($m) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => $m]);
    exit;
}

try {
    $n = $_GET['name'] ?? '';
    if ($n) {
        $u = "https://pokeapi.co/api/v2/pokemon/" . urlencode(strtolower(trim($n)));
        $d = f($u);
        
        if (!$d) se("No se pudo obtener la informacion del Pokemon: " . $n);
        
        $d1 = isset($_GET['details']) && $_GET['details'] === 'true';
        $fp = $d1 ? fdd($d) : fd($d);
        
        if (!$fp) se("Error al procesar los datos del Pokémon");
        
        echo json_encode($fp);
    } else {
        $lu = "https://pokeapi.co/api/v2/pokemon?limit=10";
        $ld = f($lu);
        
        if (!$ld || !isset($ld['results'])) se("No se pudo obtener la informacion de los Pokemon");
        
        $pl = array_filter(array_map(fn($p) => fd(f($p['url'])), $ld['results']));
        
        if (empty($pl)) se("No se pudo obtener la información de los Pokémon");
        
        echo json_encode(array_values($pl));
    }
} catch (Exception $e) {
    se("Error interno del servidor: " . $e->getMessage());
}
?>
