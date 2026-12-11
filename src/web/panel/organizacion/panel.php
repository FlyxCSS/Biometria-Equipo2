<?php
/*
 * Nombre: panel.php
 * Descripción: Panel del responsable de organización: resumen, parques, cuentas, estadísticas y consultas.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Navegación por responsabilidades y gestión de los recursos de la propia organización.
 */
$enlacePanel='/panel/organizacion';$rolSidebar='Responsable de organización';
$menuSidebar=['inicio'=>['Inicio',$enlacePanel],'parques'=>['Parques',"$enlacePanel/parques"],'trabajadores'=>['Jefes de parque',"$enlacePanel/jefes-parque"],'mapa'=>['Estadísticas',"$enlacePanel/estadisticas"],'guardabosques'=>['Guardabosques',"$enlacePanel/guardabosques"],'suscripcion'=>['Suscripción',"$enlacePanel/suscripcion"],'soporte'=>['Consultas',"$enlacePanel/consultas"]];
$vistaOrganizacion=$vistaOrganizacion==='llaveros'?'parques':$vistaOrganizacion;
$seccionSidebar=['jefes-parque'=>'trabajadores','mediciones'=>'mapa'][$vistaOrganizacion]??$vistaOrganizacion;
$titulo=['inicio'=>'Inicio','parques'=>'Parques','jefes-parque'=>'Jefes de parque','mediciones'=>'Estadísticas','guardabosques'=>'Guardabosques','suscripcion'=>'Suscripción','soporte'=>'Consultas'][$vistaOrganizacion];$cargarMapas=true;
?>
<!doctype html><html lang="es"><head>
<?php require dirname(__DIR__).'/compartido/cabecera.php'; ?>
<script src="/panel/compartido/exportaciones.js?v=20261210-5" defer></script>
<script src="/panel/compartido/suscripciones.js?v=20261212-3" defer></script>
<script src="/panel/organizacion/inicio.js?v=20261212-1" defer></script>
</head><body class="panel-abierto parque organizacion" data-vista="<?= $vistaOrganizacion ?>">
<p id="cargando-organizacion" role="status">Comprobando la sesión…</p>
<div id="panel-organizacion" class="parque-layout" hidden>
<?php require dirname(__DIR__).'/compartido/navegacion/sidebar.php'; ?>
<main><header class="parque-titulo"><div><h1 id="saludo"><?= $titulo ?></h1><p id="organizacion-nombre"></p></div></header>
<div id="mensaje" role="status" aria-live="polite" hidden></div>
<?php if($vistaOrganizacion==='inicio'): ?>
<dl class="parque-metricas"><div class="tarjeta"><dt>Total de parques</dt><dd id="total-parques">—</dd></div><div class="tarjeta"><dt>Llaveros distribuidos / contratados</dt><dd id="contrato">—</dd></div><div class="tarjeta"><dt>Total de guardabosques</dt><dd id="total-guardabosques">—</dd></div></dl>
<div class="organizacion-resumen"><section class="tarjeta"><h2>Evolución de todos los parques · media de O₃ (ppb)</h2><p class="subtitulo">Últimos tres meses</p><div id="grafico-organizacion" class="panel-grafico"></div></section>
<div class="organizacion-calidad"><section class="tarjeta"><div id="calidad-organizacion"></div></section><section class="tarjeta"><h2>Calidad por parque</h2><h3 class="titulo-extremo">Mayor calidad del aire</h3><p id="mejor-parque"></p><h3 class="titulo-extremo">Menor calidad del aire</h3><p id="peor-parque"></p></section></div></div>
<section class="tarjeta"><h2>Media diaria de los parques · última semana (ppb)</h2><div id="grafico-semana" class="panel-grafico"></div></section>
<?php elseif(in_array($vistaOrganizacion,['parques','jefes-parque','guardabosques'],true)): ?>
<section class="tarjeta"><div class="toolbar"><input id="buscar-organizacion" type="search" placeholder="Buscar por nombre" aria-label="Buscar por nombre"><button id="buscar-registros" class="secundario" aria-label="Buscar"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg></button>
<?php if($vistaOrganizacion==='guardabosques'): ?><select id="filtrar-parque" aria-label="Filtrar por parque"><option value="">Todos los parques</option></select><?php else: ?><button id="crear-registro">+ <?= $vistaOrganizacion==='parques'?'Crear parque':'Crear jefe de parque' ?></button><?php endif; ?>
</div><div class="tabla-parque"><table><thead><tr>
<?php foreach($vistaOrganizacion==='parques'?['Parque','Ubicación','Cupo de llaveros','Vinculados','Acciones']:($vistaOrganizacion==='guardabosques'?['Nombre','Correo','Parque','Estado']:['Nombre','Correo','Parque','Estado','Acciones']) as $col): ?><th><?= $col ?></th><?php endforeach; ?>
</tr></thead><tbody id="filas-organizacion"></tbody></table></div><p id="aviso-organizacion"></p></section>
<?php elseif($vistaOrganizacion==='suscripcion'): ?><section id="suscripcion" class="suscripcion"><p role="status">Cargando la suscripción…</p></section>
<?php elseif($vistaOrganizacion==='mediciones'): ?><section id="seccion-estadisticas"></section>
<?php else: ?><section id="soporte"></section><?php endif; ?>
</main></div></body></html>
