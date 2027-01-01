<?php

namespace FacturaScripts\Test\Plugins;

use FacturaScripts\Core\Base\MiniLog;
use FacturaScripts\Dinamic\Model\Cliente;
use FacturaScripts\Dinamic\Model\Proveedor;
use PHPUnit\Framework\TestCase;

/**
 * Un cliente y un proveedor nuevos, sin tocar los campos del plugin, deben poder guardarse.
 * Queda fuera de Test/main: no pertenece a la corrección de los rangos.
 */
final class NuevoSujetoTest extends TestCase
{
    public function testClienteNuevoSeGuarda(): void
    {
        $this->guardar(new Cliente());
    }

    public function testProveedorNuevoSeGuarda(): void
    {
        $this->guardar(new Proveedor());
    }

    private function guardar($sujeto): void
    {
        $porDefecto = var_export($sujeto->ncftipopago, true);
        $sujeto->nombre = 'Sujeto de prueba';
        $sujeto->cifnif = '101000001';
        MiniLog::clear();
        $guardado = $sujeto->save();
        $mensajes = array_column(MiniLog::read('', ['error', 'warning', 'critical']), 'message');
        if ($guardado) {
            $direccion = $sujeto->getDefaultAddress();
            $sujeto->delete();
            $direccion->delete();
        }
        $this->assertTrue($guardado, 'ncftipopago por defecto ' . $porDefecto . ': ' . implode(' | ', $mensajes));
    }
}
