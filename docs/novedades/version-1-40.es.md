# Versión 1.40: contabilización de retenciones de ITBIS e ISR

**Requisitos:** FacturaScripts 2026 o superior y PHP 8.2 o superior. Probado en FacturaScripts 2026.8.

Esta actualización junta las versiones 1.39 y 1.40, que tratan sobre los asientos contables de las facturas con
retención. Los importes, los reportes 606 y 607 y el PDF no cambian.

## Qué hay de nuevo

**1.39: las facturas con retención de ITBIS ya se pueden contabilizar.**
Las facturas de venta y de compra con retención de ITBIS (`RETEN30` y `RETEN100`) se guardaban con los importes
correctos, pero **no generaban el asiento contable**. FacturaScripts mostraba *No se ha encontrado la retención del
5.4% en Contabilidad → Retenciones* (o del 18 %) y borraba el asiento. Ahora el asiento se genera.

**1.40: las retenciones de ISR toman sus subcuentas solas.**
Al instalar o actualizar el plugin, las retenciones `RETISR1` a `RETISR9` que no tengan subcuenta reciben la
subcuenta de ventas `01040001` y la de compras `02010609`, siempre que esas subcuentas existan en su plan contable.
Si una retención ya tiene otra subcuenta, no se cambia.

**Documentación:** página nueva de [errores comunes](../referencia/errores-comunes.md) con estos casos y otros
mensajes frecuentes.

## Por qué hace falta configurar algo

Para que una factura con retención genere su asiento, **cada retención necesita una subcuenta de ventas y una de
compras**. Sin ellas aparece *Subcuenta de retenciones no encontrada* y la factura queda sin asiento. El plan de
cuentas de República Dominicana que instala FacturaScripts no trae esas subcuentas, así que hay que crearlas.

## Paso 1: cree las cuentas en el plan contable del ejercicio

En **Contabilidad → Cuentas**:

| Tipo | Código | Descripción | Dentro de |
|------|--------|-------------|-----------|
| Cuenta | `010804` | Impuestos retenidos por terceros | `0108` Otros Activos |
| Subcuenta | `01080401` | ITBIS retenido por clientes | `010804` |
| Subcuenta | `01040001` | ISR retenido por clientes | `0104` Anticipo impuesto sobre la renta |
| Subcuenta | `02010608` | Retención ITBIS a terceros por pagar | `020106` Retenciones y acumulaciones por pagar |
| Subcuenta | `02010609` | Retención ISR a terceros por pagar | `020106` Retenciones y acumulaciones por pagar |

- Las de **ventas** (`01080401` y `01040001`) son **activo**: lo que el cliente le retiene a usted es un saldo a su
  favor ante la DGII, que compensa en el IT-1 y en el IR-2.
- Las de **compras** (`02010608` y `02010609`) son **pasivo**: lo que usted le retiene al proveedor lo debe pagar
  a la DGII (IT-1 e IR-17).

!!! tip "Opción para el ITBIS retenido en compras"
    El plan ya trae la subcuenta `02010602` "ITBIS" dentro de `020106`. Si prefiere usarla, no cree `02010608` y
    póngala como subcuenta de compras de `RETEN30` y `RETEN100` en el paso 3. Use una u otra, no las dos, para que
    todo el ITBIS retenido quede en la misma subcuenta.

Los códigos corresponden al plan de cuentas de República Dominicana que instala FacturaScripts, con subcuentas de
8 dígitos. Si su plan es otro o sus subcuentas tienen otra longitud, use los códigos equivalentes y asigne las
subcuentas a mano a todas las retenciones en el paso 3.

## Paso 2: actualice el plugin

1. Suba el ZIP de la versión 1.40 desde **Administrador → Plugins**.
2. Pulse **Reconstruir**.

Al reconstruir, `RETISR1` a `RETISR9` toman `01040001` y `02010609`. Si creó las subcuentas después de actualizar,
pulse **Reconstruir** otra vez. Ver [instalación](../instalacion.md).

## Paso 3: revise las retenciones

En **Contabilidad → Retenciones** debe quedar así:

| Retención | Subcuenta de ventas | Subcuenta de compras | ¿Quién la pone? |
|-----------|---------------------|----------------------|-----------------|
| `RETEN30` | `01080401` | `02010608` (o `02010602`) | **Usted, a mano** |
| `RETEN100` | `01080401` | `02010608` (o `02010602`) | **Usted, a mano** |
| `RETISR1` a `RETISR9` | `01040001` | `02010609` | El plugin, al reconstruir |

Si creó retenciones propias, asígneles las subcuentas que les correspondan según sean de ITBIS o de ISR. Ver
[retenciones](../configuracion/retenciones.md).

## Paso 4: cada ejercicio nuevo

Al abrir un ejercicio nuevo, confirme que estas subcuentas existan también en él.

## Facturas que quedaron sin asiento

Las facturas con retención guardadas antes de esta configuración se pueden contabilizar de nuevo desde la propia
factura, después de hacer los pasos anteriores.

!!! warning
    No cree una retención del 5.4 % para quitar el aviso anterior: actualice el plugin y vuelva a guardar la factura.

## Si usa las cuentas especiales IRPF / IRPFPR

Si en su plan marcó cuentas con las cuentas especiales `IRPF` (ventas) e `IRPFPR` (compras) y no crea las
subcuentas del paso 1, todo sigue igual: el plugin no asigna subcuentas que no existan, y las retenciones siguen
usando esas cuentas especiales. Tenga en cuenta que así el ITBIS retenido y el ISR retenido quedan mezclados en la
misma cuenta.

---

Detalle de los mensajes y de cómo busca FacturaScripts la subcuenta:
[la factura con retención se guarda, pero no se contabiliza](../referencia/errores-comunes.md#la-factura-con-retencion-se-guarda-pero-no-se-contabiliza).

Confirme con su contador la ubicación de las cuentas en su plan contable.
