# Plan: rango de NCF y e-NCF por empresa

Rama: `fix/rango-ncf-por-empresa`. Versión: 1.41.

Orden: T01 y T02 en paralelo → T05 → T06 → T03 → T04 y T07 en paralelo → T08 → T09. La numeración no sigue el orden porque T05 a T09 se añadieron después.

## Decisiones de Joe (2026-12-31)

- **D1:** la pantalla de rangos no cambia. Se documenta que el rango se guarda en la empresa del usuario (T04).
- **D2:** se corrige en esta rama que las compras de emisión propia consuman un número en cada guardado (T05 y T06).
- **D3:** se publica como 1.41, con auditoría final (T07 a T09).

## Número de las compras de emisión propia (11, 13, 41 y 43)

Regla para T05, T06 y T04. «Guardada» es lo que hay en la base de datos antes de este guardado, no lo que llega del formulario.

| Situación | Número |
|---|---|
| Factura nueva | El siguiente del rango. Un número escrito a mano se ignora, como en la 1.40. |
| Guardada con el mismo tipo y con número | Conserva el número guardado, aunque llegue otro escrito a mano o vacío. No consume ninguno. |
| Guardada con el mismo tipo y sin número | El siguiente del rango. |
| Guardada con otro tipo, también si era de emisión propia | El siguiente del rango del tipo nuevo. El número anterior no se reutiliza. |
| Pasa a un tipo que no es de emisión propia | No consume rango. Queda el número que indique el usuario, como en la 1.40. |

El vencimiento sigue al número: si se conserva el número, se conserva el vencimiento guardado. Motivo: el número lo asigna el rango y no se puede escribir a mano; así no se cambia un comprobante ya emitido ni se crean duplicados, que `facturasprov` no impide.

## Nombres compartidos

- Atributo HTML `data-idempresa` en el `<select>` de `tipocomprobante` de ventas y compras, también cuando está deshabilitado. Valor: `(int)$model->idempresa`.
- Parámetro POST `idempresa` en la acción `busca_correlativo` de `EditFacturaCliente` y `EditFacturaProveedor`. La respuesta no cambia.

## Fase 1 · Corrección

### T01 · Tomar el rango de la empresa de la factura
- Agente: fs-desarrollador
- Depende de: ninguna
- Complejidad: alta
- Archivos: Lib/DGII/CommonModelFunctions.php, Extension/Model/FacturaCliente.php, Extension/Model/FacturaProveedor.php, Model/NCFRango.php, Extension/Controller/EditFacturaCliente.php, Extension/Controller/EditFacturaProveedor.php, Mod/SalesFooterHTMLMod.php, Mod/PurchasesFooterHTMLMod.php, .zipignore
- Hecha cuando:
  - `setCFRango()` busca el rango con `$document->idempresa`, con la misma firma, y su comentario dice que la empresa sale del documento.
  - Las extensiones de factura ya no asignan `idempresa` al cliente ni al proveedor, ni leen `default/idempresa`.
  - `getByTipoComprobante()` convierte `$idempresa` a entero. El resto de `NCFRango` no cambia.
  - Los dos selectores llevan `data-idempresa`. `busca_correlativo` usa el `idempresa` recibido, como entero; si falta o no es mayor que cero, usa `$this->empresa->idempresa`, como hoy.
  - No cambia nada más del guardado: una factura de venta con número lo conserva.
  - `.zipignore` excluye `specs/`.

### T02 · Consultar el correlativo de la empresa de la factura
- Agente: fs-ux
- Depende de: ninguna
- Complejidad: normal
- Archivos: Assets/JS/fsrd-ncf.js
- Hecha cuando: `verificarCorrelativoNCF()` envía a `busca_correlativo` el `idempresa` leído de `data-idempresa` en el momento de la consulta. Si el atributo no existe, no lo envía. No cambian su firma ni las funciones globales.

### T05 · Confirmar que las compras de emisión propia consumen un número en cada guardado
- Agente: fs-tester
- Depende de: T01
- Complejidad: normal
- Archivos: Test/main/NCFCompraPropiaTest.php (nuevo)
- Hecha cuando:
  - Hay una prueba por cada fila de la tabla «Número de las compras de emisión propia», con series B y E, que comprueba número, vencimiento y correlativo.
  - Otra prueba guarda una compra nueva con líneas como lo hace el núcleo (guardar, líneas y `Calculator::calculate` con guardado) y espera que consuma un solo número.
  - Se ejecutan antes de T06 y se informa de cuáles fallan y de cuántos números consume hoy una compra. Si el fallo no se reproduce, se devuelve al orquestador y T06 no se ejecuta.
  - Las pruebas limpian `$_REQUEST` y borran lo que crean, en una base de pruebas.

### T06 · Conservar el número de una compra de emisión propia
- Agente: fs-desarrollador
- Depende de: T01, T05
- Complejidad: alta
- Archivos: Extension/Model/FacturaProveedor.php
- Hecha cuando:
  - Se cumple la tabla «Número de las compras de emisión propia» y pasan las pruebas de T05.
  - El tipo, el número y el vencimiento guardados se leen de la base de datos, no de `getOriginal()`: `loadFromData()` puede cambiar esos valores originales.
  - La comparación usa el tipo definitivo, después de aplicar `$_REQUEST`.
  - No cambian las ventas ni las compras con NCF del proveedor.

## Fase 2 · Pruebas

### T03 · Pruebas con varias empresas en una instalación
- Agente: fs-tester
- Depende de: T01, T02, T05, T06
- Complejidad: alta
- Archivos: Test/main/NCFRangoMultiempresaTest.php (nuevo)
- Preparación: al menos dos empresas en la misma base, cada una con almacén y ejercicio, y rangos con correlativos distintos. La factura se asigna a su empresa por el almacén, como en la aplicación. Las pruebas limpian `$_REQUEST`, restauran `default/idempresa` y borran todo lo que crean. Usan una base de pruebas, nunca datos reales.
- Hecha cuando: pasan estos casos, y se comprueba que el 1 y el 2 fallan con el código de `master` (sin cambiar de rama la carpeta de trabajo):
  1. **Ventas, series B y E** (01 o 02, y 31 o 32): la factura de la segunda empresa toma número y vencimiento de su rango; el correlativo de ese rango sube 1 y el de la predeterminada no cambia.
  2. **Compras de emisión propia, series B y E** (11 o 13, y 41 o 43): lo mismo. Una compra con NCF del proveedor no consume ningún rango.
  3. **Correlativos independientes:** al alternar facturas de las dos empresas, cada una sigue su secuencia.
  4. **Otra predeterminada:** al cambiar `default/idempresa`, los resultados son los mismos.
  5. **Sin rango, con rango inactivo y con rango agotado**, en ventas y compras: la factura no se guarda, aparece el error del tipo y no cambia ningún rango de la otra empresa. El último número del rango sí se puede usar.
  6. **Mismo NCF:** dos empresas con rangos iguales guardan facturas de venta con el mismo número. Repetirlo en una misma empresa falla.
  7. **Documentos derivados** de la segunda empresa: la factura generada desde un albarán y la nota de crédito (04 y 34) usan los rangos de esa empresa.
  8. **Volver a guardar** una factura de venta con número, o una compra de emisión propia del mismo tipo, no cambia el número ni consume otro, en ninguna de las dos empresas.
  9. **`ncfCorrelativo()`** devuelve solo los rangos de la empresa pedida.
  10. **Una sola empresa:** la numeración es la de siempre.
- Además:
  - Pasa todo `Test/main`, incluidas las pruebas de T05.
  - En pantalla o con una petición equivalente, un usuario de la primera empresa consulta `busca_correlativo` con y sin `idempresa`, en ventas y compras, y recibe los rangos correctos.
  - Si el entorno lo permite, se repiten los casos 1 y 2 con feRepublicaDominicana activo, sin modificar su carpeta: un rango E de producción activo sigue asignándose.
  - Informa de lo que no pudo ejecutar.

## Fase 3 · Documentación

### T04 · Documentar los rangos con varias empresas
- Agente: fs-documentador
- Depende de: T03
- Complejidad: normal
- Archivos: docs/configuracion/rangos.es.md, docs/configuracion/rangos.en.md, docs/referencia/errores-comunes.es.md, docs/referencia/errores-comunes.en.md, docs/facturas/compras.es.md, docs/facturas/compras.en.md
- Hecha cuando, en español e inglés:
  - Se explica que cada empresa usa sus propios rangos y que la empresa de la factura sale del almacén.
  - Se explica que un rango nuevo se guarda en la empresa del usuario que lo crea, que la pantalla no muestra de qué empresa es cada rango y que, para cargar el de otra empresa, hay que usar un usuario asignado a ella.
  - La página de compras explica, para los tipos 11, 13, 41 y 43: el número sale del rango y no se escribe a mano, se conserva al volver a guardar, y al cambiar de tipo se asigna otro y el anterior no se reutiliza (consultar con el contador cómo tratarlo). Si se pasa a un tipo del proveedor, hay que escribir su NCF.
  - Se avisa a quien actualiza: una empresa sin rangos propios no podrá facturar hasta cargarlos. Las facturas que ya recibieron números de otra empresa no se corrigen solas: hay que revisarlas con el contador.
  - Se explica que, si una factura antigua ya ocupa un número del rango nuevo de esa empresa, la venta no se guarda hasta ajustar el correlativo.
  - No hace falta una captura nueva, porque la pantalla de rangos no cambia.

## Fase 4 · Versión 1.41

### T07 · Subir la versión del plugin
- Agente: fs-desarrollador
- Depende de: T03
- Complejidad: normal
- Archivos: facturascripts.ini
- Hecha cuando: `version = 1.41`. `min_version` no cambia.

### T08 · Registro de cambios y novedades de la 1.41
- Agente: fs-documentador
- Depende de: T04, T07
- Complejidad: normal
- Archivos: CHANGELOG-1.41.md (nuevo), README.md, docs/novedades/version-1-41.es.md (nuevo), docs/novedades/version-1-41.en.md (nuevo), docs/index.es.md, docs/index.en.md, mkdocs.yml
- Hecha cuando:
  - `CHANGELOG-1.41.md` sigue el formato del de la 1.40 y recoge las dos correcciones: rango por empresa, y número estable en las compras de emisión propia.
  - El registro y las novedades avisan de qué hacer al actualizar: cargar los rangos de cada empresa antes de facturar y revisar con el contador las facturas ya numeradas con rangos de otra empresa y los números que se saltaron en compras. Indican que el plugin no los corrige solo.
  - `README.md` y las dos portadas de `docs/` indican la 1.41 y enlazan a sus novedades. La versión de FacturaScripts que citan es la que se probó en T03.
  - `mkdocs.yml` incluye la página nueva en el menú, con su traducción, y conserva la de la 1.40.
  - Solo se afirma lo que confirmaron las pruebas.

### T09 · Auditoría de seguridad de la 1.41
- Agente: fs-auditor
- Depende de: T01, T02, T03, T04, T05, T06, T07, T08
- Complejidad: alta
- Archivos: specs/auditorias/ (su informe)
- Hecha cuando: el informe cubre la versión y revisa en especial el parámetro `idempresa` de `busca_correlativo` (conversión a entero, acceso a rangos de otra empresa) y que `specs/` no viaje en el ZIP. No quedan hallazgos críticos ni altos. Si se cambia código por ella, se repiten T03 y T09.

La etiqueta, el ZIP, el envío a GitHub y la publicación son de Joe: no forman parte de estas tareas.
