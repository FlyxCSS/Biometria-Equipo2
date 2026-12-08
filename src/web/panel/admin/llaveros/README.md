# Registro en el inventario general

Implementado en `/panel/admin#llaveros`. El administrador elige organización y parque existente porque `LLAVEROS.id_parque` es obligatorio en el esquema desplegado. El servidor comprueba pertenencia, unicidad y límite contratado bajo bloqueo de la organización.
