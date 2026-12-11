<?php
/*
 * Nombre: DocumentoPdf.php
 * Descripción: Genera PDF de una página (A4) con texto, líneas y rectángulos, sin bibliotecas externas.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 11/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Facturas y recibos descargables con las fuentes estándar del PDF (Helvetica, WinAnsi).
 */

declare(strict_types=1);

final class DocumentoPdf
{
    public const ANCHO = 595.28;
    public const ALTO = 841.89;
    private string $contenido = '';

    /** --------------------
     * Diseño lógico: float $x, float $y, string $texto, float $tamano, bool $negrita, array $color, string $alineacion --> texto() --> Ninguna.
     * Entrada: coordenadas en puntos desde arriba a la izquierda, texto UTF-8, tamaño, negrita, color RGB 0-1 y alineación (izquierda|derecha).
     * Salida: Ninguna (sin retorno).
     * Descripción: Escribe una línea de texto; con alineación derecha, x es el borde derecho.
     * -------------------- */
    public function texto(float $x, float $y, string $texto, float $tamano = 10, bool $negrita = false,
                          array $color = [0.13, 0.17, 0.15], string $alineacion = 'izquierda'): void
    {
        $bytes = (string)mb_convert_encoding($texto, 'Windows-1252', 'UTF-8');
        if ($alineacion === 'derecha') $x -= $this->anchoTexto($bytes, $tamano, $negrita);
        $escapado = strtr($bytes, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
        $this->contenido .= sprintf("BT %.3F %.3F %.3F rg /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n",
            $color[0], $color[1], $color[2], $negrita ? 'F2' : 'F1', $tamano, $x, self::ALTO - $y, $escapado);
    }

    /** --------------------
     * Diseño lógico: float $x1, float $y1, float $x2, float $y2, float $grosor, array $color --> linea() --> Ninguna.
     * Entrada: extremos de la línea, grosor y color.
     * Salida: Ninguna (sin retorno).
     * Descripción: Traza una línea recta.
     * -------------------- */
    public function linea(float $x1, float $y1, float $x2, float $y2, float $grosor = 0.6, array $color = [0.8, 0.84, 0.82]): void
    {
        $this->contenido .= sprintf("%.3F %.3F %.3F RG %.2F w %.2F %.2F m %.2F %.2F l S\n",
            $color[0], $color[1], $color[2], $grosor, $x1, self::ALTO - $y1, $x2, self::ALTO - $y2);
    }

    /** --------------------
     * Diseño lógico: float $x, float $y, float $ancho, float $alto, array $color --> rectangulo() --> Ninguna.
     * Entrada: esquina superior izquierda, tamaño y color de relleno.
     * Salida: Ninguna (sin retorno).
     * Descripción: Dibuja un rectángulo relleno.
     * -------------------- */
    public function rectangulo(float $x, float $y, float $ancho, float $alto, array $color): void
    {
        $this->contenido .= sprintf("%.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f\n",
            $color[0], $color[1], $color[2], $x, self::ALTO - $y - $alto, $ancho, $alto);
    }

    /** --------------------
     * Diseño lógico: ninguna --> generar() --> string.
     * Entrada: ninguna.
     * Salida: bytes del documento PDF.
     * Descripción: Compone objetos, tabla de referencias cruzadas y tráiler.
     * -------------------- */
    public function generar(): string
    {
        $objetos = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>', self::ANCHO, self::ALTO),
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            '<< /Length ' . strlen($this->contenido) . " >>\nstream\n" . $this->contenido . "endstream",
        ];
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $posiciones = [];
        foreach ($objetos as $i => $objeto) {
            $posiciones[] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n$objeto\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref' . "\n0 " . (count($objetos) + 1) . "\n0000000000 65535 f \n";
        foreach ($posiciones as $posicion) $pdf .= sprintf("%010d 00000 n \n", $posicion);
        return $pdf . 'trailer' . "\n<< /Size " . (count($objetos) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }

    /** --------------------
     * Diseño lógico: string $bytes, float $tamano, bool $negrita --> anchoTexto() --> float.
     * Entrada: texto en Windows-1252, tamaño y negrita.
     * Salida: ancho aproximado en puntos.
     * Descripción: Aproxima las métricas de Helvetica para alinear importes a la derecha.
     * -------------------- */
    private function anchoTexto(string $bytes, float $tamano, bool $negrita): float
    {
        $total = 0;
        foreach (str_split($bytes) as $c) {
            $total += match (true) {
                ctype_digit($c) => 556, $c === ' ' => 278, $c === '.' || $c === ',' => 278,
                $c === "\x80" => 556, ctype_upper($c) => 667, $c === 'i' || $c === 'l' || $c === 'j' => 222,
                $c === '-' => 333, default => 520,
            } * ($negrita ? 1.06 : 1);
        }
        return $total * $tamano / 1000;
    }
}
