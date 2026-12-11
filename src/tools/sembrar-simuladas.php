<?php
/*
 * Nombre: sembrar-simuladas.php
 * Descripción: Genera recorridos de prueba (simulada = 1) guardados en el servidor para cuentas concretas.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 08/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Mediciones simuladas por cuenta y no por dispositivo: cualquier móvil que inicie sesión las descarga.
 *
 * Uso (consola o tarea programada de Plesk):
 *   php src/tools/sembrar-simuladas.php correo1@ejemplo.org [correo2@ejemplo.org ...]
 *
 * Para cada cuenta de trabajador borra SOLO sus lecturas simuladas anteriores y crea 8 recorridos
 * en los últimos 14 días (O3 en ppb y temperatura en C, una lectura cada 30 s). La semilla sale del
 * correo, así que cada cuenta recibe rutas, horarios y niveles distintos y repetir la orden da lo mismo.
 * Las lecturas reales (simulada = 0) no se tocan.
 */

declare(strict_types=1);
require_once dirname(__DIR__) . '/business_logic/Apoyo.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$correos = array_values(array_filter(array_slice($argv, 1), static fn(string $a): bool => $a !== ''));
if (!$correos) {
    fwrite(STDERR, "Indica al menos un correo de trabajador.\n");
    exit(1);
}

/** Centro aproximado de la zona de trabajo (Gandía), donde ya se hicieron las pruebas de campo. */
const CENTRO_LAT = 38.9955;
const CENTRO_LON = -0.1615;
const RECORRIDOS = 8;
const DIAS = 14;

/** --------------------
 * Diseño lógico: ninguna --> aleatorio() --> float.
 * Entrada: ninguna.
 * Salida: float.
 * Descripción: Número en [0, 1) del generador sembrado con mt_srand.
 * -------------------- */
function aleatorio(): float
{
    return mt_rand() / (mt_getrandmax() + 1);
}

/** --------------------
 * Diseño lógico: PDO $db, array $usuario --> llaveroParaSimular() --> array.
 * Entrada: PDO $db, array $usuario.
 * Salida: array.
 * Descripción: Usa el llavero asignado a la cuenta o, si no tiene, uno inactivo del parque reservado a pruebas.
 * -------------------- */
function llaveroParaSimular(PDO $db, array $usuario): array
{
    $q = $db->prepare('SELECT id_llavero, identificador_ble FROM LLAVEROS WHERE id_usuario = ?');
    $q->execute([$usuario['id_usuario']]);
    if ($fila = $q->fetch()) {
        return [$fila['id_llavero'], $fila['identificador_ble']];
    }
    // Sin llavero asignado: uno propio de la cuenta, inactivo y sin dueño, para que no aparezca como
    // vinculado en la app. Uno por cuenta evita choques de clave (fecha, llavero, tipo) entre cuentas.
    $id = 'SIM-U' . $usuario['id_usuario'];
    $q = $db->prepare('SELECT id_llavero FROM LLAVEROS WHERE id_llavero = ?');
    $q->execute([$id]);
    if (!$q->fetch()) {
        $db->prepare('INSERT INTO LLAVEROS (id_llavero, identificador_ble, id_parque, id_organizacion, estado, id_usuario)
            VALUES (?, ?, ?, ?, 0, NULL)')
            ->execute([$id, $id, $usuario['id_parque'], $usuario['id_organizacion']]);
    }
    return [$id, $id];
}

/** --------------------
 * Diseño lógico: PDO $db, string $correo --> sembrar() --> int.
 * Entrada: PDO $db, string $correo.
 * Salida: int.
 * Descripción: Sustituye las lecturas simuladas de una cuenta por recorridos nuevos y deterministas.
 * -------------------- */
function sembrar(PDO $db, string $correo): int
{
    $q = $db->prepare("SELECT u.id_usuario, u.id_parque, u.id_organizacion, u.nombre FROM USUARIOS u
        JOIN ROLES r ON r.id_rol = u.id_rol WHERE u.email = ? AND r.codigo = 'trabajador'");
    $q->execute([mb_strtolower(trim($correo))]);
    $usuario = $q->fetch();
    if (!$usuario || $usuario['id_parque'] === null) {
        throw new RuntimeException("$correo no es una cuenta de trabajador con parque.");
    }
    mt_srand(crc32(mb_strtolower(trim($correo))));
    [$llavero, $ble] = llaveroParaSimular($db, $usuario);

    // Cada cuenta trabaja en su propio sector (hasta ~1,2 km del centro) y con su nivel típico de ozono.
    $angulo = aleatorio() * 2 * M_PI;
    $baseLat = CENTRO_LAT + cos($angulo) * (0.004 + aleatorio() * 0.007);
    $baseLon = CENTRO_LON + sin($angulo) * (0.005 + aleatorio() * 0.009);
    $nivelCuenta = 30 + aleatorio() * 35;

    $insertar = $db->prepare('INSERT INTO MEDICIONES
        (fecha_hora, id_llavero, tipo, valor, latitud, longitud, unidad, simulada, id_usuario, id_parque, nombre_micro)
        VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?)');
    $db->prepare('DELETE FROM MEDICIONES WHERE id_usuario = ? AND simulada = 1')->execute([$usuario['id_usuario']]);

    $utc = new DateTimeZone('UTC');
    $hoy = new DateTimeImmutable('today', new DateTimeZone('Europe/Madrid'));
    $dias = range(1, DIAS);
    shuffle($dias);
    $dias = array_slice($dias, 0, RECORRIDOS);
    sort($dias);
    $total = 0;
    foreach (array_reverse($dias) as $n => $hace) {
        $inicio = $hoy->modify("-$hace days")->setTime(8 + mt_rand(0, 8), mt_rand(0, 3) * 15);
        $lecturas = mt_rand(40, 100);                 // de 20 a 50 minutos
        $nivel = $nivelCuenta * (0.7 + aleatorio() * 0.7) + ($inicio->format('G') >= 13 ? 15 : 0);
        $pico = aleatorio() < 0.35 ? mt_rand((int)($lecturas * 0.3), (int)($lecturas * 0.8)) : -1;
        $lat = $baseLat + (aleatorio() - 0.5) * 0.002;
        $lon = $baseLon + (aleatorio() - 0.5) * 0.002;
        $rumbo = aleatorio() * 2 * M_PI;
        $temperatura = 9 + aleatorio() * 6 + ($inicio->format('G') - 8) * 0.6;
        for ($i = 0; $i < $lecturas; $i++) {
            // Paseo a pie: ~35 m cada 30 s con giros suaves.
            $rumbo += (aleatorio() - 0.5) * 0.9;
            $lat += cos($rumbo) * 0.00032;
            $lon += sin($rumbo) * 0.00041;
            $ozono = $nivel + 8 * sin($i / 9) + (aleatorio() - 0.5) * 10;
            if ($pico >= 0 && abs($i - $pico) < 8) {
                $ozono += (8 - abs($i - $pico)) * 9;
            }
            $temperatura += (aleatorio() - 0.45) * 0.08;
            $fecha = $inicio->modify('+' . ($i * 30) . ' seconds')->setTimezone($utc)->format('Y-m-d H:i:s.000');
            $comun = [$usuario['id_usuario'], $usuario['id_parque'], $ble];
            $insertar->execute([$fecha, $llavero, 'O3', max(0, (int)round($ozono)), $lat, $lon, 'ppb', ...$comun]);
            $insertar->execute([$fecha, $llavero, 'TEMPERATURA', round($temperatura, 2), $lat, $lon, 'C', ...$comun]);
            $total += 2;
        }
    }
    echo "$correo ({$usuario['nombre']}, usuario {$usuario['id_usuario']}): $total lecturas simuladas en "
        . RECORRIDOS . " recorridos con el llavero $llavero.\n";
    return $total;
}

try {
    $db = conectar(configuracion());
    foreach ($correos as $correo) {
        $db->beginTransaction();
        try {
            sembrar($db, $correo);
            $db->commit();
        } catch (Throwable $error) {
            $db->rollBack();
            throw $error;
        }
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Error: ' . $error->getMessage() . "\n");
    exit(1);
}
