| Tarea | Estado | Intentos | Notas |
|---|---|---|---|
| T01 | probada | 1 | El hook de fs-dev reordena las clases PHP que se editan |
| T02 | hecha | 1 | Sin prueba en navegador |
| T05 | hecha | 1 | Fallo reproducido: 2 números por compra. Entorno Podman en Test/entorno-pruebas (FS_PRUEBAS) |
| T06 | probada | 1 | |
| T03 | probada | 1 | Multiempresa en una instalación; casos 1 y 2 fallan con master |
| T04 | documentada | 1 | |
| T07 | hecha | 1 | Versión 1.41 |
| T08 | documentada | 1 | README, mkdocs.yml y CHANGELOG los escribió fs-desarrollador: el guardián no se los permite a fs-documentador |
| T09 | hecha | 2 | APTA en `7f988c0`. Informe en specs/auditorias/1.41.md |
| T10 | hecha | 1 | Rama fix/codigo-modificacion-nota-credito (1.42) |
| T11 | hecha | 1 | Sin ejecutar; la prueba T12 |
| T12 | probada | 2 | Test/main 401/401. JS sin ejecutar: lo comprueba T14 en el navegador |
| T13 | documentada | 1 | |
| T14 | documentada | 2 | Retomada por límite de turnos. Comprobado en navegador: a) a d). Dejó notas de prueba en fs2025beta |
| T15 | hecha | 1 | APTA en `a6c5442`. Informe en specs/auditorias/1.42.md. Dos bajas abiertas (ya en 1.41), las decide Joe |
| T16 | hecha | 1 | Aprobada por Joe (D4). El guardián bloqueó dos órdenes del tester a las 12:10 (fuera de rol) |
| T17 | hecha | 1 | Aprobada por Joe (D5) |

PR #11 abierto (1.42), sin CI en PR; lo fusiona Joe.

Reporte de Joe (2027-01-01): E330000000002 sin firmar, `buyer_rnc_required:cifnif`. La cédula del cliente y de la nota tiene 10 dígitos (se admiten 9 u 11): es un dato. Pendiente de Joe si se cambia algo en feRepublicaDominicana.

Pruebas finales: Test/main 269/269, con y sin FeRepublicaDominicana (PostgreSQL, núcleo 2026.95). Sin probar: PDF real, MySQL, navegador, asientos de la segunda empresa.
Pendiente antes de publicar: revisar que el ZIP no lleve `.env`, `.claude/` ni `.wolf/`.
Joe: exigir ncftipopago en Cliente/Proveedor es un requisito de la DGII, no un fallo. No se cambia (Test/diagnostico queda fuera de Test/main).
El guardián bloqueó órdenes fuera de rol (consultas del desarrollador, podman del tester; sed, sustituciones, opciones de commit, consultas de gh/git y `git add` de un .env del orquestador); no se rodearon.
Los cambios previos de Joe entraron en `0c76213` (.gitignore) y `adfae4d` (Test/release/.env, confirmado por él).
Decisiones de Joe: D1 solo documentar; D2 se corrige en esta rama; D3 versión 1.41; corregir los cinco hallazgos de la auditoría.
PR #10 fusionado por Joe en `bb75ad3`; `docs.yml` en verde en master. Joe creó la etiqueta 1.41 y publicó la versión el 2027-01-01 (ZIP revisado).
