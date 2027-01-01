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

## Fase 5 · Versión 1.42: código de modificación en las notas de crédito

Rama: `fix/codigo-modificacion-nota-credito`. La 1.41 ya está publicada.

Orden: T10 y T11 en paralelo → T16 y T17 en paralelo → T12 → T13 y T14 en paralelo → T15. T16 y T17 se añadieron después, al encontrar T12 el fallo de la nota 33.

Decisiones de Joe (2027-01-01):

- **D4:** se corrige en la 1.42 que el primer guardado de una nota de débito 33 de venta, con la factura a modificar ya elegida, borre el código y otros datos (T16). El fallo ya estaba en la 1.41.
- **D5:** el selector muestra también el código guardado en el documento aunque esté inactivo, en 33 y 34 (T17).

Fallo, indicado por Joe: al guardar desde la pantalla una nota de crédito electrónica (34), se borra su código de modificación y el selector no aparece. Ocurre en ventas y compras.

| Tipo | Código de modificación | Factura a modificar |
|---|---|---|
| 33 | Selector visible; se guarda 1, 2 o 3 | Selector visible, como en la 1.41 |
| 34 | Selector visible; se guarda 1, 2 o 3 | Selector oculto. La factura original la pone la devolución del núcleo y el formulario no la cambia |
| Los demás, incluido 04 | Selector oculto; se guarda vacío | Selector oculto |

«Notas de crédito» es aquí el tipo 34: `NCFModificacion::codigosPorTipoComprobante()` no admite códigos para el 04. El código sigue siendo opcional: si el usuario elige la opción vacía, se guarda vacío.

Nombres compartidos, que no cambian: campos `ncfcodigomodificacion` e `idfacturarect`, contenedores `divNcfCodigoModificacion` y `divIdFacturaRect`, clase `d-none` para ocultar y función `toggleNotaDebitoFields`.

### T10 · Conservar y mostrar el código de modificación en el 34
- Agente: fs-desarrollador
- Depende de: ninguna
- Complejidad: alta
- Archivos: Mod/SalesFooterHTMLMod.php, Mod/PurchasesFooterHTMLMod.php
- Hecha cuando, en los dos archivos:
  - `applyBefore()` conserva el código 1, 2 o 3 en los tipos 33 y 34, y lo deja vacío en los demás.
  - `ncfCodigoModificacion()` muestra el selector en 33 y 34, con el código guardado seleccionado.
  - `facturaModificada()` y la asignación de `idfacturarect` y `codigorect` siguen siendo solo para el 33.
  - No cambian las extensiones de modelo, `NCFModificacion` ni las firmas públicas.

### T11 · Mostrar el código al elegir el tipo 34 en pantalla
- Agente: fs-ux
- Depende de: ninguna
- Complejidad: normal
- Archivos: Assets/JS/fsrd-taxes.js
- Hecha cuando:
  - `toggleNotaDebitoFields()` muestra `divNcfCodigoModificacion` en 33 y 34, y `divIdFacturaRect` solo en 33.
  - Cada selector se vacía solo cuando queda oculto: al pasar de 33 a 34 se conserva el código y se vacía la factura a modificar.
  - Funciona igual al cambiar el tipo a mano y al cargar un XML, sin tocar `fsrd-ncf.js` ni `fsrd-ecf.js`.
  - No cambian el nombre de la función ni su versión global, y los comentarios del archivo describen el comportamiento nuevo.

### T16 · Conservar los datos de la nota de débito en su primer guardado
- Agente: fs-desarrollador
- Depende de: T10
- Complejidad: alta
- Archivos: Extension/Model/FacturaCliente.php
- Causa: `saveBefore()` trata como devolución toda factura nueva con `codigorect` y llama a `cleanRefundData()`. `applyBefore()` asigna `codigorect` a la nota 33, así que también la limpia.
- Regla: una factura nueva con `codigorect` es una nota de débito si su tipo es 33 y su `numeroncf` está vacío o es distinto del de la factura original. No se limpia. En cualquier otro caso se limpia, como en la 1.41.
- No basta con mirar el tipo: la devolución del núcleo copia todos los datos de la original, así que la devolución de una nota 33 también llega con tipo 33 y con su número. Si no se limpiara, repetiría el NCF y no pasaría a 34.
- Hecha cuando:
  - Se cumple la regla y pasa `testNotaDeDebitoGuardaCodigoYFactura`.
  - La nota 33 conserva código de modificación, tipo de pago, tipo de movimiento, fecha de firma y código de seguridad. Si trae número, conserva también el número y el vencimiento; si no, toma los dos del rango.
  - No cambian `cleanRefundData()`, `applyBefore()` ni las compras.

### T17 · Mostrar el código guardado aunque esté inactivo
- Agente: fs-desarrollador
- Depende de: T10
- Complejidad: normal
- Archivos: Mod/SalesFooterHTMLMod.php, Mod/PurchasesFooterHTMLMod.php
- Hecha cuando, en los dos archivos:
  - `ncfCodigoModificacion()` ofrece los códigos 1, 2 y 3 activos y, además, el que tenga el documento aunque esté inactivo, seleccionado y en su orden.
  - No ofrece los demás códigos inactivos, ni el 4 ni el 5.
  - No cambia `applyBefore()`.

### T12 · Pruebas del código de modificación en notas
- Agente: fs-tester
- Depende de: T10, T11, T16, T17
- Complejidad: alta
- Archivos: Test/main/CodigoModificacionNotasTest.php (nuevo; ya tiene los casos 1 a 6, faltan el 7, el 8 y el 9)
- Preparación: base de pruebas. Las pruebas limpian `$_REQUEST`, borran lo que crean y restauran el estado de los códigos que desactiven.
- Hecha cuando pasan estos casos, en ventas y en compras salvo los que indican solo ventas, y se comprueba que el caso 1, la parte del tipo 34 del caso 6, el 7 y el 9 fallan con el código de `master` (sin cambiar de rama la carpeta de trabajo):
  1. **Guardado en el 34:** una nota de crédito con factura original pasa por `applyBefore()` con el código 1, 2 o 3, se guarda y, al releerla de la base de datos, lo conserva.
  2. **Volver a guardar el 34:** si el formulario no trae el campo, conserva el código; si trae otro válido, lo cambia; si lo trae vacío, queda vacío.
  3. **Valores no admitidos:** en el 34, los códigos 4, 5 o uno inexistente quedan vacíos. En 03, 04, 31 y 32, enviar el código 1 también lo deja vacío.
  4. **Factura original del 34:** si el formulario trae otra `idfacturarect`, no cambian `idfacturarect` ni `codigorect`.
  5. **Nota de débito 33:** sigue guardando el código y la factura a modificar.
  6. **Visibilidad con `renderField()`:** el selector de código se ve en 33 y 34, ofrece 1, 2 y 3 y marca el guardado; en los demás tipos lleva `d-none`. El de factura a modificar se ve solo en 33.
  7. **Primer guardado de la nota 33 (solo ventas):** con la factura a modificar ya elegida, conserva código, tipo de pago, tipo de movimiento, fecha de firma y código de seguridad. Sin número, toma número y vencimiento del rango 33; con un número propio, conserva los dos. Se prueba sobre una factura original 31 y sobre otra nota 33.
  8. **Devoluciones reales (solo ventas):** creadas como el núcleo (`loadFromData()` con los datos de la original y `dontCopyFields()`, más `codigorect` e `idfacturarect`). La de una 01 pasa a 04, y las de una 31 y una 33 pasan a 34. Toman un número nuevo y no heredan código, firma ni código de seguridad. Con `ncfcodigomodificacionr`, la 34 guarda el código elegido. Una 33 indicada expresamente que copie el número de la original 31 también se limpia y toma número nuevo.
  9. **Código inactivo:** con el código guardado desactivado, `renderField()` lo ofrece seleccionado en 33 y 34, y al volver a guardar con él se conserva. Otro código inactivo que el documento no tenga no aparece.
- Además:
  - Se ejecuta `toggleNotaDebitoFields()` con los cambios 33 → 34, 34 → 33, 34 → 04 y 04 → 34, y se comprueban visibilidad y valores. Si el entorno no permite ejecutar JavaScript, se informa y lo comprueba T14 en el navegador.
  - Pasa todo `Test/main`.
  - Informa de lo que no pudo ejecutar.

### T13 · Versión 1.42 y registro de cambios
- Agente: fs-desarrollador (el guardián no permite a fs-documentador escribir estos archivos; ver T08 en `ESTADO.md`)
- Depende de: T12
- Complejidad: normal
- Archivos: facturascripts.ini, CHANGELOG-1.42.md (nuevo), README.md, mkdocs.yml
- Hecha cuando:
  - `version = 1.42`. `min_version` no cambia.
  - `CHANGELOG-1.42.md` sigue el formato del de la 1.41, recoge las tres correcciones (código en el 34, en ventas y compras; primer guardado de la nota 33 de venta; código inactivo en el selector) y avisa de que los datos ya borrados no se recuperan solos.
  - `README.md` indica la 1.42 y enlaza a su registro de cambios.
  - `mkdocs.yml` añade al menú «Versión 1.42: código de modificación en las notas» (`novedades/version-1-42.md`), con su traducción «Version 1.42: modification code on notes», y conserva las anteriores.
  - Solo se afirma lo que confirmaron las pruebas.

### T14 · Documentar el código de modificación en las notas
- Agente: fs-documentador
- Depende de: T12
- Complejidad: normal
- Archivos: docs/facturas/notas, docs/referencia/codigos-modificacion, docs/referencia/limitaciones, docs/desarrollo/javascript, docs/index y docs/novedades/version-1-42 (nueva), cada una en `.es.md` y `.en.md`; docs/assets/img/nota-credito-34.png
- Hecha cuando, en español e inglés:
  - Se explica que el código se elige en *Nueva devolución* y que, en el 34, también se ve y se puede cambiar en la factura mientras sea editable. *Factura a Modificar* sigue siendo solo del 33, y el 04 no lleva código.
  - Ya no queda ninguna frase que diga que los dos selectores aparecen solo con el tipo 33.
  - La página de códigos explica que un código desactivado deja de ofrecerse en la factura, pero se sigue mostrando y se conserva en los documentos que ya lo tienen.
  - Las novedades explican las tres correcciones y qué hacer al actualizar: revisar las notas 34 guardadas desde la pantalla (ventas y compras) y las notas 33 de venta creadas con una versión anterior. Las 34 pueden haber perdido el código; las 33, también los otros datos que confirme el caso 7 de T12. El plugin no los recupera solo.
  - Las portadas indican la 1.42 y enlazan a sus novedades. La versión de FacturaScripts que citan es la que se probó en T12.
  - La captura de la nota 34 muestra el selector con un código. Al hacerla se comprueba en el navegador que, al guardar y recargar la nota, el código sigue ahí.

### T15 · Auditoría de seguridad de la 1.42
- Agente: fs-auditor
- Depende de: T10, T11, T12, T13, T14, T16, T17
- Complejidad: alta
- Archivos: specs/auditorias/1.42.md (nuevo)
- Hecha cuando: el informe cubre los cambios desde la 1.41 y revisa en especial que el código recibido se valide contra los permitidos, que el formulario de una nota 34 no pueda cambiar su factura original, que ninguna devolución evite la limpieza y repita el NCF de la original (T16) y que el HTML del selector salga escapado. No quedan hallazgos críticos ni altos. Si se cambia código por ella, se repiten T12 y T15.

La etiqueta, el ZIP, el envío a GitHub y la publicación de la 1.42 también son de Joe.
