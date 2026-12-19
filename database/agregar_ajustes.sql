-- Agrega la tabla `ajustes` a una base que YA existe, sin borrar nada.
-- (Para una instalación nueva basta con comedor_nonys.sql, que ya la trae.)
SET NAMES utf8mb4;
USE comedor_nonys;

CREATE TABLE IF NOT EXISTS ajustes (
  clave  VARCHAR(40)   NOT NULL,                 -- ej. 'nombre', 'lema', 'telefono'
  valor  VARCHAR(255)  NOT NULL,
  PRIMARY KEY (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
