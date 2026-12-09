<?php
/*
 * Nombre: alta-trabajador.php
 * Descripción: Alta de trabajadores: validación, duplicados y catálogo de roles.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

$correoAlta = "alta-$sufijo@example.org";
$datosAlta = ['nombre' => 'Nueva persona', 'correo' => $correoAlta, 'contrasena_inicial' => $password];
pedir('POST', '/trabajadores', $datosAlta, $tokens['trabajador'], 403);
pedir('POST', '/trabajadores', ['nombre' => 'Sin contraseña', 'correo' => $correoAlta], $tokens['jefe'], 422);
$altaCorta = $datosAlta;
$altaCorta['contrasena_inicial'] = 'corta';
pedir('POST', '/trabajadores', $altaCorta, $tokens['jefe'], 422);
$alta = pedir('POST', '/trabajadores', $datosAlta, $tokens['jefe'], 201);
comprobar($alta['data']['usuario']['id_parque'] === $parques[0], 'Alta vinculada al parque de sesión.');
comprobar($alta['data']['requiere_cambiar_contrasena'] === true, 'Se exige cambiar la contraseña inicial.');
$hashAlta = sql('SELECT password_hash FROM USUARIOS WHERE email = ?', [$correoAlta])->fetchColumn();
comprobar($hashAlta !== $password && password_verify($password, $hashAlta), 'La contraseña inicial se guarda como hash válido.');
comprobar(!str_contains(json_encode($alta), $password), 'La respuesta no devuelve la contraseña.');
pedir('POST', '/sesiones', ['correo' => $correoAlta, 'contrasena' => ''], '', 401);
$duplicada = $datosAlta;
$duplicada['correo'] = strtoupper($correoAlta);
$rechazo = pedir('POST', '/trabajadores', $duplicada, $tokens['jefe'], 409);
comprobar(str_contains($rechazo['error']['mensaje'], 'correo'), 'El aviso identifica el correo duplicado.');
$duplicada['correo'] = '  ' . $correoAlta . '  ';
pedir('POST', '/trabajadores', $duplicada, $tokens['jefe'], 409);
pedir('POST', '/trabajadores', $datosAlta, $tokens['jefe'], 409);
comprobar((int)sql('SELECT COUNT(*) FROM USUARIOS WHERE email = ?', [$correoAlta])->fetchColumn() === 1,
    'Los reintentos, espacios y mayúsculas conservan una sola cuenta.');
$homonima = $datosAlta;
$homonima['correo'] = "homonima-$sufijo@example.org";
pedir('POST', '/trabajadores', $homonima, $tokens['jefe'], 201);
comprobar((int)sql('SELECT COUNT(*) FROM USUARIOS WHERE nombre = ? AND id_parque = ?',
    [$datosAlta['nombre'], $parques[0]])->fetchColumn() === 2, 'Dos personas pueden compartir nombre con correos distintos.');
try {
    sql('INSERT INTO USUARIOS (nombre,email,password_hash,id_rol,id_parque,id_organizacion)
        VALUES (?, ?, ?, 4, ?, ?)', ['Intento directo', $correoAlta, $hash, $parques[0], $organizacion]);
    throw new RuntimeException('MySQL aceptó un correo duplicado fuera de la API.');
} catch (PDOException $error) {
    comprobar(($error->errorInfo[1] ?? 0) === 1062, 'UNIQUE protege el correo incluso sin pasar por la web.');
}
comprobar((int)sql('SELECT id_rol FROM USUARIOS WHERE email = ?', [$correoAlta])->fetchColumn()
    === (int)sql("SELECT id_rol FROM ROLES WHERE codigo = 'trabajador'")->fetchColumn(), 'El alta usa el catálogo de roles.');
try {
    sql('UPDATE USUARIOS SET id_rol = 255 WHERE email = ?', [$correoAlta]);
    throw new RuntimeException('Se aceptó un rol inexistente.');
} catch (PDOException $error) {
    comprobar(($error->errorInfo[1] ?? 0) === 1452, 'La clave foránea rechaza roles inexistentes.');
}
try {
    sql('UPDATE USUARIOS SET id_parque = NULL WHERE email = ?', [$correoAlta]);
    throw new RuntimeException('Se aceptó un trabajador sin parque.');
} catch (PDOException $error) {
    comprobar(in_array($error->errorInfo[1] ?? 0, [3819, 4025], true), 'El catálogo conserva la obligación de parque del trabajador.');
}
$intrusion = $datosAlta;
$intrusion['id_parque'] = $parques[1];
pedir('POST', '/trabajadores', $intrusion, $tokens['jefe'], 422);
