<?php
/* Panel del administrador. Reutiliza el menú y estilos del panel de parque. */
$enlacePanel = '/panel/admin';
$rolSidebar = 'Administrador de SENDA';
$menuSidebar = [
    'inicio' => ['Inicio', '/panel/admin#inicio'],
    'organizaciones' => ['Organizaciones', '/panel/admin#organizaciones'],
    'llaveros' => ['Llaveros', '/panel/admin#llaveros'],
    'soporte' => ['Soporte técnico', '/panel/admin#soporte'],
];
$seccionSidebar = 'inicio';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SENDA · Administrador</title>
  <link rel="stylesheet" href="/panel/compartido/estilos.css?v=20261208">
  <link rel="stylesheet" href="/panel/jefe-parque/panel.css?v=20261207b">
  <link rel="stylesheet" href="/panel/admin/panel.css?v=20261208">
  <script src="/js/LogicaFake.js?v=20261208" defer></script>
  <script src="/panel/compartido/comun.js?v=20261204" defer></script>
  <script src="/panel/compartido/navegacion/sesion.js?v=20261204" defer></script>
  <script src="/panel/compartido/soporte/soporte.js?v=20261204" defer></script>
  <script src="/panel/compartido/asistente/asistente.js?v=20261204" defer></script>
  <script src="/panel/admin/inicio.js?v=20261208" defer></script>
</head>
<body class="panel-abierto parque admin">
<p id="cargando-admin" role="status">Comprobando la sesión…</p>
<div id="panel-admin" class="parque-layout" hidden>
  <?php require dirname(__DIR__) . '/compartido/navegacion/sidebar.php'; ?>
  <main>
    <header class="parque-titulo" id="inicio"><div><p id="ceja-panel" class="ceja">Administrador de SENDA</p><h1 id="saludo">Panel de administración</h1><p id="parque"></p></div></header>
    <div id="mensaje" role="status" aria-live="polite" tabindex="-1" hidden></div>
    <section aria-label="Resumen" class="resumen-admin parque-metricas">
      <div class="tarjeta"><h2>Organizaciones</h2><strong id="total-organizaciones">—</strong></div>
      <div class="tarjeta"><h2>Activas</h2><strong id="activas-organizaciones">—</strong></div>
      <div class="tarjeta"><h2>Llaveros contratados</h2><strong id="total-contratados">—</strong></div>
      <div class="tarjeta"><h2>Registrados</h2><strong id="total-registrados">—</strong></div>
      <div class="tarjeta"><h2>Pendientes</h2><strong id="total-pendientes">—</strong></div>
    </section>
    <section class="tarjeta" id="organizaciones">
      <div class="fila admin-cabecera"><h2>Organizaciones</h2><button type="button" data-abrir="alta-organizacion">Nueva organización</button></div>
      <input id="buscar-organizaciones" class="parque-buscar" type="search" placeholder="Buscar organización" aria-label="Buscar organización">
      <div class="tabla-parque"><table><thead><tr><th>ID</th><th>Nombre</th><th>Correo de contacto</th><th>Estado</th><th>Registrados</th><th>Contratados</th></tr></thead><tbody id="filas-organizaciones"></tbody></table></div>
      <p id="vacio-organizaciones" hidden>No hay organizaciones que coincidan.</p>
    </section>
    <section class="tarjeta" id="llaveros">
      <div class="fila admin-cabecera"><h2>Llaveros</h2><button type="button" data-abrir="alta-llavero">Registrar llavero</button></div>
      <div class="filtros-admin"><input id="buscar-llaveros" class="parque-buscar" type="search" placeholder="Buscar identificador" aria-label="Buscar identificador"><select id="filtrar-organizacion" aria-label="Filtrar por organización"><option value="">Todas las organizaciones</option></select></div>
      <div class="tabla-parque"><table><thead><tr><th>ID</th><th>Bluetooth</th><th>Organización</th><th>Parque</th><th>Estado</th></tr></thead><tbody id="filas-llaveros"></tbody></table></div>
      <p id="vacio-llaveros" hidden>No hay llaveros que coincidan.</p>
    </section>
    <section id="soporte"></section>
  </main>
</div>
<dialog id="alta-organizacion" aria-labelledby="titulo-organizacion"><div class="fila"><h2 id="titulo-organizacion">Nueva organización</h2><button type="button" data-cerrar aria-label="Cerrar">×</button></div>
  <form id="form-organizacion" novalidate>
    <label for="nombre-organizacion">Nombre de la organización</label><input id="nombre-organizacion" name="nombre" maxlength="100" required><small data-error="nombre"></small>
    <label for="contacto-organizacion">Correo de contacto</label><input id="contacto-organizacion" name="email_contacto" type="email" maxlength="100" required><small data-error="email_contacto"></small>
    <label for="contratados-organizacion">Llaveros contratados</label><input id="contratados-organizacion" name="llaveros_contratados" type="number" min="0" max="1000000" required><small data-error="llaveros_contratados"></small>
    <label for="nombre-responsable">Nombre del responsable</label><input id="nombre-responsable" name="nombre_responsable" maxlength="100" required><small data-error="nombre_responsable"></small>
    <label for="correo-responsable">Correo del responsable</label><input id="correo-responsable" name="correo_responsable" type="email" maxlength="100" required><small data-error="correo_responsable"></small>
    <label for="contrasena-responsable">Contraseña inicial</label><input id="contrasena-responsable" name="contrasena_inicial" type="password" minlength="12" autocomplete="new-password" required><small data-error="contrasena_inicial"></small>
    <p class="nota">Mínimo 12 caracteres, con mayúscula, minúscula, número y símbolo. El responsable la cambiará al entrar.</p>
    <button type="submit">Registrar organización</button>
  </form>
</dialog>
<dialog id="alta-llavero" aria-labelledby="titulo-llavero"><div class="fila"><h2 id="titulo-llavero">Registrar llavero</h2><button type="button" data-cerrar aria-label="Cerrar">×</button></div>
  <form id="form-llavero" novalidate>
    <label for="id-llavero">Identificador del llavero</label><input id="id-llavero" name="id_llavero" maxlength="100" required><small data-error="id_llavero"></small>
    <label for="ble-llavero">Identificador Bluetooth</label><input id="ble-llavero" name="identificador_ble" maxlength="100" required><small data-error="identificador_ble"></small>
    <label for="organizacion-llavero">Organización</label><select id="organizacion-llavero" name="id_organizacion" required><option value="">Selecciona una organización</option></select><small data-error="id_organizacion"></small>
    <label for="parque-llavero">Parque</label><select id="parque-llavero" name="id_parque" required><option value="">Selecciona un parque</option></select><small data-error="id_parque"></small>
    <p class="nota">El parque seleccionado debe pertenecer a la organización.</p><button type="submit">Registrar llavero</button>
  </form>
</dialog>
<dialog id="exito-admin" aria-labelledby="titulo-exito"><h2 id="titulo-exito">Registro completado</h2><p id="texto-exito"></p><button type="button" data-cerrar>Cerrar</button></dialog>
</body></html>
