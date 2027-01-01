# Rangos de NCF

El **Maestro de NCF** (*Contabilidad → República Dominicana → Maestro de NCF*) guarda las secuencias que la DGII
le autorizó. El plugin toma el siguiente número del rango activo cada vez que guarda una factura.

![Maestro de NCF](../assets/img/ncf-rangos.png)

## Campos de un rango

| Campo | Descripción |
|-------|-------------|
| **Tipo de comprobante** | Tipo de NCF al que pertenece el rango (ver [catálogo](../referencia/tipos-comprobante.md)). |
| **Serie** | `B` para comprobantes físicos y `E` para electrónicos (e-CF). |
| **Solicitud / Autorización** | Números entregados por la DGII al autorizar la secuencia. |
| **Correlativo inicial / final** | Límites de la secuencia autorizada. |
| **Correlativo actual** | Próximo número a utilizar. Lo incrementa el plugin. |
| **Fecha de vencimiento** | Vigencia de la secuencia. Se copia a la factura como fecha de vencimiento del NCF. |
| **Estado** | Solo los rangos activos se usan al facturar. |

## Formato del NCF generado

El NCF se arma como **serie + tipo + correlativo con ceros a la izquierda**:

| Serie | Largo del correlativo | Ejemplo |
|-------|-----------------------|---------|
| `B` (físico) | 8 dígitos | `B0100000001` |
| `E` (electrónico) | 10 dígitos | `E310000000001` |

## Cómo se elige el rango

Al guardar una factura sin NCF, el plugin busca, para la empresa de la factura (la del almacén elegido en ella) y el tipo de comprobante, un rango
**activo** cuyo correlativo actual no supere el correlativo final. Si no encuentra ninguno muestra el error
*no hay rango de NCF para el tipo* y la factura no se guarda.

!!! tip "Evite quedarse sin secuencia"
    Cargue la siguiente autorización antes de agotar el rango actual. Con un rango agotado y sin otro activo,
    no se podrán emitir facturas de ese tipo.

El correlativo puede llegar al final del rango: el último número (igual al *correlativo final*) todavía se usa. Después
el rango queda agotado y hay que cargar otro.

## Varias empresas en una instalación

Cada empresa usa solo sus propios rangos. La empresa de una factura sale del almacén elegido en ella, y el plugin
busca el rango en esa empresa. Un rango de otra empresa no se usa, aunque tenga el mismo tipo de comprobante y la
misma serie.

Por eso dos empresas pueden tener el mismo número de NCF. Lo que no se repite es el NCF dentro de una misma empresa:
dos facturas de venta de esa empresa no pueden tener el mismo número.

### Cargar el rango de otra empresa

Un rango nuevo se guarda en la empresa del usuario que lo crea. El Maestro de NCF no tiene campo de empresa: ni la
lista ni la ficha del rango muestran de qué empresa es cada uno. Si el usuario no tiene empresa asignada, el rango
va a la empresa predeterminada.

Para cargar el rango de otra empresa, entre con un usuario asignado a esa empresa y cree el rango desde ahí.

### Al actualizar el plugin

Las versiones anteriores a la 1.41 tomaban el rango de la empresa predeterminada, no el de la empresa de la factura.
Con la 1.41:

- Una empresa sin rangos propios no podrá facturar un tipo de comprobante hasta cargar sus rangos.
- Las facturas que ya recibieron números de otra empresa no se corrigen solas. Revíselas con su contador.
- Si el correlativo de un rango apunta a un número que ya usa una factura de venta de esa empresa, la venta no se
  guarda. Ajuste el correlativo para que apunte al siguiente número libre.

## Tipos de comprobante que se generan en compras

En las facturas de **proveedor** el NCF lo escribe quien registra la factura, salvo en los comprobantes que emite
su propia empresa (**11**, **13**, **41** y **43**): para esos el plugin toma el número de sus rangos.
