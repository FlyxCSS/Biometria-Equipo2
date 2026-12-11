<?php
/*
 * Nombre: EntornoLocal.php
 * Descripción: Detecta el entorno de pruebas ya instalado en este equipo para ejecutar las suites con un comando PHP.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Inicio sencillo de las pruebas, respetando la configuración explícita de cada terminal.
 */

/** --------------------
 * Diseño lógico: ninguna --> prepararEntornoLocal() --> Ninguna (sin retorno).
 * Entrada: ninguna.
 * Salida: Ninguna (sin retorno).
 * Descripción: Detecta la instalación local y reinicia PHP con su INI si hace falta; conserva argumentos y código de salida.
 * -------------------- */
function prepararEntornoLocal(): void {
    if (PHP_SAPI !== 'cli' || getenv('SENDA_CONFIG') || !getenv('LOCALAPPDATA')) return;
    $directorio = getenv('LOCALAPPDATA') . '/SENDA/integracion-local';
    $config = $directorio . '/config-test.php';
    $ini = $directorio . '/php-test.ini';
    if (!is_file($config) || !is_file($ini)) return;
    putenv('SENDA_CONFIG=' . $config);
    // Una configuración indicada por la persona que ejecuta los tests tiene prioridad.
    if (getenv('PHPRC') || !is_file($_SERVER['SCRIPT_FILENAME'] ?? '')) return;
    putenv('PHPRC=' . $ini);
    $proceso = proc_open([PHP_BINARY, '-c', $ini, ...$_SERVER['argv']],
        [0 => STDIN, 1 => STDOUT, 2 => STDERR], $canales);
    if (!is_resource($proceso)) {
        fwrite(STDERR, "No se pudo iniciar PHP con el INI de pruebas local.\n");
        exit(1);
    }
    exit(proc_close($proceso));
}

prepararEntornoLocal();
