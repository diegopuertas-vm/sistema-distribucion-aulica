CREATE DATABASE IF NOT EXISTS distribucion_aulica CHARACTER
SET
  utf8mb4 COLLATE utf8mb4_unicode_ci;


USE distribucion_aulica;


CREATE TABLE
  roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(40) NOT NULL UNIQUE
  ) ENGINE = InnoDB;


CREATE TABLE
  usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rol_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (rol_id) REFERENCES roles(id),
    nombre VARCHAR(120) NOT NULL,
    correo VARCHAR(180) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE
  ) ENGINE = InnoDB;


CREATE TABLE
  escuelas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL UNIQUE
  ) ENGINE = InnoDB;


CREATE TABLE
  carreras (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    escuela_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (escuela_id) REFERENCES escuelas(id),
    nombre VARCHAR(150) NOT NULL UNIQUE
  ) ENGINE = InnoDB;


CREATE TABLE
  anios_carrera (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    carrera_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (carrera_id) REFERENCES carreras(id),
    numero TINYINT UNSIGNED NOT NULL,
    UNIQUE(carrera_id, numero)
  ) ENGINE = InnoDB;


CREATE TABLE
  asignaturas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    anio_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (anio_id) REFERENCES anios_carrera(id),
    codigo VARCHAR(30) NOT NULL UNIQUE,
    nombre VARCHAR(150) NOT NULL
  ) ENGINE = InnoDB;


CREATE TABLE
  comisiones (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    asignatura_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (asignatura_id) REFERENCES asignaturas(id),
    nombre VARCHAR(40) NOT NULL,
    UNIQUE(asignatura_id, nombre)
  ) ENGINE = InnoDB;


CREATE TABLE
  docentes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL
  ) ENGINE = InnoDB;


CREATE TABLE
  periodos_academicos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL UNIQUE,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    estado ENUM('abierto', 'confirmado', 'publicado') NOT NULL DEFAULT 'abierto',
    CHECK(fecha_inicio <= fecha_fin)
  ) ENGINE = InnoDB;


CREATE TABLE
  localidades (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE
  ) ENGINE = InnoDB;


CREATE TABLE
  edificios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    localidad_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (localidad_id) REFERENCES localidades(id),
    nombre VARCHAR(120) NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE
  ) ENGINE = InnoDB;


CREATE TABLE
  tipos_aula (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL UNIQUE,
    especializado BOOLEAN NOT NULL DEFAULT FALSE
  ) ENGINE = InnoDB;


CREATE TABLE
  aulas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    edificio_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (edificio_id) REFERENCES edificios(id),
    tipo_aula_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (tipo_aula_id) REFERENCES tipos_aula(id),
    nombre VARCHAR(80) NOT NULL,
    capacidad SMALLINT UNSIGNED NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    CHECK(capacidad > 0),
    UNIQUE(edificio_id, nombre)
  ) ENGINE = InnoDB;


CREATE TABLE
  equipamientos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL UNIQUE
  ) ENGINE = InnoDB;


CREATE TABLE
  aula_equipamientos (
    aula_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (aula_id) REFERENCES aulas(id),
    equipamiento_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (equipamiento_id) REFERENCES equipamientos(id),
    cantidad SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY(aula_id, equipamiento_id),
    CHECK(cantidad > 0)
  ) ENGINE = InnoDB;


CREATE TABLE
  horarios_edificios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    edificio_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (edificio_id) REFERENCES edificios(id),
    periodo_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (periodo_id) REFERENCES periodos_academicos(id),
    dia TINYINT UNSIGNED NOT NULL,
    inicio TIME NOT NULL,
    fin TIME NOT NULL,
    CHECK(
      dia BETWEEN 1 AND 5
    ),
    CHECK(
      inicio >= '08:00:00'
      AND fin <= '22:00:00'
      AND inicio < fin
    ),
    CHECK(
      TIME_TO_SEC(inicio) % 1800 = 0
      AND TIME_TO_SEC(fin) % 1800 = 0
    )
  ) ENGINE = InnoDB;


CREATE TABLE
  disponibilidades_aulas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    aula_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (aula_id) REFERENCES aulas(id),
    periodo_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (periodo_id) REFERENCES periodos_academicos(id),
    dia TINYINT UNSIGNED NOT NULL,
    inicio TIME NOT NULL,
    fin TIME NOT NULL,
    CHECK(
      dia BETWEEN 1 AND 5
    ),
    CHECK(
      inicio >= '08:00:00'
      AND fin <= '22:00:00'
      AND inicio < fin
    ),
    CHECK(
      TIME_TO_SEC(inicio) % 1800 = 0
      AND TIME_TO_SEC(fin) % 1800 = 0
    )
  ) ENGINE = InnoDB;


CREATE TABLE
  disponibilidades_docentes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    docente_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (docente_id) REFERENCES docentes(id),
    periodo_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (periodo_id) REFERENCES periodos_academicos(id),
    dia TINYINT UNSIGNED NOT NULL,
    inicio TIME NOT NULL,
    fin TIME NOT NULL,
    CHECK(
      dia BETWEEN 1 AND 5
    ),
    CHECK(
      inicio >= '08:00:00'
      AND fin <= '22:00:00'
      AND inicio < fin
    ),
    CHECK(
      TIME_TO_SEC(inicio) % 1800 = 0
      AND TIME_TO_SEC(fin) % 1800 = 0
    )
  ) ENGINE = InnoDB;


CREATE TABLE
  bloqueos_aulas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    aula_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (aula_id) REFERENCES aulas(id),
    fecha_inicio DATETIME NOT NULL,
    fecha_fin DATETIME NOT NULL,
    motivo VARCHAR(200) NOT NULL,
    CHECK(fecha_inicio < fecha_fin)
  ) ENGINE = InnoDB;


CREATE TABLE
  usuario_carreras (
    usuario_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    carrera_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (carrera_id) REFERENCES carreras(id),
    PRIMARY KEY(usuario_id, carrera_id)
  ) ENGINE = InnoDB;


CREATE TABLE
  usuario_edificios (
    usuario_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    edificio_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (edificio_id) REFERENCES edificios(id),
    PRIMARY KEY(usuario_id, edificio_id)
  ) ENGINE = InnoDB;


CREATE TABLE
  solicitudes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    periodo_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (periodo_id) REFERENCES periodos_academicos(id),
    comision_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (comision_id) REFERENCES comisiones(id),
    localidad_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (localidad_id) REFERENCES localidades(id),
    cantidad_estudiantes SMALLINT UNSIGNED NOT NULL,
    CHECK(cantidad_estudiantes > 0),
    UNIQUE(periodo_id, comision_id)
  ) ENGINE = InnoDB;


CREATE TABLE
  encuentros (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    solicitud_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (solicitud_id) REFERENCES solicitudes(id),
    tipo_aula_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (tipo_aula_id) REFERENCES tipos_aula(id),
    edificio_preferido_id INT UNSIGNED NULL,
    FOREIGN KEY (edificio_preferido_id) REFERENCES edificios(id),
    nombre VARCHAR(80) NOT NULL,
    duracion_minutos SMALLINT UNSIGNED NOT NULL,
    modalidad ENUM('fijo', 'flexible') NOT NULL,
    dia_preferido TINYINT UNSIGNED NULL,
    inicio_preferido TIME NULL,
    CHECK(
      duracion_minutos BETWEEN 30 AND 840
      AND duracion_minutos % 30 = 0
    )
  ) ENGINE = InnoDB;


CREATE TABLE
  encuentro_franjas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    encuentro_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (encuentro_id) REFERENCES encuentros(id),
    dia TINYINT UNSIGNED NOT NULL,
    inicio TIME NOT NULL,
    fin TIME NOT NULL,
    CHECK(
      dia BETWEEN 1 AND 5
    ),
    CHECK(
      inicio >= '08:00:00'
      AND fin <= '22:00:00'
      AND inicio < fin
    ),
    CHECK(
      TIME_TO_SEC(inicio) % 1800 = 0
      AND TIME_TO_SEC(fin) % 1800 = 0
    )
  ) ENGINE = InnoDB;


CREATE TABLE
  encuentro_docentes (
    encuentro_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (encuentro_id) REFERENCES encuentros(id),
    docente_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (docente_id) REFERENCES docentes(id),
    PRIMARY KEY(encuentro_id, docente_id)
  ) ENGINE = InnoDB;


CREATE TABLE
  encuentro_equipamientos (
    encuentro_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (encuentro_id) REFERENCES encuentros(id),
    equipamiento_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (equipamiento_id) REFERENCES equipamientos(id),
    cantidad SMALLINT UNSIGNED NOT NULL,
    CHECK(cantidad > 0),
    PRIMARY KEY(encuentro_id, equipamiento_id)
  ) ENGINE = InnoDB;


CREATE TABLE
  propuestas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    periodo_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (periodo_id) REFERENCES periodos_academicos(id),
    usuario_id INT UNSIGNED NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    fecha_generacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    parametros JSON NOT NULL,
    estado ENUM('generada', 'reemplazada') NOT NULL DEFAULT 'generada'
  ) ENGINE = InnoDB;


CREATE TABLE
  asignaciones (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    propuesta_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (propuesta_id) REFERENCES propuestas(id),
    encuentro_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (encuentro_id) REFERENCES encuentros(id),
    aula_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (aula_id) REFERENCES aulas(id),
    dia TINYINT UNSIGNED NOT NULL,
    inicio TIME NOT NULL,
    fin TIME NOT NULL,
    CHECK(
      dia BETWEEN 1 AND 5
    ),
    CHECK(
      inicio >= '08:00:00'
      AND fin <= '22:00:00'
      AND inicio < fin
    ),
    CHECK(
      TIME_TO_SEC(inicio) % 1800 = 0
      AND TIME_TO_SEC(fin) % 1800 = 0
    ),
    puntuacion DECIMAL(8, 6) NOT NULL,
    estado ENUM(
      'propuesta',
      'aprobada',
      'rechazada',
      'reemplazada',
      'confirmada'
    ) NOT NULL DEFAULT 'propuesta',
    vigente_encuentro INT UNSIGNED GENERATED ALWAYS AS (
      CASE
        WHEN estado IN ('propuesta', 'aprobada', 'confirmada') THEN encuentro_id
        ELSE NULL
      END
    ) STORED,
    UNIQUE(vigente_encuentro),
    CHECK(
      puntuacion BETWEEN 0 AND 1
    ),
    INDEX(aula_id, dia, inicio, fin)
  ) ENGINE = InnoDB;


CREATE TABLE
  resultados_encuentros (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    propuesta_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (propuesta_id) REFERENCES propuestas(id),
    encuentro_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (encuentro_id) REFERENCES encuentros(id),
    estado ENUM('asignado', 'sin_alternativa') NOT NULL,
    detalle JSON NOT NULL,
    UNIQUE(propuesta_id, encuentro_id)
  ) ENGINE = InnoDB;


CREATE TABLE
  historial_asignaciones (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    asignacion_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (asignacion_id) REFERENCES asignaciones(id),
    usuario_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    operacion VARCHAR(40) NOT NULL,
    fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    detalle JSON NOT NULL
  ) ENGINE = InnoDB;