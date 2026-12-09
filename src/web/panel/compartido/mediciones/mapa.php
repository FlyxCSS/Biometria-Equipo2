<?php
/*
 * Nombre: mapa.php
 * Descripción: Vista ambiental compartida: mapa, indicador de ozono, leyenda y estadísticas.
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen De Oliveira; Soufiane Belfquih El Khalfi
 * Fecha: 07/12/2026
 * Aportación: Componente PHP para incorporar el mapa en los paneles sin duplicar su presentación.
 */
?>
<div class="senda-ambiental">
<?php if(!($calidadFuera??false)): ?>
  <div id="calidad-ozono" class="calidad-ozono" role="status" aria-live="polite">
    <strong class="titulo-calidad">Calidad del aire: <span data-nivel>Sin datos</span></strong><span data-valor></span>
    <input data-indicador type="range" min="0" max="120" step="any" value="0" disabled hidden aria-label="Nivel orientativo de ozono en ppb">
    <p data-periodo class="periodo-mapa"></p><details class="detalle-ambiental"><summary>Sobre los datos</summary>
    <small>Indicador orientativo de O₃: buena &lt;45, moderada 45–&lt;75, mala ≥75 ppb. No equivale al índice oficial de calidad del aire.</small></details>
  </div>
<?php endif; ?>
  <div class="parque-mapa">
    <div id="mapa-historial" aria-label="Mediciones geolocalizadas e interpolación estimada" hidden></div>
    <div id="leyenda-mapa" class="parque-leyenda" hidden>
      <strong id="titulo-leyenda">Concentración de ozono · ppb</strong>
      <div class="parque-escala"></div><div id="valores-leyenda">0 · 45 · 75 · 120+</div>
    </div>
  </div>
  <p id="aviso-mapa-historial" role="status">Consultando mediciones…</p>
  <div id="estadisticas-mapa" class="estadisticas-mapa" aria-live="polite"></div>
</div>
