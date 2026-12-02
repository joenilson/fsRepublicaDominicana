# fsRepublicaDominicana 1.39

Localización contable y fiscal para República Dominicana. Esta versión corrige la contabilización de las facturas con retención de ITBIS y agrega a la documentación una página de errores comunes. Todo lo anterior está en el [changelog de la 1.38](CHANGELOG-1.38.md).

**Requisitos:** FacturaScripts 2026 o superior y PHP 8.2 o superior. Probado en FacturaScripts 2026.8.

> **Importante al actualizar:** pulse *Reconstruir* en Administrador → Plugins.

---

## Correcciones
- **Las facturas con retención de ITBIS (`RETEN30`, `RETEN100`) ya se pueden contabilizar.** El plugin guarda esa retención como porcentaje sobre el neto (30 % del ITBIS al 18 % = 5.4 %) y FacturaScripts le quitaba a la línea el código de la retención porque no coincidía con ese porcentaje. Al contabilizar buscaba una retención del 5.4 %, mostraba *No se ha encontrado la retención del 5.4% en Contabilidad → Retenciones* y borraba el asiento. Ahora la línea conserva el código.
  - Las facturas guardadas con versiones anteriores se corrigen volviéndolas a guardar y contabilizar.

> **Configuración contable necesaria:** para que una factura con retención genere su asiento, cada retención necesita su *subcuenta de ventas* y su *subcuenta de compras* en **Contabilidad → Retenciones** (o las cuentas especiales `IRPF` e `IRPFPR` del ejercicio). Sin ellas FacturaScripts muestra *Subcuenta de retenciones no encontrada* y no crea el asiento. Ver «Errores comunes» en la documentación.

---

## Cambios internos
- Gancho `test` en las extensiones de `LineaFacturaCliente` y `LineaFacturaProveedor` → `CommonModelFunctions::restoreItbisRetention()`, y `RetencionCalculator::isItbisLineIrpf()` con sus pruebas.
- **Suite de lanzamiento:** los casos con retención (C10, C11, V15, V16) revisan que la línea conserve el código de la retención y que el asiento exista, cuadre y lleve lo retenido en la subcuenta de la retención (ADVERTENCIA si la instalación no tiene esa subcuenta configurada). 37/37 OK en FacturaScripts 2026.8.

## Documentación
- Nueva página **Errores comunes** (Referencia), en español e inglés: asientos de facturas con retención (subcuentas de las retenciones y cuentas especiales `IRPF`/`IRPFPR`), rangos de NCF, validación de notas y reconstrucción tras actualizar.
- Retenciones: enlace a la configuración contable en «Límites a tener en cuenta».
- Pruebas de lanzamiento: revisión de los asientos de las retenciones.
- Sitio: <https://joenilson.github.io/fsRepublicaDominicana/>

---

## Pendiente de validar con su contador
Sin cambios respecto a la 1.38: las fórmulas del ISC específico, el campo de ITBIS llevado al costo del 606 y los códigos ISR 1 a 9 del 606.
