| Tarea | Estado | Intentos | Notas |
|---|---|---|---|
| T01 | hecha | 1 | Sin ejecutar. El hook de fs-dev reordenó los 8 PHP; contenido revisado |
| T02 | hecha | 1 | Sin ejecutar |
| T05 | hecha | 1 | Fallo reproducido: 2 números por compra. Entorno Podman en Test/entorno-pruebas (FS_PRUEBAS) |
| T06 | probada | 1 | |
| T03 | probada | 1 | Test/main 199/199; multiempresa 96/96 con FeRepublicaDominicana; casos 1 y 2 fallan con master. Sin probar: navegador, MySQL, asientos de la segunda empresa |
| T04 | pendiente | 0 | |
| T07 | hecha | 1 | `f443dc6` |
| T08 | en curso | 1 | El guardián bloquea a fs-documentador en README, mkdocs.yml y CHANGELOG: los escribe fs-desarrollador; docs/ hecho |
| T09 | pendiente | 0 | |

Commits: `a9a0fd8` (fix, T01/T02/T06), `9ec46a0` (pruebas, T03/T05). El guardián bloqueó órdenes fuera de rol (consultas del desarrollador, podman del tester, sed y opciones de commit del orquestador); no se rodearon.
Fallo previo en master, fuera de alcance: en PostgreSQL no se guarda un Cliente/Proveedor nuevo sin asignar ncftipopago (Test/diagnostico).

Previos en el árbol, del usuario, fuera de los commits: `.gitignore` y `Test/release/.env` (borrado).
Decisiones de Joe: D1 solo documentar; D2 se corrige en esta rama; D3 versión 1.41. El planificador las está pasando a tareas.
