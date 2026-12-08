<?php
/** SENDA · HU-01/02. Composición del administrador con navegación y estilos compartidos. */
$enlacePanel = '/panel/admin';
$rolSidebar = 'Administrador de SENDA';
$menuSidebar = ['inicio' => ['Inicio', $enlacePanel], 'organizaciones' => ['Organizaciones', "$enlacePanel/organizaciones"], 'llaveros' => ['Llaveros', "$enlacePanel/llaveros"]];
$seccionSidebar = $vistaAdmin;
$iconoVista = $vistaAdmin === 'soporte' ? 'inicio' : $vistaAdmin;
$imagenesSidebar = ['inicio' => "/assets/admin-$iconoVista-imghousechimney22.svg", 'organizaciones' => "/assets/admin-$iconoVista-imgbuilding2.svg", 'llaveros' => "/assets/admin-$iconoVista-imggroup1.svg"];
$imagenCuenta = "/assets/admin-$iconoVista-imguser3.svg";
$titulo = ['inicio' => 'Inicio', 'organizaciones' => 'Organizaciones', 'llaveros' => 'Llaveros', 'soporte' => 'Soporte técnico'][$vistaAdmin];
$subtitulo = ['inicio' => 'Resumen de la plataforma SENDA', 'organizaciones' => 'Gestiona las entidades que contratan SENDA', 'llaveros' => 'Inventario de dispositivos por organización', 'soporte' => 'Consultas e incidencias de SENDA'][$vistaAdmin];
$metricas = $vistaAdmin === 'llaveros' ? [['contratados', 'Contratados'], ['registrados', 'Registrados'], ['pendientes', 'Pendientes de registrar']]
    : ($vistaAdmin === 'inicio' ? [['organizaciones', 'Organizaciones'], ['registrados', 'Llaveros registrados'], ['contratados', 'Límite contratado']]
    : [['organizaciones', 'Organizaciones'], ['activas', 'Activas'], ['contratados', 'Llaveros contratados']]);
function campoAdmin(string $nombre, string $etiqueta, string $tipo = 'text', string $extra = ''): void { ?>
  <div class="admin-campo"><label for="admin-<?= $nombre ?>"><?= $etiqueta ?> *</label>
  <input id="admin-<?= $nombre ?>" name="<?= $nombre ?>" type="<?= $tipo ?>" <?= $extra ?> required>
  <small id="error-<?= $nombre ?>" class="error-campo" data-error-campo="<?= $nombre ?>" hidden></small></div>
<?php } ?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SENDA · <?= $titulo ?></title>
  <link rel="stylesheet" href="/panel/compartido/estilos.css?v=20261208">
  <link rel="stylesheet" href="/panel/compartido/panel.css?v=20261208">
  <link rel="stylesheet" href="/panel/admin/admin.css?v=20261208">
  <script src="/js/LogicaFake.js?v=20261208" defer></script>
  <script src="/panel/compartido/comun.js?v=20261208" defer></script>
  <script src="/panel/compartido/navegacion/sesion.js?v=20261208" defer></script>
  <script src="/panel/compartido/soporte/soporte.js?v=20261204" defer></script>
  <script src="/panel/compartido/asistente/asistente.js?v=20261204" defer></script>
  <script src="/panel/admin/organizaciones/organizaciones.js?v=20261208" defer></script>
  <script src="/panel/admin/llaveros/llaveros.js?v=20261208" defer></script>
  <script src="/panel/admin/inicio.js?v=20261208" defer></script>
</head>
<body class="panel-abierto parque admin" data-vista="<?= $vistaAdmin ?>">
  <p id="cargando-admin" role="status">Comprobando la sesión…</p>
  <button id="reintentar-sesion" type="button" hidden>Reintentar</button>
  <div id="panel-admin" class="parque-layout" hidden>
    <?php require dirname(__DIR__) . '/compartido/navegacion/sidebar.php'; ?>
    <main>
      <header class="parque-titulo"><div><h1 id="saludo"><?= $titulo ?></h1><p><?= $subtitulo ?></p></div>
      <?php if ($vistaAdmin !== 'soporte'): ?><button type="button" id="nuevo-registro" disabled data-abrir="<?= $vistaAdmin === 'llaveros' ? 'alta-llavero' : 'alta-organizacion' ?>"><?= $vistaAdmin === 'llaveros' ? '+ Registrar llavero' : '+ Nueva organización' ?></button><?php endif; ?></header>
      <div id="mensaje" role="status" aria-live="polite" tabindex="-1" hidden></div>
      <?php if ($vistaAdmin === 'soporte'): ?><section id="soporte"></section>
      <?php else: ?>
      <?php if ($vistaAdmin === 'llaveros'): ?><label class="admin-filtro" for="filtro-organizacion">Organización<select id="filtro-organizacion"><option value="">Todas las organizaciones</option></select></label><?php endif; ?>
      <dl class="parque-metricas"><?php foreach ($metricas as [$clave, $etiqueta]): ?><div class="tarjeta"><dt><?= $etiqueta ?></dt><dd id="metrica-<?= $clave ?>">—</dd><small id="nota-<?= $clave ?>"></small></div><?php endforeach; ?></dl>
      <section class="tarjeta" aria-busy="true" id="listado-admin">
        <div class="fila parque-fila"><h2><?= $vistaAdmin === 'llaveros' ? 'Inventario de llaveros' : 'Organizaciones registradas' ?></h2>
        <input id="buscar-admin" type="search" class="parque-buscar" placeholder="<?= $vistaAdmin === 'llaveros' ? 'Buscar identificador' : 'Buscar organización' ?>" aria-label="<?= $vistaAdmin === 'llaveros' ? 'Buscar identificador de llavero o Bluetooth' : 'Buscar organización por nombre, ID o correo' ?>"></div>
        <div class="tabla-parque"><table><caption class="solo-lectores"><?= $titulo === 'Llaveros' ? 'Inventario de llaveros' : 'Organizaciones registradas' ?></caption><thead><tr>
        <?php foreach ($vistaAdmin === 'llaveros' ? ['Identificador', 'Bluetooth', 'Organización', 'Estado', 'Acción'] : ['ID', 'Organización', 'Contacto', 'Registrados / límite', 'Estado', 'Acción'] as $columna): ?><th scope="col"><?= $columna ?></th><?php endforeach; ?>
        </tr></thead><tbody id="filas-admin"></tbody></table></div>
        <p id="aviso-listado" role="status">Cargando datos…</p><button id="actualizar-admin" type="button" class="secundario">Actualizar</button>
      </section>
      <?php if ($vistaAdmin === 'inicio'): ?><nav class="parque-acciones" aria-label="Accesos directos"><a class="parque-boton" href="/panel/admin/organizaciones">Gestionar organizaciones →</a><a class="parque-boton" href="/panel/admin/llaveros">Gestionar llaveros →</a></nav><?php endif; ?>
      <?php endif; ?>

      <?php if (in_array($vistaAdmin, ['inicio', 'organizaciones'], true)): ?>
      <dialog id="alta-organizacion" aria-labelledby="titulo-alta-organizacion">
        <div class="fila parque-fila"><h2 id="titulo-alta-organizacion">Nueva organización</h2><button class="parque-cerrar" type="button" data-cerrar aria-label="Cerrar">×</button></div>
        <form id="form-organizacion" novalidate>
          <?php campoAdmin('nombre', 'Nombre de la organización', 'text', 'maxlength="100"'); ?>
          <div class="admin-dos-campos"><?php campoAdmin('email_contacto', 'Correo de contacto', 'email', 'maxlength="100"'); campoAdmin('llaveros_contratados', 'Límite contratado', 'number', 'min="0" max="2147483647" step="1"'); ?></div>
          <h3>Cuenta inicial del responsable</h3>
          <?php campoAdmin('nombre_responsable', 'Nombre del responsable', 'text', 'maxlength="100" autocomplete="name"'); campoAdmin('correo_responsable', 'Correo del responsable', 'email', 'maxlength="100" autocomplete="email"'); campoAdmin('contrasena_inicial', 'Contraseña inicial', 'password', 'minlength="12" autocomplete="new-password" data-requisitos-contrasena'); ?>
          <p class="parque-nota">El identificador se genera automáticamente. El responsable recibirá su acceso por correo y deberá cambiar esta contraseña al entrar.</p>
          <div id="aviso-form-organizacion" class="aviso-formulario" role="status" tabindex="-1" hidden></div>
          <div class="parque-acciones"><button class="secundario" type="button" data-cerrar>Cancelar</button><button type="submit">Registrar organización</button></div>
        </form>
      </dialog>
      <?php endif; ?>
      <?php if ($vistaAdmin === 'llaveros'): ?>
      <dialog id="alta-llavero" aria-labelledby="titulo-alta-llavero">
        <div class="fila parque-fila"><h2 id="titulo-alta-llavero">Registrar llavero</h2><button class="parque-cerrar" type="button" data-cerrar aria-label="Cerrar">×</button></div>
        <form id="form-llavero" novalidate>
          <div class="admin-campo"><label for="admin-id_organizacion">Organización *</label><select id="admin-id_organizacion" name="id_organizacion" required></select><small id="error-id_organizacion" class="error-campo" data-error-campo="id_organizacion" hidden></small></div>
          <p id="cupo-organizacion" class="parque-nota"></p>
          <?php campoAdmin('id_llavero', 'Identificador único del llavero', 'text', 'maxlength="100"'); campoAdmin('identificador_ble', 'Identificador Bluetooth', 'text', 'maxlength="100"'); ?>
          <p class="parque-nota" role="note">El alta está pendiente de resolver una incompatibilidad del esquema: la tabla exige un parque, pero este registro solo vincula el llavero con la organización.</p>
          <div id="aviso-form-llavero" class="aviso-formulario" role="status" tabindex="-1" hidden></div>
          <div class="parque-acciones"><button class="secundario" type="button" data-cerrar>Cancelar</button><button type="submit">Registrar llavero</button></div>
        </form>
      </dialog>
      <?php endif; ?>
      <dialog id="detalle-admin" aria-labelledby="titulo-detalle"><h2 id="titulo-detalle"></h2><div id="contenido-detalle"></div><div class="parque-acciones"><button type="button" data-cerrar>Aceptar</button></div></dialog>
      <dialog id="exito-admin" aria-labelledby="titulo-exito"><div class="admin-confirmacion" aria-hidden="true">✓</div><h2 id="titulo-exito"></h2><p id="texto-exito"></p><button type="button" data-cerrar>Aceptar</button></dialog>
    </main>
  </div>
</body>
</html>
