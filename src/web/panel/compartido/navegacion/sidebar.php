<?php
/** Menú compartido. La página proporciona las rutas del rol y la sección activa. */
$iconosSidebar = [
    'inicio' => '<path d="m3 10 9-7 9 7v9a2 2 0 0 1-2 2h-4v-7H9v7H5a2 2 0 0 1-2-2z"/>',
    'mapa' => '<path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15M15 6v15"/>',
    'historial' => '<path d="M3 11a9 9 0 1 1 2 7M3 4v7h7m2-4v5l3 2"/>',
    'trabajadores' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2m1-15a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 4v2"/>',
    'llaveros' => '<path d="M14 3a6 6 0 0 0-5.8 7.5L3 16v5h5v-3h3v-3l1-1a6 6 0 1 0 2-11z"/><circle cx="16" cy="8" r="1"/>',
    'organizaciones' => '<path d="M3 21V7l9-4 9 4v14M8 10h2m4 0h2M8 14h2m4 0h2M9 21v-4h6v4"/>',
    'soporte' => '<path d="M4 5h16v11H8l-4 4zM8 9h8m-8 3h5"/>',
];
?>
<aside class="parque-sidebar">
  <a class="parque-marca" href="<?= $enlacePanel ?>">SENDA</a>
  <p><?= htmlspecialchars($rolSidebar, ENT_QUOTES, 'UTF-8') ?></p>
  <nav id="navegacion-privada" aria-label="Navegación del panel">
    <?php foreach ($menuSidebar as $seccion => [$etiqueta, $destino]): ?>
    <a href="<?= $destino ?>"<?= $seccion === $seccionSidebar ? ' aria-current="page"' : '' ?>>
      <svg viewBox="0 0 24 24" aria-hidden="true"><?= $iconosSidebar[$seccion] ?? '' ?></svg>
      <?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?>
    </a>
    <?php endforeach; ?>
  </nav>
  <details class="parque-cuenta">
    <summary><strong id="nombre-cuenta">Mi cuenta</strong><small><?= htmlspecialchars($rolSidebar, ENT_QUOTES, 'UTF-8') ?></small></summary>
    <a href="<?= $enlacePanel === '/panel/admin' ? $enlacePanel . '#soporte' : $enlacePanel . '/soporte' ?>">Soporte técnico</a>
    <button id="salir" class="secundario" type="button">Cerrar sesión</button>
  </details>
</aside>
