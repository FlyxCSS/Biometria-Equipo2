<?php
/*
 * Nombre: ServidorRest.php
 * Descripción: Valida y enruta peticiones, autentica y traduce errores de dominio.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 02/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Valida y enruta peticiones, autentica y traduce errores de dominio.
 */


declare(strict_types=1);
require_once dirname(__DIR__) . '/business_logic/LogicaNegocio.php';
require_once __DIR__ . '/ContextoWeb.php';
require_once dirname(__DIR__) . '/business_logic/Correo.php';



/** --------------------
 * Diseño lógico: int $estado, array $contenido --> responderJson() --> No retorna; termina la petición.
 * Entrada: int $estado, array $contenido.
 * Salida: No retorna; termina la petición.
 * Descripción: Envía JSON uniforme sin permitir que se almacenen credenciales en caché.
 * -------------------- */
function responderJson(int $estado, array $contenido): never
{
    http_response_code($estado);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($contenido, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}



/** --------------------
 * Diseño lógico: int $maximo = 16384 --> leerJson() --> array.
 * Entrada: int $maximo = 16384.
 * Salida: array.
 * Descripción: Exige JSON pequeño y válido; no acepta listas como cuerpo de una operación.
 * -------------------- */
function leerJson(int $maximo = 16384): array
{
    $tipo = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($tipo !== 'application/json') {
        throw new ErrorApi(415, 'CONTENIDO_NO_ADMITIDO', 'Envía application/json.');
    }
    $cuerpo = file_get_contents('php://input', false, null, 0, $maximo + 1);
    if ($cuerpo === false || strlen($cuerpo) > $maximo) {
        throw new ErrorApi(413, 'PETICION_DEMASIADO_GRANDE', 'La petición supera el tamaño permitido.');
    }
    try {
        $objeto = json_decode($cuerpo, false, 16, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        throw new ErrorApi(400, 'JSON_INVALIDO', 'El cuerpo no contiene JSON válido.');
    }
    if (!$objeto instanceof stdClass) {
        throw new ErrorApi(400, 'JSON_INVALIDO', 'El cuerpo debe ser un objeto JSON.');
    }
    return (array)$objeto;
}



/** --------------------
 * Diseño lógico: ninguna --> atenderApi() --> No retorna; termina la petición.
 * Entrada: ninguna.
 * Salida: No retorna; termina la petición.
 * Descripción: Despacha solo las rutas conocidas con su método y permisos.
 * -------------------- */
function atenderApi(): never
{
    try {
        $ruta = rutaPeticionAplicacion();
        $metodo = $_SERVER['REQUEST_METHOD'];
        $rutas = [
            '/api/v1/admin/organizaciones/cuenta' => ['POST'],
            '/api/v1/admin/organizaciones/editar' => ['POST'],
            '/api/v1/admin/organizaciones/eliminar' => ['POST'],
            '/api/v1/organizacion/jefes-parque/editar' => ['POST'],
            '/api/v1/organizacion/jefes-parque/eliminar' => ['POST'],
            '/api/v1/organizacion/resumen' => ['GET'],
            '/api/v1/organizacion/guardabosques' => ['GET'],
            '/api/v1/recorridos' => ['POST'],
            '/api/v1/parque/rutas' => ['GET'],
            '/api/v1/admin/organizaciones' => ['GET', 'POST'],
            '/api/v1/admin/llaveros' => ['GET', 'POST'],
            '/api/v1/organizacion/parques' => ['GET', 'POST'],
            '/api/v1/organizacion/parques/editar' => ['POST'],
            '/api/v1/organizacion/parques/eliminar' => ['POST'],
            '/api/v1/organizacion/llaveros/cupo' => ['POST'],
            '/api/v1/organizacion/jefes-parque' => ['GET', 'POST'],
            '/api/v1/organizacion/jefes-parque/desactivar' => ['POST'],
            '/api/v1/sesiones' => ['POST'],
            '/api/v1/sesiones/actual' => ['GET', 'DELETE'],
            '/api/v1/usuarios/actual/contrasena' => ['POST'],
            '/api/v1/mediciones' => ['POST'],
            '/api/v1/usuarios/actual/mediciones' => ['GET'],
            '/api/v1/usuarios/actual/foto' => ['POST'],
            '/api/v1/llaveros/actual' => ['POST', 'DELETE'],
            '/api/v1/parque/llaveros' => ['GET'],
            '/api/v1/parque/llaveros/liberar' => ['POST'],
            '/api/v1/parque/llaveros/asignar' => ['POST'],
            '/api/v1/parque/trabajadores' => ['GET'],
            '/api/v1/parque/trabajadores/desactivar' => ['POST'],
            '/api/v1/parque/mediciones' => ['GET'],
            '/api/v1/trabajadores' => ['POST'],
            '/api/v1/recuperaciones' => ['POST'],
            '/api/v1/recuperaciones/confirmacion' => ['POST'],
            '/api/v1/solicitudes' => ['POST'],
            '/api/v1/publico/ozono' => ['GET'],
            '/api/v1/asistente' => ['POST'],
            '/api/v1/organizacion/suscripcion' => ['GET'],
            '/api/v1/organizacion/suscripcion/pagos' => ['POST'],
            '/api/v1/admin/suscripciones' => ['GET'],
        ];
        $rutaDetalle=null;
        if(preg_match('~^/api/v1/parque/rutas/([1-9][0-9]{0,17})$~D',$ruta,$mRuta)) { $rutaDetalle=(int)$mRuta[1];$rutas[$ruta]=['GET']; }
        // Factura o recibo en PDF: /api/v1/facturas/{id}/factura.pdf o /recibo.pdf.
        $documento=null;
        if(preg_match('~^/api/v1/facturas/([1-9][0-9]{0,8})/(factura|recibo)\.pdf$~D',$ruta,$mDoc)) { $documento=[(int)$mDoc[1],$mDoc[2]];$rutas[$ruta]=['GET']; }
        $parque = null;
        if (preg_match('~^/api/v1/parques/([1-9][0-9]{0,8})/mediciones/ultima$~D', $ruta, $coincidencias)) {
            $parque = (int)$coincidencias[1];
            $rutas[$ruta] = ['GET'];
        }
        // Soporte técnico: lista/alta de consultas y, por consulta, ver, responder y cambiar estado.
        $hilo = null; $accionHilo = '';
        $rutas['/api/v1/soporte/hilos'] = ['GET', 'POST'];
        if (preg_match('~^/api/v1/soporte/hilos/([1-9][0-9]{0,8})(?:/(mensajes|estado))?$~D', $ruta, $coincidencias)) {
            $hilo = (int)$coincidencias[1];
            $accionHilo = $coincidencias[2] ?? '';
            $rutas[$ruta] = $accionHilo === '' ? ['GET'] : ['POST'];
        }
        if (!isset($rutas[$ruta])) {
            throw new ErrorApi(404, 'RUTA_NO_ENCONTRADA', 'La ruta no existe.');
        }
        if (!in_array($metodo, $rutas[$ruta], true)) {
            header('Allow: ' . implode(', ', $rutas[$ruta]));
            throw new ErrorApi(405, 'METODO_NO_PERMITIDO', 'Método no permitido para esta ruta.');
        }
        $config = configuracion();
        if (($config['environment'] ?? 'production') !== 'local' && ($_SERVER['HTTPS'] ?? '') !== 'on') {
            throw new ErrorApi(400, 'HTTPS_REQUERIDO', 'Utiliza HTTPS.');
        }
        $db = conectar($config);
        $logica = new LogicaNegocio($db, $config);
        $datos = $metodo === 'POST' ? leerJson($ruta === '/api/v1/recorridos' ? 4000000 : ($ruta === '/api/v1/usuarios/actual/foto' ? 150000 : 16384)) : [];
        $estado = 200;
        if ($ruta === '/api/v1/solicitudes') {
            $correo = validarCorreo($datos['correo'] ?? null);
            $logica->limitar($ruta, $_SERVER['REMOTE_ADDR'] ?? 'desconocida', $correo);
            $resultado = $logica->registrarSolicitud($datos);
            $estado = 201;
        } elseif ($ruta === '/api/v1/sesiones' || $ruta === '/api/v1/recuperaciones') {
            $correo = validarCorreo($datos['correo'] ?? null);
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';
            // Inicio de sesión: el límite de 10 intentos es por cuenta Y equipo (IP), para que nadie pueda
            // bloquear la cuenta de otra persona tecleando mal su contraseña desde su propio ordenador.
            $logica->limitar($ruta, $ip, $ruta === '/api/v1/sesiones' ? $correo . '|' . $ip : $correo);
            if ($ruta === '/api/v1/sesiones') {
                $resultado = $logica->iniciarSesion($datos);
            } else {
                $resultado = $logica->solicitarRecuperacion($datos);
                $estado = 202;
                // Enviar el enlace al momento, sin esperar a "gestionar.php correo". Si falla,
                // el correo sigue en CORREOS_PENDIENTES y se reintenta con la herramienta.
                try {
                    entregarCorreos($db, $config);
                } catch (Throwable $fallo) {
                    error_log('SENDA: no se pudo entregar el correo de recuperación: ' . $fallo->getMessage());
                }
            }
        } elseif ($ruta === '/api/v1/publico/ozono') {
            // Mapa público de la web de OZORA: sin sesión, solo medias por celdas y limitado por IP.
            $logica->limitar($ruta, $_SERVER['REMOTE_ADDR'] ?? 'desconocida');
            $resultado = $logica->mapaPublicoOzono((string)($_GET['periodo'] ?? '30'));
        } elseif ($ruta === '/api/v1/recuperaciones/confirmacion') {
            $logica->limitar($ruta, $_SERVER['REMOTE_ADDR'] ?? 'desconocida');
            $resultado = $logica->restablecerContrasena($datos);
        } else {
            // Apache puede anteponer REDIRECT_ al pasar por el controlador público.
            $cabecera = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
            if (!preg_match('/^Bearer ([a-f0-9]{64})$/D', $cabecera, $coincidencias)) {
                throw new ErrorApi(401, 'SESION_INVALIDA', 'Inicia sesión de nuevo.');
            }
            $usuario = $logica->autenticar($coincidencias[1]);
            if ((bool)$usuario['debe_cambiar_contrasena']
                && !in_array($ruta, ['/api/v1/sesiones/actual', '/api/v1/usuarios/actual/contrasena'], true)) {
                throw new ErrorApi(403, 'CAMBIO_CONTRASENA_REQUERIDO', 'Debes cambiar la contraseña inicial antes de continuar.');
            }
            if ($ruta === '/api/v1/admin/organizaciones/cuenta') {
                $resultado=$logica->cambiarCuentaOrganizacion($usuario,$datos);
            } elseif ($ruta === '/api/v1/admin/organizaciones/editar') {
                $resultado=$logica->actualizarOrganizacion($usuario, $datos);
            } elseif ($ruta === '/api/v1/admin/organizaciones/eliminar') {
                $resultado=$logica->eliminarOrganizacion($usuario, $datos);
            } elseif ($ruta === '/api/v1/organizacion/jefes-parque/editar') {
                $resultado=$logica->actualizarJefeParqueOrganizacion($usuario, $datos);
                try { entregarCorreos($db,$config); } catch(Throwable $e) { error_log('SENDA: enlace de cuenta pendiente de entrega.'); }
            } elseif ($ruta === '/api/v1/organizacion/jefes-parque/eliminar') {
                $resultado=$logica->eliminarJefeParqueOrganizacion($usuario, $datos);
            } elseif ($documento !== null) {
                // El PDF se genera en memoria y se entrega como descarga; nunca se guarda en disco.
                $doc = $logica->documentoSuscripcion($usuario, $documento[0], $documento[1]);
                http_response_code(200);
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $doc['nombre'] . '"');
                header('Cache-Control: no-store');
                header('Content-Length: ' . strlen($doc['pdf']));
                echo $doc['pdf'];
                exit;
            } elseif ($ruta === '/api/v1/organizacion/suscripcion') {
                $resultado = $logica->suscripcionOrganizacion($usuario);
            } elseif ($ruta === '/api/v1/organizacion/suscripcion/pagos') {
                $logica->limitar($ruta, $_SERVER['REMOTE_ADDR'] ?? 'desconocida', (string)$usuario['id_usuario']);
                $resultado = $logica->pagarSuscripcion($usuario, $datos);
                $estado = 201;
                try { entregarCorreos($db, $config); }
                catch (Throwable $fallo) { error_log('SENDA: correo de pago pendiente de entrega.'); }
            } elseif ($ruta === '/api/v1/admin/suscripciones') {
                $resultado = $logica->suscripcionesAdmin($usuario);
            } elseif ($ruta === '/api/v1/organizacion/resumen') {
                $resultado=$logica->resumenOrganizacion($usuario);
            } elseif ($ruta === '/api/v1/organizacion/guardabosques') {
                $resultado=$logica->guardabosquesOrganizacion($usuario);
            } elseif ($ruta === '/api/v1/recorridos') {
                $resultado=$logica->guardarRecorrido($usuario, $datos);
            } elseif ($ruta === '/api/v1/parque/rutas') {
                $resultado=$logica->recorridosDelParque($usuario, $_GET);
            } elseif ($rutaDetalle !== null) {
                $resultado=$logica->verRecorrido($usuario,$rutaDetalle);
            } elseif ($ruta === '/api/v1/admin/organizaciones') {
                $resultado = $metodo === 'GET' ? $logica->organizacionesAdmin($usuario) : $logica->registrarOrganizacion($usuario, $datos);
                if ($metodo === 'POST') {
                    $estado = 201;
                    try { entregarCorreos($db, $config); }
                    catch (Throwable $fallo) { error_log('SENDA: correo de alta pendiente de entrega.'); }
                }
            } elseif ($ruta === '/api/v1/admin/llaveros') {
                $resultado = $metodo === 'GET' ? $logica->llaverosAdmin($usuario) : $logica->registrarLlaveroAdmin($usuario, $datos);
                if ($metodo === 'POST') $estado = 201;
            } elseif ($ruta === '/api/v1/organizacion/parques') {
                $resultado = $metodo === 'GET' ? $logica->parquesOrganizacion($usuario) : $logica->crearParqueOrganizacion($usuario, $datos);
                if ($metodo === 'POST') $estado = 201;
            } elseif ($ruta === '/api/v1/organizacion/parques/editar') {
                $resultado = $logica->actualizarParqueOrganizacion($usuario, $datos);
            } elseif ($ruta === '/api/v1/organizacion/parques/eliminar') {
                $resultado = $logica->eliminarParqueOrganizacion($usuario, $datos);
            } elseif ($ruta === '/api/v1/organizacion/llaveros/cupo') {
                $resultado = $logica->cambiarCupoOrganizacion($usuario, $datos);
            } elseif ($ruta === '/api/v1/organizacion/jefes-parque') {
                $resultado = $metodo === 'GET' ? $logica->jefesParqueOrganizacion($usuario) : $logica->crearJefeParqueOrganizacion($usuario, $datos);
                if ($metodo === 'POST') {
                    $estado = 201;
                    try { entregarCorreos($db, $config); }
                    catch (Throwable $fallo) { error_log('SENDA: correo de alta pendiente de entrega.'); }
                }
            } elseif ($ruta === '/api/v1/organizacion/jefes-parque/desactivar') {
                $resultado = $logica->desactivarJefeParqueOrganizacion($usuario, $datos);
            } elseif ($ruta === '/api/v1/sesiones/actual') {
                $resultado = $metodo === 'GET' ? $logica->consultarSesion($usuario) : $logica->cerrarSesion($usuario);
            } elseif ($ruta === '/api/v1/usuarios/actual/contrasena') {
                $logica->limitar($ruta, $_SERVER['REMOTE_ADDR'] ?? 'desconocida', (string)$usuario['id_usuario']);
                $resultado = $logica->cambiarContrasena($usuario, $datos);
            } elseif ($ruta === '/api/v1/usuarios/actual/foto') {
                $resultado = $logica->actualizarFotoPerfil($usuario, $datos);
            } elseif ($ruta === '/api/v1/llaveros/actual') {
                $resultado = $metodo === 'POST' ? $logica->vincularLlavero($usuario, $datos)
                    : $logica->desvincularLlavero($usuario);
            } elseif ($ruta === '/api/v1/parque/llaveros') {
                $resultado = $logica->llaverosDelParque($usuario);
            } elseif ($ruta === '/api/v1/parque/llaveros/liberar') {
                $resultado = $logica->liberarLlaveroDelParque($usuario, $datos);
            } elseif ($ruta === '/api/v1/parque/llaveros/asignar') {
                $resultado = $logica->asignarLlaveroDelParque($usuario, $datos);
            } elseif ($ruta === '/api/v1/parque/trabajadores') {
                $resultado = $logica->trabajadoresDelParque($usuario);
            } elseif ($ruta === '/api/v1/parque/trabajadores/desactivar') {
                $resultado = $logica->desactivarTrabajadorDelParque($usuario, $datos);
            } elseif ($ruta === '/api/v1/parque/mediciones') {
                $resultado = $logica->historialDelParque($usuario, $_GET);
            } elseif ($ruta === '/api/v1/usuarios/actual/mediciones') {
                $resultado = $logica->historialMediciones($usuario, $_GET['cursor'] ?? null, $_GET['tipo'] ?? null);
            } elseif ($ruta === '/api/v1/mediciones') {
                $resultado = $logica->guardarMedicion($usuario, $datos);
                $estado = $resultado['duplicada'] ? 200 : 201;
            } elseif ($ruta === '/api/v1/asistente') {
                // Chat del asistente con los permisos del propio usuario. Con modelo de IA (cuesta dinero):
                // 10 preguntas por cuenta cada 15 min; en modo demostración solo el límite general por IP.
                $conModelo = ($config['asistente_api_key'] ?? '') !== '';
                $logica->limitar($ruta, $_SERVER['REMOTE_ADDR'] ?? 'desconocida', $conModelo ? (string)$usuario['id_usuario'] : '');
                require_once dirname(__DIR__) . '/business_logic/Asistente.php';
                $resultado = (new Asistente($logica, $config, $usuario))->responder($datos);
            } elseif ($ruta === '/api/v1/soporte/hilos') {
                if ($metodo === 'POST') {
                    $logica->limitar($ruta, $_SERVER['REMOTE_ADDR'] ?? 'desconocida', (string)$usuario['id_usuario']);
                    $resultado = $logica->crearHilo($usuario, $datos);
                    $estado = 201;
                } else {
                    $resultado = $logica->listarHilos($usuario, isset($_GET['estado']) && is_string($_GET['estado']) ? $_GET['estado'] : null);
                }
            } elseif ($hilo !== null) {
                if ($accionHilo === 'mensajes') {
                    $resultado = $logica->responderHilo($usuario, $hilo, $datos);
                    $estado = 201;
                    try { entregarCorreos($db, $config); }
                    catch (Throwable $fallo) { error_log('SENDA: no se pudo entregar la respuesta de soporte: ' . $fallo->getMessage()); }
                } elseif ($accionHilo === 'estado') {
                    $resultado = $logica->cambiarEstadoHilo($usuario, $hilo, $datos);
                } else {
                    $resultado = $logica->verHilo($usuario, $hilo);
                }
            } elseif ($ruta === '/api/v1/trabajadores') {
                $resultado = $logica->registrarTrabajador($usuario, $datos);
                $estado = 201;
                // Enviar al momento el correo de bienvenida con la contraseña inicial.
                try {
                    entregarCorreos($db, $config);
                } catch (Throwable $fallo) {
                    error_log('SENDA: no se pudo entregar el correo de bienvenida: ' . $fallo->getMessage());
                }
            } else {
                $resultado = $logica->ultimaMedicion($usuario, $parque);
            }
        }
        responderJson($estado, ['ok' => true, 'data' => $resultado]);
    } catch (ErrorDominio $error) {
        $estado = estadoErrorDominio($error);
        if ($estado === 429) header('Retry-After: 900');
        $detalle = ['codigo' => $error->codigo, 'mensaje' => $error->getMessage()];
        if ($error->campos) $detalle['campos'] = $error->campos;
        responderJson($estado, ['ok' => false, 'error' => $detalle]);
    } catch (ErrorApi $error) {
        if ($error->estado === 429) {
            header('Retry-After: 900');
        }
        $detalle = ['codigo' => $error->codigo, 'mensaje' => $error->getMessage()];
        if ($error->campos) {
            $detalle['campos'] = $error->campos;
        }
        responderJson($error->estado, ['ok' => false, 'error' => $detalle]);
    } catch (Throwable $error) {
        // No registrar cuerpos, rutas con tokens ni mensajes PDO que puedan incluir datos personales.
        error_log('SENDA: fallo interno de tipo ' . get_class($error));
        responderJson(503, ['ok' => false, 'error' => ['codigo' => 'SERVICIO_NO_DISPONIBLE',
            'mensaje' => 'El servicio no está disponible. Inténtalo más tarde.']]);
    }
}
