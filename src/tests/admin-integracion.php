<?php
/* Integración de altas administrativas. Solo en base local terminada en _test. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/business_logic/Apoyo.php';
require_once dirname(__DIR__) . '/business_logic/LogicaNegocio.php';
$config = configuracion();
$db = conectar($config);
if (($config['environment'] ?? '') !== 'local' || !str_ends_with((string)$db->query('SELECT DATABASE()')->fetchColumn(), '_test')) {
    throw new RuntimeException('Este test solo puede ejecutarse en una base local _test.');
}
$logica = new LogicaNegocio($db, $config);
$admin = ['rol' => 'proveedor'];
$sinPermiso = ['rol' => 'organizacion'];
$correo = 'test-' . bin2hex(random_bytes(6)) . '@gmail.com';
$entrada = ['nombre' => 'Organización de prueba', 'email_contacto' => $correo,
    'llaveros_contratados' => 1, 'nombre_responsable' => 'Responsable de prueba',
    'correo_responsable' => $correo, 'contrasena_inicial' => 'ClaveSegura9!X'];
$id = null;
$llavero = 'TEST-' . bin2hex(random_bytes(6));
try {
    $alta = $logica->registrarOrganizacion($admin, $entrada);
    $id = (int)$alta['id_organizacion'];
    $q = $db->prepare('SELECT u.id_organizacion, u.password_hash, u.debe_cambiar_contrasena, r.codigo
        FROM USUARIOS u JOIN ROLES r ON r.id_rol = u.id_rol WHERE u.email = ?');
    $q->execute([$correo]); $responsable = $q->fetch();
    if (!$responsable || (int)$responsable['id_organizacion'] !== $id || $responsable['codigo'] !== 'organizacion'
        || !password_verify($entrada['contrasena_inicial'], $responsable['password_hash'])
        || !(bool)$responsable['debe_cambiar_contrasena']) throw new RuntimeException('Alta de responsable incorrecta.');
    try { $logica->registrarOrganizacion($admin, $entrada); throw new RuntimeException('Correo duplicado aceptado.'); }
    catch (ErrorDominio $e) { if ($e->codigo !== 'CORREO_DUPLICADO') throw $e; }
    $q = $db->prepare('SELECT COUNT(*) FROM ORGANIZACIONES WHERE nombre = ? AND email_contacto = ?');
    $q->execute([$entrada['nombre'], $correo]);
    if ((int)$q->fetchColumn() !== 1) throw new RuntimeException('La transacción dejó una organización parcial.');
    $q = $db->prepare('INSERT INTO PARQUES (nombre, id_organizacion, cupo_llaveros) VALUES (?, ?, ?)');
    $q->execute(['Parque de prueba', $id, 1]); $parque = (int)$db->lastInsertId();
    $datos = ['id_llavero' => $llavero, 'identificador_ble' => $llavero . '-BLE',
        'id_organizacion' => $id, 'id_parque' => $parque];
    $logica->registrarLlaveroAdministrador($admin, $datos);
    $inventario = $logica->inventarioAdministrador($admin);
    if (!in_array($llavero, array_column($inventario['llaveros'], 'id_llavero'), true)) throw new RuntimeException('Falta el llavero en el inventario.');
    try { $logica->registrarLlaveroAdministrador($admin, [...$datos, 'id_llavero' => $llavero . '-2']); throw new RuntimeException('Límite superado.'); }
    catch (ErrorDominio $e) { if ($e->codigo !== 'LIMITE_LLAVEROS') throw $e; }
    try { $logica->inventarioAdministrador($sinPermiso); throw new RuntimeException('Acceso no autorizado aceptado.'); }
    catch (ErrorDominio $e) { if ($e->codigo !== 'SIN_PERMISO') throw $e; }
    echo "Integración administrativa correcta.\n";
} finally {
    if ($id !== null) {
        $q = $db->prepare('DELETE FROM LLAVEROS WHERE id_organizacion = ?'); $q->execute([$id]);
        $q = $db->prepare('DELETE FROM PARQUES WHERE id_organizacion = ?'); $q->execute([$id]);
        $q = $db->prepare('DELETE FROM CORREOS_PENDIENTES WHERE destinatario = ?'); $q->execute([$correo]);
        $q = $db->prepare('DELETE FROM USUARIOS WHERE id_organizacion = ?'); $q->execute([$id]);
        $q = $db->prepare('DELETE FROM ORGANIZACIONES WHERE id_organizacion = ?'); $q->execute([$id]);
    }
}
