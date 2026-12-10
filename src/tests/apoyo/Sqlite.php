<?php
/*
 * Nombre: Sqlite.php
 * Descripción: Proporciona SQLite aislada para pruebas de dominio sin servidor MySQL.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos por responsabilidad, diagnóstico de fallos y ejecución reproducible.
 */

final class BasePrueba extends PDO {
    /** --------------------
     * Diseño lógico: ninguna --> __construct() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Ninguna tabla de producción se toca.
     * -------------------- */
    public function __construct() {
        parent::__construct('sqlite::memory:', null, null,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    }
    /** --------------------
     * Diseño lógico: string $query, array $options = [] --> prepare() --> PDOStatement|false.
     * Entrada: string $query, array $options = [].
     * Salida: PDOStatement|false.
     * Descripción: Adapta sólo el bloqueo FOR UPDATE que SQLite no soporta.
     * -------------------- */
    public function prepare(string $query, array $options = []): PDOStatement|false {
        return parent::prepare(str_replace(' FOR UPDATE', '', $query), $options);
    }
}
