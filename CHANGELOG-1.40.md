# fsRepublicaDominicana 1.40

Localización contable y fiscal para República Dominicana. Esta versión asigna solas las subcuentas de las retenciones de ISR. Todo lo anterior está en el [changelog de la 1.39](CHANGELOG-1.39.md).

**Requisitos:** FacturaScripts 2026 o superior y PHP 8.2 o superior. Probado en FacturaScripts 2026.8.

> **Importante al actualizar:** pulse *Reconstruir* en Administrador → Plugins.

---

## Mejoras
- **Subcuentas de las retenciones de ISR.** Al instalar o actualizar el plugin, las retenciones `RETISR1`…`RETISR9` que no tengan subcuenta reciben la subcuenta de ventas `01040001` (ISR retenido por clientes) y la de compras `02010609` (retención ISR a terceros por pagar).
  - Solo se asignan si esas subcuentas existen en algún ejercicio. Si no existen, la retención sigue sin subcuenta y FacturaScripts usa las cuentas especiales `IRPF` / `IRPFPR`.
  - Si una retención ya tiene una subcuenta, no se cambia.

---

## Cambios internos
- `RetencionesDGII::assignIsrSubaccounts()`, llamado desde `RetencionesDGII::install()`, con las constantes `SUBCUENTA_ISR_VENTAS` y `SUBCUENTA_ISR_COMPRAS`.
