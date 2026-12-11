/*
 * Nombre: visor-3d.js
 * Descripción: Visor WebGL del llavero SENDA (modelo .glb exportado del diseño REV07) para la web pública.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 10/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Muestra la carcasa en 3D sin bibliotecas externas (la CSP solo admite scripts propios): giro automático,
 *             arrastre para orbitar y animación de la tapa deslizante. Si no hay WebGL se queda la imagen de respaldo.
 */
'use strict';

/* ---------- Álgebra mínima (matrices 4×4 en columnas, como WebGL y glTF) ---------- */
const M4 = {
    identidad: /** Entrada: ninguna. Salida: Matriz 4×4. Descripción: Construye la transformación identidad para el visor WebGL. */ () => [1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1],
    /** --------------------
     * Diseño lógico: a, b --> multiplicar() --> Matriz 4×4 de transformación.
     * Entrada: a, b.
     * Salida: Matriz 4×4 de transformación.
     * Descripción: Devuelve r calculado a partir del estado y parámetros actuales.
     * -------------------- */
    multiplicar(a, b) {
        const r = new Array(16);
        for (let c = 0; c < 4; c++) for (let f = 0; f < 4; f++) {
            r[c * 4 + f] = a[f] * b[c * 4] + a[4 + f] * b[c * 4 + 1] + a[8 + f] * b[c * 4 + 2] + a[12 + f] * b[c * 4 + 3];
        }
        return r;
    },
    /** --------------------
     * Diseño lógico: fov, aspecto, cerca, lejos --> perspectiva() --> Matriz 4×4 de transformación.
     * Entrada: fov, aspecto, cerca, lejos.
     * Salida: Matriz 4×4 de transformación.
     * Descripción: Devuelve [f / aspecto, 0, 0, 0, 0, f, 0, 0, 0, 0, (cerca + lejos) * i, -1, 0, 0, 2 * cerca * lejos * i, 0] calculado a partir del estado y parámetros actuales.
     * -------------------- */
    perspectiva(fov, aspecto, cerca, lejos) {
        const f = 1 / Math.tan(fov / 2), i = 1 / (cerca - lejos);
        return [f / aspecto, 0, 0, 0, 0, f, 0, 0, 0, 0, (cerca + lejos) * i, -1, 0, 0, 2 * cerca * lejos * i, 0];
    },
    /** --------------------
     * Diseño lógico: ojo, centro --> mirar() --> Matriz 4×4 de transformación.
     * Entrada: ojo, centro.
     * Salida: Matriz 4×4 de transformación.
     * Descripción: Calcula la matriz de vista desde el ojo hacia el objetivo con el vector vertical recibido.
     * -------------------- */
    mirar(ojo, centro) {
        const resta = /** Entrada: dos vectores. Salida: Vector. Descripción: Resta las componentes de dos vectores del visor. */ (a, b) => [a[0] - b[0], a[1] - b[1], a[2] - b[2]];
        const norm = /** Entrada: vector. Salida: Vector. Descripción: Normaliza el vector usando su longitud euclídea. */ v => { const l = Math.hypot(...v) || 1; return v.map(x => x / l); };
        const cruz = /** Entrada: dos vectores. Salida: Vector. Descripción: Calcula el producto vectorial para orientar la cámara. */ (a, b) => [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]];
        const z = norm(resta(ojo, centro)), x = norm(cruz([0, 1, 0], z)), y = cruz(z, x);
        const punto = /** Entrada: dos vectores. Salida: R. Descripción: Calcula el producto escalar para la matriz de vista. */ (a, b) => a[0] * b[0] + a[1] * b[1] + a[2] * b[2];
        return [x[0], y[0], z[0], 0, x[1], y[1], z[1], 0, x[2], y[2], z[2], 0, -punto(x, ojo), -punto(y, ojo), -punto(z, ojo), 1];
    },
    /** --------------------
     * Diseño lógico: t = [0, 0, 0], q = [0, 0, 0, 1], s = [1, 1, 1] --> trs() --> Matriz 4×4 de transformación.
     * Entrada: t = [0, 0, 0], q = [0, 0, 0, 1], s = [1, 1, 1].
     * Salida: Matriz 4×4 de transformación.
     * Descripción: Devuelve [ calculado a partir del estado y parámetros actuales.
     * -------------------- */
    trs(t = [0, 0, 0], q = [0, 0, 0, 1], s = [1, 1, 1]) {
        const [x, y, z, w] = q;
        return [
            (1 - 2 * (y * y + z * z)) * s[0], 2 * (x * y + z * w) * s[0], 2 * (x * z - y * w) * s[0], 0,
            2 * (x * y - z * w) * s[1], (1 - 2 * (x * x + z * z)) * s[1], 2 * (y * z + x * w) * s[1], 0,
            2 * (x * z + y * w) * s[2], 2 * (y * z - x * w) * s[2], (1 - 2 * (x * x + y * y)) * s[2], 0,
            t[0], t[1], t[2], 1];
    },
    traslacion: /** Entrada: vector de desplazamiento. Salida: Matriz 4×4. Descripción: Construye la matriz de traslación del modelo. */ (x, y, z) => [1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, x, y, z, 1],
};

const SOMBREADOR_VERTICES = `
attribute vec3 aPosicion; attribute vec3 aNormal;
uniform mat4 uModelo, uVista, uProyeccion;
varying vec3 vNormal, vPosicion;
void main() {
  vec4 mundo = uModelo * vec4(aPosicion, 1.0);
  vPosicion = mundo.xyz;
  vNormal = normalize(mat3(uModelo) * aNormal);
  gl_Position = uProyeccion * uVista * mundo;
}`;
const SOMBREADOR_FRAGMENTOS = `
precision mediump float;
varying vec3 vNormal, vPosicion;
uniform vec3 uColor, uOjo; uniform float uRugosidad;
void main() {
  vec3 n = normalize(vNormal);
  vec3 v = normalize(uOjo - vPosicion);
  if (dot(n, v) < 0.0) n = -n;
  vec3 luzPrincipal = normalize(vec3(0.55, 0.9, 0.65));
  vec3 luzRelleno = normalize(vec3(-0.7, 0.35, -0.4));
  float cielo = 0.5 + 0.5 * n.y;
  vec3 ambiente = mix(vec3(0.20, 0.23, 0.22), vec3(0.62, 0.70, 0.68), cielo);
  float difusa = max(dot(n, luzPrincipal), 0.0) * 0.85 + max(dot(n, luzRelleno), 0.0) * 0.30;
  vec3 h = normalize(luzPrincipal + v);
  float brillo = pow(max(dot(n, h), 0.0), mix(90.0, 12.0, uRugosidad)) * (1.0 - uRugosidad) * 0.55;
  float borde = pow(1.0 - max(dot(n, v), 0.0), 3.0) * 0.35;
  vec3 color = uColor * (ambiente + difusa) + vec3(brillo) + vec3(0.72, 0.95, 0.83) * borde;
  gl_FragColor = vec4(pow(color, vec3(1.0 / 2.2)), 1.0);
}`;

/** --------------------
 * Diseño lógico: datos --> leerGlb() --> Diseño lógico: datos: ArrayBuffer --> leerGlb() --> {json, binario}.
 * Entrada: datos.
 * Salida: Diseño lógico: datos: ArrayBuffer --> leerGlb() --> {json, binario}.
 * Descripción: Separa los bloques JSON y binario de un archivo glTF binario (.glb, versión 2).
 * -------------------- */
function leerGlb(datos) {
    const vista = new DataView(datos);
    if (vista.getUint32(0, true) !== 0x46546C67) throw new Error('No es un archivo .glb');
    let desplazamiento = 12, json = null, binario = null;
    while (desplazamiento < datos.byteLength) {
        const longitud = vista.getUint32(desplazamiento, true), tipo = vista.getUint32(desplazamiento + 4, true);
        const trozo = datos.slice(desplazamiento + 8, desplazamiento + 8 + longitud);
        if (tipo === 0x4E4F534A) json = JSON.parse(new TextDecoder().decode(trozo));
        if (tipo === 0x004E4942) binario = trozo;
        desplazamiento += 8 + longitud;
    }
    return { json, binario };
}

/** --------------------
 * Diseño lógico: gltf, binario, indice --> accesor() --> Diseño lógico: gltf, binario, índice: N --> accesor() --> TypedArray.
 * Entrada: gltf, binario, indice.
 * Salida: Diseño lógico: gltf, binario, índice: N --> accesor() --> TypedArray.
 * Descripción: Devuelve los datos de un accesor glTF (posiciones, normales o índices).
 * -------------------- */
function accesor(gltf, binario, indice) {
    const a = gltf.accessors[indice], vista = gltf.bufferViews[a.bufferView];
    const componentes = { SCALAR: 1, VEC2: 2, VEC3: 3, VEC4: 4 }[a.type];
    const Tipo = { 5121: Uint8Array, 5123: Uint16Array, 5125: Uint32Array, 5126: Float32Array }[a.componentType];
    return new Tipo(binario, (vista.byteOffset || 0) + (a.byteOffset || 0), a.count * componentes);
}

class VisorLlavero {
    /** --------------------
     * Diseño lógico: contenedor --> constructor() --> Ninguna (sin valor de retorno).
     * Entrada: contenedor.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Inicializa contenedor, lienzo, reducido, giro, inclinacion, velocidad, tapa, tapaObjetivo, visible, piezas, distancia con las dependencias y valores recibidos.
     * -------------------- */
    constructor(contenedor) {
        this.contenedor = contenedor;
        this.lienzo = document.createElement('canvas');
        this.lienzo.setAttribute('aria-hidden', 'true');
        this.reducido = matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.giro = -0.6; this.inclinacion = 0.52; this.velocidad = this.reducido ? 0 : 0.0045;
        this.tapa = 0; this.tapaObjetivo = 0; this.visible = true; this.piezas = [];
        this.distancia = Number(contenedor.dataset.distancia || 1);
    }

    /** --------------------
     * Diseño lógico: ninguna --> iniciar() --> Promesa sin valor de retorno.
     * Entrada: ninguna.
     * Salida: Promesa sin valor de retorno.
     * Descripción: Obtiene WebGL, descarga el modelo GLB y prepara programa, escena y primer fotograma.
     * -------------------- */
    async iniciar() {
        const gl = this.lienzo.getContext('webgl', { antialias: true, alpha: true, premultipliedAlpha: true });
        if (!gl) throw new Error('WebGL no disponible');
        this.gl = gl;
        const respuesta = await fetch((document.documentElement.dataset.basePath || '') + this.contenedor.dataset.modelo);
        if (!respuesta.ok) throw new Error('No se pudo cargar el modelo');
        const { json, binario } = leerGlb(await respuesta.arrayBuffer());
        this.programa = this.compilar();
        this.cargarEscena(json, binario);
        this.contenedor.prepend(this.lienzo);
        this.contenedor.classList.add('visor-listo');
        this.instalarEventos();
        this.redimensionar();
        requestAnimationFrame(t => this.dibujar(t));
    }

    /** --------------------
     * Diseño lógico: ninguna --> compilar() --> WebGLProgram enlazado; lanza error si falla un shader o el enlace.
     * Entrada: ninguna.
     * Salida: WebGLProgram enlazado; lanza error si falla un shader o el enlace.
     * Descripción: Devuelve programa calculado a partir del estado y parámetros actuales.
     * -------------------- */
    compilar() {
        const gl = this.gl, programa = gl.createProgram();
        for (const [tipo, fuente] of [[gl.VERTEX_SHADER, SOMBREADOR_VERTICES], [gl.FRAGMENT_SHADER, SOMBREADOR_FRAGMENTOS]]) {
            const s = gl.createShader(tipo);
            gl.shaderSource(s, fuente); gl.compileShader(s);
            if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(s));
            gl.attachShader(programa, s);
        }
        gl.linkProgram(programa);
        if (!gl.getProgramParameter(programa, gl.LINK_STATUS)) throw new Error(gl.getProgramInfoLog(programa));
        this.ubicaciones = {};
        for (const n of ['uModelo', 'uVista', 'uProyeccion', 'uColor', 'uOjo', 'uRugosidad']) this.ubicaciones[n] = gl.getUniformLocation(programa, n);
        this.aPosicion = gl.getAttribLocation(programa, 'aPosicion');
        this.aNormal = gl.getAttribLocation(programa, 'aNormal');
        return programa;
    }

    /** --------------------
     * Diseño lógico: gltf, binario --> cargarEscena() --> Ninguna (sin valor de retorno).
     * Entrada: gltf, binario.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Crea los búferes de cada primitiva y calcula el centro y el radio del conjunto.
     * -------------------- */
    cargarEscena(gltf, binario) {
        const gl = this.gl, minimo = [Infinity, Infinity, Infinity], maximo = [-Infinity, -Infinity, -Infinity];
        if (!gl.getExtension('OES_element_index_uint')) console.warn('Sin índices de 32 bits');
        const recorrer = /** Entrada: nodo, transformación. Salida: Ninguna. Descripción: Recorre la jerarquía GLB acumulando transformaciones y mallas. */ (indiceNodo, padre) => {
            const nodo = gltf.nodes[indiceNodo];
            const matriz = M4.multiplicar(padre, nodo.matrix || M4.trs(nodo.translation, nodo.rotation, nodo.scale));
            if (nodo.mesh !== undefined) for (const p of gltf.meshes[nodo.mesh].primitives) {
                const posiciones = accesor(gltf, binario, p.attributes.POSITION);
                const normales = accesor(gltf, binario, p.attributes.NORMAL);
                const indices = accesor(gltf, binario, p.indices);
                const a = gltf.accessors[p.attributes.POSITION];
                for (let esquina = 0; esquina < 8; esquina++) {
                    const v = [0, 1, 2].map(e => (esquina >> e) & 1 ? a.max[e] : a.min[e]);
                    for (let e = 0; e < 3; e++) {
                        const w = matriz[e] * v[0] + matriz[4 + e] * v[1] + matriz[8 + e] * v[2] + matriz[12 + e];
                        minimo[e] = Math.min(minimo[e], w); maximo[e] = Math.max(maximo[e], w);
                    }
                }
                const material = gltf.materials?.[p.material]?.pbrMetallicRoughness || {};
                const pieza = { nombre: nodo.name || '', matriz, color: (material.baseColorFactor || [0.6, 0.6, 0.6]).slice(0, 3),
                    rugosidad: material.roughnessFactor ?? 0.5, cantidad: indices.length,
                    tipoIndice: indices instanceof Uint32Array ? gl.UNSIGNED_INT : indices instanceof Uint16Array ? gl.UNSIGNED_SHORT : gl.UNSIGNED_BYTE };
                pieza.posiciones = this.bufer(gl.ARRAY_BUFFER, posiciones);
                pieza.normales = this.bufer(gl.ARRAY_BUFFER, normales);
                pieza.indices = this.bufer(gl.ELEMENT_ARRAY_BUFFER, indices);
                this.piezas.push(pieza);
            }
            (nodo.children || []).forEach(h => recorrer(h, matriz));
        };
        gltf.scenes[gltf.scene || 0].nodes.forEach(n => recorrer(n, M4.identidad()));
        this.centro = minimo.map((v, i) => (v + maximo[i]) / 2);
        this.radio = Math.hypot(maximo[0] - minimo[0], maximo[1] - minimo[1], maximo[2] - minimo[2]) / 2;
        this.largo = maximo[0] - minimo[0];
    }

    /** --------------------
     * Diseño lógico: tipo, datos --> bufer() --> WebGLBuffer con los datos cargados.
     * Entrada: tipo, datos.
     * Salida: WebGLBuffer con los datos cargados.
     * Descripción: Devuelve b calculado a partir del estado y parámetros actuales.
     * -------------------- */
    bufer(tipo, datos) {
        const b = this.gl.createBuffer();
        this.gl.bindBuffer(tipo, b); this.gl.bufferData(tipo, datos, this.gl.STATIC_DRAW);
        return b;
    }

    /** --------------------
     * Diseño lógico: ninguna --> instalarEventos() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Conecta gestos de puntero y rueda para girar y ampliar el modelo con límites.
     * -------------------- */
    instalarEventos() {
        let arrastre = null;
        this.lienzo.addEventListener('pointerdown', e => {
            arrastre = { x: e.clientX, y: e.clientY, giro: this.giro, inclinacion: this.inclinacion };
            this.lienzo.setPointerCapture(e.pointerId);
            this.contenedor.classList.add('arrastrando');
        });
        this.lienzo.addEventListener('pointermove', e => {
            if (!arrastre) return;
            this.giro = arrastre.giro + (e.clientX - arrastre.x) * 0.01;
            this.inclinacion = Math.max(-0.2, Math.min(1.35, arrastre.inclinacion + (e.clientY - arrastre.y) * 0.008));
        });
        const soltar = /** Entrada: evento de puntero. Salida: Ninguna. Descripción: Finaliza el gesto y libera el estado de arrastre del visor. */ () => { arrastre = null; this.contenedor.classList.remove('arrastrando'); };
        this.lienzo.addEventListener('pointerup', soltar);
        this.lienzo.addEventListener('pointercancel', soltar);
        new ResizeObserver(() => this.redimensionar()).observe(this.contenedor);
        new IntersectionObserver(([e]) => {
            const antes = this.visible;
            this.visible = e.isIntersecting;
            if (this.visible && !antes) requestAnimationFrame(t => this.dibujar(t));
        }).observe(this.contenedor);
    }

    /** --------------------
     * Diseño lógico: ninguna --> redimensionar() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Ajusta el búfer del lienzo a su tamaño CSS y a la densidad de píxeles limitada.
     * -------------------- */
    redimensionar() {
        const r = this.contenedor.getBoundingClientRect(), dpr = Math.min(devicePixelRatio || 1, 2);
        this.lienzo.width = Math.max(1, Math.round(r.width * dpr));
        this.lienzo.height = Math.max(1, Math.round(r.height * dpr));
    }

    /** --------------------
     * Diseño lógico: abrir = this.tapaObjetivo === 0 --> alternarTapa() --> Valor devuelto: abrir.
     * Entrada: abrir = this.tapaObjetivo === 0.
     * Salida: Valor devuelto: abrir.
     * Descripción: Abre o cierra la tapa deslizante (la tapa sale por el lado contrario a la anilla).
     * -------------------- */
    alternarTapa(abrir = this.tapaObjetivo === 0) {
        this.tapaObjetivo = abrir ? 1 : 0;
        if (this.reducido) this.tapa = this.tapaObjetivo;
        return abrir;
    }

    /** --------------------
     * Diseño lógico: tiempo --> dibujar() --> Ninguna (sin valor de retorno).
     * Entrada: tiempo.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Actualiza cámara y transformaciones, limpia WebGL y representa las mallas del modelo.
     * -------------------- */
    dibujar(tiempo) {
        if (!this.visible) return;
        const gl = this.gl;
        const ultimo = this.ultimo ?? tiempo;
        const dt = Math.min(50, tiempo - ultimo);
        this.ultimo = tiempo;
        this.giro += this.velocidad * dt / 16;
        this.tapa += (this.tapaObjetivo - this.tapa) * Math.min(1, dt / 220);
        gl.viewport(0, 0, this.lienzo.width, this.lienzo.height);
        gl.clearColor(0, 0, 0, 0);
        gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
        gl.enable(gl.DEPTH_TEST);
        gl.useProgram(this.programa);
        // Distancia para que la esfera envolvente quepa en el lado más estrecho; data-distancia la ajusta.
        const fov = 0.62, aspecto = this.lienzo.width / this.lienzo.height;
        const fovEstrecho = aspecto < 1 ? 2 * Math.atan(Math.tan(fov / 2) * aspecto) : fov;
        const d = this.radio / Math.sin(fovEstrecho / 2) * this.distancia, c = this.centro;
        const ojo = [c[0] + d * Math.cos(this.inclinacion) * Math.sin(this.giro), c[1] + d * Math.sin(this.inclinacion),
            c[2] + d * Math.cos(this.inclinacion) * Math.cos(this.giro)];
        const u = this.ubicaciones;
        gl.uniformMatrix4fv(u.uVista, false, M4.mirar(ojo, c));
        gl.uniformMatrix4fv(u.uProyeccion, false, M4.perspectiva(fov, aspecto, d * 0.05, d * 4));
        gl.uniform3fv(u.uOjo, ojo);
        const salida = -this.largo * 0.5 * (1 - Math.pow(1 - this.tapa, 3));
        for (const p of this.piezas) {
            const desplazar = p.nombre.startsWith('Tapa');
            const modelo = desplazar ? M4.multiplicar(M4.traslacion(salida, 0, 0), p.matriz) : p.matriz;
            gl.uniformMatrix4fv(u.uModelo, false, modelo);
            gl.uniform3fv(u.uColor, p.color);
            gl.uniform1f(u.uRugosidad, p.rugosidad);
            gl.bindBuffer(gl.ARRAY_BUFFER, p.posiciones);
            gl.enableVertexAttribArray(this.aPosicion);
            gl.vertexAttribPointer(this.aPosicion, 3, gl.FLOAT, false, 0, 0);
            gl.bindBuffer(gl.ARRAY_BUFFER, p.normales);
            gl.enableVertexAttribArray(this.aNormal);
            gl.vertexAttribPointer(this.aNormal, 3, gl.FLOAT, false, 0, 0);
            gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, p.indices);
            gl.drawElements(gl.TRIANGLES, p.cantidad, p.tipoIndice, 0);
        }
        requestAnimationFrame(t => this.dibujar(t));
    }
}

/* Monta un visor en cada contenedor [data-modelo]; los botones [data-tapa] abren y cierran la tapa. */
document.querySelectorAll('[data-modelo]').forEach(contenedor => {
    const visor = new VisorLlavero(contenedor);
    visor.iniciar().then(() => {
        document.querySelectorAll(`[data-tapa="${contenedor.id}"]`).forEach(boton => {
            boton.hidden = false;
            boton.addEventListener('click', () => {
                const abierta = visor.alternarTapa();
                boton.setAttribute('aria-pressed', String(abierta));
                boton.querySelector('span').textContent = abierta ? 'Cerrar la tapa' : 'Abrir la tapa';
            });
        });
    }).catch(error => {
        contenedor.classList.add('visor-sin-3d');
        console.warn('Visor 3D desactivado:', error.message);
    });
});
