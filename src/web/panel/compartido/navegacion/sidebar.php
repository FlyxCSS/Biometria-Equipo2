<?php
/*
 * Nombre: sidebar.php
 * Descripción: Compone el menú por rol y la identificación de la cuenta sin recargar la sección activa.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Composición del menú de cada rol y de la identificación y cierre de sesión de su cuenta.
 */

$iconosSidebar = ['inicio' => '<path d="m3 10 9-7 9 7v11h-7v-7h-4v7H3z"/>', 'organizaciones' => '<path d="M4 21V5h11v16M15 10h5v11M8 9h3M8 13h3M8 17h3"/>', 'parques' => '<path d="m3 20 7-13 5 8 3-5 4 10zM15 4h.01"/>', 'mapa' => '<path d="M4 20V10m6 10V4m6 16v-7m6 7H2"/>', 'historial' => '<path d="m3 17 4-9 5 9 5-12 4 9"/><circle cx="3" cy="17" r="2"/><circle cx="21" cy="14" r="2"/>', 'trabajadores' => '<circle cx="9" cy="8" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3m2-16a3 3 0 0 1 0 6m2 3a5 5 0 0 1 2 4v3"/>', 'llaveros' => '<circle cx="15" cy="8" r="5"/><path d="m11 12-8 8h5v-3h3v-3"/>', 'soporte' => '<path d="M4 4h16v13H9l-5 4zM8 8h8M8 12h5"/>', 'suscripcion' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>', 'suscripciones' => '<path d="M6 2h9l5 5v15H6zM14 2v6h6M9 13h8M9 17h5"/>'];
?>
<aside class="parque-sidebar">
  <a class="parque-marca" href="<?= $enlacePanel ?>"><img src="/assets/texto-senda-blanco.svg" alt="SENDA" width="155" height="30"></a>
  <nav id="navegacion-privada" aria-label="Navegación del panel">
  <?php foreach($menuSidebar as $seccion=>[$etiqueta,$destino]): $actual=$seccion===$seccionSidebar; ?>
    <a <?= $actual ? 'role="link" aria-current="page" aria-disabled="true" tabindex="-1"' : 'href="'.htmlspecialchars($destino,ENT_QUOTES,'UTF-8').'"' ?>>
      <svg viewBox="0 0 24 24" aria-hidden="true"><?= $iconosSidebar[$seccion] ?? $iconosSidebar['trabajadores'] ?></svg>
      <span><?= htmlspecialchars($etiqueta,ENT_QUOTES,'UTF-8') ?></span>
    </a>
  <?php endforeach; ?>
  </nav>
  <div class="sidebar-pie">
    <div class="parque-cuenta"><img src="/assets/usuario.svg" alt="" width="32" height="40"><div><strong id="nombre-cuenta">Mi cuenta</strong><small><?= htmlspecialchars($rolSidebar,ENT_QUOTES,'UTF-8') ?></small></div></div>
    <button id="cambiar-contrasena" class="cambiar-contrasena" type="button">Cambiar contraseña</button>
    <button id="salir" class="cerrar-sesion" type="button">Cerrar sesión</button>
  </div>
</aside>
