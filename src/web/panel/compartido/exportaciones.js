/*
 * Nombre: exportaciones.js
 * Descripción: Genera un libro Excel XLSX con datos visibles sin servicios externos ni fórmulas del usuario.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 04/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Avisos accesibles, formularios sin envíos dobles, contraseñas seguras y rutas con la base de Plesk.
 */
'use strict';

/** --------------------
 * Diseño lógico: filas,nombre --> descargarExcelPanel() --> descarga XLSX válida, con texto escapado y números tipados.
 * Entrada: filas,nombre.
 * Salida: descarga XLSX válida, con texto escapado y números tipados.
 * Descripción: Descarga XLSX válida, con texto escapado y números tipados.
 * -------------------- */
function descargarExcelPanel(filas,nombre) {
    const xml=/** Entrada: texto. Salida: Text. Descripción: Escapa caracteres reservados para escribir XML válido en el libro Excel. */ v=>String(v??'').replace(/[<>&"']/g,c=>({'<':'&lt;','>':'&gt;','&':'&amp;','"':'&quot;',"'":'&apos;'}[c])).replace(/[\x00-\x08\x0b\x0c\x0e-\x1f]/g,'');
    const celda=/** Entrada: valor, posición. Salida: Text XML. Descripción: Codifica una celda como número o texto sin ejecutar fórmulas del usuario. */ (valor,i)=>{let columna='',n=i+1;while(n){n--;columna=String.fromCharCode(65+n%26)+columna;n=Math.floor(n/26);}return {columna,valor};};
    const hojas=filas.map((fila,r)=>'<row r="'+(r+1)+'">'+fila.map(celda).map(c=>{const ref=c.columna+(r+1);return typeof c.valor==='number'&&Number.isFinite(c.valor)?`<c r="${ref}"><v>${c.valor}</v></c>`:`<c r="${ref}" t="inlineStr"><is><t xml:space="preserve">${xml(c.valor)}</t></is></c>`;}).join('')+'</row>').join('');
    const archivos={
        '[Content_Types].xml':'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>',
        '_rels/.rels':'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml':'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Mediciones" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels':'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>',
        'xl/worksheets/sheet1.xml':'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'+hojas+'</sheetData></worksheet>'
    };
    const blob=new Blob([crearZipPanel(archivos)],{type:'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'});
    const enlace=document.createElement('a'),ubicacion=URL.createObjectURL(blob);enlace.href=ubicacion;enlace.download=nombre;document.body.append(enlace);enlace.click();enlace.remove();setTimeout(()=>URL.revokeObjectURL(ubicacion),1000);
}

/** --------------------
 * Diseño lógico: archivos --> crearZipPanel() --> bytes de un ZIP sin compresión con directorio y CRC32, compatible con OOXML.
 * Entrada: archivos.
 * Salida: bytes de un ZIP sin compresión con directorio y CRC32, compatible con OOXML.
 * Descripción: Bytes de un ZIP sin compresión con directorio y CRC32, compatible con OOXML.
 * -------------------- */
function crearZipPanel(archivos) {
    const encoder=new TextEncoder(),partes=[],directorio=[];let offset=0;
    const cabecera=/** Entrada: nombre, contenido. Salida: Bytes. Descripción: Compone la cabecera de una entrada del contenedor ZIP XLSX. */ (tamano)=>{const a=new Uint8Array(tamano);return [a,new DataView(a.buffer)];};
    const crc=/** Entrada: bytes. Salida: N. Descripción: Calcula CRC32 para comprobar la integridad de una entrada ZIP. */ bytes=>{let n=0xffffffff;for(const b of bytes){n^=b;for(let i=0;i<8;i++)n=(n>>>1)^((n&1)?0xedb88320:0);}return (n^0xffffffff)>>>0;};
    for(const [ruta,texto] of Object.entries(archivos)){
        const nombre=encoder.encode(ruta),datos=encoder.encode('<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'+texto),checksum=crc(datos);
        const [local,l]=cabecera(30);l.setUint32(0,0x04034b50,true);l.setUint16(4,20,true);l.setUint16(10,0,true);l.setUint16(12,33,true);l.setUint32(14,checksum,true);l.setUint32(18,datos.length,true);l.setUint32(22,datos.length,true);l.setUint16(26,nombre.length,true);
        partes.push(local,nombre,datos);
        const [central,c]=cabecera(46);c.setUint32(0,0x02014b50,true);c.setUint16(4,20,true);c.setUint16(6,20,true);c.setUint16(14,33,true);c.setUint32(16,checksum,true);c.setUint32(20,datos.length,true);c.setUint32(24,datos.length,true);c.setUint16(28,nombre.length,true);c.setUint32(42,offset,true);directorio.push(central,nombre);offset+=local.length+nombre.length+datos.length;
    }
    const longitud=directorio.reduce((n,b)=>n+b.length,0),[fin,f]=cabecera(22);f.setUint32(0,0x06054b50,true);f.setUint16(8,Object.keys(archivos).length,true);f.setUint16(10,Object.keys(archivos).length,true);f.setUint32(12,longitud,true);f.setUint32(16,offset,true);
    const salida=new Uint8Array(offset+longitud+22);let p=0;for(const b of [...partes,...directorio,fin]){salida.set(b,p);p+=b.length;}return salida;
}
