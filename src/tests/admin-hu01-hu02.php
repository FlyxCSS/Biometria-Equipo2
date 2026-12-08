<?php
/** Pruebas HU-01/02 contra MySQL/MariaDB real. Nunca producción: base local *_test. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/business_logic/LogicaNegocio.php';
$config = configuracion();
if (($config['environment'] ?? '') !== 'local' || !preg_match('/(?:^mysql:|;)host=(127\.0\.0\.1|localhost)(;|$)/', $config['dsn']) || ($config['mail_transport'] ?? '') !== 'file') throw new RuntimeException('Solo localhost con correo a archivos.');
$db = conectar($config);
if (!str_ends_with((string)$db->query('SELECT DATABASE()')->fetchColumn(), '_test')) throw new RuntimeException('Solo bases *_test.');
$l = new LogicaNegocio($db, $config);
$admin = ['rol'=>'proveedor'];
$n = 0;
function verificar(bool $ok, string $mensaje): void { global $n; if (!$ok) throw new RuntimeException($mensaje); $n++; }
function rechazar(Closure $f, string $codigo, ?string $campo = null): void {
    global $db;
    try { $f(); } catch (ErrorDominio $e) { verificar($e->codigo === $codigo, "Esperado $codigo, recibido $e->codigo"); if ($campo) verificar(isset($e->campos[$campo]), 'Error del campo ' . $campo); verificar(!$db->inTransaction(), 'Transacción cerrada tras rechazo'); return; }
    throw new RuntimeException('Se aceptó una entrada inválida: ' . $codigo);
}
function sql(string $q, array $p=[]): PDOStatement { global $db; $s=$db->prepare($q); $s->execute($p); return $s; }
function pedir(string $metodo, string $ruta, ?array $datos, string $token, int $estado): array {
    global $config;
    $h = "Content-Type: application/json\r\nAccept: application/json\r\n" . ($token ? "Authorization: Bearer $token\r\n" : '');
    $op = ['http'=>['method'=>$metodo,'header'=>$h,'ignore_errors'=>true,'timeout'=>20]];
    if ($datos !== null) $op['http']['content'] = json_encode($datos);
    $raw=file_get_contents($config['app_url'].'/api/v1'.$ruta,false,stream_context_create($op));
    preg_match('/\s(\d{3})\s/', $http_response_header[0] ?? '', $m);
    verificar((int)($m[1]??0)===$estado,"HTTP $metodo $ruta esperado $estado, recibido ".($m[1]??'ninguno'));
    $r=json_decode($raw,true,32,JSON_THROW_ON_ERROR); verificar($r['ok']===($estado<400),'ok coherente con HTTP'); return $r;
}
$sufijo=bin2hex(random_bytes(5)); $clave='Roble!Nube57Verde';
$alta=['nombre'=>'Entidad '.$sufijo,'email_contacto'=>'contacto@example.org','llaveros_contratados'=>2,'nombre_responsable'=>'Responsable de pruebas','correo_responsable'=>"gestor-$sufijo@example.org",'contrasena_inicial'=>$clave];
foreach (['trabajador','jefe_parque','organizacion'] as $rol) {
    rechazar(fn()=> $l->registrarOrganizacion(['rol'=>$rol],$alta),'SIN_PERMISO');
    rechazar(fn()=> $l->organizacionesAdmin(['rol'=>$rol]),'SIN_PERMISO');
    rechazar(fn()=> $l->llaverosAdmin(['rol'=>$rol]),'SIN_PERMISO');
    rechazar(fn()=> $l->registrarLlaveroAdmin(['rol'=>$rol],[]),'SIN_PERMISO');
}
foreach (['nombre','nombre_responsable','email_contacto','correo_responsable'] as $campo) rechazar(fn()=> $l->registrarOrganizacion($admin,array_replace($alta,[$campo=>''])),'DATOS_INVALIDOS',$campo);
foreach ([-1,1.5,'2',true,2147483648] as $v) rechazar(fn()=> $l->registrarOrganizacion($admin,array_replace($alta,['llaveros_contratados'=>$v])),'DATOS_INVALIDOS','llaveros_contratados');
$primera=$l->registrarOrganizacion($admin,$alta); $org=$primera['id_organizacion'];
$segunda=$l->registrarOrganizacion($admin,array_replace($alta,['correo_responsable'=>"otro-$sufijo@example.org"]));
verificar($segunda['id_organizacion']!==$org,'ID automático único');
$cuenta=sql('SELECT u.*,r.codigo FROM USUARIOS u JOIN ROLES r USING(id_rol) WHERE id_usuario=?',[$primera['id_usuario']])->fetch();
verificar((int)$cuenta['id_organizacion']===$org && $cuenta['codigo']==='organizacion' && $cuenta['id_parque']===null,'Responsable asociado sin parque');
verificar(password_verify($clave,$cuenta['password_hash']) && (bool)$cuenta['debe_cambiar_contrasena'],'Hash y cambio obligatorio');
verificar((int)sql('SELECT COUNT(*) FROM CORREOS_PENDIENTES WHERE destinatario=?',[$alta['correo_responsable']])->fetchColumn()===1,'Buzón transaccional');
$antes=(int)sql('SELECT COUNT(*) FROM ORGANIZACIONES')->fetchColumn();
rechazar(fn()=> $l->registrarOrganizacion($admin,$alta),'ALTA_NO_DISPONIBLE','correo_responsable');
verificar((int)sql('SELECT COUNT(*) FROM ORGANIZACIONES')->fetchColumn()===$antes,'Correo duplicado revierte organización');
$parques=[];
foreach ([$org,$segunda['id_organizacion']] as $o) { sql('INSERT INTO PARQUES(nombre,id_organizacion,cupo_llaveros) VALUES (?,?,2)',['Parque de prueba '.$sufijo,$o]); $parques[]=(int)$db->lastInsertId(); }
$ll=['id_llavero'=>'LL-'.$sufijo,'identificador_ble'=>'BLE-'.$sufijo,'id_organizacion'=>$org];
rechazar(fn()=> $l->registrarLlaveroAdmin($admin,array_replace($ll,['id_organizacion'=>2147483647])),'ORGANIZACION_NO_EXISTE');
rechazar(fn()=> $l->registrarLlaveroAdmin($admin,$ll),'ESQUEMA_PARQUE_REQUERIDO');
verificar((int)sql('SELECT COUNT(*) FROM LLAVEROS WHERE id_organizacion=?',[$org])->fetchColumn()===0,'El bloqueo no crea llaveros ni asigna parques');
// Los registros siguientes son fixtures de prueba, no parte del flujo de alta HU-02.
sql('INSERT INTO LLAVEROS(id_llavero,identificador_ble,id_organizacion,id_parque) VALUES (?,?,?,?)',[$ll['id_llavero'],$ll['identificador_ble'],$org,$parques[0]]);
rechazar(fn()=> $l->registrarLlaveroAdmin($admin,array_replace($ll,['identificador_ble'=>'otro-'.$sufijo])),'LLAVERO_DUPLICADO','id_llavero');
rechazar(fn()=> $l->registrarLlaveroAdmin($admin,array_replace($ll,['id_llavero'=>'otro-'.$sufijo])),'LLAVERO_DUPLICADO','identificador_ble');
sql('INSERT INTO LLAVEROS(id_llavero,identificador_ble,id_organizacion,id_parque) VALUES (?,?,?,?)',['SEGUNDO-'.$sufijo,'SEGUNDO-BLE-'.$sufijo,$org,$parques[0]]);
rechazar(fn()=> $l->registrarLlaveroAdmin($admin,array_replace($ll,['id_llavero'=>'EXTRA-'.$sufijo,'identificador_ble'=>'EXTRABLE-'.$sufijo])),'LIMITE_CONTRATADO');
$res=$l->organizacionesAdmin($admin); $o=array_values(array_filter($res['organizaciones'],fn($o)=>$o['id_organizacion']===$org))[0]; verificar($o['llaveros_registrados']===2,'Contadores reales');

// La API usa una sesión real; las pruebas de login pertenecen a su propia historia.
$correoAdmin="admin-$sufijo@example.org";
sql('INSERT INTO USUARIOS(nombre,email,password_hash,id_rol) VALUES (?,?,?,(SELECT id_rol FROM ROLES WHERE codigo=?))',
    ['Administrador de pruebas',$correoAdmin,password_hash($clave,PASSWORD_BCRYPT),'proveedor']);
$token=pedir('POST','/sesiones',['correo'=>$correoAdmin,'contrasena'=>$clave],'',200)['data']['token'];
pedir('GET','/admin/organizaciones',null,'',401);
pedir('GET','/admin/organizaciones',null,$token,200);
pedir('GET','/admin/llaveros',null,$token,200);
$altaRest=pedir('POST','/admin/organizaciones',array_replace($alta,['correo_responsable'=>"rest-$sufijo@example.org"]),$token,201);
verificar(isset($altaRest['data']['id_organizacion']),'REST devuelve ID de organización');
$bloqueo=pedir('POST','/admin/llaveros',array_replace($ll,['id_llavero'=>'REST-'.$sufijo,'identificador_ble'=>'RESTBLE-'.$sufijo,'id_organizacion'=>$altaRest['data']['id_organizacion']]),$token,409);
verificar(($bloqueo['error']['codigo']??'')==='ESQUEMA_PARQUE_REQUERIDO','REST informa el bloqueo del esquema');
echo "$n comprobaciones HU-01/02 correctas (MariaDB + REST; alta HU-02 bloqueada por esquema).\n";
