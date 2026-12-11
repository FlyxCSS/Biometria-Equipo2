<?php
/*
 * Nombre: web-test.php
 * Descripción: Entrada PHP para ejecutar las pruebas JavaScript reales de LogicaFake y de las manchas del mapa.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos por responsabilidad, diagnóstico de fallos y ejecución reproducible.
 */

require __DIR__ . '/apoyo/Pruebas.php';
$suite = new Pruebas('Componentes web (requiere Node.js)');
foreach (['logica-fake.test.cjs', 'mapa.test.cjs'] as $archivo) {
    $suite->caso($archivo, function () use ($archivo): void {
        $proceso = proc_open(['node', '--test', __DIR__ . '/casos/web/' . $archivo],
            [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR], $tuberias, dirname(__DIR__, 2));
        if (!is_resource($proceso)) throw new RuntimeException('Instala Node.js y comprueba que node esté en PATH.');
        fclose($tuberias[0]);
        comprobar(proc_close($proceso) === 0, 'Fallaron las pruebas JavaScript; revisa su diagnóstico anterior.');
    });
}
$suite->terminar();
