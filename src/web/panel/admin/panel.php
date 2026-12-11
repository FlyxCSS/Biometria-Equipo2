<?php
/*
 * Nombre: panel.php
 * Descripción: Composición de inicio, organizaciones y consultas del administrador.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Estructura común, resumen de consultas y gestión de organizaciones sin contraseñas iniciales.
 */
$enlacePanel='/panel/admin'; $rolSidebar='Administrador / Técnico';
$menuSidebar=['inicio'=>['Inicio',$enlacePanel], 'organizaciones'=>['Organizaciones',"$enlacePanel/organizaciones"], 'suscripciones'=>['Suscripciones',"$enlacePanel/suscripciones"], 'soporte'=>['Consultas',"$enlacePanel/consultas"]];
$seccionSidebar=$vistaAdmin==='llaveros'?'organizaciones':$vistaAdmin;
$titulo=['inicio'=>'Inicio','organizaciones'=>'Organizaciones','suscripciones'=>'Suscripciones','soporte'=>'Consultas'][$seccionSidebar];
?>
<!doctype html><html lang="es"><head>
<?php require dirname(__DIR__).'/compartido/cabecera.php'; ?>
<script src="/panel/compartido/suscripciones.js?v=20261212-3" defer></script>
<script src="/panel/admin/inicio.js?v=20261212-1" defer></script>
</head><body class="panel-abierto parque admin" data-vista="<?= $seccionSidebar ?>">
<p id="cargando-admin" role="status">Comprobando la sesión…</p>
<div id="panel-admin" class="parque-layout" hidden>
<?php require dirname(__DIR__).'/compartido/navegacion/sidebar.php'; ?>
<main><header class="parque-titulo"><h1 id="saludo"><?= $titulo ?></h1></header>
<div id="mensaje" role="status" aria-live="polite" hidden></div>
<?php if($seccionSidebar==='inicio'): ?>
<div class="panel-dos">
<section class="tarjeta"><h2>Consultas</h2><h3>Consultas pendientes</h3><ul id="consultas-pendientes" class="inicio-resumen-lista"></ul><h3>Últimas consultas</h3><ul id="consultas-ultimas" class="inicio-resumen-lista"></ul><a href="/panel/admin/consultas">Ver todas las consultas →</a></section>
<section class="tarjeta"><h2>Organizaciones <span id="total-organizaciones"></span></h2><div class="tabla-parque"><table><thead><tr><th>Organización</th><th>Llaveros contratados</th></tr></thead><tbody id="organizaciones-resumen"></tbody></table></div><a href="/panel/admin/organizaciones">Ver organizaciones →</a></section>
</div>
<?php elseif($seccionSidebar==='organizaciones'): ?>
<dl class="parque-metricas"><div class="tarjeta"><dt>Total de organizaciones</dt><dd id="total-organizaciones">—</dd></div><div class="tarjeta"><dt>Llaveros contratados</dt><dd id="llaveros-contratados">—</dd></div></dl>
<section class="tarjeta"><div class="toolbar"><input id="buscar-admin" type="search" placeholder="Buscar organización por nombre" aria-label="Buscar organización por nombre"><button id="buscar-organizacion" class="secundario" aria-label="Buscar organización"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg></button><button id="crear-organizacion">+ Crear organización</button></div>
<div class="tabla-parque"><table><thead><tr><th>Organización</th><th>Correo electrónico</th><th>Llaveros contratados</th><th>Estado de la cuenta</th><th class="acciones-admin-titulo">Acciones</th></tr></thead><tbody id="filas-admin"></tbody></table></div><p id="aviso-listado" role="status"></p></section>
<?php elseif($seccionSidebar==='suscripciones'): ?><section id="suscripciones" class="suscripcion"><p role="status">Cargando las suscripciones…</p></section>
<?php else: ?><section id="soporte"></section><?php endif; ?>
</main></div></body></html>
