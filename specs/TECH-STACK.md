# Datos técnicos

| Dato | Valor | Fuente |
|---|---|---|
| `min_version` | 2026, sin cambios | `facturascripts.ini` |
| PHP | 8.2 o superior, sin cambios | `README.md` |
| Plugins requeridos | ninguno | `facturascripts.ini` |
| Base de datos | la de la instalación de pruebas; el cambio no usa SQL propio de un motor | `.env` |

## Comprobado en el código

- El núcleo fija la empresa antes de llamar a `saveBefore`: `BusinessDocument::clear()` pone la predeterminada, y `setWarehouse()` la cambia por la del almacén (`Core/Model/Base/BusinessDocument.php`). En `saveBefore`, `$this->idempresa` ya es la empresa de la factura.
- El núcleo no permite cambiar `idempresa` en un documento guardado (`BusinessDocument::onChange`).
- `facturascli` tiene `UNIQUE (idempresa,numeroncf)`: dos empresas pueden tener el mismo NCF, y una misma empresa no. `facturasprov` no tiene esa restricción.
- `$this->empresa` en un controlador es la empresa del usuario, no la de la factura (`Core/Base/Controller.php`).
- feRepublicaDominicana extiende el modelo `NCFRango` (`clear` y `saveBefore`) y lee su tabla. No llama a `setCFRango()` ni a `getByTipoComprobante()`.
- `Init.php` no usa la empresa predeterminada para los rangos: no cambia.

## Decisiones

1. **`setCFRango()` usa `$document->idempresa`.** Ventas y compras se corrigen en un solo sitio, y las extensiones dejan de escribir `idempresa` en el cliente o proveedor. Se conservan la firma y el orden de los parámetros por si otro plugin la llama. Desventaja: el primer parámetro queda sin uso, y se indica en su comentario.
2. **Sin empresa de reserva.** Si la empresa no tiene rango, se muestra el error `no-ncf-range-for-XX` que ya existe; no se recurre a la predeterminada. Desventaja: las empresas que hoy facturan con los rangos de otra no podrán hacerlo hasta cargar los suyos.
3. **`NCFRango` mantiene su contrato.** No cambian tabla, campos, firmas ni lo que devuelven. En `getByTipoComprobante()` solo se convierte `$idempresa` a entero, porque se concatena en el SQL.
4. **Las compras de emisión propia conservan el número guardado en la base de datos** mientras no cambien de tipo (tabla en `PLAN.md`). Se lee de la base porque `loadFromData()` puede cambiar los valores de `getOriginal()`. Desventajas: una consulta más al guardar estas compras, y un número equivocado no se puede corregir a mano desde la factura (tampoco en la 1.40, que lo sustituía por otro).
5. **La pantalla recibe la empresa en `data-idempresa`**, en el selector `tipocomprobante`. El pie se redibuja al recalcular, así que sigue al almacén elegido. Desventaja: al cambiar de almacén el aviso no se repite solo; el control definitivo es el del guardado.
