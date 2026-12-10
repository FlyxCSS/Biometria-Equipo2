<?php
/*
 * Nombre: Mysql.php
 * Descripción: Comparte conexión local de pruebas, consultas preparadas y peticiones REST sin redirecciones.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

/** --------------------
 * Diseño lógico: ninguna --> entornoMysql() --> array.
 * Entrada: ninguna.
 * Salida: array.
 * Descripción: Exige MySQL local *_test y correo a archivos antes de escribir.
 * -------------------- */
function entornoMysql(): array {
    global $config, $db, $base, $ipPruebas;
    $config = configuracion();
    if (($config['environment'] ?? '') !== 'local'
        || !preg_match('/^mysql:host=(127\.0\.0\.1|localhost);(?:port=[0-9]+;)?dbname=[A-Za-z0-9_]+_test;charset=utf8mb4$/D', $config['dsn'])
        || ($config['mail_transport'] ?? '') !== 'file') {
        throw new RuntimeException('Usa SENDA_CONFIG con environment=local, DSN MySQL de localhost y mail_transport=file.');
    }
    $url = parse_url($config['app_url']);
    if (!in_array($url['host'] ?? '', ['localhost', '127.0.0.1'], true) || ($url['scheme'] ?? '') !== 'http') {
        throw new RuntimeException('app_url debe ser http://127.0.0.1:puerto o http://localhost:puerto.');
    }
    $conexion = conectar($config);
    if (!str_ends_with((string)$conexion->query('SELECT DATABASE()')->fetchColumn(), '_test')) {
        throw new RuntimeException('La base debe terminar en _test. No se ejecutan pruebas contra producción.');
    }
    // Cada tanda usa una IP de origen de loopback propia: no altera ni vacía LIMITES.
    $ipPruebas = '127.64.' . random_int(1, 254) . '.' . random_int(1, 254);
    $db = $conexion;
    $base = rtrim($config['app_url'], '/');
    return ['config' => $config, 'db' => $db, 'base' => $base];
}

/** --------------------
 * Diseño lógico: string $consulta, array $parametros = [] --> sql() --> PDOStatement.
 * Entrada: string $consulta, array $parametros = [].
 * Salida: PDOStatement.
 * Descripción: Sentencia ejecutada sobre la base aislada.
 * -------------------- */
function sql(string $consulta, array $parametros = []): PDOStatement {
    global $db;
    $q = $db->prepare($consulta);
    $q->execute($parametros);
    return $q;
}

/** --------------------
 * Diseño lógico: string $metodo, string $ruta, mixed $datos, string $token, int $esperado, string $tipo = 'application/json' --> pedir() --> array.
 * Entrada: string $metodo, string $ruta, mixed $datos, string $token, int $esperado, string $tipo = 'application/json'.
 * Salida: array.
 * Descripción: Nunca imprime credenciales.
 * -------------------- */
function pedir(string $metodo, string $ruta, mixed $datos, string $token, int $esperado, string $tipo = 'application/json'): array {
    global $base, $ipPruebas;
    $cabeceras = "Content-Type: $tipo\r\nAccept: application/json\r\n";
    if ($token !== '') $cabeceras .= "Authorization: Bearer $token\r\n";
    $opciones = ['method' => $metodo, 'header' => $cabeceras, 'ignore_errors' => true,
        'timeout' => 10, 'follow_location' => 0];
    if ($datos !== null) $opciones['content'] = is_string($datos) ? $datos : json_encode($datos, JSON_THROW_ON_ERROR);
    $texto = file_get_contents($base . '/api/v1' . $ruta, false, stream_context_create(['http' => $opciones, 'socket' => ['bindto' => $ipPruebas . ':0']]));
    preg_match('/\s(\d{3})\s/', $http_response_header[0] ?? '', $estado);
    try { $json = json_decode($texto, true, 32, JSON_THROW_ON_ERROR); }
    catch (JsonException $error) { throw new RuntimeException("$metodo $ruta: la respuesta HTTP " . ($estado[1] ?? '?') . ' no es JSON válido.', 0, $error); }
    comprobar(is_array($json) && isset($json['ok']), "$metodo $ruta: falta el contrato JSON ok/data/error.");
    comprobar((int)($estado[1] ?? 0) === $esperado,
        "$metodo $ruta: esperado HTTP $esperado; recibido " . ($estado[1] ?? 'sin respuesta')
        . (isset($json['error']['codigo']) ? ' (' . $json['error']['codigo'] . ')' : ''));
    comprobar($json['ok'] === ($esperado < 400), 'El indicador ok no coincide con el estado HTTP.');
    return $json;
}

/** --------------------
 * Diseño lógico: string $correo --> tokenDelCorreo() --> string.
 * Entrada: string $correo.
 * Salida: string.
 * Descripción: No lo imprime ni envía correo real.
 * -------------------- */
function tokenDelCorreo(string $correo): string {
    global $db, $config;
    entregarCorreos($db, $config);
    $archivos = glob($config['mail_directory'] . '/*.eml');
    rsort($archivos, SORT_NATURAL);
    foreach ($archivos as $archivo) {
        $texto = file_get_contents($archivo);
        if (str_contains($texto, "To: $correo\r\n") && preg_match('/#token=([a-f0-9]{64})/', decodificarCorreo($texto), $m)) return $m[1];
    }
    throw new RuntimeException('No se encontró el enlace de recuperación en el buzón local.');
}

/** --------------------
 * Diseño lógico: string $mensaje --> decodificarCorreo() --> string.
 * Entrada: string $mensaje.
 * Salida: string.
 * Descripción: Texto plano decodificado para leer el enlace recibido.
 * -------------------- */
function decodificarCorreo(string $mensaje): string {
    if (!preg_match('/boundary="([^"]+)"/', $mensaje, $limite)) return $mensaje;
    foreach (explode('--' . $limite[1], $mensaje) as $parte) {
        if (!str_contains($parte, 'Content-Type: text/plain')) continue;
        $trozos = explode("\r\n\r\n", $parte, 2);
        if (count($trozos) !== 2) throw new RuntimeException('Parte MIME sin cuerpo.');
        $texto = base64_decode(preg_replace('/\s+/', '', trim($trozos[1])), true);
        if ($texto === false) throw new RuntimeException('Correo de prueba con base64 inválido.');
        return $texto;
    }
    throw new RuntimeException('Correo de prueba sin alternativa de texto plano.');
}
