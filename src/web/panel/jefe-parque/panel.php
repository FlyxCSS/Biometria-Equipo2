<?php
/*
 * Nombre: panel.php
 * Descripción: Compone las pantallas del jefe de parque y sus herramientas de gestión.
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen De Oliveira; Soufiane Belfquih El Khalfi
 * Fecha: 07/12/2026
 * Aportación: Integración del componente ambiental compartido conservando trabajadores y llaveros.
 */
$enlacePanel = '/panel/jefe-parque';
$rolSidebar = 'Jefe de parque';
$menuSidebar = [
    'inicio' => ['Inicio', $enlacePanel],
    'mapa' => ['Estadísticas', "$enlacePanel/estadisticas"],
    'historial' => ['Rutas', "$enlacePanel/rutas"],
    'trabajadores' => ['Trabajadores', "$enlacePanel/trabajadores"],
    'llaveros' => ['Llaveros', "$enlacePanel/llaveros"],
    'soporte'=>['Consultas',"$enlacePanel/soporte"],
];
$seccionSidebar = $vistaParque === 'actividad' ? 'llaveros' : ($vistaParque==='rutas'?'historial':$vistaParque);
$tituloParque = [
    'inicio' => 'Panel del parque', 'mapa' => 'Estadísticas', 'rutas'=>'Rutas', 'historial' => 'Historial de mediciones',
    'trabajadores' => 'Trabajadores', 'llaveros' => 'Llaveros', 'actividad' => 'Llaveros', 'soporte' => 'Consultas',
][$vistaParque];
$metricasParque = [
    'inicio' => [['ozono', 'Última medición de O₃'], ['asignacion', 'Llaveros asignados'], ['trabajadores', 'Trabajadores']],
    'trabajadores' => [['trabajadores', 'Trabajadores'], ['cuentas', 'Cuentas activas'], ['asignacion', 'Llaveros asignados']],
    'llaveros' => [['inventario', 'Llaveros del parque'], ['asignados', 'Asignados'], ['disponibles', 'Disponibles']],
    'actividad' => [['recientes', 'Con mediciones'], ['inactivos', 'Inactivos'], ['sin-mediciones', 'Sin mediciones']],
][$vistaParque] ?? [];
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SENDA · <?= $tituloParque ?></title>
  <link rel="icon" href="/assets/favicon-senda.ico?v=20261211" sizes="any">
  <link rel="icon" href="/assets/favicon-senda.svg?v=20261211" type="image/svg+xml">
  <link rel="apple-touch-icon" href="/assets/apple-touch-icon-senda.png?v=20261211">
  <link rel="stylesheet" href="/panel/compartido/estilos.css?v=20261211-3">
  <link rel="stylesheet" href="/panel/jefe-parque/panel.css?v=20261210-6">
  <?php if (in_array($vistaParque, ['inicio', 'mapa', 'rutas'], true)): ?>
  <link rel="stylesheet" href="/vendor/leaflet/leaflet.css">
  <link rel="stylesheet" href="/panel/compartido/mediciones/mapa.css?v=20261210-6">
  <script src="/vendor/leaflet/leaflet.js" defer></script>
  <?php endif; ?>
  <script src="/js/LogicaFake.js?v=20261210-6" defer></script>
  <script src="/panel/compartido/comun.js?v=20261210-6" defer></script>
  <script src="/panel/compartido/navegacion/sesion.js?v=20261211-4" defer></script>
  <script src="/panel/compartido/mediciones/mediciones.js?v=20261210-6" defer></script>
  <script src="/panel/compartido/soporte/soporte.js?v=20261211-3" defer></script>
  <script src="/panel/compartido/asistente/asistente.js?v=20261210-6" defer></script>
  <script src="/panel/jefe-parque/mediciones/mediciones.js?v=20261210-6" defer></script>
  <script src="/panel/jefe-parque/trabajadores/trabajadores.js?v=20261210-6" defer></script>
  <script src="/panel/jefe-parque/llaveros/llaveros.js?v=20261210-6" defer></script>
  <script src="/panel/jefe-parque/inicio.js?v=20261210-6" defer></script>
  <link rel="stylesheet" href="/panel/compartido/estructura.css?v=20261211-4">
<script src="/panel/compartido/estadisticas.js?v=20261210-6" defer></script><script src="/panel/compartido/exportaciones.js?v=20261210-6" defer></script><script src="/panel/jefe-parque/rutas/rutas.js?v=20261210-6" defer></script>
</head>
<body class="panel-abierto parque" data-vista="<?= $vistaParque ?>">
  <p id="cargando-parque" role="status">Comprobando la sesión…</p>
  <div id="panel-parque" class="parque-layout" hidden>
  <?php require dirname(__DIR__) . '/compartido/navegacion/sidebar.php'; ?>
  <main>
    <header class="parque-titulo">
      <div><h1 id="saludo"><?= $tituloParque ?></h1><p id="parque"></p></div>

    </header>
    <div id="mensaje" role="status" aria-live="polite" tabindex="-1" hidden></div>
    <?php if (in_array($vistaParque, ['llaveros', 'actividad'], true)): ?>
    <nav class="parque-pestanas" aria-label="Secciones de llaveros">
      <a class="parque-boton" href="/panel/jefe-parque/llaveros"<?= $vistaParque === 'llaveros' ? ' aria-current="page"' : '' ?>>Gestión de llaveros</a>
      <a class="parque-boton" href="/panel/jefe-parque/llaveros/actividad"<?= $vistaParque === 'actividad' ? ' aria-current="page"' : '' ?>>Estado y actividad</a>
    </nav>
    <?php endif; ?>
    <?php if ($vistaParque==='inicio'): ?>
  <div id="calidad-ozono" class="calidad-ozono" role="status" aria-live="polite">
    <strong class="titulo-calidad">Calidad del aire: <span data-nivel>Sin datos</span></strong><span data-valor></span>
    <input data-indicador type="range" min="0" max="120" step="any" value="0" disabled hidden aria-label="Nivel orientativo de ozono en ppb">
    <p data-periodo class="periodo-mapa"></p><details class="detalle-ambiental"><summary>Sobre los datos</summary>
    <small>Indicador orientativo de O₃: buena &lt;45, moderada 45–&lt;75, mala ≥75 ppb. No equivale al índice oficial de calidad del aire.</small></details>
  </div>
<?php endif; ?>
    <?php if ($vistaParque==='mapa'): ?><section id="seccion-estadisticas"></section><?php endif; ?>
    <?php if ($vistaParque==='rutas'): ?><section id="panel-rutas"></section><?php endif; ?>
    <?php if ($metricasParque): ?>
    <dl class="parque-metricas">
      <?php foreach ($metricasParque as [$clave, $etiqueta]): ?>
      <div class="tarjeta"><dt><?= $etiqueta ?></dt><dd id="metrica-<?= $clave ?>">—</dd><small id="nota-<?= $clave ?>"></small></div>
      <?php endforeach; ?>
    </dl>
    <?php endif; ?>

    <?php if ($vistaParque === 'historial'): ?>
    <section class="tarjeta">
      <?php if ($vistaParque === 'historial'): ?><h2>Filtrar mediciones</h2><?php endif; ?>
      <form id="form-historial" class="filtro-historial">
        <label>Desde<input id="historial-desde" name="desde" type="date"></label>
        <label>Hasta<input id="historial-hasta" name="hasta" type="date"></label>
        <label><?= $vistaParque === 'mapa' ? 'Medición' : 'Tipo' ?>
          <select id="historial-tipo" name="tipo">
            <?php if ($vistaParque === 'historial'): ?><option value="todos">Todos</option><?php endif; ?>
            <option value="O3">Ozono (O₃)</option><option value="TEMPERATURA">Temperatura</option>
          </select>
        </label>
        <button type="submit">Aplicar filtros</button><button id="limpiar-historial" class="secundario" type="button">Limpiar</button>
      </form>
    </section>
    <?php endif; ?>

    <?php if ($vistaParque === 'inicio'): ?><div class="parque-inicio-grid"><?php endif; ?>
    <?php if ($vistaParque === 'inicio'): ?>
    <section class="tarjeta">
      <div class="fila parque-fila">
        <h2 id="titulo-mapa"><?= $vistaParque === 'inicio' ? 'Mapa de calidad del aire' : 'Distribución de ozono' ?></h2>
        <?php if ($vistaParque === 'inicio'): ?><a class="parque-boton" href="/panel/jefe-parque/mapa">Ver mapa →</a>
        <?php else: ?>
          <div class="parque-pestanas">
            <button type="button" data-tipo-mapa="O3" aria-pressed="true">O₃</button>
            <button type="button" data-tipo-mapa="TEMPERATURA" aria-pressed="false">Temperatura</button>
          </div>
        <?php endif; ?>
      </div>
      <?php $calidadFuera=true;require dirname(__DIR__) . '/compartido/mediciones/mapa.php'; ?>
    </section>
    <?php endif; ?>
    <?php if ($vistaParque === 'inicio'): ?>
    <section class="tarjeta parque-recientes">
      <h2>Evolución del parque · media diaria de O₃ (ppb)</h2><div id="grafico-parque" class="panel-grafico"></div><p id="aviso-recientes" role="status"></p>

    </section>
    </div>
    <?php endif; ?>

    <?php if (in_array($vistaParque, ['inicio', 'llaveros', 'actividad'], true)): ?>
    <section class="tarjeta">
      <div class="fila parque-fila">
        <h2><?= ['inicio' => 'Estado de los llaveros', 'llaveros' => 'Llaveros del parque', 'actividad' => 'Actividad de los dispositivos'][$vistaParque] ?></h2>
        <?php if ($vistaParque === 'inicio'): ?><a class="parque-boton principal" href="/panel/jefe-parque/llaveros">Gestionar llaveros →</a>
        <?php elseif ($vistaParque === 'llaveros'): ?><input class="parque-buscar" id="buscar-llaveros" type="search" aria-label="Buscar llavero o trabajador" placeholder="Buscar llavero o trabajador">
        <?php else: ?><button id="abrir-umbral" class="secundario" type="button" data-abrir="dialogo-umbral">Umbral: 24 h</button>
        <?php endif; ?>
      </div>
      <div class="tabla-parque"><table aria-label="Llaveros del parque">
        <thead><tr><th scope="col">Identificador</th><th scope="col">Trabajador vinculado</th>
        <?php if ($vistaParque === 'actividad'): ?>
        <th scope="col">Última recepción</th><th scope="col">Último valor</th><th scope="col">Actividad</th>
        <?php else: ?>
        <th scope="col">Estado</th><th scope="col"><?= $vistaParque === 'inicio' ? 'Última medición' : 'Última actividad' ?></th>
        <?php if ($vistaParque === 'llaveros'): ?><th scope="col">Acción</th><?php endif; ?>
        <?php endif; ?>
        </tr></thead><tbody id="filas-sensores"></tbody>
      </table></div>
      <p id="aviso-sensores" role="status"></p>
      <?php if ($vistaParque !== 'inicio'): ?><button id="actualizar-sensores" class="secundario" type="button">Actualizar</button><?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($vistaParque === 'historial'): ?>
    <section class="tarjeta">
      <h2>Mediciones registradas</h2>
      <div class="tabla-parque"><table aria-label="Mediciones registradas">
        <thead><tr><th scope="col">Fecha y hora</th><th scope="col">Tipo</th><th scope="col">Valor</th><th scope="col">Llavero</th><th scope="col">Ubicación GPS</th><th scope="col">Acción</th></tr></thead>
        <tbody id="filas-historial"></tbody>
      </table></div>
      <p id="aviso-historial" role="status"></p>
      <div class="fila parque-fila"><p id="resumen-historial"></p>
        <nav id="paginas-historial" class="fila" aria-label="Páginas del historial" hidden>
          <button id="historial-anterior" class="secundario" type="button" aria-label="Página anterior">‹</button>
          <span id="historial-pagina"></span><button id="historial-siguiente" class="secundario" type="button" aria-label="Página siguiente">›</button>
        </nav>
      </div>
    </section>
    <?php endif; ?>

    <?php if ($vistaParque === 'trabajadores'): ?>
    <section class="tarjeta">
      <div class="fila parque-fila">
        <h2>Trabajadores del parque</h2>
        <div class="toolbar"><input class="parque-buscar" id="buscar-trabajadores" type="search" placeholder="Buscar por nombre o correo" aria-label="Buscar por nombre o correo"><button class="secundario" id="buscar-equipo" type="button" aria-label="Buscar trabajador">Buscar</button><button type="button" data-abrir="alta-trabajador">+ Crear usuario</button></div>
      </div>
      <div class="tabla-parque"><table aria-label="Trabajadores del parque">
        <thead><tr><th scope="col">Trabajador</th><th scope="col">Correo electrónico</th><th scope="col">Llavero</th><th scope="col">Estado</th><th scope="col">Acción</th></tr></thead>
        <tbody id="filas-trabajadores"></tbody>
      </table></div>
      <p id="aviso-trabajadores" role="status"></p>
    </section>
    <dialog id="alta-trabajador" aria-labelledby="titulo-alta">
      <div class="fila parque-fila"><h2 id="titulo-alta">Registrar trabajador</h2><button class="parque-cerrar" type="button" data-cerrar aria-label="Cerrar">×</button></div>
      <form id="form-alta">
        <label for="nombre-trabajador">Nombre y apellidos</label><input id="nombre-trabajador" name="nombre" maxlength="100" autocomplete="name" required>
        <label for="correo-trabajador">Correo electrónico</label><input id="correo-trabajador" name="correo" type="email" maxlength="100" autocomplete="email" required>
        <p class="parque-nota">Recibirá un enlace por correo para establecer su contraseña y entrar en la aplicación móvil.</p>
        <div id="aviso-form-alta" class="aviso-formulario" role="status" tabindex="-1" hidden></div>
        <div class="parque-acciones"><button class="secundario" type="button" data-cerrar>Cancelar</button><button type="submit">Registrar trabajador</button></div>
      </form>
    </dialog>
    <?php endif; ?>

    <?php if ($vistaParque === 'actividad'): ?>
    <dialog id="dialogo-umbral" aria-labelledby="titulo-umbral">
      <div class="fila parque-fila"><h2 id="titulo-umbral">Umbral de inactividad</h2><button class="parque-cerrar" type="button" data-cerrar aria-label="Cerrar">×</button></div>
      <form id="form-umbral">
        <label>Periodo sin recibir mediciones
          <select id="umbral-horas"><option value="12">12 horas</option><option value="24" selected>24 horas</option><option value="48">48 horas</option><option value="72">72 horas</option></select>
        </label>
        <p class="parque-nota">El umbral se guarda en este navegador para tu cuenta.</p>
        <div class="parque-acciones"><button class="secundario" type="button" data-cerrar>Cancelar</button><button type="submit">Guardar umbral</button></div>
      </form>
    </dialog>
    <?php endif; ?>

    <?php if ($vistaParque === 'soporte'): ?><section id="soporte"></section><?php endif; ?>
    <dialog id="detalle-parque" aria-labelledby="titulo-detalle">
      <div class="fila parque-fila"><h2 id="titulo-detalle"></h2><button class="parque-cerrar" type="button" data-cerrar aria-label="Cerrar">×</button></div>
      <div id="contenido-detalle"></div>
      <p id="aviso-detalle" class="aviso-formulario" role="status" hidden></p>
      <div class="parque-acciones"><button id="cancelar-detalle" class="secundario" type="button" data-cerrar>Cancelar</button><button id="confirmar-detalle" type="button">Aceptar</button></div>
    </dialog>
  </main>
  </div>
</body>
</html>
