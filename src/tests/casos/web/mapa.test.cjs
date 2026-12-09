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
const lib=runInNewContext(readFileSync('src/web/panel/compartido/mediciones/mediciones.js','utf8')+'\n({estimarMancha,nivelOzono})');
const p=[{x:0,y:0,valor:10},{x:100,y:0,valor:30}];
test('Las manchas calculan valores intermedios sin aumentar la concentración por densidad',()=>{
    assert.equal(lib.estimarMancha(50,0,p,100).valor,20);
    assert.equal(lib.estimarMancha(0,0,p.map(p=>({...p,valor:0})),100).valor,0);
    assert.equal(lib.estimarMancha(0,0,Array(30).fill({x:0,y:0,valor:10}),100).valor,10);
});
test('Halo visible con una muestra; sin cobertura lejana no inventa valores',()=>{
    assert.ok(lib.estimarMancha(0,0,p.slice(0,1),100).opacidad>.5);
    assert.equal(lib.estimarMancha(1000,0,p,100),null);
    assert.equal(lib.estimarMancha(0,0,[],100),null);
    assert.ok(lib.estimarMancha(200,0,p,100).opacidad<lib.estimarMancha(50,0,p,100).opacidad);
});
test('Nivel distingue ausencia, cero y umbrales',()=>{
    assert.equal(lib.nivelOzono(null),'sin datos');assert.equal(lib.nivelOzono(0),'buena');
    assert.equal(lib.nivelOzono(45),'moderada');assert.equal(lib.nivelOzono(75),'mala');
});
