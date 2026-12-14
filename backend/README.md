# Incremento 1 — desarrollo local
Requiere PHP 8.0+ con pdo_mysql y MySQL 8.0.16+ o MariaDB 10.4+ (verificar versión en XAMPP). Solo datos ficticios. No publicar la API: todavía no hay autenticación.
1. Copiar backend a C:/xampp/htdocs/sistema-distribucion-aulica/backend.
2. Iniciar Apache y MySQL. Importar database/migrations/001_schema.sql y después database/seeders/001_demo.sql desde phpMyAdmin. Ejecutar una sola vez sobre una base nueva; no borra datos existentes.
3. Copiar config.local.example.php a config.local.php y ajustar credenciales y puerto.
4. Abrir http://localhost/sistema-distribucion-aulica/backend/public/index.php?route=health (ajustar puerto de Apache si corresponde).
5. Rutas GET: periodos, aulas, encuentros&periodo=1, contexto&periodo=1. Se usa query string para no depender de mod_rewrite. No habilitar CORS todavía; el frontend usará proxy de Vite.
6. Verificar con database/verify.sql y tests/smoke.ps1.
El esquema incluye estructuras para incrementos posteriores, pero no implementa todavía validación, asignación, autenticación, aprobación ni publicación. Cada encuentro representa una clase semanal recurrente. Los bloqueos por fecha deberán evaluarse contra todas las ocurrencias del período en el incremento 2. Las restricciones entre filas (superposición, consistencia de período, franjas fijas y roles) se implementarán en servicios transaccionales posteriores.
