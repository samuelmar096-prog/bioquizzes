
-- ============================================================
-- PATCH: Soporte para múltiples tipos de pregunta
-- ============================================================

-- 1. Agregar columna 'tipo' a preguntas (default 'multiple' = comportamiento anterior)
ALTER TABLE `preguntas`
  ADD COLUMN `tipo` VARCHAR(30) NOT NULL DEFAULT 'multiple' AFTER `cuestionario_id`;

-- 2. Agregar columna 'config_json' para opciones dinámicas (emparejamiento, ordenamiento, etc.)
ALTER TABLE `preguntas`
  ADD COLUMN `config_json` LONGTEXT DEFAULT NULL AFTER `explicacion`;

-- 3. La tabla respuestas_intento ya existe con respuesta_elegida INT.
--    Añadir columna para respuestas de texto (respuesta corta, abierta, completar, escala, etc.)
ALTER TABLE `respuestas_intento`
  ADD COLUMN `respuesta_texto` TEXT DEFAULT NULL AFTER `respuesta_elegida`;

-- Tipos soportados:
--   'multiple'     → opción múltiple una respuesta (comportamiento original, usa opcion1-4 + correcta)
--   'multiple_var' → opción múltiple varias respuestas (config_json: {opciones:[], correctas:[0,2]})
--   'vf'           → verdadero / falso (opcion1='Verdadero', opcion2='Falso', correcta=1|2)
--   'corta'        → respuesta corta (texto libre, config_json: {respuesta_correcta:'...'})
--   'abierta'      → pregunta abierta (sin corrección automática)
--   'emparejamiento' → relacionar columnas (config_json: {pares:[{izq:'',der:''}]})
--   'completar'    → completar frase (config_json: {frase:'___ es la célula ___', blancos:['ADN','unidad']})
--   'ordenamiento' → ordenar ítems (config_json: {items:[], orden_correcto:[2,0,1,3]})
--   'escala'       → escala de clasificación (config_json: {min:1, max:5, etiqueta_min:'', etiqueta_max:''})
