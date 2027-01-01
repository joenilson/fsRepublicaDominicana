# fsRepublicaDominicana 1.42

Localización contable y fiscal para República Dominicana. Esta versión corrige la pérdida del código de modificación y de otros datos al guardar las notas de crédito y de débito electrónicas. Todo lo anterior está en el [changelog de la 1.41](CHANGELOG-1.41.md).

**Requisitos:** FacturaScripts 2026 o superior y PHP 8.2 o superior. Las pruebas automáticas pasan en FacturaScripts 2026.95, PHP 8.2 y PostgreSQL. El cambio de JavaScript, que muestra u oculta los selectores, no corre en esas pruebas: se comprobó en el navegador al cambiar el tipo de 33 a 34, de 34 a 33, de 34 a 04 y de 04 a 34. También se comprobó que una nota 34 conserva su código al guardar y recargar.

> **Importante al actualizar:**
> 1. Pulse *Reconstruir* en Administrador → Plugins.
> 2. Los datos que ya se borraron **no se recuperan solos**.
> 3. Revise con su contador las notas de crédito 34 guardadas desde la pantalla, en ventas y en compras: pueden haber perdido el código de modificación.
> 4. Revise también las notas de débito 33 de venta creadas con una versión anterior: pueden haber perdido el código de modificación, el tipo de pago, el tipo de movimiento, la fecha de firma y el código de seguridad.

---

## Correcciones
- **Código de modificación en las notas de crédito 34.** En ventas y en compras, el código (1, 2 o 3) se conserva al guardar y el selector se muestra en la factura. Antes, guardar la nota desde la pantalla lo borraba y el selector no aparecía.
  - *Factura a Modificar* sigue siendo solo de la nota de débito 33.
  - El código sigue siendo opcional.
- **Primer guardado de una nota de débito 33 de venta.** Con la factura a modificar ya elegida, la nota conserva el código de modificación, el tipo de pago, el tipo de movimiento, la fecha de firma y el código de seguridad. Antes se trataba como una devolución y esos datos se borraban.
- **Códigos de modificación desactivados.** Un código desactivado se sigue mostrando y se conserva en los documentos que ya lo tienen. No se ofrece en los demás.

---

## Cambios internos
- `applyBefore()` de ventas y compras conserva `ncfcodigomodificacion` en los tipos 33 y 34.
- `FacturaCliente::saveBefore()` no limpia una factura nueva de tipo 33 sin número, o con un número distinto del de la factura que modifica. Las devoluciones se siguen limpiando.
- `toggleNotaDebitoFields()` muestra el código de modificación en 33 y 34, y la factura a modificar solo en 33.
