# Pruebas de lanzamiento

Antes de publicar una versión nueva del plugin se ejecuta la suite de `Test/release/`. Recorre el flujo completo de
compras, ventas y reportes de la DGII, y deja evidencias (capturas, PDF, archivos TXT e informe) para adjuntar al
release.

!!! danger "Use una instalación de pruebas"
    La suite **escribe datos reales** (proveedores, clientes, productos y facturas con un prefijo propio) en la base de
    datos de la instalación indicada. Nunca la apunte a producción. Por eso `run.sh` exige
    `RELEASE_TESTS_CONFIRM=yes`.

## Casos

| Caso | Prueba | Se verifica |
|------|--------|-------------|
| C01 | Creación de proveedores | Proveedor con RNC y proveedor con cédula |
| C02 | Creación de artículos | Mercancía (con stock) y servicio (sin stock) con ITBIS 18 % |
| C03 | Pedido de compra | Neto 10,000.00 y total 11,800.00 |
| C04 | Albarán de compra | Se genera desde el pedido y hereda el total |
| C05 | Factura de compra en pesos | NCF del proveedor (B01), total 11,800.00 |
| C06 | Factura de compra en dólares | Divisa USD, total 236.00 |
| C07 | Pago de la factura de compra | Recibos pagados y factura marcada como pagada |
| C08 | Nota de crédito de compra | Total negativo y referencia a la factura original |
| C09 | Compra con impuestos adicionales | ISC de cigarrillos (535.10 + 200.00 ad valorem) y CDT del 2 % en un servicio |
| C10 | Compra con retención de ITBIS 30 % | ITBIS retenido 270.00, total 5,630.00; la línea conserva RETEN30 y el asiento lleva 270.00 al haber de la subcuenta de compras de la retención |
| C11 | Compra de servicios con retención de ISR | Honorarios 10 %: 1,000.00 retenidos, tipo 2, total 10,800.00; asiento con la retención en la subcuenta de compras |
| C12 | Nota de crédito de compra por importe | Línea sin producto de −200.00, NCF B04 y referencia a la factura |
| C13 | Nota de débito de compra por importe | Línea sin producto de 150.00, NCF B03 y referencia a la factura |
| V01 | Cliente consumidor final | Tipo de comprobante por defecto 02 |
| V02 | Cliente con valor fiscal | Tipo 01 |
| V03 | Cliente de regímenes especiales | Tipo 14 |
| V04 | Pedido de venta | Total 8,850.00 |
| V05 | Albarán de venta | Se genera desde el pedido |
| V06 | Factura de consumidor final | NCF B02 asignado y factura emitida |
| V07 | Factura de crédito fiscal | NCF B01 |
| V08 | Factura de regímenes especiales | NCF B14 |
| V09 | Consumidor final en dólares | Divisa USD y NCF B02 |
| V10 | Consumidor final en euros | Divisa EUR y NCF B02 |
| V11 | Nota de crédito de venta | NCF B04, total negativo, referencia a la factura |
| V12 | Nota de débito de venta | NCF B03, total positivo, referencia a la factura |
| V13 | Anulación de factura con valor fiscal | Estado «Anulada» |
| V14 | Venta con impuestos adicionales | ISC de cigarrillos y propina legal del 10 % en un servicio (935.10 en total) |
| V15 | Venta con retención de ITBIS 100 % | ITBIS retenido 360.00, total 2,000.00; la línea conserva RETEN100 y el asiento lleva 360.00 al debe de la subcuenta de ventas de la retención |
| V16 | Venta de servicios con retención de ISR | 500.00 retenidos, tipo 2, clasificación en servicios y asiento con la retención en la subcuenta de ventas |
| V17 | Nota de crédito de venta por importe | Línea sin producto de −500.00, NCF B04, asiento y referencia a la factura |
| V18 | Nota de débito de venta por importe | Línea sin producto de 300.00, NCF B03 y referencia a la factura |
| V19 | Controles de la nota de crédito de venta | Se rechaza el importe positivo, el mayor que la factura y el que, sumado a otras notas, la supera |
| V20 | Controles de la nota de débito de venta | Se rechaza el importe negativo, la factura de otro cliente, de otra divisa o anulada, y la rectificativa negativa con tipo 01 |
| C14 | Controles de la nota de crédito de compra | Se rechaza el importe positivo y el mayor que la factura (en la divisa de la original) |
| C15 | Controles de la nota de débito de compra | Se rechaza el importe negativo y la factura de otro proveedor |
| R01 | Reportes 606, 607 y 608 | Las facturas aparecen en su reporte, la anulada solo en el 608 y los TXT se generan |
| R02 | Reportes con impuestos, retenciones y notas | Notas en positivo, ISC/CDT/propina, ITBIS y renta retenidos, servicios y bienes, y posiciones del TXT |

Un caso puede terminar en cuatro estados: **OK**, **FALLA** (impide publicar), **ADVERTENCIA** (una carencia conocida del
sistema que no impide publicar, pero queda en el informe; pasa a OK cuando se corrige) y **omitido**. Un caso se marca
**omitido** si el caso del que depende falló, para no llenar el informe de errores en cadena. Los totales esperados salen de los precios y cantidades fijos de la suite, así que un cambio en el cálculo de
impuestos o de divisas rompe el caso correspondiente.

Los casos con retención (C10, C11, V15 y V16) revisan además el **asiento contable**: que exista, que cuadre y que
lleve lo retenido en la subcuenta de la retención. Si la instalación no tiene subcuenta para la retención (ni en
**Contabilidad → Retenciones** ni como cuenta especial `IRPF`/`IRPFPR`), el caso queda en **ADVERTENCIA** en lugar de
FALLA, porque es configuración contable y no un error del plugin. Ver
[errores comunes](../referencia/errores-comunes.md#la-factura-con-retencion-se-guarda-pero-no-se-contabiliza).

## Usuario, clave e instalación de pruebas

Para no escribir las variables en cada corrida, copie `Test/release/env.example` como `Test/release/.env.local` y
ponga sus valores:

```bash
cp Test/release/env.example Test/release/.env.local
```

```ini
FS_FOLDER=/ruta/a/facturascripts
FS_URL=http://localhost/facturascripts
FS_USER=admin
FS_PASS=clave
```

`run-local.sh`, `run-docker.sh` y `run.sh` cargan ese archivo al empezar. Una variable indicada en el comando tiene
prioridad sobre el archivo (por ejemplo `FS_PASS=otra Test/release/run-local.sh`). Para usar otro archivo, indíquelo
en `RELEASE_ENV_FILE`.

`.env.local` está en `.gitignore` y `Test/release/` no va en el ZIP del plugin, así que las claves no se publican.

## Ejecución con Docker o Podman (recomendada)

```bash
Test/release/run-docker.sh
```

Levanta un FacturaScripts desechable con la [imagen oficial](https://facturascripts.com/descargar/docker)
(`facturascripts/facturascripts`) y MySQL, sin tocar ninguna instalación local. El script:

1. Levanta `Test/release/docker/docker-compose.yml` y espera a que MySQL esté listo.
2. Instala sin asistente (instalación desatendida) y recorre el asistente inicial con el país **República Dominicana**,
   que carga el ITBIS 0 % y 18 %, el plan contable y el ejercicio.
3. Copia el plugin al contenedor, lo activa y reconstruye Dinamic.
4. Ejecuta los casos dentro del contenedor y genera capturas, PDF e informe contra `http://127.0.0.1:8090`.
5. Borra los contenedores y los volúmenes al terminar, así que cada corrida parte de una instalación limpia.

Usa Docker o Podman, el primero que responda (`CONTAINER_ENGINE=podman` para forzarlo). Otras variables:

| Variable | Para qué sirve | Por defecto |
|----------|----------------|-------------|
| `FS_TAG` | Etiqueta de la imagen: `latest`, `beta` o una versión como `2026.65` | `latest` |
| `FS_PORT` | Puerto local | `8090` |
| `KEEP=1` | Conserva el entorno al terminar para inspeccionarlo | no |
| `FRESH=1` | Borra el entorno anterior antes de empezar | no |

El usuario es `admin` con la clave `adminadmin`. Como la imagen trae PHP 8.4 y Apache propio, no se presentan los
cierres de PHP que sí ocurren con un Apache local con muchas peticiones concurrentes.

## Ejecución sobre una instalación existente

```bash
RELEASE_TESTS_CONFIRM=yes \
FS_FOLDER=/ruta/a/facturascripts \
FS_URL=http://localhost/facturascripts \
FS_USER=admin FS_PASS=clave \
Test/release/run.sh
```

Requisitos de la instalación:

- El plugin activo y el Dinamic reconstruido con la versión que se va a publicar.
- Rangos de NCF para los tipos 01, 02, 03, 04 y 14 (la suite crea los que falten con la serie B).
- Un usuario administrador y la divisa DOP, USD y EUR cargadas.
- PHP de línea de comandos (el mismo que usa FacturaScripts) y Node.js para las capturas.

`run.sh` hace tres cosas:

1. `Test/release/run.php` ejecuta los casos con los modelos del plugin y escribe `resultados.json` y los TXT de los
   reportes.
2. `docs-tools/screenshots/release-evidence.mjs` abre cada documento creado en el navegador, guarda la captura y el PDF de
   las facturas, captura los reportes 606, 607 y 608 del mes y escribe `informe.md`.
3. Empaqueta todo en un `.zip`.

El código de salida es distinto de cero si algún caso falla o si falta alguna evidencia; las advertencias no lo afectan.

## Evidencias

Quedan en `Test/release/evidencias/v<versión>-<fecha>/` (esa carpeta no se versiona):

| Archivo | Contenido |
|---------|-----------|
| `informe.md` | Resumen por caso, comprobaciones, documentos creados y capturas incrustadas |
| `resultados.json` | Resultado estructurado, para comparar entre versiones |
| `capturas/` | Una captura por documento y por reporte |
| `pdf/` | PDF de cada factura de compra y de venta |
| `DGII_F_606_*.TXT`, `DGII_F_607_*.TXT`, `DGII_F_608_*.TXT` | Archivos que se enviarían a la DGII |

Adjunte el `.zip` al release de GitHub.

## Qué hacer con una falla

1. Abra `informe.md`: cada comprobación fallida muestra lo esperado y lo obtenido, y los mensajes de error de
   FacturaScripts que se registraron durante el caso.
2. Corrija la causa y vuelva a ejecutar la suite completa; los datos de la ejecución anterior no estorban porque cada
   corrida usa un prefijo nuevo.
3. No publique mientras haya casos en falla; si una falla es un comportamiento conocido, anótela en
   [Limitaciones](../referencia/limitaciones.md) y ajuste la comprobación en `run.php` en el mismo commit.

## Notas

- En PostgreSQL, FacturaScripts rellena los valores por defecto de las columnas con la forma `'17'::character varying`.
  La suite asigna el tipo de pago al crear clientes y proveedores para no depender de ese valor.
- La nota de crédito de venta se crea como lo hace la acción de reembolso del núcleo (sin tipo) y el caso V11 exige que
  el plugin le asigne el 04. En compras, el NCF de la nota lo digita el usuario en el formulario (`numeroncfr`).
- Los mensajes de error se comprueban en el idioma de la instalación, así que el Dinamic debe estar reconstruido con las
  traducciones de la versión.
- Las facturas se emiten (venta «Emitida», compra «Recibida») antes de revisar los reportes, como hace un usuario;
  en «Boceto» los reportes las muestran como anuladas.
