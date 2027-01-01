<?php

namespace FacturaScripts\Test\Plugins;

/**
 * Crea todas las tablas antes de las pruebas: no se pueden crear dentro de una transacción.
 */
trait TablasDePrueba
{
    private static function crearTablas(): void
    {
        foreach (glob(FS_FOLDER . '/Dinamic/Model/*.php') as $archivo) {
            $clase = '\\FacturaScripts\\Dinamic\\Model\\' . basename($archivo, '.php');
            if (class_exists($clase) && (new \ReflectionClass($clase))->isInstantiable()) {
                new $clase();
            }
        }
    }
}
