<?php
/*
 * Nombre: Pruebas.php
 * Descripción: Ejecuta casos PHP independientes, informa tiempos y devuelve un código de error si hay fallos.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos por responsabilidad, diagnóstico de fallos y ejecución reproducible.
 */

declare(strict_types=1);
require_once __DIR__ . '/EntornoLocal.php';
require_once dirname(__DIR__, 2) . '/communication/ContextoWeb.php';
require_once dirname(__DIR__, 2) . '/business_logic/LogicaNegocio.php';
require_once dirname(__DIR__, 2) . '/business_logic/Correo.php';

final class CasoOmitido extends RuntimeException {}
final class Pruebas {
    private int $correctos = 0;
    private int $fallidos = 0;
    private int $omitidos = 0;
    public int $comprobaciones = 0;
    public int $comprobacionesFallidas = 0;
    private float $inicio;

    /** --------------------
     * Diseño lógico: string $titulo --> __construct() --> Ninguna (sin valor de retorno).
     * Entrada: string $titulo.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Inicia el cronómetro y la cabecera de terminal.
     * -------------------- */
    public function __construct(string $titulo) {
        $this->inicio = microtime(true);
        echo "\n=== $titulo ===\n";
    }

    /** --------------------
     * Diseño lógico: string $nombre, callable $operacion --> caso() --> Ninguna (sin retorno).
     * Entrada: string $nombre, callable $operacion.
     * Salida: Ninguna (sin retorno).
     * Descripción: Registra el fallo y permite continuar otros casos.
     * -------------------- */
    public function caso(string $nombre, callable $operacion): void {
        $inicio = microtime(true);
        $antes = $this->comprobaciones;
        try {
            $operacion();
            $this->correctos++;
            printf("[OK] %s (%d comprobaciones; %.1f ms)\n", $nombre,
                $this->comprobaciones - $antes, (microtime(true) - $inicio) * 1000);
        } catch (CasoOmitido $e) {
            $this->omitidos++;
            echo "[OMITIDO] $nombre: {$e->getMessage()}\n";
        } catch (Throwable $e) {
            $this->fallidos++;
            $detalle = $e instanceof ErrorDominio ? "Dominio {$e->codigo}: " : '';
            echo "[FALLO] $nombre\n  $detalle{$e->getMessage()}\n  Archivo: {$e->getFile()}:{$e->getLine()}\n";
        }
    }

    /** --------------------
     * Diseño lógico: ninguna --> terminar() --> No retorna; termina el proceso con su código de salida.
     * Entrada: ninguna.
     * Salida: No retorna; termina el proceso con su código de salida.
     * Descripción: Una suite con fallos nunca devuelve éxito.
     * -------------------- */
    public function terminar(): never {
        printf("\nComprobaciones: %d correctas | %d fallidas | %d realizadas\n",
            $this->comprobaciones - $this->comprobacionesFallidas, $this->comprobacionesFallidas, $this->comprobaciones);
        printf("Escenarios: %d correctos | %d fallidos | %d omitidos | %.2f s\n",
            $this->correctos, $this->fallidos, $this->omitidos, microtime(true) - $this->inicio);
        exit($this->fallidos ? 1 : ($this->omitidos ? 2 : 0));
    }
}

/** --------------------
 * Diseño lógico: bool $condicion, string $descripcion = 'El resultado no coincide con lo esperado.' --> comprobar() --> Ninguna (sin retorno).
 * Entrada: bool $condicion, string $descripcion = 'El resultado no coincide con lo esperado.'.
 * Salida: Ninguna (sin retorno).
 * Descripción: Identifica también el archivo y línea del caso.
 * -------------------- */
function comprobar(bool $condicion, string $descripcion = 'El resultado no coincide con lo esperado.'): void {
    global $suite;
    $suite->comprobaciones++;
    if (!$condicion) {
        $suite->comprobacionesFallidas++;
        $llamada = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1)[0];
        throw new RuntimeException($descripcion . ' [' . basename($llamada['file']) . ':' . $llamada['line'] . ']');
    }
}

/** --------------------
 * Diseño lógico: bool $condicion, string $descripcion = 'El estado almacenado no es el esperado.' --> verificar() --> Ninguna (sin retorno).
 * Entrada: bool $condicion, string $descripcion = 'El estado almacenado no es el esperado.'.
 * Salida: Ninguna (sin retorno).
 * Descripción: Alias para casos de dominio.
 * -------------------- */
function verificar(bool $condicion, string $descripcion = 'El estado almacenado no es el esperado.'): void {
    comprobar($condicion, $descripcion);
}

/** --------------------
 * Diseño lógico: Closure $operacion, int $estado --> rechazo() --> Ninguna (sin retorno).
 * Entrada: Closure $operacion, int $estado.
 * Salida: Ninguna (sin retorno).
 * Descripción: Rechaza falsos positivos.
 * -------------------- */
function rechazo(Closure $operacion, int $estado): void {
    try { $operacion(); }
    catch (ErrorDominio $e) {
        comprobar(estadoErrorDominio($e) === $estado, "Esperado HTTP $estado; recibido " . estadoErrorDominio($e) . " ({$e->codigo}).");
        return;
    }
    throw new RuntimeException("Se aceptó una operación que debía rechazarse con HTTP $estado.");
}

/** --------------------
 * Diseño lógico: Closure $operacion, string $codigo, ?string $campo = null --> rechazar() --> Ninguna (sin retorno).
 * Entrada: Closure $operacion, string $codigo, ?string $campo = null.
 * Salida: Ninguna (sin retorno).
 * Descripción: Comprueba el motivo exacto.
 * -------------------- */
function rechazar(Closure $operacion, string $codigo, ?string $campo = null): void {
    global $db;
    try { $operacion(); }
    catch (ErrorDominio $e) {
        comprobar($e->codigo === $codigo, "Esperado $codigo; recibido {$e->codigo}.");
        if ($campo !== null) comprobar(isset($e->campos[$campo]), 'Falta el error del campo ' . $campo);
        comprobar(!$db->inTransaction(), 'La operación dejó una transacción abierta.');
        return;
    }
    throw new RuntimeException("Se aceptó una operación que debía rechazarse con $codigo.");
}

/** --------------------
 * Diseño lógico: string $codigo, callable $operacion --> rechaza() --> Ninguna (sin retorno).
 * Entrada: string $codigo, callable $operacion.
 * Salida: Ninguna (sin retorno).
 * Descripción: Adaptador de lectura para organización.
 * -------------------- */
function rechaza(string $codigo, callable $operacion): void { rechazar(Closure::fromCallable($operacion), $codigo); }

/** --------------------
 * Diseño lógico: string $archivo, array &$contexto --> ejecutarCaso() --> Ninguna (sin retorno).
 * Entrada: string $archivo, array &$contexto.
 * Salida: Ninguna (sin retorno).
 * Descripción: Carga un escenario y conserva su contexto para los siguientes casos, incluso ante fallos parciales.
 * -------------------- */
function ejecutarCaso(string $archivo, array &$contexto): void {
    extract($contexto, EXTR_SKIP);
    try { require $archivo; }
    finally { $contexto = array_diff_key(get_defined_vars(), ['archivo' => true, 'contexto' => true]); }
}

/** --------------------
 * Diseño lógico: array $claves, array $contexto --> requerirDatos() --> Ninguna (sin retorno).
 * Entrada: array $claves, array $contexto.
 * Salida: Ninguna (sin retorno).
 * Descripción: Omite dependencias no preparadas, sin cascadas de errores.
 * -------------------- */
function requerirDatos(array $claves, array $contexto): void {
    foreach ($claves as $clave) if (!array_key_exists($clave, $contexto)) {
        throw new CasoOmitido('Falta el dato previo ' . $clave . '; revise el caso anterior.');
    }
}

// Los avisos de PHP no quedan ocultos: se informan como fallos del caso que los produce.
set_error_handler(static function (int $nivel, string $mensaje, string $archivo, int $linea): bool {
    if (!(error_reporting() & $nivel)) return false;
    throw new ErrorException($mensaje, 0, $nivel, $archivo, $linea);
});
