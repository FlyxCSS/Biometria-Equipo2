<?php
/*
 * Nombre: ClienteSmtp.php
 * Descripción: Cliente SMTP mínimo (STARTTLS o TLS directo, AUTH LOGIN) para enviar por Gmail sin el correo de Plesk.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 10/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Envío directo al servidor SMTP con el error exacto del servidor cuando rechaza un mensaje.
 */


declare(strict_types=1);

final class ErrorSmtp extends RuntimeException
{
}



final class ClienteSmtp
{
    /** @var resource|null */
    private $conexion = null;



    /** --------------------
     * Diseño lógico: private array $config --> __construct() --> Dato.
     * Entrada: private array $config.
     * Salida: Dato.
     * Descripción: Guarda servidor, puerto, seguridad y credenciales; no conecta hasta el primer envío.
     * -------------------- */
    public function __construct(private array $config)
    {
        foreach (['smtp_host', 'smtp_user', 'smtp_password', 'mail_from'] as $clave) {
            if (trim((string)($config[$clave] ?? '')) === '') {
                throw new ErrorSmtp("Falta $clave en la configuración SMTP");
            }
        }
    }



    /** --------------------
     * Diseño lógico: string $destinatario, array $mensaje --> enviar() --> Ninguna (sin retorno).
     * Entrada: string $destinatario, array $mensaje.
     * Salida: Ninguna (sin retorno).
     * Descripción: Envía un mensaje ya compuesto. Lanza ErrorSmtp con la respuesta del servidor si lo rechaza.
     * -------------------- */
    public function enviar(string $destinatario, array $mensaje): void
    {
        if (!filter_var($destinatario, FILTER_VALIDATE_EMAIL)) {
            throw new ErrorSmtp('Destinatario no válido');
        }
        $this->conectar();
        $remitente = (string)$this->config['mail_from'];
        try {
            $this->orden("MAIL FROM:<$remitente>", [250]);
            $this->orden("RCPT TO:<$destinatario>", [250, 251]);
            $this->orden('DATA', [354]);
            $this->orden($this->datos($destinatario, $mensaje) . "\r\n.", [250], 'mensaje');
        } catch (ErrorSmtp $error) {
            // Deja la sesión lista para el siguiente mensaje; si tampoco responde, se cierra.
            try { $this->orden('RSET', [250]); } catch (ErrorSmtp) { $this->cerrar(); }
            throw $error;
        }
    }



    /** --------------------
     * Diseño lógico: ninguna --> conectado() --> bool.
     * Entrada: ninguna.
     * Salida: bool.
     * Descripción: Indica si la sesión sigue abierta y autenticada (un rechazo de un mensaje no la cierra).
     * -------------------- */
    public function conectado(): bool
    {
        return is_resource($this->conexion);
    }



    /** --------------------
     * Diseño lógico: ninguna --> cerrar() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Termina la sesión SMTP si está abierta.
     * -------------------- */
    public function cerrar(): void
    {
        if ($this->conexion !== null) {
            try { $this->orden('QUIT', [221]); } catch (ErrorSmtp) {}
            if (is_resource($this->conexion)) fclose($this->conexion);
            $this->conexion = null;
        }
    }



    /** --------------------
     * Diseño lógico: ninguna --> __destruct() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Cierra la conexión SMTP al liberarse el cliente.
     * -------------------- */
    public function __destruct()
    {
        $this->cerrar();
    }



    /** --------------------
     * Diseño lógico: ninguna --> conectar() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Abre la conexión, negocia TLS y se autentica una sola vez por lote.
     * -------------------- */
    private function conectar(): void
    {
        if ($this->conexion !== null) return;
        $host = (string)$this->config['smtp_host'];
        $puerto = (int)($this->config['smtp_port'] ?? 587);
        $seguridad = (string)($this->config['smtp_secure'] ?? ($puerto === 465 ? 'ssl' : 'tls'));
        if (!in_array($seguridad, ['tls', 'ssl', 'none'], true)) {
            throw new ErrorSmtp('smtp_secure debe ser tls, ssl o none');
        }
        if ($seguridad === 'none' && ($this->config['environment'] ?? '') !== 'local') {
            throw new ErrorSmtp('SMTP sin cifrar solo se permite en local');
        }
        $contexto = stream_context_create(['ssl' => ['peer_name' => $host, 'verify_peer' => true, 'verify_peer_name' => true]]);
        $esquema = $seguridad === 'ssl' ? 'ssl' : 'tcp';
        $conexion = @stream_socket_client("$esquema://$host:$puerto", $codigo, $texto,
            (float)($this->config['smtp_timeout'] ?? 15), STREAM_CLIENT_CONNECT, $contexto);
        if ($conexion === false) {
            throw new ErrorSmtp("No se pudo conectar a $host:$puerto ($texto)");
        }
        stream_set_timeout($conexion, (int)($this->config['smtp_timeout'] ?? 15));
        $this->conexion = $conexion;
        try {
            $this->respuesta([220]);
            $nombre = parse_url((string)($this->config['app_url'] ?? ''), PHP_URL_HOST) ?: 'localhost';
            $this->orden("EHLO $nombre", [250]);
            if ($seguridad === 'tls') {
                $this->orden('STARTTLS', [220]);
                if (!@stream_socket_enable_crypto($conexion, true,
                    STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                    throw new ErrorSmtp('No se pudo activar TLS con el servidor SMTP');
                }
                $this->orden("EHLO $nombre", [250]);
            }
            $this->orden('AUTH LOGIN', [334]);
            $this->orden(base64_encode((string)$this->config['smtp_user']), [334], 'usuario');
            // La contraseña nunca aparece en el error: solo la respuesta del servidor.
            $this->orden(base64_encode((string)$this->config['smtp_password']), [235], 'contraseña');
        } catch (ErrorSmtp $error) {
            if (is_resource($conexion)) fclose($conexion);
            $this->conexion = null;
            throw $error;
        }
    }



    /** --------------------
     * Diseño lógico: string $destinatario, array $mensaje --> datos() --> string.
     * Entrada: string $destinatario, array $mensaje.
     * Salida: string.
     * Descripción: Cabeceras y cuerpo con CRLF y puntos escapados al inicio de línea.
     * -------------------- */
    private function datos(string $destinatario, array $mensaje): string
    {
        $remitente = (string)$this->config['mail_from'];
        $dominio = substr(strrchr($remitente, '@') ?: '@localhost', 1);
        $cabeceras = [
            'Date' => date(DATE_RFC2822),
            'From' => '=?UTF-8?B?' . base64_encode((string)($this->config['mail_from_name'] ?? 'SENDA · OZORA')) . "?= <$remitente>",
            'To' => "<$destinatario>",
            'Subject' => (string)$mensaje['asunto'],
            'Message-ID' => '<' . bin2hex(random_bytes(16)) . "@$dominio>",
        ] + $mensaje['cabeceras'];
        $texto = '';
        foreach ($cabeceras as $nombre => $valor) {
            $texto .= $nombre . ': ' . str_replace(["\r", "\n"], '', (string)$valor) . "\r\n";
        }
        $cuerpo = preg_replace("/\r\n|\r|\n/", "\r\n", rtrim((string)$mensaje['cuerpo'], "\r\n"));
        return $texto . "\r\n" . preg_replace('/^\./m', '..', $cuerpo);
    }



    /** --------------------
     * Diseño lógico: string $linea, array $esperados, string $nombre = '' --> orden() --> string.
     * Entrada: string $linea, array $esperados, string $nombre = ''.
     * Salida: string.
     * Descripción: Envía una orden y comprueba el código de respuesta.
     * -------------------- */
    private function orden(string $linea, array $esperados, string $nombre = ''): string
    {
        if (!is_resource($this->conexion) || fwrite($this->conexion, $linea . "\r\n") === false) {
            throw new ErrorSmtp('La conexión SMTP se ha cerrado');
        }
        return $this->respuesta($esperados, $nombre !== '' ? $nombre : strtok($linea, " \r\n"));
    }



    /** --------------------
     * Diseño lógico: array $esperados, string $orden = 'saludo' --> respuesta() --> string.
     * Entrada: array $esperados, string $orden = 'saludo'.
     * Salida: string.
     * Descripción: Lee una respuesta (incluidas las multilínea) y lanza ErrorSmtp si el código no es el esperado.
     * -------------------- */
    private function respuesta(array $esperados, string $orden = 'saludo'): string
    {
        $texto = '';
        while (is_resource($this->conexion) && ($linea = fgets($this->conexion, 1024)) !== false) {
            $texto .= $linea;
            if (strlen($linea) < 4 || $linea[3] !== '-') break;
        }
        $codigo = (int)substr($texto, 0, 3);
        if (!in_array($codigo, $esperados, true)) {
            $detalle = trim(preg_replace('/\s+/', ' ', $texto)) ?: 'sin respuesta (tiempo agotado o conexión cerrada)';
            throw new ErrorSmtp("SMTP rechazó $orden: $detalle");
        }
        return $texto;
    }
}
