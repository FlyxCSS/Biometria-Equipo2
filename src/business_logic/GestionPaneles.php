<?php
/*
 * Nombre: GestionPaneles.php
 * Descripción: Operaciones administrativas de edición, cuentas y borrado definitivo por organización.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Gestión autorizada de cupos, cuentas y borrado definitivo.
 */

trait GestionPaneles {
    /** --------------------
     * Diseño lógico: mixed $pack --> validarPackOrganizacion() --> int.
     * Entrada: mixed $pack.
     * Salida: int.
     * Descripción: Devuelve $pack calculado a partir del estado y parámetros actuales.
     * -------------------- */
    private function validarPackOrganizacion(mixed $pack): int {
        if (!is_int($pack) || !in_array($pack, [10,25,50], true)) throw new ErrorDominio('DATOS_INVALIDOS','Selecciona un pack de 10, 25 o 50 llaveros.',['llaveros_contratados'=>'Selecciona un pack disponible.']);
        return $pack;
    }

    /** --------------------
     * Diseño lógico: int $org,int $cantidad --> completarInventario() --> Ninguna (sin retorno).
     * Entrada: int $org,int $cantidad.
     * Salida: Ninguna (sin retorno).
     * Descripción: Inventario consecutivo sin parque; requiere transacción del llamador.
     * -------------------- */
    private function completarInventario(int $org,int $cantidad): void {
        $this->consulta("SELECT id_rol FROM ROLES WHERE codigo='proveedor' FOR UPDATE")->fetch();
        $actual=(int)$this->consulta('SELECT COUNT(*) FROM LLAVEROS WHERE id_organizacion=?',[$org])->fetchColumn();
        $max=(int)$this->consulta("SELECT COALESCE(MAX(numero),0) FROM (SELECT CAST(SUBSTRING(identificador_ble,3) AS UNSIGNED) numero FROM LLAVEROS WHERE identificador_ble REGEXP '^S-[0-9]+$' UNION ALL SELECT CAST(SUBSTRING(id_llavero,3) AS UNSIGNED) numero FROM LLAVEROS WHERE id_llavero REGEXP '^S-[0-9]+$') codigos")->fetchColumn();
        for($n=$actual;$n<$cantidad;$n++) { $codigo='S-'.str_pad((string)++$max,3,'0',STR_PAD_LEFT);$this->consulta('INSERT INTO LLAVEROS(id_llavero,identificador_ble,id_organizacion,id_parque) VALUES (?,?,?,NULL)',[$codigo,$codigo,$org]); }
    }

    /** --------------------
     * Diseño lógico: int $org,int $parque,int $cupo --> distribuirInventario() --> Ninguna (sin retorno).
     * Entrada: int $org,int $parque,int $cupo.
     * Salida: Ninguna (sin retorno).
     * Descripción: Asigna por orden los dispositivos libres de la organización.
     * -------------------- */
    private function distribuirInventario(int $org,int $parque,int $cupo): void {
        $actual=(int)$this->consulta('SELECT COUNT(*) FROM LLAVEROS WHERE id_organizacion=? AND id_parque=?',[$org,$parque])->fetchColumn();
        $total=(int)$this->consulta('SELECT COUNT(*) FROM LLAVEROS WHERE id_organizacion=?',[$org])->fetchColumn();
        $sinParque=(int)$this->consulta('SELECT COUNT(*) FROM LLAVEROS WHERE id_organizacion=? AND id_parque IS NULL AND estado=1',[$org])->fetchColumn();
        $this->completarInventario($org,$total+max(0,$cupo-$actual-$sinParque));
        $libres=$this->consulta("SELECT id_llavero FROM LLAVEROS WHERE id_organizacion=? AND id_parque IS NULL AND estado=1 ORDER BY CASE WHEN identificador_ble REGEXP '^S-[0-9]+$' THEN CAST(SUBSTRING(identificador_ble,3) AS UNSIGNED) ELSE 2147483647 END,id_llavero FOR UPDATE",[$org])->fetchAll();
        foreach(array_slice($libres,0,max(0,$cupo-$actual)) as $l)$this->consulta('UPDATE LLAVEROS SET id_parque=? WHERE id_llavero=?',[$parque,$l['id_llavero']]);
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> actualizarOrganizacion() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Devuelve ['mensaje'=>'Organización actualizada.'] calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public function actualizarOrganizacion(array $usuario, array $datos): array {
        $this->exigirRol($usuario, 'proveedor');
        $id = $this->idPanel($datos['id_organizacion'] ?? null);
        $nombre = $this->textoAdmin($datos['nombre'] ?? null, 'nombre');
        $correo = $this->correoAdmin($datos['email_contacto'] ?? null, 'email_contacto');
        $cupo = $this->validarPackOrganizacion($datos['llaveros_contratados'] ?? null);
        $this->db->beginTransaction();
        try {
            $org = $this->consulta("SELECT * FROM ORGANIZACIONES WHERE id_organizacion=? FOR UPDATE", [$id])->fetch();
            if (!$org) throw new ErrorDominio('ORGANIZACION_NO_EXISTE', 'La organización no está disponible.');
            $distribuidos = (int)$this->consulta('SELECT COALESCE(SUM(cupo_llaveros),0) FROM PARQUES WHERE id_organizacion=?', [$id])->fetchColumn();
            $registrados = (int)$this->consulta('SELECT COUNT(*) FROM LLAVEROS WHERE id_organizacion=?', [$id])->fetchColumn();
            if ($cupo < max($distribuidos,$registrados)) throw new ErrorDominio('LIMITE_CONTRATADO', 'El contrato no puede ser inferior a los cupos distribuidos o llaveros registrados.');
            $this->consulta('UPDATE ORGANIZACIONES SET nombre=?,email_contacto=?,llaveros_contratados=? WHERE id_organizacion=?', [$nombre,$correo,$cupo,$id]);

            $this->db->commit();
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
        return ['mensaje'=>'Organización actualizada.'];
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> eliminarOrganizacion() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Devuelve ['mensaje'=>'Organización, cuentas y datos asociados eliminados definitivamente.'] calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public function eliminarOrganizacion(array $usuario, array $datos): array {
        $this->exigirRol($usuario, 'proveedor');
        $id = $this->idPanel($datos['id_organizacion'] ?? null);
        $this->db->beginTransaction();
        try {
            $org=$this->consulta("SELECT id_organizacion FROM ORGANIZACIONES WHERE id_organizacion=? FOR UPDATE",[$id])->fetch();
            if (!$org) throw new ErrorDominio('ORGANIZACION_NO_EXISTE','La organización no está disponible.');
            $cuentas=$this->consulta('SELECT id_usuario FROM USUARIOS WHERE id_organizacion=? FOR UPDATE',[$id])->fetchAll();
            foreach($cuentas as $cuenta)$this->borrarCuentaDefinitiva((int)$cuenta['id_usuario']);
            $this->consulta('DELETE m FROM MEDICIONES m JOIN PARQUES p USING(id_parque) WHERE p.id_organizacion=?',[$id]);
            $this->consulta('DELETE r FROM RUTAS r JOIN PARQUES p USING(id_parque) WHERE p.id_organizacion=?',[$id]);
            $this->consulta('DELETE FROM LLAVEROS WHERE id_organizacion=?',[$id]);
            $this->consulta('DELETE FROM PARQUES WHERE id_organizacion=?',[$id]);
            $this->consulta('DELETE FROM ORGANIZACIONES WHERE id_organizacion=?',[$id]);
            $this->consulta('DELETE s FROM SESIONES s JOIN USUARIOS u USING(id_usuario) WHERE u.id_organizacion=?',[$id]);
            $this->consulta('DELETE t FROM TOKENS_ACCESO t JOIN USUARIOS u USING(id_usuario) WHERE u.id_organizacion=? AND t.usado_en IS NULL',[$id]);
            $this->consulta('UPDATE USUARIOS SET activo=0 WHERE id_organizacion=?',[$id]);
            $this->db->commit();
        } catch(Throwable $e) { $this->db->rollBack(); throw $e; }
        return ['mensaje'=>'Organización, cuentas y datos asociados eliminados definitivamente.'];
    }

    /** --------------------
     * Diseño lógico: int $id --> borrarCuentaDefinitiva() --> Ninguna (sin retorno).
     * Entrada: int $id.
     * Salida: Ninguna (sin retorno).
     * Descripción: Borra cuenta y dependencias; exige transacción exterior.
     * -------------------- */
    private function borrarCuentaDefinitiva(int $id): void {
        $correo=$this->consulta('SELECT email FROM USUARIOS WHERE id_usuario=?',[$id])->fetchColumn();
        $this->consulta('DELETE FROM CORREOS_PENDIENTES WHERE destinatario=?',[$correo]);
        $this->consulta('DELETE FROM SESIONES WHERE id_usuario=?',[$id]);
        $this->consulta('DELETE FROM TOKENS_ACCESO WHERE id_usuario=?',[$id]);
        $this->consulta('UPDATE LLAVEROS SET id_usuario=NULL WHERE id_usuario=?',[$id]);
        $this->consulta('DELETE FROM MEDICIONES WHERE id_usuario=?',[$id]);
        $this->consulta('DELETE FROM RUTAS WHERE id_usuario=?',[$id]);
        $this->consulta('DELETE FROM SOPORTE_HILOS WHERE id_autor=?',[$id]);
        $this->consulta('DELETE FROM SOPORTE_MENSAJES WHERE id_autor=?',[$id]);
        $this->consulta('DELETE FROM USUARIOS WHERE id_usuario=?',[$id]);
    }

    /** --------------------
     * Diseño lógico: array $usuario,array $datos --> cambiarCuentaOrganizacion() --> array.
     * Entrada: array $usuario,array $datos.
     * Salida: array.
     * Descripción: Devuelve ['mensaje'=>$datos['activo']?'Cuenta reactivada.':'Cuenta desactivada.'] calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public function cambiarCuentaOrganizacion(array $usuario,array $datos): array {
        $this->exigirRol($usuario,'proveedor');$id=$this->idPanel($datos['id_organizacion']??null);
        if(!is_bool($datos['activo']??null))throw new ErrorDominio('DATOS_INVALIDOS','Selecciona un estado válido.');
        $this->db->beginTransaction();
        try {
            if(!$this->consulta('SELECT id_organizacion FROM ORGANIZACIONES WHERE id_organizacion=? FOR UPDATE',[$id])->fetch())throw new ErrorDominio('ORGANIZACION_NO_EXISTE','La organización no existe.');
            $this->consulta("UPDATE USUARIOS u JOIN ROLES r USING(id_rol) SET u.activo=? WHERE u.id_organizacion=? AND r.codigo='organizacion'",[(int)$datos['activo'],$id]);
            $this->consulta("DELETE s FROM SESIONES s JOIN USUARIOS u USING(id_usuario) JOIN ROLES r USING(id_rol) WHERE u.id_organizacion=? AND r.codigo='organizacion'",[$id]);
            if(!$datos['activo'])$this->consulta("DELETE t FROM TOKENS_ACCESO t JOIN USUARIOS u USING(id_usuario) JOIN ROLES r USING(id_rol) WHERE u.id_organizacion=? AND r.codigo='organizacion'",[$id]);
            if($datos['activo']){
                $pendientes=$this->consulta("SELECT u.id_usuario,u.email FROM USUARIOS u JOIN ROLES r USING(id_rol) WHERE u.id_organizacion=? AND r.codigo='organizacion' AND u.password_hash IS NULL",[$id])->fetchAll();
                foreach($pendientes as $pendiente)$this->prepararEnlace($pendiente,'alta');
            }
            $this->db->commit();
        }catch(Throwable $e){$this->db->rollBack();throw $e;}
        return ['mensaje'=>$datos['activo']?'Cuenta reactivada.':'Cuenta desactivada.'];
    }

    /** --------------------
     * Diseño lógico: mixed $id --> idPanel() --> int.
     * Entrada: mixed $id.
     * Salida: int.
     * Descripción: Devuelve $id calculado a partir del estado y parámetros actuales.
     * -------------------- */
    private function idPanel(mixed $id): int {
        if(!is_int($id) || $id<1 || $id>2147483647) throw new ErrorDominio('DATOS_INVALIDOS','Selecciona un registro válido.');
        return $id;
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> actualizarJefeParqueOrganizacion() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Devuelve ['mensaje'=>'Jefe de parque actualizado.'] calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public function actualizarJefeParqueOrganizacion(array $usuario, array $datos): array {
        $org=$this->idOrganizacionDelResponsable($usuario);
        $id=$this->idPanel($datos['id_usuario'] ?? null);
        $nombre=$this->textoAdmin($datos['nombre'] ?? null,'nombre');
        $correo=$this->correoAdmin($datos['correo'] ?? null,'correo');
        $parque=$this->parqueDeOrganizacion($org,$datos['id_parque'] ?? null);
        if(!is_bool($datos['activo'] ?? null)) throw new ErrorDominio('DATOS_INVALIDOS','El estado debe ser verdadero o falso.');
        $this->db->beginTransaction();
        try {
            $anterior=$this->consulta("SELECT u.* FROM USUARIOS u JOIN ROLES r USING(id_rol) WHERE u.id_usuario=? AND u.id_organizacion=? AND r.codigo='jefe_parque' AND u.eliminado_en IS NULL FOR UPDATE",[$id,$org])->fetch();
            if(!$anterior) throw new ErrorDominio('CUENTA_NO_EXISTE','La cuenta no pertenece a esta organización.');
            $this->consulta('UPDATE USUARIOS SET nombre=?,email=?,id_parque=?,activo=? WHERE id_usuario=?',[$nombre,$correo,$parque,(int)$datos['activo'],$id]);
            if(!$datos['activo'] || $parque!==(int)$anterior['id_parque'] || $correo!==$anterior['email']) {
                $this->consulta('DELETE FROM SESIONES WHERE id_usuario=?',[$id]);
                $this->consulta('DELETE FROM TOKENS_ACCESO WHERE id_usuario=? AND usado_en IS NULL',[$id]);
            }
            if($datos['activo'] && !$anterior['password_hash'] && (!(bool)$anterior['activo'] || $parque!==(int)$anterior['id_parque'] || $correo!==$anterior['email'])) $this->prepararEnlace(['id_usuario'=>$id,'email'=>$correo],'alta');
            $this->db->commit();
        } catch(Throwable $e) {
            $this->db->rollBack();
            if($e instanceof PDOException && ($e->errorInfo[1] ?? 0)===1062) throw new ErrorDominio('ALTA_NO_DISPONIBLE','El correo ya está registrado.');
            throw $e;
        }
        return ['mensaje'=>'Jefe de parque actualizado.'];
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> eliminarJefeParqueOrganizacion() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Devuelve ['mensaje'=>'Cuenta eliminada definitivamente.'] calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public function eliminarJefeParqueOrganizacion(array $usuario, array $datos): array {
        $org=$this->idOrganizacionDelResponsable($usuario); $id=$this->idPanel($datos['id_usuario'] ?? null);
        $this->db->beginTransaction();
        try {
            $u=$this->consulta("SELECT u.id_usuario FROM USUARIOS u JOIN ROLES r USING(id_rol) WHERE u.id_usuario=? AND u.id_organizacion=? AND r.codigo='jefe_parque' AND u.eliminado_en IS NULL FOR UPDATE",[$id,$org])->fetch();
            if(!$u) throw new ErrorDominio('CUENTA_NO_EXISTE','La cuenta no está disponible.');
            $this->borrarCuentaDefinitiva($id);
            $this->consulta('DELETE FROM SESIONES WHERE id_usuario=?',[$id]);
            $this->consulta('DELETE FROM TOKENS_ACCESO WHERE id_usuario=? AND usado_en IS NULL',[$id]);
            $this->db->commit();
        } catch(Throwable $e) { $this->db->rollBack(); throw $e; }
        return ['mensaje'=>'Cuenta eliminada definitivamente.'];
    }

    /** --------------------
     * Diseño lógico: array $usuario --> guardabosquesOrganizacion() --> array.
     * Entrada: array $usuario.
     * Salida: array.
     * Descripción: Devuelve ['trabajadores'=>$filas] calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public function guardabosquesOrganizacion(array $usuario): array {
        $org=$this->idOrganizacionDelResponsable($usuario);
        $filas=$this->consulta("SELECT u.id_usuario,u.nombre,u.email,u.activo,p.id_parque,p.nombre AS parque FROM USUARIOS u JOIN ROLES r USING(id_rol) JOIN PARQUES p ON p.id_parque=u.id_parque AND p.id_organizacion=u.id_organizacion WHERE u.id_organizacion=? AND r.codigo='trabajador' AND u.eliminado_en IS NULL ORDER BY u.nombre,u.id_usuario",[$org])->fetchAll();
        return ['trabajadores'=>$filas];
    }

    /** --------------------
     * Diseño lógico: array $usuario --> resumenOrganizacion() --> array.
     * Entrada: array $usuario.
     * Salida: array.
     * Descripción: Devuelve ['parques'=>$parques,'semana'=>$serie] calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public function resumenOrganizacion(array $usuario): array {
        $org=$this->idOrganizacionDelResponsable($usuario);
        $parques=$this->consulta("SELECT p.id_parque,p.nombre,AVG(m.valor) AS media FROM PARQUES p LEFT JOIN MEDICIONES m ON m.id_parque=p.id_parque AND m.tipo='O3' AND m.valor<=500 AND m.fecha_hora>=UTC_TIMESTAMP()-INTERVAL 3 MONTH WHERE p.id_organizacion=? GROUP BY p.id_parque ORDER BY p.nombre",[$org])->fetchAll();
        $serie=$this->consulta("SELECT dia,AVG(media) AS media FROM (SELECT DATE(m.fecha_hora) AS dia,m.id_parque,AVG(m.valor) AS media FROM MEDICIONES m JOIN PARQUES p ON p.id_parque=m.id_parque WHERE p.id_organizacion=? AND m.tipo='O3' AND m.valor<=500 AND m.fecha_hora>=UTC_DATE()-INTERVAL 6 DAY GROUP BY DATE(m.fecha_hora),m.id_parque) d GROUP BY dia ORDER BY dia",[$org])->fetchAll();
        return ['parques'=>$parques,'semana'=>$serie];
    }
}
