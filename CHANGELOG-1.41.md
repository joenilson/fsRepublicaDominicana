# fsRepublicaDominicana 1.41

Localización contable y fiscal para República Dominicana. Esta versión corrige dos errores en la numeración de NCF y e-NCF: el rango sale de la empresa de la factura y las compras de emisión propia conservan su número. Todo lo anterior está en el [changelog de la 1.40](CHANGELOG-1.40.md).

**Requisitos:** FacturaScripts 2026 o superior y PHP 8.2 o superior. Probado en FacturaScripts 2026.95, PHP 8.2 y PostgreSQL.

> **Importante al actualizar:**
> 1. Pulse *Reconstruir* en Administrador → Plugins.
> 2. Cargue los rangos de **cada empresa** antes de facturar. Una empresa sin rangos propios ya no puede usar los de otra. Un rango nuevo se guarda en la empresa del usuario que lo crea.
> 3. Revise con su contador las facturas numeradas con rangos de otra empresa y los números que se saltaron en las compras de emisión propia. El plugin no los corrige solo.

---

## Correcciones
- **Rango de la empresa de la factura.** Las facturas de venta y de compra toman el NCF o e-NCF, y su vencimiento, del rango de su propia empresa. Antes se usaba siempre el de la empresa predeterminada.
  - La empresa de la factura es la del almacén elegido.
  - Si la empresa no tiene un rango activo con números libres para ese tipo de comprobante, la factura no se guarda y se muestra un error.
- **Número estable en las compras de emisión propia (11, 13, 41 y 43).** Al volver a guardar la factura con el mismo tipo, conserva su número y su vencimiento. Antes, cada guardado consumía otro número del rango, también con una sola empresa.
  - Si se cambia a otro de estos tipos, toma el siguiente número del rango del tipo nuevo. El número anterior no se reutiliza.
- ***Restaurar datos originales* en Tipos de Pago.** El botón vuelve a cargar los tipos de pago. Antes dejaba el catálogo vacío.
  - Si lo usó en una versión anterior, puede tener ese catálogo vacío: pulse de nuevo el botón después de actualizar.
  - Si la restauración falla, los catálogos de tipos de comprobante, pago, movimiento y anulación se quedan como estaban y se muestra un error.
- Mejoras de seguridad.

---

## Cambios internos
- `CommonModelFunctions::setCFRango()` busca el rango con la empresa del documento. Su firma no cambia.
- La acción `busca_correlativo` de `EditFacturaCliente` y `EditFacturaProveedor` acepta el parámetro opcional `idempresa`. Sin él, usa la empresa del usuario, como antes. De cada rango devuelve solo `fechavencimiento`.
- Se eliminan la acción obsoleta `busca_tipo` y la acción `busca_correlativo` de `ListNCFRango`. El plugin ya no las usaba.
- El selector `tipocomprobante` de las facturas incluye el atributo `data-idempresa`.
