/*
 * Nombre: LED.h
 * Descripción: Controla la indicación luminosa sin lógica de negocio.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de LED en la adquisición y publicación tipada de SENDA; se conserva la base original indicada.
 * Base original: Jordi Bataller i Mascarell
 */
// -*- mode: c++ -*-

#ifndef LED_H_INCLUIDO
#define LED_H_INCLUIDO

// ----------------------------------------------------------
// ----------------------------------------------------------

// ----------------------------------------------------------
// ----------------------------------------------------------

/** --------------------
 * Diseño lógico: long tiempo --> esperar() --> void
 * Entrada: long tiempo.
 * Salida: Ninguna (sin retorno).
 * Descripción: Bloquea durante el número de milisegundos indicado mediante delay de Arduino.
 * -------------------- */
void esperar (long tiempo) {
  delay (tiempo);
}

// ----------------------------------------------------------
// ----------------------------------------------------------
class LED {
private:
  int numeroLED;
  bool encendido;
public:

  // .........................................................
  // .........................................................

  /** --------------------
   * Diseño lógico: int numero --> LED() --> LED
   * Entrada: int numero.
   * Salida: LED.
   * Descripción: Configura el pin recibido como salida y deja el LED inicialmente apagado.
   * -------------------- */
  LED (int numero)
	: numeroLED (numero), encendido(false)
  {
	pinMode(numeroLED, OUTPUT);
	apagar ();
  }

  // .........................................................
  // .........................................................

  /** --------------------
   * Diseño lógico: ninguna --> encender() --> void
   * Entrada: ninguna.
   * Salida: Ninguna (sin retorno).
   * Descripción: Activa la salida digital del LED y conserva su estado encendido.
   * -------------------- */
  void encender () {
	digitalWrite(numeroLED, HIGH);
	encendido = true;
  }

  // .........................................................
  // .........................................................

  /** --------------------
   * Diseño lógico: ninguna --> apagar() --> void
   * Entrada: ninguna.
   * Salida: Ninguna (sin retorno).
   * Descripción: Desactiva la salida digital del LED y conserva su estado apagado.
   * -------------------- */
  void apagar () {
	  digitalWrite(numeroLED, LOW);
	  encendido = false;
  }

  // .........................................................
  // .........................................................

  /** --------------------
   * Diseño lógico: ninguna --> alternar() --> void
   * Entrada: ninguna.
   * Salida: Ninguna (sin retorno).
   * Descripción: Invierte el estado del LED y escribe el nuevo nivel digital.
   * -------------------- */
  void alternar () {
	if (encendido) {
	  apagar();
	} else {
	  encender ();
	}
  } // ()

  // .........................................................
  // .........................................................

  /** --------------------
   * Diseño lógico: long tiempo --> brillar() --> void
   * Entrada: long tiempo.
   * Salida: Ninguna (sin retorno).
   * Descripción: Enciende el LED durante el tiempo indicado y vuelve a apagarlo.
   * -------------------- */
  void brillar (long tiempo) {
	encender ();
	esperar(tiempo);
	apagar ();
  }
}; // class

// ----------------------------------------------------------
// ----------------------------------------------------------
// ----------------------------------------------------------
// ----------------------------------------------------------
#endif
