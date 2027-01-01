# Misión: rango de NCF y e-NCF por empresa

Estas especificaciones cubren solo esta corrección, no todo el plugin.

## Problema

Con varias empresas en una instalación, el plugin (1.40) numera todas las facturas con los rangos de la empresa predeterminada. `Extension/Model/FacturaCliente.php` y `Extension/Model/FacturaProveedor.php` ponen `default/idempresa` en el cliente o proveedor, y `CommonModelFunctions::setCFRango()` busca el rango con ese valor en lugar de usar la empresa de la factura.

Consecuencias: una empresa emite con números autorizados a otra, y el correlativo de la otra avanza. Ocurre en las series B y E, en ventas y en las compras de emisión propia (11, 13, 41 y 43). Con una sola empresa no hay efecto.

Segundo problema, también con una sola empresa: según el código, las compras de emisión propia toman un número nuevo en cada guardado, así que gastan números y cambian de NCF. Se confirma con una prueba antes de corregirlo.

## Usuarios

- Instalaciones con más de una empresa.
- feRepublicaDominicana, que emite el e-NCF que asigna este plugin y comprueba que sea de la empresa de la factura.

## Alcance

- El rango se toma siempre de la empresa de la factura, en ventas y compras.
- El aviso de correlativo de la pantalla de la factura consulta esa misma empresa.
- Una compra de emisión propia guardada conserva su número mientras no cambie de tipo.
- Pruebas con varias empresas en una sola instalación.
- Documentación del cambio y versión 1.41.

## Fuera de alcance

- Renumerar o corregir facturas ya guardadas.
- Cambiar tablas o el modelo de datos de los rangos.
- Filtrar los rangos vencidos, ordenar varios rangos activos del mismo tipo o bloquear el correlativo ante guardados simultáneos.
- Cambios en feRepublicaDominicana.
- Elegir o mostrar la empresa en la pantalla de rangos: solo se documenta (decisión de Joe).

## Criterios de éxito

- Cada factura recibe el número del rango de su empresa, sea cual sea la predeterminada o la del usuario.
- Si su empresa no tiene un rango disponible, la factura no se guarda y ningún rango de otra empresa cambia.
- Cada compra de emisión propia consume un solo número, y volver a guardarla no lo cambia.
- Por lo demás, con una sola empresa todo funciona igual que en la 1.40.
- feRepublicaDominicana sigue funcionando sin cambios.
