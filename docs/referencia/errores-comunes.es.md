# Errores comunes

Mensajes que FacturaScripts o el plugin muestran con frecuencia, por qué aparecen y cómo resolverlos.

## La factura con retención se guarda, pero no se contabiliza

Al guardar o emitir una factura con retención de ISR o de ITBIS aparecen mensajes como estos y la factura queda
**sin asiento contable**:

- *Subcuenta de retenciones no encontrada* (ventas)
- *Subcuenta de retenciones (provisión) … no encontrada en el ejercicio 2026* (compras)
- *Error en las líneas de retención de ventas* / *Error en las líneas de retención de compras*
- *Eliminado Asiento …*

Los importes de la factura, los reportes 606/607 y el PDF son correctos. Lo que falta es la configuración
contable: FacturaScripts no sabe en qué subcuenta registrar lo retenido.

### Cómo busca FacturaScripts la subcuenta

1. La **subcuenta de la retención**, en **Contabilidad → Retenciones**:
    - *Subcuenta de retenciones de ventas*: lo que el cliente le retiene a usted (un saldo a su favor ante la DGII).
    - *Subcuenta de retenciones de compras*: lo que usted le retiene al proveedor (una cuenta por pagar a la DGII).
2. Si la retención no tiene subcuenta, la **cuenta especial** del ejercicio, en **Contabilidad → Cuentas**
   (campo *Cuenta especial*):
    - `IRPF` (*Cuentas de retenciones IRPF*) para las ventas.
    - `IRPFPR` (*Cuentas de retenciones para proveedores IRPF*) para las compras.

Si no encuentra ninguna de las dos, no genera el asiento.

### Solución

- **Recomendado:** abra cada retención que use (`RETEN30`, `RETEN100`, `RETISR1`…`RETISR9` o las suyas) e indique la
  subcuenta de ventas y la de compras. Así el ITBIS retenido y el ISR retenido quedan en subcuentas separadas, que es
  como se declaran (IT-1 e IR-17).
    - Las retenciones de ISR del plugin (`RETISR1`…`RETISR9`) toman solas `01040001` (ventas) y `02010609`
      (compras) al instalar o actualizar el plugin, si esas subcuentas existen y la retención no tiene otra. Si las
      crea después, pulse *Reconstruir* en **Administrador → Plugins**.
- **Alternativa:** marque en el plan contable del ejercicio una cuenta con la cuenta especial `IRPF` y otra con
  `IRPFPR`. Todas las retenciones sin subcuenta propia irán a esas cuentas.

La configuración es **por ejercicio**: al abrir un ejercicio nuevo revise que las subcuentas existan en él.

Después de configurarlo, las facturas que quedaron sin asiento se pueden contabilizar de nuevo desde la propia
factura.

!!! note "Retenciones de ITBIS antes de la versión 1.39"
    Hasta la versión 1.38 las facturas con retención de ITBIS (`RETEN30`, `RETEN100`) mostraban además
    *No se ha encontrado la retención del 5.4% en Contabilidad → Retenciones* (o del 18 %), aunque la retención
    existiera. El plugin guarda la retención de ITBIS como porcentaje sobre el neto (30 % del ITBIS al 18 % = 5.4 %)
    y FacturaScripts le quitaba a la línea el código de la retención. Desde la versión 1.39 la línea lo conserva.
    No cree una retención del 5.4 % para evitar el mensaje: actualice el plugin y vuelva a guardar la factura.

## No hay rango de NCF para …

*No hay rango de NCF para Facturas con Valor Fiscal* (o para el tipo de comprobante que corresponda) aparece al
guardar una factura cuyo tipo de comprobante no tiene un rango activo en la empresa de la factura.

Cree o active el rango en **Rangos de NCF** para esa empresa y ese tipo, con correlativo disponible y fecha de
vencimiento vigente. Ver [rangos de NCF](../configuracion/rangos.md).

## La nota de crédito o de débito no se deja guardar

| Mensaje | Qué corregir |
|---------|--------------|
| *Una nota de crédito debe restar: el importe tiene que ser negativo.* | Digite las cantidades o el importe en negativo. |
| *Una nota de débito debe sumar: el importe tiene que ser positivo.* | Digite las cantidades o el importe en positivo. |
| *La nota de crédito (…) supera el saldo de la factura que modifica …* | La suma de las notas de crédito vigentes no puede pasar del total de la factura. |
| *La factura que modifica la nota debe ser vigente (no anulada) y del mismo cliente o proveedor, empresa y divisa.* | Elija la factura correcta en *Factura a Modificar*. |

Ver [notas de crédito y débito](../facturas/notas.md).

## Faltan columnas, traducciones o catálogos después de actualizar

Tras subir una versión nueva del plugin, campos que no aparecen, textos en inglés o catálogos incompletos (tipos de
comprobante, impuestos adicionales, retenciones) indican que no se reconstruyó FacturaScripts.

Vaya a **Administrador → Plugins** y pulse **Reconstruir**. Ver [instalación](../instalacion.md).
