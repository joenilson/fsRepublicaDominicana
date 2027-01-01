# Versión 1.42: código de modificación en las notas

**Requisitos:** FacturaScripts 2026 o superior y PHP 8.2 o superior. Probado en FacturaScripts 2026.95, PHP 8.2 y PostgreSQL.

Esta actualización corrige tres cosas del código de modificación de las notas. Lo anterior está en la
[versión 1.41](version-1-41.md).

## Qué hay de nuevo

**Las notas de crédito electrónicas (34) conservan su código.**
Antes, al guardar una nota 34 desde la pantalla, el plugin borraba su código de modificación y el selector no aparecía.
Ahora el código 1, 2 o 3 se conserva al guardar y al volver a guardar, en ventas y en compras. El selector aparece en la
factura mientras la nota sea editable. Ver [notas de crédito y débito](../facturas/notas.es.md).

**La nota de débito 33 de venta no pierde sus datos en el primer guardado.**
Si se guardaba por primera vez con la factura a modificar ya elegida, el plugin la trataba como devolución y borraba el
código de modificación, el tipo de pago, el tipo de movimiento, la fecha de firma y el código de seguridad. Este fallo ya
estaba en la 1.41.

**Un código desactivado sigue visible en su documento.**
El selector solo ofrece los códigos activos. Una nota que ya tiene un código desactivado lo muestra seleccionado y lo
conserva al volver a guardarla. Ver [códigos de modificación](../referencia/codigos-modificacion.es.md).

## Cómo se ven los selectores

El código de modificación aparece con los tipos 33 y 34. La factura a modificar aparece solo con el 33. Al cambiar el
tipo a mano, cada selector que queda oculto se vacía, y el que sigue visible conserva su valor. Por ejemplo, al pasar de
33 a 34 se conserva el código, y al pasar de 34 a 04 el código se oculta y se vacía.

## Qué hacer al actualizar

1. Suba el ZIP de la versión 1.42 desde **Administrador → Plugins**.
2. Pulse **Reconstruir**.
3. Revise las **notas de crédito 34** guardadas desde la pantalla, en ventas y en compras. Si se guardaron con la 1.41,
   pueden haber perdido el código de modificación. Si está vacío y la nota sigue siendo editable, elija el código y guarde la nota.
4. Revise las **notas de débito 33 de venta** creadas con la 1.41 o con una versión anterior. Si se guardaron por primera
   vez con la factura a modificar ya elegida, pueden haber perdido el código de modificación, el tipo de pago, el tipo de
   movimiento, la fecha de firma y el código de seguridad.

!!! warning
    El plugin no recupera esos datos solo. Complételos a mano con los datos del comprobante y consulte con su contador
    las notas que ya se hayan enviado o registrado.

## Cómo se comprobó

Las pruebas de `Test/main` pasaron con FacturaScripts 2026.95, PHP 8.2 y PostgreSQL. Cubren el código de modificación
de las notas 33 y 34, la visibilidad de los selectores y el primer guardado de la nota 33 de venta. En el navegador se
comprobó que una nota 34 conserva su código al guardarla y recargarla, que el código se conserva al cambiar entre 33 y 34,
y que una nota 33 nueva guarda la factura a modificar y el código. En compras se comprobó que una devolución 34 guarda
su código. No se probó con MySQL ni se revisó el PDF.
