/*
 * Nombre: PuertoSerie.h
 * Descripción: Encapsula el puerto de diagnóstico de la placa.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de PuertoSerie en la adquisición y publicación tipada de SENDA; se conserva la base original indicada.
 * Base original: Jordi Bataller i Mascarell
 */
// -*- mode: c++ -*-

// ----------------------------------------------------------
// Jordi Bataller i Mascarell
// 2019-07-07
// ----------------------------------------------------------

#ifndef PUERTO_SERIE_H_INCLUIDO
#define PUERTO_SERIE_H_INCLUIDO

// ----------------------------------------------------------
// ----------------------------------------------------------
class PuertoSerie  {

public:
  // .........................................................
  // .........................................................

  /** --------------------
   * Diseño lógico: long baudios --> PuertoSerie() --> PuertoSerie
   * Entrada: long baudios.
   * Salida: PuertoSerie.
   * Descripción: Inicializa Serial a la velocidad en baudios indicada.
   * -------------------- */
  PuertoSerie (long baudios) {
	Serial.begin( baudios );
	// mejor no poner esto aquí: while ( !Serial ) delay(10);
  } // ()

  // .........................................................
  // .........................................................

  /** --------------------
   * Diseño lógico: ninguna --> esperarDisponible() --> void
   * Entrada: ninguna.
   * Salida: Ninguna (sin retorno).
   * Descripción: Espera a que el puerto de diagnóstico esté disponible.
   * -------------------- */
  void esperarDisponible() {

	while ( !Serial ) {
	  delay(10);
	}

  } // ()

  // .........................................................
  // .........................................................
  template<typename T>

  /** --------------------
   * Diseño lógico: T mensaje --> escribir() --> void
   * Entrada: T mensaje.
   * Salida: Ninguna (sin retorno).
   * Descripción: Escribe el mensaje recibido en Serial sin añadir lógica de adquisición.
   * -------------------- */
  void escribir (T mensaje) {
	Serial.print( mensaje );
  } // ()

}; // class PuertoSerie

// ----------------------------------------------------------
// ----------------------------------------------------------
// ----------------------------------------------------------
// ----------------------------------------------------------
#endif
