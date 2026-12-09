<?php
$enlacePanel = '/panel/organizacion';
$rolSidebar = 'Responsable de Medio Ambiente';
$menuSidebar = [
    'inicio' => ['Inicio', $enlacePanel],
    'parques' => ['Parques', "$enlacePanel/parques"],
    'llaveros' => ['Llaveros', "$enlacePanel/llaveros"],
    'trabajadores' => ['Jefes de parque', "$enlacePanel/jefes-parque"],
    'mapa' => ['Estadísticas', "$enlacePanel/estadisticas"],
];
$seccionSidebar = ['jefes-parque' => 'trabajadores', 'mediciones' => 'mapa'][$vistaOrganizacion] ?? $vistaOrganizacion;
?>
<!doctype html>
<!--
Nombre: inicio.html (organización)
Descripción: Panel del responsable de Medio Ambiente de la organización.
Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
Fecha: 04/12/2026
Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
Aportación: Soporte técnico y asistente; parques, jefes de parque, llaveros y mediciones se añadirán en sus carpetas.
-->
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SENDA · Panel de la organización</title>
  <link rel="stylesheet" href="/panel/compartido/estilos.css?v=20261204">
  <link rel="stylesheet" href="/panel/compartido/panel.css?v=20261208">
  <link rel="stylesheet" href="/panel/organizacion/panel.css?v=3">
  <?php if ($vistaOrganizacion === 'mediciones'): ?>
  <link rel="stylesheet" href="/vendor/leaflet/leaflet.css">
  <link rel="stylesheet" href="/panel/compartido/mediciones/mapa.css">
  <script src="/vendor/leaflet/leaflet.js" defer></script>
  <script src="/panel/compartido/mediciones/mediciones.js?v=capas-1" defer></script>
  <script src="/panel/organizacion/mediciones/comparacion.js?v=3" defer></script>
  <?php endif; ?>
  <script src="/js/LogicaFake.js?v=organizacion-3" defer></script>
  <script src="/panel/compartido/comun.js?v=20261204" defer></script>
  <script src="/panel/compartido/navegacion/sesion.js?v=20261204" defer></script>
  <script src="/panel/compartido/soporte/soporte.js?v=20261204" defer></script>
  <script src="/panel/compartido/asistente/asistente.js?v=20261204" defer></script>
  <script src="/panel/organizacion/inicio.js?v=organizacion-3" defer></script>
</head>
<body class="panel-abierto parque organizacion" data-vista="<?= $vistaOrganizacion ?>">
  <div id="panel-organizacion" class="parque-layout" hidden>
  <?php require dirname(__DIR__) . '/compartido/navegacion/sidebar.php'; ?>
  <main>
    <div id="mensaje" role="status" aria-live="polite" tabindex="-1" hidden></div>
    <header class="parque-titulo"><div><p id="ceja-panel" class="ceja">Panel de la organización</p><h1 id="saludo">Bienvenido</h1><p id="parque"></p></div>
      <button id="crear-parque" type="button" hidden>Crear parque</button>
      <button id="crear-jefe" type="button" hidden>Crear responsable</button>
    </header>
    <p id="carga-organizacion" role="status">Cargando datos de la organización…</p>
    <dl id="contadores" class="parque-metricas" hidden>
      <div class="tarjeta"><dt>Total contratado</dt><dd id="contratados">—</dd></div>
      <div class="tarjeta"><dt>Cupos distribuidos</dt><dd id="distribuidos">—</dd></div>
      <div class="tarjeta"><dt>Disponibles para distribuir</dt><dd id="disponibles">—</dd></div>
    </dl>
    <section id="lista-parques" class="tarjeta" hidden>
      <h2>Parques de mi organización</h2>
      <label>Buscar parque<input id="buscar-parque" type="search"></label>
      <div class="tabla-parque"><table><thead><tr><th>Parque</th><th>Ubicación</th><th>Cupo</th><?php if ($vistaOrganizacion === 'parques'): ?><th>Acciones</th><?php endif; ?></tr></thead><tbody id="filas-parques"></tbody></table></div>
      <p id="sin-parques" role="status" hidden></p>
    </section>
    <section id="lista-llaveros" class="tarjeta" hidden>
      <h2>Cupos por parque</h2>
      <div class="tabla-parque"><table><thead><tr><th>Parque</th><th>Cupo máximo</th><th>Asignados</th><th>Disponibles</th><th>Acción</th></tr></thead><tbody id="filas-llaveros"></tbody></table></div>
      <p id="sin-llaveros" hidden>Crea un parque para distribuir sus cupos.</p>
    </section>
    <section id="lista-jefes" class="tarjeta" hidden>
      <h2>Responsables registrados</h2>
      <div class="tabla-parque"><table><thead><tr><th>Nombre</th><th>Correo electrónico</th><th>Parque</th><th>Estado</th><th>Acción</th></tr></thead><tbody id="filas-jefes"></tbody></table></div>
      <p id="sin-jefes" hidden>Todavía no hay jefes de parque registrados.</p>
    </section>
    <section id="soporte" hidden></section>
    <?php if ($vistaOrganizacion === 'mediciones'): ?>
    <section class="tarjeta">
      <h2>Comparar parques</h2>
      <form id="form-comparacion" class="fila filtro-historial">
        <label>Primer parque<select name="primero" required></select></label>
        <label>Segundo parque<select name="segundo"></select></label>
        <label>Desde<input name="desde" type="date"></label>
        <label>Hasta<input name="hasta" type="date"></label>
        <button type="submit">Ver mediciones</button>
      </form>
      <p id="aviso-comparacion" role="status"></p>
    </section>
    <?php foreach (['grafico' => 'Media diaria de ozono · ppb', 'mapa' => 'Mapas de ozono', 'lecturas' => 'Mediciones recientes'] as $bloque => $tituloBloque): ?>
    <section class="organizacion-bloque" data-bloque="<?= $bloque ?>" hidden>
      <h2><?= $tituloBloque ?></h2>
      <div class="organizacion-comparacion">
        <?php foreach (['primero', 'segundo'] as $lado): ?>
        <article class="tarjeta" data-parque-comparado="<?= $lado ?>" hidden>
          <h3 data-nombre></h3>
          <?php if ($bloque === 'grafico'): ?><p data-resumen></p><div data-grafico></div>
          <?php elseif ($bloque === 'mapa'): ?><p data-aviso-mapa hidden></p><div class="organizacion-mapa" data-mapa aria-label="Mapa de ozono" hidden></div>
          <?php else: ?><p data-aviso-lecturas hidden>Sin mediciones en el periodo.</p><div class="tabla-parque">
            <table><thead><tr><th>Fecha</th><th>Ozono</th><th>Origen</th></tr></thead><tbody data-lecturas></tbody></table>
          </div><?php endif; ?>
        </article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endforeach; ?>
    <?php endif; ?>
  </main>
  </div>
  <dialog id="dialogo-organizacion" aria-labelledby="dialogo-titulo">
    <form id="form-organizacion" novalidate>
      <h2 id="dialogo-titulo"></h2>
      <p id="dialogo-detalle" hidden></p>
      <fieldset id="campos-parque" hidden disabled>
        <label>Nombre del parque<input name="nombre" maxlength="100" required></label>
        <label>Ubicación<input name="ubicacion" maxlength="100" required></label>
        <div class="organizacion-cupo">
          <label>Cupo de llaveros<input name="cupo_llaveros" type="number" min="0" max="2147483647" step="1" required></label>
          <p>Disponibles para distribuir <strong id="disponibles-alta"></strong></p>
        </div>
      </fieldset>
      <fieldset id="campos-cupo" hidden disabled>
        <label>Cupo máximo<input name="cupo_llaveros" type="number" min="0" max="2147483647" step="1" required></label>
      </fieldset>
      <fieldset id="campos-jefe" hidden disabled>
        <label>Nombre y apellidos<input name="nombre" maxlength="100" required></label>
        <label>Correo electrónico<input name="correo" type="email" maxlength="100" required></label>
        <label>Parque asignado<select name="id_parque" required></select></label>
      </fieldset>
      <p id="dialogo-error" role="alert" hidden></p>
      <div class="organizacion-acciones"><button id="dialogo-cancelar" class="secundario" type="button">Cancelar</button><button id="dialogo-enviar" type="submit">Guardar</button></div>
    </form>
  </dialog>
</body>
</html>
