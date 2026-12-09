<?php
declare(strict_types=1);

// Ejecutar contra una base vacía y desechable identificada como senda_org_test.
require_once dirname(__DIR__) . '/business_logic/LogicaNegocio.php';
$puerto = (int)(getenv('SENDA_ORG_TEST_PORT') ?: 33319);
$db = new PDO("mysql:host=127.0.0.1;port=$puerto;dbname=senda_org_test;charset=utf8mb4",
    'root', getenv('SENDA_ORG_TEST_PASSWORD') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if ((int)$db->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchColumn() !== 0) {
    throw new RuntimeException('La base de pruebas debe estar vacía.');
}
$db->exec(file_get_contents(dirname(__DIR__) . '/database/database.sql'));
$db->exec("INSERT INTO ORGANIZACIONES (nombre, llaveros_contratados, email_contacto)
    VALUES ('Primera', 5, 'contacto1@example.org'), ('Segunda', 5, 'contacto2@example.org')");
$logica = new LogicaNegocio($db, ['app_url' => 'https://example.org']);
$primera = ['rol' => 'organizacion', 'id_organizacion' => 1];
$segunda = ['rol' => 'organizacion', 'id_organizacion' => 2];

function comprobar(bool $condicion): void
{
    if (!$condicion) throw new RuntimeException('No se cumple la comprobación.');
}

function rechaza(string $codigo, callable $operacion): void
{
    try { $operacion(); }
    catch (ErrorDominio $error) {
        comprobar($error->codigo === $codigo);
        return;
    }
    throw new RuntimeException("Se esperaba el error $codigo.");
}

$parque = $logica->crearParqueOrganizacion($primera, ['nombre' => 'Uno', 'ubicacion' => 'Valencia', 'id_organizacion' => 2])['id_parque'];
$otro = $logica->crearParqueOrganizacion($primera, ['nombre' => 'Dos', 'ubicacion' => 'Pego'])['id_parque'];
$ajeno = $logica->crearParqueOrganizacion($segunda, ['nombre' => 'Ajeno', 'ubicacion' => 'Otra'])['id_parque'];
$temporal = $logica->crearParqueOrganizacion($primera, ['nombre' => 'Temporal', 'ubicacion' => 'Pego', 'cupo_llaveros' => 3])['id_parque'];
comprobar($logica->parquesOrganizacion($primera)['disponibles'] === 2);
rechaza('LIMITE_CONTRATADO', fn() => $logica->crearParqueOrganizacion($primera,
    ['nombre' => 'Exceso', 'ubicacion' => 'Pego', 'cupo_llaveros' => 3]));
$logica->actualizarParqueOrganizacion($primera, ['id_parque' => $temporal, 'nombre' => 'Editado', 'ubicacion' => 'Gandia', 'cupo_llaveros' => 4]);
$editado = array_column($logica->parquesOrganizacion($primera)['parques'], null, 'id_parque')[$temporal];
comprobar($editado['nombre'] === 'Editado' && $editado['ubicacion'] === 'Gandia' && $editado['cupo_llaveros'] === 4);
rechaza('PARQUE_NO_DISPONIBLE', fn() => $logica->eliminarParqueOrganizacion($segunda, ['id_parque' => $temporal]));
$logica->eliminarParqueOrganizacion($primera, ['id_parque' => $temporal]);
comprobar($logica->parquesOrganizacion($primera)['disponibles'] === 5);
rechaza('DATOS_INVALIDOS', fn() => $logica->crearParqueOrganizacion($primera, ['nombre' => ' ']));
rechaza('SIN_PERMISO', fn() => $logica->parquesOrganizacion(['rol' => 'proveedor']));
comprobar(count($logica->parquesOrganizacion($primera)['parques']) === 2);
comprobar($logica->parquesOrganizacion($segunda)['parques'][0]['id_parque'] === $ajeno);

$cupo = fn(int $id, mixed $valor) => $logica->cambiarCupoOrganizacion($primera, ['id_parque' => $id, 'cupo_llaveros' => $valor]);
$cupo($parque, 2);
$cupo($otro, 3);
$db->exec("INSERT INTO LLAVEROS (id_llavero, identificador_ble, id_parque, id_organizacion)
    VALUES ('prueba', 'prueba', $parque, 1)");
rechaza('PARQUE_CON_DATOS', fn() => $logica->eliminarParqueOrganizacion($primera, ['id_parque' => $parque]));
$resumen = $logica->parquesOrganizacion($primera);
comprobar($resumen['contratados'] === 5 && $resumen['distribuidos'] === 5 && $resumen['disponibles'] === 0);
$datosParque = array_column($resumen['parques'], null, 'id_parque')[$parque];
comprobar($datosParque['cupo_llaveros'] === 2 && $datosParque['asignados'] === 1 && $datosParque['disponibles'] === 1);
rechaza('LIMITE_CONTRATADO', fn() => $cupo($otro, 4));
rechaza('CUPO_INFERIOR', fn() => $cupo($parque, 0));
rechaza('PARQUE_NO_DISPONIBLE', fn() => $cupo($ajeno, 1));
foreach ([-1, 1.5, '1', null] as $invalido) rechaza('DATOS_INVALIDOS', fn() => $cupo($otro, $invalido));

$alta = ['nombre' => 'Responsable', 'correo' => 'responsable@example.org', 'id_parque' => $parque];
$jefe = $logica->crearJefeParqueOrganizacion($primera, $alta)['id_usuario'];
rechaza('ALTA_NO_DISPONIBLE', fn() => $logica->crearJefeParqueOrganizacion($primera, $alta));
rechaza('DATOS_INVALIDOS', fn() => $logica->crearJefeParqueOrganizacion($primera, ['correo' => 'incorrecto'] + $alta));
rechaza('DATOS_INVALIDOS', fn() => $logica->crearJefeParqueOrganizacion($primera, ['nombre' => ''] + $alta));
rechaza('PARQUE_NO_DISPONIBLE', fn() => $logica->crearJefeParqueOrganizacion($primera, ['id_parque' => $ajeno] + $alta));
comprobar(count($logica->jefesParqueOrganizacion($primera)['jefes']) === 1);
comprobar($logica->jefesParqueOrganizacion($segunda)['jefes'] === []);
$correo = $db->query('SELECT cuerpo FROM CORREOS_PENDIENTES')->fetchColumn();
comprobar(preg_match('/#token=([a-f0-9]{64})/', $correo, $partes) === 1);
$clave = 'Prueba!Verde84monte';
$logica->restablecerContrasena(['token' => $partes[1], 'contrasena_nueva' => $clave]);
$sesion = $logica->iniciarSesion(['correo' => $alta['correo'], 'contrasena' => $clave]);
$autenticado = $logica->autenticar($sesion['token']);
comprobar($autenticado['rol'] === 'jefe_parque' && (int)$autenticado['id_parque'] === $parque);
rechaza('PARQUE_NO_DISPONIBLE', fn() => $logica->ultimaMedicion($autenticado, $otro));
rechaza('CUENTA_NO_EXISTE', fn() => $logica->desactivarJefeParqueOrganizacion($segunda, ['id_usuario' => $jefe]));
$logica->desactivarJefeParqueOrganizacion($primera, ['id_usuario' => $jefe]);
rechaza('SESION_INVALIDA', fn() => $logica->autenticar($sesion['token']));
rechaza('CUENTA_DESACTIVADA', fn() => $logica->iniciarSesion(['correo' => $alta['correo'], 'contrasena' => $clave]));
comprobar((int)$logica->jefesParqueOrganizacion($primera)['jefes'][0]['activo'] === 0);
echo "HU-04, HU-05 y HU-07 verificadas contra MariaDB aislada.\n";
