<?php
/*
 * Nombre: cabecera.php
 * Descripción: Carga estilos y componentes comunes de los paneles privados.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Carga común de estilos y componentes compartidos de los paneles.
 */
?>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>SENDA · <?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></title>
<link rel="icon" href="/assets/favicon-senda.ico?v=20261211" sizes="any"><link rel="icon" href="/assets/favicon-senda.svg?v=20261211" type="image/svg+xml"><link rel="apple-touch-icon" href="/assets/apple-touch-icon-senda.png?v=20261211">
<link rel="stylesheet" href="/panel/compartido/estilos.css?v=20261211-3">
<link rel="stylesheet" href="/panel/compartido/panel.css?v=20261210-5">
<link rel="stylesheet" href="/panel/compartido/mediciones/mapa.css?v=20261210-5">
<link rel="stylesheet" href="/panel/compartido/estructura.css?v=20261212-3">
<?php if($cargarMapas ?? false): ?>
<link rel="stylesheet" href="/vendor/leaflet/leaflet.css">
<script src="/vendor/leaflet/leaflet.js" defer></script>
<script src="/panel/compartido/mediciones/mediciones.js?v=20261212-1" defer></script>
<script src="/panel/compartido/estadisticas.js?v=20261210-5" defer></script>
<?php endif; ?>
<script src="/js/LogicaFake.js?v=20261212-1" defer></script>
<script src="/panel/compartido/comun.js?v=20261210-5" defer></script>
<script src="/panel/compartido/navegacion/sesion.js?v=20261211-4" defer></script>
<script src="/panel/compartido/soporte/soporte.js?v=20261211-3" defer></script>
<script src="/panel/compartido/asistente/asistente.js?v=20261210-5" defer></script>
