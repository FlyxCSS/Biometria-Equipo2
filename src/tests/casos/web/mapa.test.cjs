/*
 * Nombre: mapa.test.cjs
 * Descripción: Prueba la mezcla de concentraciones y los niveles orientativos sin navegador.
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen De Oliveira; Soufiane Belfquih El Khalfi
 * Fecha: 07/12/2026
 * Aportación: Verificación matemática de cobertura, límites y clasificación de ausencias.
 */
const {test}=require('node:test');
const assert=require('node:assert/strict');
const {readFileSync}=require('node:fs');
const {runInNewContext}=require('node:vm');
const lib=runInNewContext(readFileSync('src/web/panel/compartido/mediciones/mediciones.js','utf8')+'\n({estimarMancha,nivelOzono,pesoZona,valoresDeZona,dibujarZonas})');
const p=[{x:0,y:0,valor:10},{x:40,y:0,valor:30}];
test('Interpolación fija: peso pleno hasta 50 m y nulo desde 100 m',()=>{
    assert.equal(lib.pesoZona(0),1);assert.equal(lib.pesoZona(50),1);
    assert.equal(lib.pesoZona(75),.5);assert.equal(lib.pesoZona(100),0);assert.equal(lib.pesoZona(500),0);
});
test('Las zonas calculan valores intermedios sin aumentar la concentración por densidad',()=>{
    assert.equal(lib.estimarMancha(20,0,p).valor,20);
    assert.equal(lib.estimarMancha(0,0,p.map(p=>({...p,valor:0}))).valor,0);
    assert.equal(lib.estimarMancha(0,0,Array(30).fill({x:0,y:0,valor:10})).valor,10);
});
test('Sin lecturas a menos de 100 m no se inventa valor; el factor de latitud pasa a metros reales',()=>{
    assert.equal(lib.estimarMancha(1000,0,p),null);
    assert.equal(lib.estimarMancha(0,0,[]),null);
    assert.equal(lib.estimarMancha(140,0,p.slice(0,1)),null);
    assert.ok(lib.estimarMancha(120,0,p.slice(0,1),.75));
    assert.ok(lib.estimarMancha(80,0,p.slice(0,1)).opacidad<lib.estimarMancha(10,0,p.slice(0,1)).opacidad);
});
test('Zonas lejanas no se mezclan aunque el mapa esté alejado',()=>{
    const zonas=lib.valoresDeZona([{x:0,y:0,lat:0,valor:20},{x:5000,y:0,lat:0,valor:100}]);
    assert.equal(zonas[0].local,20);assert.equal(zonas[1].local,100);
    const pintados=[];const ctx={set fillStyle(v){this.c=v;},set globalAlpha(v){},fillRect(x,y){pintados.push(this.c);}};
    // Lienzo muy alejado: 5 km caben en 10 píxeles, el radio mínimo es de 2 píxeles.
    lib.dibujarZonas(ctx,12,3,zonas,z=>[1+z.x/500,1.5],0.002,2,v=>String(v));
    assert.ok(pintados.includes('20')&&pintados.includes('100'));
    assert.ok(pintados.every(v=>v==='20'||v==='100'));
});
test('Nivel distingue ausencia, cero y umbrales',()=>{
    assert.equal(lib.nivelOzono(null),'sin datos');assert.equal(lib.nivelOzono(0),'buena');
    assert.equal(lib.nivelOzono(45),'moderada');assert.equal(lib.nivelOzono(75),'mala');
});
