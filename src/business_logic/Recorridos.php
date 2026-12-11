<?php
/*
 * Nombre: Recorridos.php
 * Descripción: Sincroniza recorridos reales del móvil y permite consultarlos según el parque autorizado.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Sincronización idempotente de recorridos GPS del móvil y consulta autorizada de su detalle en web.
 */


trait Recorridos {
    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> guardarRecorrido() --> array.
     * Entrada: array $usuario, array $datos.
     * Salida: array.
     * Descripción: Devuelve ['id_ruta'=>$id,'guardada'=>true] calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public function guardarRecorrido(array $usuario, array $datos): array {
        $this->exigirRol($usuario,'trabajador');
        exigirCampos($datos,['clave_cliente','inicio','fin','sensor','puntos']);
        if(!is_string($datos['clave_cliente']) || !preg_match('/^[a-zA-Z0-9:-]{1,64}$/D',$datos['clave_cliente'])) throw new ErrorDominio('DATOS_INVALIDOS','La clave del recorrido no es válida.');
        $inicio=$this->fechaRecorrido($datos['inicio']); $fin=$this->fechaRecorrido($datos['fin']);
        if($fin<$inicio) throw new ErrorDominio('DATOS_INVALIDOS','El fin no puede ser anterior al inicio.');
        $sensor=$datos['sensor'];
        if($sensor!==null && (!is_string($sensor) || !preg_match('/^S-[0-9]{3,6}$/D',$sensor))) throw new ErrorDominio('DATOS_INVALIDOS','Identificador del llavero inválido.');
        if($sensor!==null && !$this->consulta('SELECT l.id_llavero FROM LLAVEROS l WHERE l.identificador_ble=? AND l.id_organizacion=? AND (l.id_usuario=? OR EXISTS(SELECT 1 FROM MEDICIONES m WHERE m.id_llavero=l.id_llavero AND m.id_usuario=? AND m.id_parque=?))',[$sensor,$usuario['id_organizacion'],$usuario['id_usuario'],$usuario['id_usuario'],$usuario['id_parque']])->fetch()) throw new ErrorDominio('LLAVERO_NO_AUTORIZADO','El llavero no pertenece al historial de esta cuenta.');
        if(!is_array($datos['puntos']) || !array_is_list($datos['puntos']) || count($datos['puntos'])>20000) throw new ErrorDominio('DATOS_INVALIDOS','Se admiten hasta 20000 posiciones por recorrido.');
        $puntos=[]; $metros=0.0; $anterior=null; $fechaAnterior=$datos['inicio'];
        foreach($datos['puntos'] as $dato) {
            $p=(array)$dato;
            exigirCampos($p,['latitud','longitud','fecha','segmento']);
            foreach(['latitud'=>90,'longitud'=>180] as $campo=>$limite) if((!is_float($p[$campo]) && !is_int($p[$campo])) || !is_finite((float)$p[$campo]) || abs($p[$campo])>$limite) throw new ErrorDominio('DATOS_INVALIDOS','Posición GPS fuera de rango.');
            $fecha=$this->fechaRecorrido($p['fecha']);
            if($fecha<$inicio || $fecha>$fin || $p['fecha']<$fechaAnterior || !is_int($p['segmento']) || $p['segmento']<0) throw new ErrorDominio('DATOS_INVALIDOS','Las posiciones deben estar ordenadas y dentro del recorrido.');
            if($anterior!==null && $anterior['segmento']===$p['segmento']) {
                $distancia=$this->distanciaRecorrido($anterior,$p);
                $segundos=($p['fecha']-$anterior['fecha'])/1000;
                if($distancia>0 && ($segundos<=0 || $distancia/$segundos>50)) throw new ErrorDominio('DATOS_INVALIDOS','El recorrido contiene saltos GPS incompatibles.');
                $metros+=$distancia;
            }
            $puntos[]=$p; $anterior=$p; $fechaAnterior=$p['fecha'];
        }
        $this->db->beginTransaction();
        try {
            // Bloqueo del usuario: dos envíos de la misma cuenta no crean rutas duplicadas.
            $this->consulta('SELECT id_usuario FROM USUARIOS WHERE id_usuario=? FOR UPDATE',[$usuario['id_usuario']]);
            $previa=$this->consulta('SELECT * FROM RUTAS WHERE id_usuario=? AND clave_cliente=? FOR UPDATE',[$usuario['id_usuario'],$datos['clave_cliente']])->fetch();
            $json=json_encode($puntos,JSON_THROW_ON_ERROR);
            if($previa) {
                if($previa['inicio']!==$inicio || $previa['fin']!==$fin || $previa['sensor']!==$sensor || $previa['puntos']!==$json) {
                    // MySQL JSON normaliza espacios; comparar su valor, no su representación.
                    if($previa['inicio']!==$inicio || $previa['fin']!==$fin || $previa['sensor']!==$sensor || json_decode($previa['puntos'],true)!=$puntos) throw new ErrorDominio('MEDICION_EN_CONFLICTO','El recorrido ya existe con otro contenido.');
                }
                $id=(int)$previa['id_ruta'];
            } else {
                $this->consulta('INSERT INTO RUTAS(id_usuario,id_parque,clave_cliente,inicio,fin,sensor,metros,puntos) VALUES (?,?,?,?,?,?,?,?)',[$usuario['id_usuario'],$usuario['id_parque'],$datos['clave_cliente'],$inicio,$fin,$sensor,$metros,$json]);
                $id=(int)$this->db->lastInsertId();
            }
            $this->db->commit();
        } catch(Throwable $e) { $this->db->rollBack(); throw $e; }
        return ['id_ruta'=>$id,'guardada'=>true];
    }

    /** --------------------
     * Diseño lógico: mixed $fecha --> fechaRecorrido() --> string.
     * Entrada: mixed $fecha.
     * Salida: string.
     * Descripción: Fecha SQL; rechaza fechas imposibles o futuras.
     * -------------------- */
    private function fechaRecorrido(mixed $fecha): string {
        if(!is_int($fecha) || $fecha<1262304000000 || $fecha>(int)(microtime(true)*1000)+300000) throw new ErrorDominio('DATOS_INVALIDOS','Fecha del recorrido inválida.');
        return (new DateTimeImmutable('@'.intdiv($fecha,1000)))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s').sprintf('.%03d',$fecha%1000);
    }

    /** --------------------
     * Diseño lógico: array $a,array $b --> distanciaRecorrido() --> float.
     * Entrada: array $a,array $b.
     * Salida: float.
     * Descripción: Devuelve 6371000*2*asin(sqrt(min(1,$v))) calculado a partir del estado y parámetros actuales.
     * -------------------- */
    private function distanciaRecorrido(array $a,array $b): float {
        $lat=deg2rad($b['latitud']-$a['latitud']); $lon=deg2rad($b['longitud']-$a['longitud']);
        $v=sin($lat/2)**2+cos(deg2rad($a['latitud']))*cos(deg2rad($b['latitud']))*sin($lon/2)**2;
        return 6371000*2*asin(sqrt(min(1,$v)));
    }

    /** --------------------
     * Diseño lógico: array $usuario,array $filtros --> recorridosDelParque() --> array.
     * Entrada: array $usuario,array $filtros.
     * Salida: array.
     * Descripción: Devuelve ['rutas'=>$filas,'total'=>$total,'pagina'=>$pagina] calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public function recorridosDelParque(array $usuario,array $filtros): array {
        [$condicion,$parametros]=$this->ambitoRecorridos($usuario);
        $pagina=filter_var($filtros['pagina'] ?? 1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);
        if($pagina===false) throw new ErrorDominio('DATOS_INVALIDOS','Página inválida.');
        $filas=$this->consulta("SELECT r.id_ruta,r.clave_cliente,r.inicio,r.fin,r.sensor,r.metros,u.nombre AS trabajador,p.nombre AS parque FROM RUTAS r JOIN USUARIOS u USING(id_usuario) JOIN PARQUES p ON p.id_parque=r.id_parque WHERE $condicion ORDER BY r.inicio DESC,r.id_ruta DESC LIMIT 20 OFFSET ".(($pagina-1)*20),$parametros)->fetchAll();
        foreach($filas as &$r) { $r['id_ruta']=(int)$r['id_ruta'];$r['kilometros']=(float)$r['metros']/1000;$r['inicio']=fechaJson($r['inicio']);$r['fin']=fechaJson($r['fin']); } unset($r);
        $total=(int)$this->consulta("SELECT COUNT(*) FROM RUTAS r JOIN PARQUES p ON p.id_parque=r.id_parque WHERE $condicion",$parametros)->fetchColumn();
        return ['rutas'=>$filas,'total'=>$total,'pagina'=>$pagina];
    }

    /** --------------------
     * Diseño lógico: array $usuario,int $id --> verRecorrido() --> array.
     * Entrada: array $usuario,int $id.
     * Salida: array.
     * Descripción: Devuelve ['ruta'=>$r,'mediciones'=>$lecturas] calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public function verRecorrido(array $usuario,int $id): array {
        [$condicion,$parametros]=$this->ambitoRecorridos($usuario);
        $r=$this->consulta("SELECT r.*,u.nombre AS trabajador,p.nombre AS parque FROM RUTAS r JOIN USUARIOS u USING(id_usuario) JOIN PARQUES p ON p.id_parque=r.id_parque WHERE $condicion AND r.id_ruta=?",[...$parametros,$id])->fetch();
        if(!$r) throw new ErrorDominio('PARQUE_NO_DISPONIBLE','Recorrido no disponible.');
        $lecturas=$this->consulta('SELECT fecha_hora,tipo,valor,unidad,latitud,longitud FROM MEDICIONES WHERE '.$this->lecturaPosible().' AND id_usuario=? AND id_parque=? AND nombre_micro=? AND fecha_hora BETWEEN ? AND ? ORDER BY fecha_hora,tipo',[$r['id_usuario'],$r['id_parque'],$r['sensor'],$r['inicio'],$r['fin']])->fetchAll();
        $r['puntos']=json_decode($r['puntos'],true,16,JSON_THROW_ON_ERROR);$r['kilometros']=(float)$r['metros']/1000;
        $r['inicio']=fechaJson($r['inicio']);$r['fin']=fechaJson($r['fin']);
        return ['ruta'=>$r,'mediciones'=>$lecturas];
    }

    /** --------------------
     * Diseño lógico: array $usuario --> ambitoRecorridos() --> array.
     * Entrada: array $usuario.
     * Salida: array.
     * Descripción: Condición SQL y parámetros de su ámbito, sin confiar en filtros del cliente.
     * -------------------- */
    private function ambitoRecorridos(array $usuario): array {
        if($usuario['rol']==='jefe_parque') return ['r.id_parque=?',[$usuario['id_parque']]];
        if($usuario['rol']==='organizacion') return ['p.id_organizacion=?',[$this->idOrganizacionDelResponsable($usuario)]];
        throw new ErrorDominio('SIN_PERMISO','No tienes permiso para consultar recorridos.');
    }
}
