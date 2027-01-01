# Versión 1.41: rangos de NCF por empresa y compras de emisión propia

**Requisitos:** FacturaScripts 2026 o superior y PHP 8.2 o superior. Probado en FacturaScripts 2026.95, PHP 8.2 y PostgreSQL.

Esta actualización corrige dos cosas del NCF. Las facturas de venta y de compra ya no toman el rango de la empresa
predeterminada, sino el de su propia empresa. Y las compras de emisión propia conservan su número al volver a
guardarlas. Lo anterior está en la [versión 1.40](version-1-40.md).

## Qué hay de nuevo

**El rango sale de la empresa de la factura.**
La empresa de una factura es la del almacén elegido en ella. Antes, el plugin tomaba el rango de la empresa
predeterminada, aunque la factura fuera de otra empresa de la instalación. Ahora cada empresa usa solo sus propios
rangos. Una empresa sin rangos propios no puede facturar un tipo de comprobante hasta que cargue los suyos.

**Las compras de emisión propia no consumen otro número al volver a guardar.**
Los comprobantes 11, 13, 41 y 43 toman su número del rango de la empresa. Antes, cada guardado consumía otro número,
aunque fuera con una sola empresa. Ahora:

- Una factura nueva toma el siguiente número del rango.
- Al volver a guardarla con el mismo tipo, conserva su número y su vencimiento.
- Al cambiar a otro de estos tipos, toma el siguiente número del rango del tipo nuevo. El número anterior no se reutiliza.

Ver [facturas de compra](../facturas/compras.es.md#comprobantes-que-emite-su-empresa).

## Qué hacer al actualizar

1. Suba el ZIP de la versión 1.41 desde **Administrador → Plugins**.
2. Pulse **Reconstruir**.
3. Cargue los rangos de NCF de **cada empresa** antes de facturar. Hágalo con un usuario asignado a esa empresa, porque
   un rango nuevo se guarda en la empresa del usuario que lo crea. Ver
   [rangos de NCF](../configuracion/rangos.es.md#varias-empresas-en-una-instalacion).
4. Revise con su contador lo que ya estaba numerado antes de esta versión:
   - Las facturas que recibieron números de los rangos de **otra empresa**. El plugin no las corrige solo.
   - Los **números que se saltaron en las compras de emisión propia**, porque cada guardado consumía uno. El plugin
     tampoco los recupera ni los reasigna.
5. Si el catálogo de tipos de pago quedó vacío con una versión anterior, pulse de nuevo **Restaurar datos originales**.

!!! warning
    La actualización no cambia los números ya asignados. Si una venta no se guarda después de cargar los rangos, es
    porque su número ya lo usa otra factura de la misma empresa: ajuste el correlativo del rango. Ver
    [errores comunes](../referencia/errores-comunes.es.md#la-venta-no-se-guarda-porque-el-ncf-ya-existe).

## Otras mejoras

- **Restaurar datos originales** de los tipos de pago ya funciona. Antes podía dejar el catálogo vacío.
- Los cuatro catálogos ya no quedan a medias si la restauración falla.
- Mejoras de seguridad.

## Cómo se comprobó

Las pruebas de `Test/main` pasaron con FacturaScripts 2026.95, PHP 8.2 y PostgreSQL. Cubren varias empresas en una misma
instalación, con series B y E, y el número de las compras de emisión propia al guardarlas de nuevo. También pasaron las
pruebas de restaurar datos originales. No se probó con MySQL.

---

Cambios completos en el [changelog de la 1.41](https://github.com/joenilson/fsRepublicaDominicana/blob/master/CHANGELOG-1.41.md).
