# Limitaciones y pendientes conocidos

## Alcance del plugin

- **No firma ni transmite e-CF.** Registra y reporta los datos; la emisión electrónica la hace otro sistema.
  Ver [comprobantes electrónicos](../facturas/ecf.md).
- **Compatibilidad con otros plugins.** El plugin modifica los formularios de factura de venta y de compra. No es
  completamente compatible con otros plugins que hagan lo mismo. Ante un conflicto, contacte primero al soporte del
  otro plugin y luego valide con este.
- **Consulta de RNC externa.** Requiere Internet y envía el número consultado a un servicio de terceros.
  Ver [búsqueda de RNC](../busqueda/rnc.md).

## Notas de crédito y débito

- *Factura a Modificar* aparece solo con el tipo **33**. *Código de Modificación* aparece con los tipos 33 y 34; la
  nota de débito física (03) y la de crédito física (04) no lo muestran.
- Las notas 34 guardadas desde la pantalla con la versión 1.41 pueden haber perdido su código de modificación. Las
  notas 33 de venta creadas con una versión anterior pueden haber perdido además el tipo de pago, el tipo de
  movimiento, la fecha de firma y el código de seguridad. El plugin no los recupera solo; ver
  [versión 1.42](../novedades/version-1-42.md).
- Los códigos de modificación **4** y **5** (facturas 31 y 32) existen en el catálogo, pero hoy no se pueden elegir
  desde una pantalla.
- Las notas de débito no se generan desde *Devoluciones*.

## Impuestos y reportes

- Las **fórmulas del ISC** específico están pendientes de validar contra la Ley 253-12 y la descripción técnica
  del e-CF. También está abierta la decisión de si la base del ITBIS debe incluir el ISC.
- Las **notas de crédito por importe** (líneas sin producto) funcionan si el importe se digita en negativo. El plugin
  rechaza la nota de crédito (04 o 34) con importe positivo, la de débito (03 o 33) con importe negativo, la que, sumada
  a las demás notas vigentes de la misma factura, supere su total, y la que modifique una factura anulada o de otro
  cliente, proveedor, empresa o divisa. Una nota guardada antes de esta versión que incumpla la regla no se podrá volver
  a guardar hasta corregirla. Una nota sin factura original solo se valida por su signo. Ver [notas de crédito y débito](../facturas/notas.md).
- Una línea **sin producto** se informa como bien en el 606; no hay forma de marcarla como servicio.
- En el **606**, el campo 14 (**ITBIS llevado al costo**) va siempre en blanco y todo el ITBIS queda como ITBIS por
  adelantar (campo 15), porque el plugin no tiene dato que indique qué ITBIS se lleva al costo. Si su contador lleva
  parte al costo, ajústelo en el archivo antes de presentarlo.
- El TXT todavía no llena las columnas de ISC, otros impuestos y propina legal con las plantillas oficiales.
- **Una retención por documento:** FacturaScripts guarda un solo porcentaje de retención por línea, por lo que no se
  pueden combinar ISR e ITBIS en la misma factura. Ver [Retenciones](../configuracion/retenciones.md).
- La **fecha de retención** del 607 es la fecha de la factura, no la fecha en que el tercero retuvo.
- Las columnas de **ITBIS sujeto a proporcionalidad, ITBIS por adelantar y ITBIS/ISR percibidos** de las tablas 606
  y 607 no se llenan con los datos de las facturas.
- Las facturas guardadas antes de la versión 1.36 no tienen guardado el reparto de la retención entre ISR e ITBIS.
- Formatos 609 (pagos al exterior) y 623 (ventas al Estado) no están implementados.

## Cómo reportar un problema

Abra un *issue* en [GitHub](https://github.com/joenilson/fsRepublicaDominicana/issues) indicando la versión del
plugin, la de FacturaScripts, el tipo de comprobante involucrado y, si puede, una captura sin datos reales.
