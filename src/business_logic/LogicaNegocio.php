<?php
/*
 * Nombre: LogicaNegocio.php
 * Descripción: Aplica reglas de cuentas, asignación, mediciones y recuperación.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 02/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Aplica reglas de cuentas, asignación, mediciones y recuperación.
 */


declare(strict_types=1);
require_once __DIR__ . '/Apoyo.php';
require_once __DIR__ . '/GestionPaneles.php';
require_once __DIR__ . '/Recorridos.php';
require_once __DIR__ . '/Suscripciones.php';

final class LogicaNegocio
{
    use GestionPaneles, Recorridos, Suscripciones;
    /** --------------------
     * Diseño lógico: array $usuario --> idOrganizacionDelResponsable() --> int.
     * Entrada: array $usuario.
     * Salida: int.
     * Descripción: Exige rol de organización y devuelve su identificador autorizado.
     * -------------------- */
    private function idOrganizacionDelResponsable(array $usuario): int
    {
        $this->exigirRol($usuario, 'organizacion');
        $id = (int)($usuario['id_organizacion'] ?? 0);
        if ($id < 1) throw new ErrorDominio('SIN_PERMISO', 'Tu cuenta no tiene una organización.');
        return $id;
    }

    /** --------------------
     * Diseño lógico: array $usuario --> parquesOrganizacion() --> array.
     * Entrada: array $usuario.
     * Salida: array.
     * Descripción: Lista parques propios con cupo, inventario y llaveros vinculados, y calcula el cupo contractual pendiente.
     * -------------------- */
    public function parquesOrganizacion(array $usuario): array
    {
        $id = $this->idOrganizacionDelResponsable($usuario);
        $organizacion = $this->consulta('SELECT nombre, llaveros_contratados FROM ORGANIZACIONES WHERE id_organizacion = ?', [$id])->fetch();
        $parques = $this->consulta('SELECT p.id_parque, p.nombre, p.ubicacion, p.cupo_llaveros,
            (SELECT COUNT(*) FROM LLAVEROS l WHERE l.id_parque = p.id_parque AND l.id_organizacion = p.id_organizacion) AS asignados,
            (SELECT COUNT(*) FROM LLAVEROS l WHERE l.id_parque=p.id_parque AND l.id_organizacion=p.id_organizacion AND l.id_usuario IS NOT NULL) AS vinculados
            FROM PARQUES p WHERE p.id_organizacion = ? ORDER BY p.nombre, p.id_parque', [$id])->fetchAll();
        $distribuidos = 0;
        foreach ($parques as &$parque) {
            foreach (['id_parque', 'cupo_llaveros', 'asignados', 'vinculados'] as $campo) $parque[$campo] = (int)$parque[$campo];
            $parque['disponibles'] = $parque['cupo_llaveros'] - $parque['asignados'];
            $distribuidos += $parque['cupo_llaveros'];
        }
        unset($parque);
        $contratados = (int)$organizacion['llaveros_contratados'];
        return ['organizacion' => $organizacion['nombre'], 'parques' => $parques, 'contratados' => $contratados,
            'distribuidos' => $distribuidos, 'disponibles' => $contratados - $distribuidos];
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> crearParqueOrganizacion() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Crea un parque propio y completa su inventario dentro del contrato en una transacción.
     * -------------------- */
    public function crearParqueOrganizacion(array $usuario, array $datos): array
    {
        $id = $this->idOrganizacionDelResponsable($usuario);
        $nombre = $this->textoAdmin($datos['nombre'] ?? null, 'nombre');
        $ubicacion = $this->textoAdmin($datos['ubicacion'] ?? null, 'ubicacion');
        $cupo = $this->validarCupo($datos['cupo_llaveros'] ?? 0);
        $this->db->beginTransaction();
        try {
            $limite = $this->bloquearContrato($id);
            $this->validarReparto($id, 0, $cupo, $limite);
            $this->consulta('INSERT INTO PARQUES (nombre, ubicacion, id_organizacion, cupo_llaveros) VALUES (?, ?, ?, ?)',
                [$nombre, $ubicacion, $id, $cupo]);
            $parque = (int)$this->db->lastInsertId();
            $this->distribuirInventario($id,$parque,$cupo);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return ['id_parque' => $parque, 'mensaje' => 'Parque creado.'];
    }

    /** --------------------
     * Diseño lógico: int $id, mixed $parque --> parqueDeOrganizacion() --> int.
     * Entrada: int $id, mixed $parque.
     * Salida: int.
     * Descripción: Valida el identificador y rechaza parques ajenos a la organización.
     * -------------------- */
    private function parqueDeOrganizacion(int $id, mixed $parque): int
    {
        if (!is_int($parque) || $parque < 1 || $parque > 2147483647) {
            throw new ErrorDominio('DATOS_INVALIDOS', 'Selecciona un parque válido.', ['id_parque' => 'Selecciona un parque.']);
        }
        if (!$this->consulta('SELECT id_parque FROM PARQUES WHERE id_organizacion = ? AND id_parque = ?', [$id, $parque])->fetch()) {
            throw new ErrorDominio('PARQUE_NO_DISPONIBLE', 'Parque no disponible.');
        }
        return $parque;
    }

    /** --------------------
     * Diseño lógico: mixed $cupo --> validarCupo() --> int.
     * Entrada: mixed $cupo.
     * Salida: int.
     * Descripción: Exige un entero no negativo que quepa en el identificador del esquema.
     * -------------------- */
    private function validarCupo(mixed $cupo): int
    {
        if (!is_int($cupo) || $cupo < 0 || $cupo > 2147483647) {
            throw new ErrorDominio('DATOS_INVALIDOS', 'Introduce un cupo entero no negativo.', ['cupo_llaveros' => 'Introduce un cupo válido.']);
        }
        return $cupo;
    }

    /** --------------------
     * Diseño lógico: int $id --> bloquearContrato() --> int.
     * Entrada: int $id.
     * Salida: int.
     * Descripción: Lee el límite contratado bloqueando la organización hasta terminar la transacción.
     * -------------------- */
    private function bloquearContrato(int $id): int
    {
        return (int)$this->consulta('SELECT llaveros_contratados FROM ORGANIZACIONES WHERE id_organizacion = ? FOR UPDATE', [$id])->fetchColumn();
    }

    /** --------------------
     * Diseño lógico: int $id, int $parque, int $cupo, int $limite --> validarReparto() --> Ninguna (sin retorno).
     * Entrada: int $id, int $parque, int $cupo, int $limite.
     * Salida: Ninguna (sin retorno).
     * Descripción: Impide reducir el cupo por debajo del inventario o superar el contrato al sumar otros parques.
     * -------------------- */
    private function validarReparto(int $id, int $parque, int $cupo, int $limite): void
    {
        $asignados = (int)$this->consulta('SELECT COUNT(*) FROM LLAVEROS WHERE id_organizacion = ? AND id_parque = ?', [$id, $parque])->fetchColumn();
        $otros = (int)$this->consulta('SELECT COALESCE(SUM(cupo_llaveros), 0) FROM PARQUES WHERE id_organizacion = ? AND id_parque <> ?', [$id, $parque])->fetchColumn();
        if ($cupo < $asignados) {
            throw new ErrorDominio('CUPO_INFERIOR', 'El cupo no puede ser inferior a los llaveros asignados.',
                ['cupo_llaveros' => "El mínimo es $asignados."]);
        }
        if ($cupo + $otros > $limite) {
            throw new ErrorDominio('LIMITE_CONTRATADO', 'El reparto supera el límite contratado.',
                ['cupo_llaveros' => 'Reduce el cupo o libera plazas en otro parque.']);
        }
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> cambiarCupoOrganizacion() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Actualiza únicamente el cupo del parque mediante la misma validación y distribución transaccional.
     * -------------------- */
    public function cambiarCupoOrganizacion(array $usuario, array $datos): array
    {
        return $this->actualizarParqueOrganizacion($usuario, $datos, false);
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos, bool $editarParque = true --> actualizarParqueOrganizacion() --> array.
     * Entrada: array $usuario, array $datos, bool $editarParque = true.
     * Salida: array.
     * Descripción: Edita el parque propio, conserva llaveros existentes y completa el déficit de inventario.
     * -------------------- */
    public function actualizarParqueOrganizacion(array $usuario, array $datos, bool $editarParque = true): array
    {
        $id = $this->idOrganizacionDelResponsable($usuario);
        $cupo = $this->validarCupo($datos['cupo_llaveros'] ?? null);
        $nombre = $editarParque ? $this->textoAdmin($datos['nombre'] ?? null, 'nombre') : null;
        $ubicacion = $editarParque ? $this->textoAdmin($datos['ubicacion'] ?? null, 'ubicacion') : null;
        $this->db->beginTransaction();
        try {
            $limite = $this->bloquearContrato($id);
            $parque = $this->parqueDeOrganizacion($id, $datos['id_parque'] ?? null);
            $this->validarReparto($id, $parque, $cupo, $limite);
            $this->consulta('UPDATE PARQUES SET cupo_llaveros = ?, nombre = COALESCE(?, nombre),
                ubicacion = COALESCE(?, ubicacion) WHERE id_organizacion = ? AND id_parque = ?', [$cupo, $nombre, $ubicacion, $id, $parque]);
            $this->distribuirInventario($id,$parque,$cupo);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return ['mensaje' => $editarParque ? 'Parque actualizado.' : 'Cupo actualizado.'];
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> eliminarParqueOrganizacion() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Borra el parque propio solo si sus relaciones no impiden el borrado.
     * -------------------- */
    public function eliminarParqueOrganizacion(array $usuario, array $datos): array
    {
        $id = $this->idOrganizacionDelResponsable($usuario);
        $parque = $this->parqueDeOrganizacion($id, $datos['id_parque'] ?? null);
        try {
            $resultado = $this->consulta('DELETE FROM PARQUES WHERE id_organizacion = ? AND id_parque = ?', [$id, $parque]);
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? 0) === 1451) {
                throw new ErrorDominio('PARQUE_CON_DATOS', 'El parque tiene cuentas, llaveros o mediciones asociados.');
            }
            throw $error;
        }
        if ($resultado->rowCount() !== 1) throw new ErrorDominio('PARQUE_NO_DISPONIBLE', 'Parque no disponible.');
        return ['mensaje' => 'Parque eliminado.'];
    }

    /** --------------------
     * Diseño lógico: array $usuario --> jefesParqueOrganizacion() --> array.
     * Entrada: array $usuario.
     * Salida: array.
     * Descripción: Lista las cuentas de jefes de los parques de esta organización.
     * -------------------- */
    public function jefesParqueOrganizacion(array $usuario): array
    {
        $id = $this->idOrganizacionDelResponsable($usuario);
        return ['jefes' => $this->consulta("SELECT u.id_usuario, u.nombre, u.email, u.activo, p.id_parque, p.nombre AS parque
            FROM USUARIOS u JOIN ROLES r ON r.id_rol = u.id_rol
            JOIN PARQUES p ON p.id_parque = u.id_parque AND p.id_organizacion = u.id_organizacion
            WHERE u.id_organizacion = ? AND r.codigo = 'jefe_parque' AND u.eliminado_en IS NULL ORDER BY u.nombre, u.id_usuario", [$id])->fetchAll()];
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> crearJefeParqueOrganizacion() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Crea una cuenta de jefe en un parque propio y encola el enlace para establecer contraseña.
     * -------------------- */
    public function crearJefeParqueOrganizacion(array $usuario, array $datos): array
    {
        $id = $this->idOrganizacionDelResponsable($usuario);
        $nombre = $this->textoAdmin($datos['nombre'] ?? null, 'nombre');
        $correo = $this->correoAdmin($datos['correo'] ?? null, 'correo');
        $parque = $this->parqueDeOrganizacion($id, $datos['id_parque'] ?? null);
        $this->db->beginTransaction();
        try {
            $this->consulta("INSERT INTO USUARIOS (nombre, email, id_rol, id_parque, id_organizacion)
                VALUES (?, ?, (SELECT id_rol FROM ROLES WHERE codigo = 'jefe_parque'), ?, ?)", [$nombre, $correo, $parque, $id]);
            $nuevo = (int)$this->db->lastInsertId();
            $this->prepararEnlace(['id_usuario' => $nuevo, 'email' => $correo], 'alta');
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            if ($error instanceof PDOException && ($error->errorInfo[1] ?? 0) === 1062) {
                throw new ErrorDominio('ALTA_NO_DISPONIBLE', 'Ya existe una cuenta con ese correo.', ['correo' => 'Este correo ya está registrado.']);
            }
            throw $error;
        }
        return ['id_usuario' => $nuevo, 'mensaje' => 'Cuenta creada. El enlace para configurar la contraseña está en la cola de correo.'];
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> desactivarJefeParqueOrganizacion() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Desactiva la cuenta de jefe propia y revoca sus credenciales de acceso.
     * -------------------- */
    public function desactivarJefeParqueOrganizacion(array $usuario, array $datos): array
    {
        $id = $this->idOrganizacionDelResponsable($usuario);
        $jefe = $datos['id_usuario'] ?? null;
        if (!is_int($jefe) || $jefe < 1) throw new ErrorDominio('DATOS_INVALIDOS', 'Selecciona una cuenta válida.');
        $this->db->beginTransaction();
        try {
            $cambio = $this->consulta("UPDATE USUARIOS u JOIN ROLES r ON r.id_rol = u.id_rol SET u.activo = 0
                WHERE u.id_usuario = ? AND u.id_organizacion = ? AND r.codigo = 'jefe_parque' AND u.activo = 1", [$jefe, $id]);
            if ($cambio->rowCount() !== 1) throw new ErrorDominio('CUENTA_NO_EXISTE', 'La cuenta activa no está disponible.');
            $this->consulta('DELETE FROM SESIONES WHERE id_usuario = ?', [$jefe]);
            $this->consulta('DELETE FROM TOKENS_ACCESO WHERE id_usuario = ? AND usado_en IS NULL', [$jefe]);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return ['mensaje' => 'Cuenta desactivada.'];
    }

    /** --------------------
     * Diseño lógico: array $usuario --> organizacionesAdmin() --> array.
     * Entrada: array $usuario.
     * Salida: array.
     * Descripción: HU-01/02. Contexto proveedor --> organizaciones, parques y contadores reales.
     * -------------------- */
    public function organizacionesAdmin(array $usuario): array
    {
        $this->exigirRol($usuario, 'proveedor');
        $filas = $this->consulta('SELECT o.*, (SELECT MIN(u.activo) FROM USUARIOS u JOIN ROLES r USING(id_rol) WHERE u.id_organizacion=o.id_organizacion AND r.codigo="organizacion") AS cuenta_activa, COUNT(l.id_llavero) AS llaveros_registrados
            FROM ORGANIZACIONES o LEFT JOIN LLAVEROS l ON l.id_organizacion = o.id_organizacion
            GROUP BY o.id_organizacion ORDER BY o.nombre, o.id_organizacion')->fetchAll();
        $resumen = ['organizaciones' => count($filas), 'contratados' => 0, 'registrados' => 0];
        foreach ($filas as &$fila) {
            foreach (['id_organizacion', 'llaveros_contratados', 'llaveros_registrados'] as $campo) $fila[$campo] = (int)$fila[$campo];
            $resumen['contratados'] += $fila['llaveros_contratados'];
            $resumen['registrados'] += $fila['llaveros_registrados'];
        }
        unset($fila);
        return ['organizaciones' => $filas, 'resumen' => $resumen];
    }

    /** --------------------
     * Diseño lógico: mixed $valor, string $campo --> textoAdmin() --> string.
     * Entrada: mixed $valor, string $campo.
     * Salida: string.
     * Descripción: Texto obligatorio limitado al esquema; errores asociados al campo de la GUI.
     * -------------------- */
    private function textoAdmin(mixed $valor, string $campo): string
    {
        if (!is_string($valor) || trim($valor) === '' || !mb_check_encoding($valor, 'UTF-8')
            || mb_strlen(trim($valor), 'UTF-8') > 100 || preg_match('/[\x00-\x1F\x7F]/u', $valor)) {
            throw new ErrorDominio('DATOS_INVALIDOS', 'Revisa los campos indicados.', [$campo => 'Introduce un valor de entre 1 y 100 caracteres.']);
        }
        return trim($valor);
    }

    /** --------------------
     * Diseño lógico: mixed $valor, string $campo --> correoAdmin() --> string.
     * Entrada: mixed $valor, string $campo.
     * Salida: string.
     * Descripción: Normaliza y valida el correo del formulario administrativo.
     * -------------------- */
    private function correoAdmin(mixed $valor, string $campo): string
    {
        try { return validarCorreo($valor); }
        catch (ErrorDominio $e) { throw new ErrorDominio($e->codigo, $e->getMessage(), [$campo => 'Introduce un correo electrónico válido.']); }
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> registrarOrganizacion() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Proveedor + datos --> organización y responsable; alta y buzón en una transacción. Crea la cuenta sin contraseña y prepara su enlace de activación de un solo uso. Crea la cuenta sin contraseña y prepara su enlace de activación de un solo uso.
     * -------------------- */
    public function registrarOrganizacion(array $usuario, array $datos): array {
        $this->exigirRol($usuario, 'proveedor');
        exigirCampos($datos, array_merge(['nombre','email_contacto','llaveros_contratados'], array_values(array_intersect(['nombre_responsable','correo_responsable'], array_keys($datos)))));
        $nombre=$this->textoAdmin($datos['nombre'],'nombre');
        $contacto=$this->correoAdmin($datos['email_contacto'],'email_contacto');
        $responsable=$this->textoAdmin($datos['nombre_responsable'] ?? $nombre,'nombre_responsable');
        $correo=$this->correoAdmin($datos['correo_responsable'] ?? $contacto,'correo_responsable');
        try { $limite=$this->validarPackOrganizacion($datos['llaveros_contratados']); }
        catch(ErrorDominio $e) { throw new ErrorDominio($e->codigo,$e->getMessage(),['llaveros_contratados'=>'Selecciona un pack de 10, 25 o 50 llaveros.']); }
        $this->db->beginTransaction();
        try {
            $this->consulta('INSERT INTO ORGANIZACIONES(nombre,email_contacto,llaveros_contratados) VALUES (?,?,?)',[$nombre,$contacto,$limite]);
            $id=(int)$this->db->lastInsertId();

            $this->consulta("INSERT INTO USUARIOS(nombre,email,id_rol,id_organizacion) VALUES (?,?,(SELECT id_rol FROM ROLES WHERE codigo='organizacion'),?)",[$responsable,$correo,$id]);
            $idUsuario=(int)$this->db->lastInsertId();
            $this->prepararEnlace(['id_usuario'=>$idUsuario,'email'=>$correo],'alta');
            $this->db->commit();
            return ['id_organizacion'=>$id,'id_usuario'=>$idUsuario,'requiere_cambiar_contrasena'=>false,'mensaje'=>'Organización creada. El responsable recibirá un enlace para establecer su contraseña.'];
        } catch(Throwable $e) {
            $this->db->rollBack();
            if($e instanceof PDOException && ($e->errorInfo[1] ?? 0)===1062) throw new ErrorDominio('ALTA_NO_DISPONIBLE','Ya existe una cuenta con ese correo.',['correo_responsable'=>'Este correo ya está registrado.']);
            throw $e;
        }
    }

    /** --------------------
     * Diseño lógico: array $usuario --> llaverosAdmin() --> array.
     * Entrada: array $usuario.
     * Salida: array.
     * Descripción: Proveedor --> inventario completo. Los filtros de visualización no conceden permisos.
     * -------------------- */
    public function llaverosAdmin(array $usuario): array
    {
        $this->exigirRol($usuario, 'proveedor');
        $filas = $this->consulta('SELECT l.id_llavero, l.identificador_ble, l.id_organizacion, l.id_parque, l.estado,
            o.nombre AS organizacion, p.nombre AS parque FROM LLAVEROS l
            JOIN ORGANIZACIONES o ON o.id_organizacion = l.id_organizacion
            LEFT JOIN PARQUES p ON p.id_parque = l.id_parque AND p.id_organizacion = l.id_organizacion
            ORDER BY l.id_llavero')->fetchAll();
        foreach ($filas as &$fila) {
            $fila['id_organizacion'] = (int)$fila['id_organizacion'];
            $fila['id_parque'] = (int)$fila['id_parque'];
            $fila['estado'] = (bool)$fila['estado'];
        }
        return ['llaveros' => $filas];
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> registrarLlaveroAdmin() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: HU-02: valida la solicitud, pero el esquema actual impide el alta sin asignar parque. Conserva el bloqueo de la organización para que las comprobaciones del cupo sean coherentes. Conserva el bloqueo de la organización para que las comprobaciones del cupo sean coherentes.
     * -------------------- */
    public function registrarLlaveroAdmin(array $usuario, array $datos): array
    {
        $this->exigirRol($usuario, 'proveedor');
        exigirCampos($datos, ['id_llavero', 'identificador_ble', 'id_organizacion']);
        $id = $this->textoAdmin($datos['id_llavero'], 'id_llavero');
        $ble = $this->textoAdmin($datos['identificador_ble'], 'identificador_ble');
        if (!is_int($datos['id_organizacion']) || $datos['id_organizacion'] < 1 || $datos['id_organizacion'] > 2147483647) {
            throw new ErrorDominio('DATOS_INVALIDOS', 'Selecciona una organización válida.', ['id_organizacion' => 'Selecciona una organización válida.']);
        }
        $this->db->beginTransaction();
        try {
            $org = $this->consulta('SELECT llaveros_contratados FROM ORGANIZACIONES WHERE id_organizacion = ? FOR UPDATE', [$datos['id_organizacion']])->fetch();
            if (!$org) throw new ErrorDominio('ORGANIZACION_NO_EXISTE', 'La organización ya no existe.', ['id_organizacion' => 'Selecciona otra organización.']);
            $this->comprobarDuplicadoLlavero($id, $ble);
            $cantidad = (int)$this->consulta('SELECT COUNT(*) FROM LLAVEROS WHERE id_organizacion = ?', [$datos['id_organizacion']])->fetchColumn();
            if ($cantidad >= (int)$org['llaveros_contratados']) {
                throw new ErrorDominio('LIMITE_CONTRATADO', 'Se ha alcanzado el límite de llaveros contratado.', ['id_organizacion' => 'No quedan llaveros pendientes de registrar.']);
            }
            $this->consulta('INSERT INTO LLAVEROS(id_llavero,identificador_ble,id_organizacion,id_parque) VALUES (?,?,?,NULL)',[$id,$ble,$datos['id_organizacion']]);
            $this->db->commit();
            return ['mensaje'=>'Llavero registrado en la organización.'];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** --------------------
     * Diseño lógico: string $id, string $ble --> comprobarDuplicadoLlavero() --> Ninguna (sin retorno).
     * Entrada: string $id, string $ble.
     * Salida: Ninguna (sin retorno).
     * Descripción: Rechaza identificadores de dispositivo o BLE ya registrados.
     * -------------------- */
    private function comprobarDuplicadoLlavero(string $id, string $ble): void
    {
        $campos = [];
        if ($this->consulta('SELECT id_llavero FROM LLAVEROS WHERE id_llavero = ?', [$id])->fetch()) $campos['id_llavero'] = 'Este identificador de llavero ya está registrado.';
        if ($this->consulta('SELECT id_llavero FROM LLAVEROS WHERE identificador_ble = ?', [$ble])->fetch()) $campos['identificador_ble'] = 'Este identificador Bluetooth ya está registrado.';
        if ($campos) throw new ErrorDominio('LLAVERO_DUPLICADO', implode(' ', $campos), $campos);
    }


    /** --------------------
     * Diseño lógico: private PDO $db, private array $config --> __construct() --> Dato.
     * Entrada: private PDO $db, private array $config.
     * Salida: Dato.
     * Descripción: Comparte una conexión y configuración entre operaciones.
     * -------------------- */
    public function __construct(private PDO $db, private array $config)
    {
    }



    /** --------------------
     * Diseño lógico: string $sql, array $parametros = [] --> consulta() --> PDOStatement.
     * Entrada: string $sql, array $parametros = [].
     * Salida: PDOStatement.
     * Descripción: Ejecuta consultas preparadas, sin concatenar datos del usuario.
     * -------------------- */
    private function consulta(string $sql, array $parametros = []): PDOStatement
    {
        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);
        return $consulta;
    }



    /** --------------------
     * Diseño lógico: string $alias = '' --> lecturaPosible() --> string.
     * Entrada: string $alias = '' (por ejemplo 'm.').
     * Salida: string (condición SQL fija, sin datos del usuario).
     * Descripción: Excluye las lecturas de ozono imposibles (más de 500 ppb, fallo del sensor) de lo que se
     *              muestra y se calcula. No se borran: siguen en la base de datos como registro del fallo.
     * -------------------- */
    private function lecturaPosible(string $alias = ''): string
    {
        return "({$alias}tipo <> 'O3' OR {$alias}valor <= 500)";
    }



    /** --------------------
     * Diseño lógico: array $usuario --> usuarioPublico() --> array.
     * Entrada: array $usuario.
     * Salida: array.
     * Descripción: Selecciona solo los campos que se pueden enviar al cliente.
     * -------------------- */
    private function usuarioPublico(array $usuario): array
    {
        return ['id_usuario' => (int)$usuario['id_usuario'], 'nombre' => $usuario['nombre'], 'email' => $usuario['email'] ?? null,
            'rol' => $usuario['rol'], 'id_parque' => $usuario['id_parque'] === null ? null : (int)$usuario['id_parque'],
            'debe_cambiar_contrasena' => (bool)($usuario['debe_cambiar_contrasena'] ?? false),
            'foto_perfil' => $usuario['foto_perfil'] ?? null,
            'llavero' => ($this->consulta('SELECT identificador_ble FROM LLAVEROS WHERE id_usuario=? AND estado=1',
                [$usuario['id_usuario']])->fetchColumn() ?: null)];
    }



    /** --------------------
     * Diseño lógico: string $operacion, string $ip, string $correo = '' --> limitar() --> Ninguna (sin retorno).
     * Entrada: string $operacion, string $ip, string $correo = ''.
     * Salida: Ninguna (sin retorno).
     * Descripción: Cuenta intentos en una ventana de 15 minutos de forma atómica.
     * -------------------- */
    public function limitar(string $operacion, string $ip, string $correo = ''): void
    {
        // Dos límites: por IP y por cuenta. No confiar en X-Forwarded-For.
        foreach (['ip:' . $ip => 100, 'cuenta:' . $correo => 10] as $identidad => $maximo) {
            if ($identidad === 'cuenta:') {
                continue;
            }
            $clave = hash('sha256', $operacion . ':' . $identidad);
            $this->consulta('INSERT INTO LIMITES (clave, ventana, intentos) VALUES (?, UTC_TIMESTAMP(), 1)
                ON DUPLICATE KEY UPDATE
                intentos = IF(ventana <= UTC_TIMESTAMP() - INTERVAL 15 MINUTE, 1, intentos + 1),
                ventana = IF(ventana <= UTC_TIMESTAMP() - INTERVAL 15 MINUTE, UTC_TIMESTAMP(), ventana)', [$clave]);
            $fila = $this->consulta('SELECT intentos FROM LIMITES WHERE clave = ?', [$clave])->fetch();
            if ((int)$fila['intentos'] > $maximo) {
                throw new ErrorDominio('DEMASIADOS_INTENTOS', 'Espera quince minutos antes de volver a intentarlo.');
            }
        }
    }



    /** --------------------
     * Diseño lógico: array $datos --> iniciarSesion() --> array.
     * Entrada: array $datos.
     * Salida: array.
     * Descripción: Verifica la cuenta activa y crea una sesión opaca de duración limitada.
     * -------------------- */
    public function iniciarSesion(array $datos): array
    {
        exigirCampos($datos, ['correo', 'contrasena']);
        $correo = validarCorreo($datos['correo']);
        if (!is_string($datos['contrasena']) || strlen($datos['contrasena']) > 72 || str_contains($datos['contrasena'], "\0")) {
            throw new ErrorDominio('CREDENCIALES_INVALIDAS', 'No se ha podido iniciar sesión.');
        }
        $this->db->beginTransaction();
        try {
            $usuario = $this->consulta('SELECT u.*, r.codigo AS rol, o.id_organizacion AS organizacion_existente FROM USUARIOS u
                JOIN ROLES r ON r.id_rol = u.id_rol
                LEFT JOIN ORGANIZACIONES o ON o.id_organizacion = u.id_organizacion
                WHERE u.email = ? FOR UPDATE', [$correo])->fetch();
            // Hash ficticio válido para realizar también el trabajo de verificación si no existe cuenta.
            $hash = $usuario['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
            $valida = password_verify($datos['contrasena'], $hash);
            // Mismo mensaje si el correo no existe o la contraseña falla: no se revela qué cuentas hay
            // (igual que la recuperación). El estado de la cuenta solo se dice a quien conoce la contraseña.
            if (!$usuario || !$usuario['password_hash'] || !$valida) {
                throw new ErrorDominio('CREDENCIALES_INVALIDAS', 'Correo o contraseña incorrectos. Revísalos o recupera tu contraseña.',
                    ['contrasena' => 'Correo o contraseña incorrectos.']);
            }
            if (!(bool)$usuario['activo'] || ($usuario['id_organizacion'] !== null && $usuario['organizacion_existente'] === null)) {
                throw new ErrorDominio('CUENTA_DESACTIVADA', 'Esta cuenta está desactivada. Contacta con el responsable de tu parque.');
            }
            $token = bin2hex(random_bytes(32));
            $horas = max(1, min(168, (int)($this->config['session_hours'] ?? 24)));
            $expira = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify("+$horas hours");
            $this->consulta('INSERT INTO SESIONES (token_hash, id_usuario, expira_en) VALUES (?, ?, ?)',
                [hash('sha256', $token), $usuario['id_usuario'], $expira->format('Y-m-d H:i:s.v')]);
            $publico = $this->usuarioPublico($usuario);
            $this->db->commit();
            return ['token' => $token, 'expira_en' => $expira->format('Y-m-d\TH:i:s.v\Z'),
                'usuario' => $publico];
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }



    /** --------------------
     * Diseño lógico: string $token --> autenticar() --> array.
     * Entrada: string $token.
     * Salida: array.
     * Descripción: Comprueba caducidad, cuenta y organización en cada petición.
     * -------------------- */
    public function autenticar(string $token): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
            throw new ErrorDominio('SESION_INVALIDA', 'Inicia sesión de nuevo.');
        }
        $usuario = $this->consulta('SELECT u.*, r.codigo AS rol, s.expira_en, s.token_hash FROM SESIONES s
            JOIN USUARIOS u ON u.id_usuario = s.id_usuario
            JOIN ROLES r ON r.id_rol = u.id_rol
            LEFT JOIN ORGANIZACIONES o ON o.id_organizacion = u.id_organizacion
            WHERE s.token_hash = ? AND s.expira_en > UTC_TIMESTAMP(3) AND u.activo = 1
            AND (u.id_organizacion IS NULL OR o.id_organizacion IS NOT NULL)', [hash('sha256', $token)])->fetch();
        if (!$usuario) {
            throw new ErrorDominio('SESION_INVALIDA', 'Inicia sesión de nuevo.');
        }
        return $usuario;
    }



    /** --------------------
     * Diseño lógico: array $usuario --> consultarSesion() --> array.
     * Entrada: array $usuario.
     * Salida: array.
     * Descripción: Devuelve el perfil actual sin volver a publicar el token.
     * -------------------- */
    public function consultarSesion(array $usuario): array
    {
        return ['usuario' => $this->usuarioPublico($usuario), 'expira_en' => fechaJson($usuario['expira_en'])];
    }



    /** --------------------
     * Diseño lógico: array $usuario --> cerrarSesion() --> array.
     * Entrada: array $usuario.
     * Salida: array.
     * Descripción: Elimina solo la sesión presentada por el cliente.
     * -------------------- */
    public function cerrarSesion(array $usuario): array
    {
        $this->consulta('DELETE FROM SESIONES WHERE token_hash = ?', [$usuario['token_hash']]);
        return ['cerrado' => true];
    }



    /** --------------------
     * Diseño lógico: array $usuario, string $rol --> exigirRol() --> Ninguna (sin retorno).
     * Entrada: array $usuario, string $rol.
     * Salida: Ninguna (sin retorno).
     * Descripción: Restringe operaciones de jefe o trabajador antes de consultar recursos.
     * -------------------- */
    private function exigirRol(array $usuario, string $rol): void
    {
        if ($usuario['rol'] !== $rol) {
            throw new ErrorDominio('SIN_PERMISO', 'No tienes permiso para esta operación.');
        }
    }

    /** Foto JPEG normalizada por Android, validada y guardada en la cuenta autenticada. */

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> actualizarFotoPerfil() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Devuelve ['foto_perfil' => $foto] calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public function actualizarFotoPerfil(array $usuario, array $datos): array
    {
        exigirCampos($datos, ['foto_perfil']);
        $foto = $datos['foto_perfil'];
        if ($foto !== null) {
            if (!is_string($foto) || !str_starts_with($foto, 'data:image/jpeg;base64,'))
                throw new ErrorDominio('FOTO_INVALIDA', 'Selecciona una fotografía JPEG válida.');
            $binario = base64_decode(substr($foto, 23), true);
            $imagen = $binario === false ? false : @getimagesizefromstring($binario);
            if (!$imagen || strlen($binario) > 100000 || $imagen[2] !== IMAGETYPE_JPEG
                || $imagen[0] > 512 || $imagen[1] > 512)
                throw new ErrorDominio('FOTO_INVALIDA', 'La fotografía supera el tamaño permitido.');
        }
        $this->consulta('UPDATE USUARIOS SET foto_perfil=? WHERE id_usuario=?', [$foto, $usuario['id_usuario']]);
        return ['foto_perfil' => $foto];
    }

    /** Serializa la asignación por trabajador y llavero para evitar dobles vinculaciones. */

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> vincularLlavero() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Devuelve ['llavero' => $llavero['identificador_ble']] calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public function vincularLlavero(array $usuario, array $datos): array
    {
        $this->exigirRol($usuario, 'trabajador');
        exigirCampos($datos, ['nombre_micro']);
        if (!is_string($datos['nombre_micro']) || !preg_match('/^S-[0-9]{3,6}$/D', $datos['nombre_micro']))
            throw new ErrorDominio('LLAVERO_INVALIDO', 'El código del llavero no es válido.');
        $this->db->beginTransaction();
        try {
            $activo = $this->consulta('SELECT activo FROM USUARIOS WHERE id_usuario=? FOR UPDATE',
                [$usuario['id_usuario']])->fetchColumn();
            if (!$activo) throw new ErrorDominio('CUENTA_DESACTIVADA', 'La cuenta está desactivada.');
            $actual = $this->consulta('SELECT identificador_ble FROM LLAVEROS WHERE id_usuario=? FOR UPDATE',
                [$usuario['id_usuario']])->fetchColumn();
            if ($actual && $actual !== $datos['nombre_micro'])
                throw new ErrorDominio('YA_TIENE_LLAVERO', 'Desvincula tu llavero actual antes de vincular otro.');
            $llavero = $this->consulta('SELECT * FROM LLAVEROS WHERE identificador_ble=? FOR UPDATE',
                [$datos['nombre_micro']])->fetch();
            if (!$llavero || !(bool)$llavero['estado']
                || (int)$llavero['id_parque'] !== (int)$usuario['id_parque']
                || (int)$llavero['id_organizacion'] !== (int)$usuario['id_organizacion'])
                throw new ErrorDominio('LLAVERO_NO_DISPONIBLE', 'El llavero no existe o no está disponible en tu parque.');
            if ($llavero['id_usuario'] !== null && (int)$llavero['id_usuario'] !== (int)$usuario['id_usuario'])
                throw new ErrorDominio('LLAVERO_OCUPADO', 'Este llavero ya está vinculado a otra persona.');
            $this->consulta('UPDATE LLAVEROS SET id_usuario=? WHERE id_llavero=?',
                [$usuario['id_usuario'], $llavero['id_llavero']]);
            $this->db->commit();
            return ['llavero' => $llavero['identificador_ble']];
        } catch (Throwable $error) { $this->db->rollBack(); throw $error; }
    }


    /** --------------------
     * Diseño lógico: array $usuario --> desvincularLlavero() --> array.
     * Entrada: array $usuario.
     * Salida: array.
     * Descripción: Devuelve ['llavero' => null] calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public function desvincularLlavero(array $usuario): array
    {
        $this->exigirRol($usuario, 'trabajador');
        $this->db->beginTransaction();
        try {
            $this->consulta('SELECT id_usuario FROM USUARIOS WHERE id_usuario=? FOR UPDATE', [$usuario['id_usuario']]);
            $this->consulta('UPDATE LLAVEROS SET id_usuario=NULL WHERE id_usuario=?', [$usuario['id_usuario']]);
            $this->db->commit();
            return ['llavero' => null];
        } catch (Throwable $error) { $this->db->rollBack(); throw $error; }
    }



    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> guardarMedicion() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Autoriza el llavero y guarda una sola vez la captura en su parque histórico.
     * -------------------- */
    public function guardarMedicion(array $usuario, array $datos): array
    {
        $this->exigirRol($usuario, 'trabajador');
        $datos = validarMedicion($datos);
        $this->db->beginTransaction();
        try {
            // Bloquear el llavero serializa los reintentos y las futuras reasignaciones.
            $llavero = $this->consulta('SELECT * FROM LLAVEROS WHERE identificador_ble = ? FOR UPDATE',
                [$datos['nombre_micro']])->fetch();
            if (!$llavero || !(bool)$llavero['estado'] || (int)$llavero['id_usuario'] !== (int)$usuario['id_usuario']
                || (int)$llavero['id_parque'] !== (int)$usuario['id_parque']
                || (int)$llavero['id_organizacion'] !== (int)$usuario['id_organizacion']) {
                throw new ErrorDominio('LLAVERO_NO_AUTORIZADO', 'El llavero no está autorizado para tu cuenta.');
            }
            $existente = $this->consulta('SELECT * FROM MEDICIONES WHERE fecha_hora = ? AND id_llavero = ? AND tipo = ?',
                [$datos['fecha_sql'], $llavero['id_llavero'], $datos['tipo']])->fetch();
            if ($existente) {
                $igual = (int)$existente['id_usuario'] === (int)$usuario['id_usuario']
                    && (int)$existente['id_parque'] === (int)$usuario['id_parque']
                    && $existente['nombre_micro'] === $datos['nombre_micro']
                    && $existente['tipo'] === $datos['tipo'] && $existente['unidad'] === $datos['unidad']
                    && (float)$existente['valor'] === (float)$datos['valor']
                    && (($existente['latitud'] === null && $datos['latitud'] === null)
                        || ($existente['latitud'] !== null && $datos['latitud'] !== null
                            && (float)$existente['latitud'] === (float)$datos['latitud']))
                    && (($existente['longitud'] === null && $datos['longitud'] === null)
                        || ($existente['longitud'] !== null && $datos['longitud'] !== null
                            && (float)$existente['longitud'] === (float)$datos['longitud']))
                    && (bool)$existente['simulada'] === $datos['simulada'];
                if (!$igual) {
                    throw new ErrorDominio('MEDICION_EN_CONFLICTO', 'Existe otra lectura con la misma identidad.');
                }
            } else {
                $this->consulta('INSERT INTO MEDICIONES
                    (fecha_hora, id_llavero, tipo, valor, latitud, longitud, unidad, simulada, id_usuario, id_parque, nombre_micro)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    // JSON conserva la precisión del float; la conversión automática a string de PDO puede recortarla.
                    [$datos['fecha_sql'], $llavero['id_llavero'], $datos['tipo'], $datos['valor'],
                        $datos['latitud'] === null ? null : json_encode((float)$datos['latitud'], JSON_THROW_ON_ERROR),
                        $datos['longitud'] === null ? null : json_encode((float)$datos['longitud'], JSON_THROW_ON_ERROR), $datos['unidad'], (int)$datos['simulada'], $usuario['id_usuario'],
                        $usuario['id_parque'], $datos['nombre_micro']]);
            }
            $this->db->commit();
            return ['nombre_micro' => $datos['nombre_micro'], 'fecha_hora' => $datos['fecha_hora'],
                'guardada' => true, 'duplicada' => (bool)$existente];
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    /** --------------------
     * Diseño lógico: array $usuario --> llaverosDelParque() --> array.
     * Entrada: array $usuario.
     * Salida: array.
     * Descripción: Lista el inventario del jefe y el trabajador asociado a cada llavero.
     * -------------------- */
    public function llaverosDelParque(array $usuario): array
    {
        $this->exigirRol($usuario, 'jefe_parque');
        $filas = $this->consulta(
            'SELECT l.id_llavero, l.identificador_ble, l.estado, l.id_usuario, u.nombre AS trabajador,
                    m.recibida_en, m.valor, m.unidad, m.simulada
             FROM LLAVEROS l LEFT JOIN USUARIOS u ON u.id_usuario = l.id_usuario AND u.id_parque = l.id_parque
             LEFT JOIN MEDICIONES m ON m.id_llavero = l.id_llavero AND m.id_parque = l.id_parque
                AND (m.fecha_hora, m.tipo) = (
                    SELECT x.fecha_hora, x.tipo FROM MEDICIONES x
                    WHERE x.id_llavero = l.id_llavero AND x.id_parque = l.id_parque AND ' . $this->lecturaPosible('x.') . '
                    ORDER BY x.recibida_en DESC, x.fecha_hora DESC, x.tipo LIMIT 1
                )
             WHERE l.id_parque = ? ORDER BY l.id_llavero',
            [$usuario['id_parque']]
        )->fetchAll();
        return ['llaveros' => array_map(static fn(array $fila): array => [
            'id_llavero' => $fila['id_llavero'], 'identificador_ble' => $fila['identificador_ble'],
            'activo' => (bool)$fila['estado'], 'trabajador' => $fila['trabajador'],
            'id_usuario' => $fila['id_usuario'] === null ? null : (int)$fila['id_usuario'],
            'ultima_recepcion' => $fila['recibida_en'] === null ? null : fechaJson($fila['recibida_en']),
            'ultimo_valor' => $fila['valor'] === null ? null : (float)$fila['valor'],
            'unidad' => $fila['unidad'], 'simulada' => (bool)$fila['simulada'],
        ], $filas)];
    }

    /** --------------------
     * Diseño lógico: array $usuario --> trabajadoresDelParque() --> array.
     * Entrada: array $usuario.
     * Salida: array.
     * Descripción: Devuelve el nombre del parque y las cuentas de trabajadores que administra el jefe.
     * -------------------- */
    public function trabajadoresDelParque(array $usuario): array
    {
        $this->exigirRol($usuario, 'jefe_parque');
        $parque = $this->consulta('SELECT nombre, cupo_llaveros FROM PARQUES WHERE id_parque = ?',
            [$usuario['id_parque']])->fetch();
        $trabajadores = $this->consulta(
            "SELECT u.id_usuario, u.nombre, u.email, u.activo, l.identificador_ble AS llavero
             FROM USUARIOS u JOIN ROLES r ON r.id_rol = u.id_rol
             LEFT JOIN LLAVEROS l ON l.id_usuario = u.id_usuario AND l.id_parque = u.id_parque
             WHERE u.id_parque = ? AND r.codigo = 'trabajador' ORDER BY u.nombre, u.id_usuario",
            [$usuario['id_parque']]
        )->fetchAll();
        return ['parque' => $parque['nombre'], 'cupo_llaveros' => (int)$parque['cupo_llaveros'],
            'trabajadores' => array_map(static fn(array $fila): array => [
                'id_usuario' => (int)$fila['id_usuario'], 'nombre' => $fila['nombre'], 'email' => $fila['email'],
                'activo' => (bool)$fila['activo'], 'llavero' => $fila['llavero'],
            ], $trabajadores)];
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> asignarLlaveroDelParque() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Asigna un llavero libre al trabajador activo, con la misma exclusividad que el alta por QR.
     * -------------------- */
    public function asignarLlaveroDelParque(array $usuario, array $datos): array
    {
        $this->exigirRol($usuario, 'jefe_parque');
        $llavero = $datos['id_llavero'] ?? null;
        $trabajador = $datos['id_usuario'] ?? null;
        if (!is_string($llavero) || $llavero === '' || strlen($llavero) > 400
            || !is_int($trabajador) || $trabajador <= 0) {
            throw new ErrorDominio('DATOS_INVALIDOS', 'Selecciona un llavero y un trabajador.');
        }
        try {
            $cambio = $this->consulta(
                "UPDATE USUARIOS u JOIN ROLES r ON r.id_rol = u.id_rol
                 JOIN LLAVEROS l ON l.id_parque = u.id_parque AND l.id_organizacion = u.id_organizacion
                 SET l.id_usuario = u.id_usuario
                 WHERE u.id_usuario = ? AND u.id_parque = ? AND u.activo = 1 AND r.codigo = 'trabajador'
                   AND l.id_llavero = ? AND l.estado = 1 AND l.id_usuario IS NULL",
                [$trabajador, $usuario['id_parque'], $llavero]
            );
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) {
                throw new ErrorDominio('YA_TIENE_LLAVERO', 'Este trabajador ya tiene un llavero.');
            }
            throw $error;
        }
        if ($cambio->rowCount() !== 1) {
            throw new ErrorDominio('LLAVERO_OCUPADO', 'El llavero o el trabajador ya no están disponibles.');
        }
        return ['mensaje' => 'Llavero asignado.'];
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> desactivarTrabajadorDelParque() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Desactiva una cuenta del parque y revoca sus sesiones conservando las mediciones.
     * -------------------- */
    public function desactivarTrabajadorDelParque(array $usuario, array $datos): array
    {
        $this->exigirRol($usuario, 'jefe_parque');
        $id = $datos['id_usuario'] ?? null;
        if (!is_int($id) || $id <= 0) {
            throw new ErrorDominio('DATOS_INVALIDOS', 'Selecciona un trabajador.');
        }
        // Entrada opcional activo=true: reactivar exclusivamente trabajadores del propio parque.
        if (array_key_exists('activo', $datos) && !is_bool($datos['activo'])) {
            throw new ErrorDominio('DATOS_INVALIDOS', 'El estado de la cuenta no es válido.');
        }
        if (($datos['activo'] ?? false) === true) {
            $cambio = $this->consulta("UPDATE USUARIOS u JOIN ROLES r ON r.id_rol = u.id_rol SET u.activo = 1
                WHERE u.id_usuario = ? AND u.id_parque = ? AND r.codigo = 'trabajador' AND u.activo = 0",
                [$id, $usuario['id_parque']]);
            if ($cambio->rowCount() !== 1) throw new ErrorDominio('CUENTA_NO_EXISTE', 'La cuenta inactiva ya no está disponible en este parque.');
            return ['mensaje' => 'Trabajador activado.'];
        }
        $this->db->beginTransaction();
        try {
            $cambio = $this->consulta(
                "UPDATE USUARIOS u JOIN ROLES r ON r.id_rol = u.id_rol SET u.activo = 0
                 WHERE u.id_usuario = ? AND u.id_parque = ? AND r.codigo = 'trabajador' AND u.activo = 1",
                [$id, $usuario['id_parque']]
            );
            if ($cambio->rowCount() !== 1) {
                throw new ErrorDominio('CUENTA_NO_EXISTE', 'La cuenta activa ya no está disponible en este parque.');
            }
            $this->consulta('DELETE FROM SESIONES WHERE id_usuario = ?', [$id]);
            $this->consulta('UPDATE LLAVEROS SET id_usuario = NULL WHERE id_usuario = ? AND id_parque = ?', [$id, $usuario['id_parque']]);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return ['mensaje' => 'Trabajador desactivado.'];
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> liberarLlaveroDelParque() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Libera únicamente la asignación que el jefe vio en pantalla.
     * -------------------- */
    public function liberarLlaveroDelParque(array $usuario, array $datos): array
    {
        $this->exigirRol($usuario, 'jefe_parque');
        $llavero = $datos['id_llavero'] ?? null;
        $asignado = $datos['id_usuario'] ?? null;
        if (!is_string($llavero) || $llavero === '' || strlen($llavero) > 400
            || !is_int($asignado) || $asignado <= 0) {
            throw new ErrorDominio('DATOS_INVALIDOS', 'Selecciona un llavero asignado.');
        }
        $cambio = $this->consulta(
            'UPDATE LLAVEROS SET id_usuario = NULL WHERE id_llavero = ? AND id_parque = ? AND id_usuario = ?',
            [$llavero, $usuario['id_parque'], $asignado]
        );
        if ($cambio->rowCount() !== 1) {
            throw new ErrorDominio('LLAVERO_OCUPADO', 'La asignación ya no coincide. Actualiza la lista de sensores.');
        }
        return ['mensaje' => 'Sensor liberado.'];
    }

    /** --------------------
     * Diseño lógico: mixed $valor --> fechaFiltroParque() --> ?DateTimeImmutable.
     * Entrada: mixed $valor.
     * Salida: ?DateTimeImmutable.
     * Descripción: Interpreta las fechas del panel en horario peninsular y devuelve sus límites en UTC.
     * -------------------- */
    private function fechaFiltroParque(mixed $valor): ?DateTimeImmutable
    {
        if ($valor === null || $valor === '') return null;
        if (is_string($valor) && preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $valor)) {
            $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor, new DateTimeZone('Europe/Madrid'));
            if ($fecha && $fecha->format('Y-m-d') === $valor) return $fecha;
        }
        throw new ErrorDominio('DATOS_INVALIDOS', 'Introduce una fecha válida.');
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $filtro --> historialDelParque() --> array.
     * Entrada: array $usuario, array $filtro.
     * Salida: array.
     * Descripción: Devuelve [ calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public function historialDelParque(array $usuario, array $filtro): array
    {
        $rol = $usuario['rol'];
        if (!in_array($rol, ['jefe_parque', 'organizacion'], true)) {
            throw new ErrorDominio('SIN_PERMISO', 'No tienes permiso para consultar estos parques.');
        }
        $parques = [];
        if ($rol === 'organizacion') {
            $parques = $this->consulta('SELECT id_parque, nombre FROM PARQUES WHERE id_organizacion = ? ORDER BY nombre',
                [$usuario['id_organizacion']])->fetchAll();
        }
        $seleccion = $filtro['parques'] ?? '';
        if (!is_string($seleccion) || strlen($seleccion) > 2000 || ($seleccion !== '' && !preg_match('/^[1-9][0-9]*(,[1-9][0-9]*)*$/D', $seleccion))) {
            throw new ErrorDominio('DATOS_INVALIDOS', 'Selecciona identificadores de parque válidos.');
        }
        $ids = $seleccion === '' ? [] : array_unique(array_map('intval', explode(',', $seleccion)));
        $permitidos = $rol === 'organizacion' ? array_column($parques, 'id_parque') : [$usuario['id_parque']];
        if (array_diff($ids, $permitidos)) throw new ErrorDominio('SIN_PERMISO', 'No tienes acceso a los parques seleccionados.');
        $desde = $this->fechaFiltroParque($filtro['desde'] ?? null);
        $hasta = $this->fechaFiltroParque($filtro['hasta'] ?? null);
        if ($desde && $hasta && $desde > $hasta) {
            throw new ErrorDominio('DATOS_INVALIDOS', 'La fecha inicial debe ser anterior o igual a la final.');
        }
        $pagina = $filtro['pagina'] ?? '1';
        if (!is_string($pagina) || !preg_match('/^[1-9][0-9]{0,7}$/D', $pagina)) {
            throw new ErrorDominio('DATOS_INVALIDOS', 'La página solicitada no es válida.');
        }

        $utc = new DateTimeZone('UTC');
        $tipo = $filtro['tipo'] ?? 'O3';
        if (!in_array($tipo, ['O3', 'TEMPERATURA', 'todos'], true)) {
            throw new ErrorDominio('DATOS_INVALIDOS', 'Selecciona un tipo de medición válido.');
        }
        $condicion = ' FROM MEDICIONES m WHERE ' . $this->lecturaPosible('m.') . ' AND ' . ($rol === 'jefe_parque'
            ? 'm.id_parque = ?' : 'm.id_parque IN (SELECT id_parque FROM PARQUES WHERE id_organizacion = ?)');
        $parametros = [$rol === 'jefe_parque' ? $usuario['id_parque'] : $usuario['id_organizacion']];
        if ($ids) {
            $condicion .= ' AND m.id_parque IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            array_push($parametros, ...$ids);
        }
        if ($tipo !== 'todos') {
            $condicion .= ' AND m.tipo = ?';
            $parametros[] = $tipo;
        }
        if ($desde) {
            $condicion .= ' AND fecha_hora >= ?';
            $parametros[] = $desde->setTimezone($utc)->format('Y-m-d H:i:s');
        }
        if ($hasta) {
            $condicion .= ' AND fecha_hora < ?';
            $parametros[] = $hasta->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');
        }

        $resumen = $this->consulta('SELECT COUNT(*) AS total, AVG(valor) AS media,
            MIN(valor) AS minimo, MAX(valor) AS maximo, SUM(simulada) AS simuladas' . $condicion, $parametros)->fetch();
        $total = (int)$resumen['total'];
        $paginas = max(1, (int)ceil($total / 25));
        $pagina = min((int)$pagina, $paginas);
        $offset = ($pagina - 1) * 25;
        $filas = $this->consulta('SELECT fecha_hora, valor, unidad, latitud, longitud, simulada, tipo, nombre_micro,
            (SELECT u.nombre FROM USUARIOS u WHERE u.id_usuario = m.id_usuario AND u.id_parque = m.id_parque) AS trabajador'
            . $condicion . ' ORDER BY fecha_hora DESC, id_llavero DESC, tipo LIMIT 25 OFFSET ' . $offset, $parametros)->fetchAll();
        $mediciones = array_map(static fn(array $fila): array => [
            'fecha_hora' => fechaJson($fila['fecha_hora']), 'valor' => (float)$fila['valor'],
            'unidad' => $fila['unidad'], 'simulada' => (bool)$fila['simulada'],
            'tipo' => $fila['tipo'], 'llavero' => $fila['nombre_micro'], 'trabajador' => $fila['trabajador'],
            'latitud' => $fila['latitud'] === null ? null : (float)$fila['latitud'],
            'longitud' => $fila['longitud'] === null ? null : (float)$fila['longitud'],
        ], $filas);
        $puntos = $tipo === 'todos' ? [] : $this->consulta('SELECT latitud, longitud, COUNT(*) AS total, AVG(valor) AS media, MAX(fecha_hora) AS ultima, SUM(simulada) AS simuladas' . $condicion
            . ' AND latitud IS NOT NULL AND longitud IS NOT NULL GROUP BY latitud, longitud
                ORDER BY MAX(fecha_hora) DESC, latitud, longitud LIMIT 1501', $parametros)->fetchAll();
        foreach ($puntos as &$punto) $punto['ultima'] = fechaJson($punto['ultima']);
        unset($punto);
        $serie = $tipo === 'todos' ? [] : $this->consulta('SELECT DATE(fecha_hora) AS dia, AVG(valor) AS media,
            MIN(valor) AS minimo, MAX(valor) AS maximo, COUNT(*) AS total' . $condicion
            . ' GROUP BY DATE(fecha_hora) ORDER BY dia DESC LIMIT 91', $parametros)->fetchAll();
        return [
            'simuladas' => (int)$resumen['simuladas'], 'parques' => $parques, 'serie' => array_reverse(array_slice($serie, 0, 90)), 'serie_limitada' => count($serie) > 90,
            'mediciones'  => $mediciones, 'pagina' => $pagina, 'paginas' => $paginas,
            'resumen' => ['total' => $total, 'media' => $total ? (float)$resumen['media'] : null,
                'minimo' => $total ? (float)$resumen['minimo'] : null, 'maximo' => $total ? (float)$resumen['maximo'] : null],
            'puntos' => array_slice($puntos, 0, 1500), 'mapa_limitado' => count($puntos) > 1500,
        ];
    }

    /** --------------------
     * Diseño lógico: string $periodo --> mapaPublicoOzono() --> array.
     * Entrada: periodo en días ('7', '30', '90' o '365').
     * Salida: array con celdas {latitud, longitud, media, total} y un resumen global.
     * Descripción: Mapa público de ozono de la web de OZORA, sin sesión. Solo devuelve medias por celdas de
     *              ~100 m (coordenadas redondeadas a 3 decimales): no hay recorridos, horas, llaveros, personas,
     *              parques ni organizaciones, para que nadie pueda reconstruir por dónde ha pasado un agente.
     * -------------------- */
    public function mapaPublicoOzono(string $periodo): array
    {
        if (!in_array($periodo, ['7', '30', '90', '365'], true)) {
            throw new ErrorDominio('DATOS_INVALIDOS', 'Selecciona un periodo válido.');
        }
        $condicion = " FROM MEDICIONES WHERE tipo = 'O3' AND fecha_hora >= UTC_TIMESTAMP() - INTERVAL " . (int)$periodo
            . ' DAY AND latitud BETWEEN -85 AND 85 AND longitud BETWEEN -180 AND 180'
            // Fuera de 0-500 ppb no es ozono ambiental (pruebas del sensor o lecturas sin calibrar): no se publica.
            . ' AND valor BETWEEN 0 AND 500';
        $resumen = $this->consulta('SELECT COUNT(*) AS total, AVG(valor) AS media, MAX(valor) AS maximo,
            MAX(fecha_hora) AS ultima, COUNT(DISTINCT id_parque) AS zonas, SUM(simulada) AS simuladas' . $condicion)->fetch();
        // Celdas de ~55 m (1/2000 de grado): por debajo de la interpolación de 50-100 m del mapa, sin publicar el GPS exacto.
        $celdas = $this->consulta('SELECT ROUND(latitud * 2000) / 2000 AS latitud, ROUND(longitud * 2000) / 2000 AS longitud,
            COUNT(*) AS total, AVG(valor) AS media' . $condicion
            . ' GROUP BY ROUND(latitud * 2000) / 2000, ROUND(longitud * 2000) / 2000 ORDER BY COUNT(*) DESC LIMIT 6001')->fetchAll();
        $total = (int)$resumen['total'];
        return [
            'periodo' => (int)$periodo,
            'celdas' => array_map(static fn(array $c): array => ['latitud' => round((float)$c['latitud'], 4),
                'longitud' => round((float)$c['longitud'], 4), 'total' => (int)$c['total'], 'media' => round((float)$c['media'], 1)],
                array_slice($celdas, 0, 6000)),
            'resumen' => ['total' => $total, 'media' => $total ? round((float)$resumen['media'], 1) : null,
                'maximo' => $total ? (float)$resumen['maximo'] : null, 'zonas' => (int)$resumen['zonas'],
                'ultima' => $total ? fechaJson($resumen['ultima']) : null, 'simuladas' => (int)$resumen['simuladas']],
        ];
    }

    /** Historial propio por clave estable: nuevas capturas no desplazan las páginas ya vistas. */

    /** --------------------
     * Diseño lógico: array $usuario, mixed $cursor = null, mixed $tipo = null --> historialMediciones() --> array.
     * Entrada: array $usuario, mixed $cursor = null, mixed $tipo = null.
     * Salida: array.
     * Descripción: Historial Mediciones. Con tipo (O3 o TEMPERATURA) la clave fecha+llavero es única y.
     * -------------------- */
    public function historialMediciones(array $usuario, mixed $cursor = null, mixed $tipo = null): array
    {
        $this->exigirRol($usuario, 'trabajador');
        if ($tipo !== null && !in_array($tipo, ['O3', 'TEMPERATURA'], true)) {
            throw new ErrorDominio('DATOS_INVALIDOS', 'Revisa los campos indicados.', ['tipo' => 'Usa O3 o TEMPERATURA.']);
        }
        $parametros = [$usuario['id_usuario'], $usuario['id_parque']];
        $continuacion = '';
        if ($tipo !== null) {
            $continuacion = ' AND tipo = ?';
            $parametros[] = $tipo;
        }
        if ($cursor !== null) {
            if (!is_string($cursor) || strlen($cursor) > 1024) {
                throw new ErrorDominio('CURSOR_INVALIDO', 'Actualiza el historial para comenzar de nuevo.');
            }
            $clave = json_decode(base64_decode($cursor, true) ?: '', true);
            if (!is_array($clave) || count($clave) !== 2 || !isset($clave[0], $clave[1])
                || !is_string($clave[0]) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\.\d{3}$/D', $clave[0])
                || !is_string($clave[1]) || strlen($clave[1]) < 1 || strlen($clave[1]) > 100) {
                throw new ErrorDominio('CURSOR_INVALIDO', 'Actualiza el historial para comenzar de nuevo.');
            }
            $continuacion .= ' AND (fecha_hora < ? OR (fecha_hora = ? AND id_llavero < ?))';
            array_push($parametros, $clave[0], $clave[0], $clave[1]);
        }
        $filas = $this->consulta('SELECT * FROM MEDICIONES WHERE ' . $this->lecturaPosible() . ' AND id_usuario=? AND id_parque=?'
            . $continuacion . ' ORDER BY fecha_hora DESC, id_llavero DESC LIMIT 21', $parametros)->fetchAll();
        $siguiente = null;
        if (count($filas) > 20) {
            array_pop($filas);
            $ultima = $filas[count($filas)-1];
            $siguiente = base64_encode(json_encode([$ultima['fecha_hora'], $ultima['id_llavero']], JSON_THROW_ON_ERROR));
        }
        $mediciones = array_map(static fn(array $fila): array => [
            'nombre_micro' => $fila['nombre_micro'], 'tipo' => $fila['tipo'],
            // La temperatura conserva sus centésimas; el ozono sigue siendo un entero en ppb.
            'valor' => $fila['unidad'] === 'C' ? (float)$fila['valor'] : (int)$fila['valor'],
            'fecha_hora' => fechaJson($fila['fecha_hora']), 'unidad' => $fila['unidad'],
            'latitud' => (float)$fila['latitud'], 'longitud' => (float)$fila['longitud'],
            'simulada' => (bool)$fila['simulada'],
        ], $filas);
        return ['mediciones' => $mediciones, 'siguiente' => $siguiente];
    }



    /** --------------------
     * Diseño lógico: array $usuario, int $parque --> ultimaMedicion() --> array.
     * Entrada: array $usuario, int $parque.
     * Salida: array.
     * Descripción: Consulta por fecha de captura entre todos los llaveros del parque autorizado.
     * -------------------- */
    public function ultimaMedicion(array $usuario, int $parque): array
    {
        $this->exigirRol($usuario, 'jefe_parque');
        if ($parque !== (int)$usuario['id_parque']) {
            throw new ErrorDominio('PARQUE_NO_DISPONIBLE', 'Parque no disponible.');
        }
        $fila = $this->consulta('SELECT * FROM MEDICIONES WHERE id_parque = ? AND tipo = \'O3\' AND valor <= 500
            ORDER BY fecha_hora DESC, nombre_micro ASC, id_llavero ASC LIMIT 1', [$parque])->fetch();
        $medicion = null;
        if ($fila) {
            $medicion = ['nombre_micro' => $fila['nombre_micro'], 'tipo' => $fila['tipo'], 'valor' => (int)$fila['valor'],
                'unidad' => $fila['unidad'], 'fecha_hora' => fechaJson($fila['fecha_hora']),
                'recibida_en' => fechaJson($fila['recibida_en']), 'latitud' => (float)$fila['latitud'],
                'longitud' => (float)$fila['longitud'], 'simulada' => (bool)$fila['simulada']];
        }
        return ['id_parque' => $parque, 'medicion' => $medicion];
    }



    /** --------------------
     * Diseño lógico: array $usuario, string $finalidad --> prepararEnlace() --> Ninguna (sin retorno).
     * Entrada: array $usuario, string $finalidad.
     * Salida: Ninguna (sin retorno).
     * Descripción: Guarda el hash y encola un correo dentro de la transacción del llamador.
     * -------------------- */
    private function prepararEnlace(array $usuario, string $finalidad): void
    {
        $token = bin2hex(random_bytes(32));
        // Cuenta nueva: 72 horas (la persona puede tardar en leer el correo). Recuperación: 30 minutos.
        $alta = $finalidad === 'alta';
        $this->consulta('INSERT INTO TOKENS_ACCESO (token_hash, id_usuario, finalidad, expira_en)
            VALUES (?, ?, ?, UTC_TIMESTAMP(3) + INTERVAL ' . ($alta ? '72 HOUR' : '30 MINUTE') . ')',
            [hash('sha256', $token), $usuario['id_usuario'], $finalidad]);
        // El fragmento no viaja al servidor al abrir la web; JS lo consume y lo borra de la barra.
        $enlace = rtrim($this->config['app_url'], '/') . '/acceso#token=' . $token;
        $this->consulta('INSERT INTO CORREOS_PENDIENTES (destinatario, asunto, cuerpo) VALUES (?, ?, ?)', $alta
            ? [$usuario['email'], 'SENDA: crea tu contraseña',
                "Ya tienes una cuenta en SENDA. Abre este enlace para crear tu contraseña. Caduca en 72 horas y solo puede usarse una vez.\n\n$enlace\n\nSi el enlace ha caducado, pide uno nuevo en la página de acceso con «¿Has olvidado tu contraseña?»."]
            : [$usuario['email'], 'SENDA: establece tu contraseña',
                "Abre este enlace para establecer tu contraseña. Caduca en 30 minutos y solo puede usarse una vez.\n\n$enlace\n\nSi no lo has solicitado, ignora este correo."]);
    }



    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> registrarTrabajador() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Guarda el hash inicial y exige al trabajador cambiarlo antes de operar.
     * -------------------- */
    public function registrarTrabajador(array $usuario, array $datos): array {
        $this->exigirRol($usuario,'jefe_parque');
        exigirCampos($datos,['nombre','correo']);
        $nombre=$this->textoAdmin($datos['nombre'],'nombre'); $correo=validarCorreo($datos['correo']);
        $this->db->beginTransaction();
        try {
            $this->consulta("INSERT INTO USUARIOS(nombre,email,id_rol,id_parque,id_organizacion) VALUES (?,?,(SELECT id_rol FROM ROLES WHERE codigo='trabajador'),?,?)",[$nombre,$correo,$usuario['id_parque'],$usuario['id_organizacion']]);
            $id=(int)$this->db->lastInsertId();
            $this->prepararEnlace(['id_usuario'=>$id,'email'=>$correo],'alta');
            $this->db->commit();
            return ['usuario'=>['id_usuario'=>$id,'nombre'=>$nombre,'email'=>$correo,'rol'=>'trabajador','id_parque'=>$usuario['id_parque'],'debe_cambiar_contrasena'=>false], 'requiere_cambiar_contrasena'=>false,'mensaje'=>'Guardabosques registrado. Recibirá un enlace para establecer su contraseña.'];
        } catch(Throwable $e) {
            $this->db->rollBack();
            if($e instanceof PDOException && ($e->errorInfo[1] ?? 0)===1062) throw new ErrorDominio('ALTA_NO_DISPONIBLE','Ya existe una cuenta con ese correo.',['correo'=>'Este correo ya está registrado.']);
            throw $e;
        }
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> cambiarContrasena() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Cambia la contraseña propia, elimina la obligación inicial y revoca sesiones y enlaces.
     * -------------------- */
    public function cambiarContrasena(array $usuario, array $datos): array
    {
        exigirCampos($datos, ['contrasena_actual', 'contrasena_nueva']);
        $nueva = validarContrasena($datos['contrasena_nueva'], (string)($usuario['email'] ?? ''));
        $actual = $datos['contrasena_actual'];
        if (!is_string($actual) || strlen($actual) > 72 || str_contains($actual, "\0")) {
            throw new ErrorDominio('DATOS_INVALIDOS', 'Introduce la contraseña actual.');
        }
        $this->db->beginTransaction();
        try {
            $cuenta = $this->consulta('SELECT u.* FROM USUARIOS u JOIN SESIONES s ON s.id_usuario = u.id_usuario
                WHERE u.id_usuario = ? AND s.token_hash = ? AND s.expira_en > UTC_TIMESTAMP(3)
                AND u.activo = 1 FOR UPDATE', [$usuario['id_usuario'], $usuario['token_hash']])->fetch();
            if (!$cuenta) throw new ErrorDominio('SESION_INVALIDA', 'Inicia sesión de nuevo.');
            if (!$cuenta['password_hash'] || !password_verify($actual, $cuenta['password_hash'])) {
                throw new ErrorDominio('CONTRASENA_ACTUAL_INVALIDA', 'La contraseña actual no es correcta.');
            }
            if (password_verify($nueva, $cuenta['password_hash'])) {
                throw new ErrorDominio('DATOS_INVALIDOS', 'La contraseña nueva debe ser diferente de la inicial o actual.');
            }
            $this->consulta('UPDATE USUARIOS SET password_hash = ?, debe_cambiar_contrasena = 0 WHERE id_usuario = ?',
                [password_hash($nueva, PASSWORD_BCRYPT), $cuenta['id_usuario']]);
            $this->consulta('UPDATE TOKENS_ACCESO SET usado_en = UTC_TIMESTAMP(3) WHERE id_usuario = ? AND usado_en IS NULL', [$cuenta['id_usuario']]);
            $this->consulta('DELETE FROM SESIONES WHERE id_usuario = ?', [$cuenta['id_usuario']]);
            $this->db->commit();
            return ['actualizada' => true, 'requiere_iniciar_sesion' => true];
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }



    /** --------------------
     * Diseño lógico: array $datos --> solicitarRecuperacion() --> array.
     * Entrada: array $datos.
     * Salida: array.
     * Descripción: Encola el correo solo para una cuenta activa sin revelar si existe.
     * -------------------- */
    public function solicitarRecuperacion(array $datos): array
    {
        exigirCampos($datos, ['correo']);
        $correo = validarCorreo($datos['correo']);
        $this->db->beginTransaction();
        try {
            $usuario = $this->consulta('SELECT u.* FROM USUARIOS u
                LEFT JOIN ORGANIZACIONES o ON o.id_organizacion = u.id_organizacion
                WHERE u.email = ? AND u.activo = 1
                AND (u.id_organizacion IS NULL OR o.id_organizacion IS NOT NULL) FOR UPDATE', [$correo])->fetch();
            // Una dirección válida recibe la misma respuesta, exista o no una cuenta activa.
            if ($usuario) {
                $this->prepararEnlace($usuario, 'recuperacion');
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return ['mensaje' => 'Si existe una cuenta activa con ese correo, recibirás un enlace para restablecer tu contraseña. Revisa también la carpeta de correo no deseado.'];
    }



    /** --------------------
     * Diseño lógico: array $datos --> registrarSolicitud() --> array.
     * Entrada: array $datos.
     * Salida: array.
     * Descripción: Guarda una solicitud pública sin crear una cuenta ni enviar correos en su nombre.
     * -------------------- */
    public function registrarSolicitud(array $datos): array
    {
        $recibida = ['mensaje' => 'Hemos recibido tu solicitud de información sobre SENDA. El equipo técnico te responderá por correo.'];
        // Antispam: un robot rellena el campo trampa oculto o envía en menos de 3 s desde que abre la página.
        // Se le responde igual que a una persona (así no aprende a esquivarlo), pero no se guarda nada.
        if ((isset($datos['sitio_web']) && (!is_string($datos['sitio_web']) || trim($datos['sitio_web']) !== ''))
            || (isset($datos['segundos']) && (!is_int($datos['segundos']) || $datos['segundos'] < 3))) {
            return $recibida;
        }
        unset($datos['sitio_web'], $datos['segundos']); // Campos antispam opcionales: no forman parte de la solicitud.
        exigirCampos($datos, ['nombre', 'correo', 'organizacion', 'mensaje']);
        $correo = validarCorreo($datos['correo']);
        foreach (['nombre' => 100, 'organizacion' => 100, 'mensaje' => 4000] as $campo => $maximo) {
            if (!is_string($datos[$campo]) || trim($datos[$campo]) === ''
                || mb_strlen(trim($datos[$campo]), 'UTF-8') > $maximo || str_contains($datos[$campo], "\0")) {
                throw new ErrorDominio('DATOS_INVALIDOS', 'Revisa los datos de contacto.', [$campo => 'Campo obligatorio o demasiado largo.']);
            }
        }
        if (mb_strlen(trim($datos['mensaje']), 'UTF-8') < 10) {
            throw new ErrorDominio('DATOS_INVALIDOS', 'Describe tu consulta con al menos 10 caracteres.');
        }
        $this->db->beginTransaction();
        try {
            $this->consulta('INSERT INTO SOLICITUDES_CONTACTO (nombre, correo, organizacion, mensaje) VALUES (?, ?, ?, ?)',
                [trim($datos['nombre']), $correo, trim($datos['organizacion']), trim($datos['mensaje'])]);
            // La solicitud llega también al panel del técnico como consulta, para responderla desde allí.
            $this->insertarHilo(null, trim($datos['nombre']), $correo, trim($datos['organizacion']),
                mb_substr('Solicitud de demo · ' . trim($datos['organizacion']), 0, 150, 'UTF-8'), 'contacto', trim($datos['mensaje']));
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return ['mensaje' => 'Hemos recibido tu solicitud de información sobre SENDA. El equipo técnico te responderá por correo.'];
    }



    /** --------------------
     * Diseño lógico: array $datos --> restablecerContrasena() --> array.
     * Entrada: array $datos.
     * Salida: array.
     * Descripción: Actualiza contraseña, consume enlaces y revoca sesiones de forma atómica.
     * -------------------- */
    public function restablecerContrasena(array $datos): array
    {
        exigirCampos($datos, ['token', 'contrasena_nueva']);
        $contrasena = validarContrasena($datos['contrasena_nueva']);
        if (!is_string($datos['token']) || !preg_match('/^[a-f0-9]{64}$/D', $datos['token'])) {
            throw new ErrorDominio('ENLACE_INVALIDO', 'El enlace no es válido o ha caducado.');
        }
        $hash = hash('sha256', $datos['token']);
        // Averiguar el usuario sin bloquear; después todas las operaciones bloquean usuario antes que token.
        $referencia = $this->consulta('SELECT id_usuario FROM TOKENS_ACCESO WHERE token_hash = ?', [$hash])->fetch();
        $this->db->beginTransaction();
        try {
            $usuario = $this->consulta('SELECT u.* FROM USUARIOS u
                LEFT JOIN ORGANIZACIONES o ON o.id_organizacion = u.id_organizacion
                WHERE u.id_usuario = ? AND u.activo = 1
                AND (u.id_organizacion IS NULL OR o.id_organizacion IS NOT NULL) FOR UPDATE', [$referencia['id_usuario'] ?? 0])->fetch();
            $token = $this->consulta('SELECT * FROM TOKENS_ACCESO WHERE token_hash = ?
                AND usado_en IS NULL AND expira_en > UTC_TIMESTAMP(3) FOR UPDATE', [$hash])->fetch();
            if (!$usuario || !$token) {
                throw new ErrorDominio('ENLACE_INVALIDO', 'El enlace no es válido o ha caducado.');
            }
            validarContrasena($contrasena, (string)$usuario['email']);
            $this->consulta('UPDATE USUARIOS SET password_hash = ?, debe_cambiar_contrasena = 0 WHERE id_usuario = ?',
                [password_hash($contrasena, PASSWORD_BCRYPT), $usuario['id_usuario']]);
            $this->consulta('UPDATE TOKENS_ACCESO SET usado_en = UTC_TIMESTAMP(3) WHERE id_usuario = ? AND usado_en IS NULL',
                [$usuario['id_usuario']]);
            $this->consulta('DELETE FROM SESIONES WHERE id_usuario = ?', [$usuario['id_usuario']]);
            $this->db->commit();
            return ['actualizada' => true, 'rol' => $this->consulta('SELECT codigo FROM ROLES WHERE id_rol=?', [$usuario['id_rol']])->fetchColumn()];
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }



    /* ====================================================================================
     * Soporte técnico tipo foro (rol proveedor = técnico de OZORA).
     * Las consultas llegan del formulario público (origen contacto) o de jefes de parque y
     * organizaciones desde su panel (origen soporte). El técnico responde y cierra hilos.
     * ==================================================================================== */

    /** --------------------
     * Diseño lógico: mixed $valor, string $campo, int $minimo, int $maximo --> textoSoporte() --> string.
     * Entrada: mixed $valor, string $campo, int $minimo, int $maximo.
     * Salida: string.
     * Descripción: Texto obligatorio, sin nulos y con longitud acotada.
     * -------------------- */
    private function textoSoporte(mixed $valor, string $campo, int $minimo, int $maximo): string
    {
        if (!is_string($valor) || str_contains($valor, "\0") || mb_strlen(trim($valor), 'UTF-8') < $minimo
            || mb_strlen(trim($valor), 'UTF-8') > $maximo) {
            throw new ErrorDominio('DATOS_INVALIDOS', "Escribe entre $minimo y $maximo caracteres.", [$campo => "Entre $minimo y $maximo caracteres."]);
        }
        return trim($valor);
    }

    /** --------------------
     * Diseño lógico: array $usuario, int $id, bool $bloquear = false --> hiloAccesible() --> array.
     * Entrada: array $usuario, int $id, bool $bloquear = false.
     * Salida: array.
     * Descripción: Hilo con permisos: el técnico ve todos; el resto, solo los suyos.
     * -------------------- */
    private function hiloAccesible(array $usuario, int $id, bool $bloquear = false): array
    {
        $hilo = $this->consulta('SELECT * FROM SOPORTE_HILOS WHERE id_hilo = ?' . ($bloquear ? ' FOR UPDATE' : ''), [$id])->fetch();
        if (!$hilo || ($usuario['rol'] !== 'proveedor' && (int)$hilo['id_autor'] !== (int)$usuario['id_usuario'])) {
            throw new ErrorDominio('HILO_NO_EXISTE', 'La consulta no existe o no tienes acceso a ella.');
        }
        return $hilo;
    }

    /** --------------------
     * Diseño lógico: array $hilo --> hiloPublico() --> array.
     * Entrada: array $hilo.
     * Salida: array.
     * Descripción: Formato público de un hilo (fechas ISO, enteros).
     * -------------------- */
    private function hiloPublico(array $hilo): array
    {
        return ['id_hilo' => (int)$hilo['id_hilo'], 'asunto' => $hilo['asunto'], 'origen' => $hilo['origen'],
            'estado' => $hilo['estado'], 'nombre_contacto' => $hilo['nombre_contacto'],
            'correo_contacto' => $hilo['correo_contacto'], 'organizacion_contacto' => $hilo['organizacion_contacto'],
            'creado_en' => fechaJson($hilo['creado_en']), 'actualizado_en' => fechaJson($hilo['actualizado_en']),
            'mensajes' => isset($hilo['mensajes']) ? (int)$hilo['mensajes'] : null];
    }

    /** --------------------
     * Diseño lógico: ?array $autor, string $nombre, string $correo, string $organizacion, string $asunto, string $origen, string $texto --> insertarHilo() --> int.
     * Entrada: ?array $autor, string $nombre, string $correo, string $organizacion, string $asunto, string $origen, string $texto.
     * Salida: int.
     * Descripción: Crea un hilo con su primer mensaje (sin transacción propia).
     * -------------------- */
    private function insertarHilo(?array $autor, string $nombre, string $correo, string $organizacion,
                                  string $asunto, string $origen, string $texto): int
    {
        $this->consulta('INSERT INTO SOPORTE_HILOS (id_autor, nombre_contacto, correo_contacto, organizacion_contacto, asunto, origen)
            VALUES (?, ?, ?, ?, ?, ?)', [$autor['id_usuario'] ?? null, $nombre, $correo, $organizacion, $asunto, $origen]);
        $id = (int)$this->db->lastInsertId();
        $this->consulta('INSERT INTO SOPORTE_MENSAJES (id_hilo, id_autor, es_tecnico, texto) VALUES (?, ?, 0, ?)',
            [$id, $autor['id_usuario'] ?? null, $texto]);
        return $id;
    }

    /** --------------------
     * Diseño lógico: array $usuario, ?string $estado = null --> listarHilos() --> array.
     * Entrada: array $usuario, ?string $estado = null.
     * Salida: array.
     * Descripción: Técnico: todas las consultas (filtrables por estado). Jefe/organización: las suyas.
     * -------------------- */
    public function listarHilos(array $usuario, ?string $estado = null): array
    {
        if (!in_array($usuario['rol'], ['proveedor', 'jefe_parque', 'organizacion'], true)) {
            throw new ErrorDominio('SIN_PERMISO', 'El soporte está disponible para responsables de parque y organizaciones.');
        }
        $condiciones = []; $parametros = [];
        if ($usuario['rol'] !== 'proveedor') { $condiciones[] = 'h.id_autor = ?'; $parametros[] = $usuario['id_usuario']; }
        if ($estado !== null && in_array($estado, ['abierto', 'respondido', 'cerrado'], true)) {
            $condiciones[] = 'h.estado = ?'; $parametros[] = $estado;
        }
        $filas = $this->consulta('SELECT h.*, COALESCE(o.nombre,h.organizacion_contacto) AS organizacion_contacto, (SELECT COUNT(*) FROM SOPORTE_MENSAJES m WHERE m.id_hilo = h.id_hilo) AS mensajes
            FROM SOPORTE_HILOS h LEFT JOIN USUARIOS autor ON autor.id_usuario=h.id_autor LEFT JOIN ORGANIZACIONES o ON o.id_organizacion=autor.id_organizacion' . ($condiciones ? ' WHERE ' . implode(' AND ', $condiciones) : '')
            . " ORDER BY FIELD(h.estado, 'abierto', 'respondido', 'cerrado'), h.actualizado_en DESC LIMIT 200", $parametros)->fetchAll();
        return ['hilos' => array_map(fn(array $h): array => $this->hiloPublico($h), $filas)];
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> crearHilo() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Jefe de parque u organización abre una consulta de soporte con su primer mensaje.
     * -------------------- */
    public function crearHilo(array $usuario, array $datos): array
    {
        if (!in_array($usuario['rol'], ['jefe_parque', 'organizacion'], true)) {
            throw new ErrorDominio('SIN_PERMISO', 'Solo responsables de parque y organizaciones pueden abrir consultas.');
        }
        exigirCampos($datos, ['asunto', 'mensaje']);
        $asunto = $this->textoSoporte($datos['asunto'], 'asunto', 4, 150);
        $texto = $this->textoSoporte($datos['mensaje'], 'mensaje', 10, 4000);
        $organizacion = $usuario['id_parque'] ? 'Parque ' . $usuario['id_parque'] : 'Organización';
        $this->db->beginTransaction();
        try {
            $id = $this->insertarHilo($usuario, $usuario['nombre'], $usuario['email'], $organizacion, $asunto, 'soporte', $texto);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return ['id_hilo' => $id, 'mensaje' => 'Consulta enviada. El equipo técnico te responderá aquí y por correo.'];
    }

    /** --------------------
     * Diseño lógico: array $usuario, int $id --> verHilo() --> array.
     * Entrada: array $usuario, int $id.
     * Salida: array.
     * Descripción: Hilo con toda la conversación, en orden.
     * -------------------- */
    public function verHilo(array $usuario, int $id): array
    {
        $hilo = $this->hiloAccesible($usuario, $id);
        $mensajes = $this->consulta('SELECT m.id_mensaje, m.id_autor, m.es_tecnico, m.texto, m.creado_en, u.nombre AS autor
            FROM SOPORTE_MENSAJES m LEFT JOIN USUARIOS u ON u.id_usuario = m.id_autor
            WHERE m.id_hilo = ? ORDER BY m.id_mensaje', [$id])->fetchAll();
        return ['hilo' => $this->hiloPublico($hilo), 'mensajes' => array_map(fn(array $m): array => [
            'id_autor' => $m['id_autor'] === null ? null : (int)$m['id_autor'], 'id_mensaje' => (int)$m['id_mensaje'], 'es_tecnico' => (bool)$m['es_tecnico'], 'texto' => $m['texto'],
            'autor' => $m['es_tecnico'] ? 'Soporte OZORA' : ($m['autor'] ?? $hilo['nombre_contacto']),
            'creado_en' => fechaJson($m['creado_en'])], $mensajes)];
    }

    /** --------------------
     * Diseño lógico: array $usuario, int $id, array $datos --> responderHilo() --> array.
     * Entrada: array $usuario, int $id, array $datos.
     * Salida: array.
     * Descripción: Añade una respuesta. Si responde el técnico, avisa por correo a quien preguntó.
     * -------------------- */
    public function responderHilo(array $usuario, int $id, array $datos): array
    {
        exigirCampos($datos, ['texto']);
        $texto = $this->textoSoporte($datos['texto'], 'texto', 2, 4000);
        $this->db->beginTransaction();
        try {
            $hilo = $this->hiloAccesible($usuario, $id, true);
            if ($hilo['estado'] === 'cerrado' && $usuario['rol'] !== 'proveedor') {
                throw new ErrorDominio('DATOS_INVALIDOS', 'Esta consulta está cerrada. Abre una nueva si necesitas más ayuda.');
            }
            $tecnico = $usuario['rol'] === 'proveedor';
            $this->consulta('INSERT INTO SOPORTE_MENSAJES (id_hilo, id_autor, es_tecnico, texto) VALUES (?, ?, ?, ?)',
                [$id, $usuario['id_usuario'], (int)$tecnico, $texto]);
            $this->consulta('UPDATE SOPORTE_HILOS SET estado = ?, actualizado_en = UTC_TIMESTAMP(3) WHERE id_hilo = ?',
                [$tecnico ? 'respondido' : 'abierto', $id]);
            if ($tecnico) {
                // Correo a quien preguntó (con o sin cuenta) con la respuesta del técnico.
                $enlace = $hilo['id_autor'] ? rtrim((string)($this->config['app_url'] ?? ''), '/') . '/acceso' : '';
                $this->consulta('INSERT INTO CORREOS_PENDIENTES (destinatario, asunto, cuerpo) VALUES (?, ?, ?)',
                    [$hilo['correo_contacto'], 'SENDA: respuesta a tu consulta',
                        'Hola, ' . $hilo['nombre_contacto'] . '. El equipo técnico de OZORA ha respondido a tu consulta «'
                        . $hilo['asunto'] . "».\n\n" . $texto
                        . ($enlace !== '' ? "\n\nPuedes seguir la conversación desde el apartado Soporte de tu panel.\n\n$enlace" : '')]);
            }
            $this->db->commit();
            return ['mensaje' => $tecnico ? 'Respuesta enviada. Le llegará también por correo.' : 'Mensaje enviado al equipo técnico.'];
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    /** --------------------
     * Diseño lógico: array $usuario, int $id, array $datos --> cambiarEstadoHilo() --> array.
     * Entrada: array $usuario, int $id, array $datos.
     * Salida: array.
     * Descripción: El técnico cierra o reabre una consulta.
     * -------------------- */
    public function cambiarEstadoHilo(array $usuario, int $id, array $datos): array
    {
        $this->exigirRol($usuario, 'proveedor');
        exigirCampos($datos, ['estado']);
        if (!in_array($datos['estado'], ['abierto', 'cerrado'], true)) {
            throw new ErrorDominio('DATOS_INVALIDOS', 'Estado no válido.');
        }
        $this->hiloAccesible($usuario, $id);
        $this->consulta('UPDATE SOPORTE_HILOS SET estado = ?, actualizado_en = UTC_TIMESTAMP(3) WHERE id_hilo = ?', [$datos['estado'], $id]);
        return ['mensaje' => $datos['estado'] === 'cerrado' ? 'Consulta cerrada.' : 'Consulta reabierta.'];
    }
}
