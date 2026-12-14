USE distribucion_aulica;


SELECT
  'asignaturas' AS entidad,
  COUNT(*) AS total
FROM
  asignaturas
UNION ALL
SELECT
  'solicitudes',
  COUNT(*)
FROM
  solicitudes
UNION ALL
SELECT
  'encuentros',
  COUNT(*)
FROM
  encuentros
UNION ALL
SELECT
  'aulas',
  COUNT(*)
FROM
  aulas
UNION ALL
SELECT
  'asignaciones',
  COUNT(*)
FROM
  asignaciones;


SELECT
  e.id
FROM
  encuentros e
  LEFT JOIN encuentro_franjas f ON f.encuentro_id = e.id
WHERE
  f.id IS NULL;


SELECT
  e.id
FROM
  encuentros e
  LEFT JOIN encuentro_docentes d ON d.encuentro_id = e.id
WHERE
  d.docente_id IS NULL;