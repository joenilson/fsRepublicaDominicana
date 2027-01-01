<?php

namespace FacturaScripts\Test\Plugins;

use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\Base\MiniLog;
use FacturaScripts\Core\Lib\Calculator;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\FacturaProveedor;
use FacturaScripts\Dinamic\Model\NCFRango;
use FacturaScripts\Dinamic\Model\Proveedor;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use FacturaScripts\Test\Traits\RandomDataTrait;
use PHPUnit\Framework\TestCase;

/**
 * Número de las compras de emisión propia (11, 13, 41 y 43). Ver la tabla de specs/PLAN.md.
 */
final class NCFCompraPropiaTest extends TestCase
{
    use DefaultSettingsTrait;
    use LogErrorsTrait;
    use RandomDataTrait;

    private const INICIO = 10;

    // tipo => [serie, vencimiento]
    private const RANGOS = [
        '11' => ['B', '2030-01-31'],
        '13' => ['B', '2030-02-28'],
        '41' => ['E', '2030-03-31'],
        '43' => ['E', '2030-04-30'],
    ];

    /** @var FacturaProveedor[] */
    private $facturas = [];

    /** @var Proveedor */
    private $proveedor;

    /** @var NCFRango[] */
    private $rangos = [];

    /** @var array */
    private $request = [];

    public static function cambiosATipoDeProveedor(): array
    {
        return [
            'serie B, de 11 a 01' => ['11', '01'],
            'serie B, de 13 a 01' => ['13', '01'],
            'serie E, de 41 a 31' => ['41', '31'],
            'serie E, de 43 a 31' => ['43', '31'],
        ];
    }

    public static function cambiosATipoPropio(): array
    {
        return [
            'serie B, de 11 a 13' => ['11', '13'],
            'serie B, de 13 a 11' => ['13', '11'],
            'serie B, de proveedor (01) a 11' => ['01', '11'],
            'serie E, de 41 a 43' => ['41', '43'],
            'serie E, de 43 a 41' => ['43', '41'],
            'serie E, de proveedor (31) a 41' => ['31', '41'],
        ];
    }

    public static function cambiosSinRango(): array
    {
        return [
            'serie B, de 11 a 13' => ['11', '13'],
            'serie B, de 13 a 11' => ['13', '11'],
            'serie E, de 41 a 43' => ['41', '43'],
            'serie E, de 43 a 41' => ['43', '41'],
        ];
    }

    public static function rangoNoUtilizable(): array
    {
        $casos = [];
        foreach (array_keys(self::RANGOS) as $tipo) {
            foreach (['agotado', 'inactivo', 'borrado'] as $estado) {
                $casos['tipo ' . $tipo . ', rango ' . $estado] = [(string)$tipo, $estado];
            }
        }
        return $casos;
    }

    public static function setUpBeforeClass(): void
    {
        self::setDefaultSettings();
        self::installAccountingPlan();

        // las tablas no se pueden crear dentro de la transacción que guarda la factura
        new \FacturaScripts\Dinamic\Model\ReciboProveedor();
        new \FacturaScripts\Dinamic\Model\PagoProveedor();
        new \FacturaScripts\Dinamic\Model\LineaFacturaProveedor();
        new \FacturaScripts\Dinamic\Model\Asiento();
        new \FacturaScripts\Dinamic\Model\Partida();
        new NCFRango();
    }

    /**
     * Fila 5: pasa a un tipo que no es de emisión propia. No consume y queda el número indicado.
     *
     * @dataProvider cambiosATipoDeProveedor
     */
    public function testCambioATipoDeProveedor(string $anterior, string $nuevo): void
    {
        $factura = $this->facturaGuardada($anterior);
        $vencimiento = $factura->ncffechavencimiento;

        $factura = $this->releer($factura);
        $_REQUEST['tipocomprobanter'] = $nuevo;
        $_REQUEST['numeroncfr'] = $this->manual($nuevo);
        $this->assertTrue($factura->save());

        $guardada = $this->releer($factura);
        $this->assertSame($nuevo, $guardada->tipocomprobante);
        $this->assertSame($this->manual($nuevo), $guardada->numeroncf);
        // como en la 1.40: el vencimiento no se toca
        $this->assertSame($this->fecha($vencimiento), $this->fecha($guardada->ncffechavencimiento));
        $this->assertSame(self::INICIO + 1, $this->correlativo($anterior), 'consume del rango anterior');
    }

    /**
     * Fila 4: guardada con otro tipo. Toma el siguiente del tipo nuevo y no reutiliza el anterior.
     *
     * @dataProvider cambiosATipoPropio
     */
    public function testCambioATipoPropio(string $anterior, string $nuevo): void
    {
        $esPropio = isset(self::RANGOS[$anterior]);
        if ($esPropio) {
            $factura = $this->facturaGuardada($anterior);
        } else {
            $factura = $this->nuevaFactura($anterior);
            $factura->numeroncf = $this->manual($anterior);
            $this->assertTrue($factura->save());
        }
        $this->crearRango($factura->idempresa, $nuevo);

        $factura = $this->releer($factura);
        $_REQUEST['tipocomprobanter'] = $nuevo;
        $_REQUEST['numeroncfr'] = $factura->numeroncf;
        $this->assertTrue($factura->save());

        $this->comprobar($factura, $this->ncf($nuevo, self::INICIO), $nuevo);
        $this->assertSame(self::INICIO + 1, $this->correlativo($nuevo));
        if ($esPropio) {
            $this->assertSame(self::INICIO + 1, $this->correlativo($anterior), 'se movió el rango anterior');
        }
    }

    /**
     * Cambiar a otro tipo propio sin rango: no se guarda, sale el error del tipo nuevo y no cambia la base de datos.
     *
     * @dataProvider cambiosSinRango
     */
    public function testCambioATipoPropioSinRangoNoSeGuarda(string $anterior, string $nuevo): void
    {
        $factura = $this->facturaGuardada($anterior);
        $numero = $factura->numeroncf;

        $factura = $this->releer($factura);
        $_REQUEST['tipocomprobanter'] = $nuevo;
        $_REQUEST['numeroncfr'] = $numero;
        MiniLog::clear();
        $this->assertFalse($factura->save());

        $mensajes = array_column(MiniLog::read('', ['error']), 'message');
        $this->assertContains(Tools::lang()->trans('no-ncf-range-for-' . $nuevo), $mensajes);
        $this->comprobar($factura, $numero, $anterior);
        $this->assertSame(self::INICIO + 1, $this->correlativo($anterior));
    }

    /**
     * Compra nueva como la guarda el núcleo: cabecera, líneas y Calculator con guardado.
     *
     * @dataProvider tiposPropios
     */
    public function testCompraNuevaConLineasConsumeUnSoloNumero(string $tipo): void
    {
        $factura = $this->nuevaFactura($tipo);
        $this->crearRango($factura->idempresa, $tipo);
        $_REQUEST['tipocomprobanter'] = $tipo;
        $_REQUEST['numeroncfr'] = '';

        $this->assertTrue($factura->save());
        $linea = $factura->getNewLine();
        $linea->descripcion = 'Linea de prueba';
        $linea->cantidad = 2;
        $linea->pvpunitario = 100;
        $this->assertTrue($linea->save());
        $lineas = $factura->getLines();
        $this->assertTrue(Calculator::calculate($factura, $lineas, true));

        $consumidos = $this->correlativo($tipo) - self::INICIO;
        $this->assertSame(1, $consumidos, 'números consumidos por una compra nueva: ' . $consumidos);
        $this->comprobar($factura, $this->ncf($tipo, self::INICIO), $tipo);
    }

    /**
     * Volver a guardar una compra con número cuando su rango ya no sirve: se guarda y lo conserva.
     *
     * @dataProvider rangoNoUtilizable
     */
    public function testConservaElNumeroSinRangoUtilizable(string $tipo, string $estado): void
    {
        $factura = $this->facturaGuardada($tipo);
        $numero = $factura->numeroncf;

        $rango = $this->rangos[$tipo];
        $this->assertTrue($rango->load($rango->id));
        if ('borrado' === $estado) {
            $this->assertTrue($rango->delete());
            unset($this->rangos[$tipo]);
        } else {
            if ('agotado' === $estado) {
                $rango->correlativo = $rango->secuenciafin + 1;
            } else {
                $rango->estado = false;
            }
            $this->assertTrue($rango->save());
        }

        $factura = $this->releer($factura);
        $factura->observaciones = 'editada';
        $this->assertTrue($factura->save());

        $this->comprobar($factura, $numero, $tipo);
        $this->assertSame('editada', $this->releer($factura)->observaciones);
    }

    /**
     * Fila 1: factura nueva. Toma el siguiente del rango e ignora el número escrito a mano.
     *
     * @dataProvider tiposPropios
     */
    public function testFacturaNueva(string $tipo): void
    {
        $factura = $this->nuevaFactura($tipo);
        $this->crearRango($factura->idempresa, $tipo);

        $_REQUEST['tipocomprobanter'] = $tipo;
        $_REQUEST['numeroncfr'] = $this->manual($tipo);
        $this->assertTrue($factura->save());

        $this->comprobar($factura, $this->ncf($tipo, self::INICIO), $tipo);
        $this->assertSame(self::INICIO + 1, $this->correlativo($tipo));
    }

    /**
     * Fila 2: guardada con el mismo tipo y con número. Conserva número y vencimiento y no consume.
     *
     * @dataProvider volverAGuardar
     */
    public function testMismoTipoConNumeroLoConserva(string $tipo, ?string $llega): void
    {
        $factura = $this->facturaGuardada($tipo);
        $numero = $factura->numeroncf;

        // el vencimiento del rango cambia: la factura debe conservar el suyo
        // releerlo: guardar el objeto antiguo devolvería el correlativo a su valor inicial
        $this->assertTrue($this->rangos[$tipo]->load($this->rangos[$tipo]->id));
        $this->rangos[$tipo]->fechavencimiento = '2031-12-31';
        $this->assertTrue($this->rangos[$tipo]->save());

        $factura = $this->releer($factura);
        if (null !== $llega) {
            $_REQUEST['tipocomprobanter'] = $tipo;
            $_REQUEST['numeroncfr'] = ['mismo' => $numero, 'otro' => $this->manual($tipo), 'vacio' => ''][$llega];
        }
        $this->assertTrue($factura->save());

        $this->comprobar($factura, $numero, $tipo);
        $this->assertSame(self::INICIO + 1, $this->correlativo($tipo), 'al volver a guardar consume otro número');
    }

    /**
     * Fila 3: guardada con el mismo tipo y sin número. Toma el siguiente del rango.
     *
     * @dataProvider tiposPropios
     */
    public function testMismoTipoSinNumeroTomaElSiguiente(string $tipo): void
    {
        $factura = $this->facturaGuardada($tipo);
        $db = new DataBase();
        $this->assertTrue($db->exec('UPDATE facturasprov SET numeroncf = NULL, ncffechavencimiento = NULL'
            . ' WHERE idfactura = ' . (int)$factura->idfactura . ';'));

        $factura = $this->releer($factura);
        $this->assertEmpty($factura->numeroncf);
        $this->assertTrue($factura->save());

        $this->comprobar($factura, $this->ncf($tipo, self::INICIO + 1), $tipo);
        $this->assertSame(self::INICIO + 2, $this->correlativo($tipo));
    }

    public static function tiposPropios(): array
    {
        return [
            'serie B, tipo 11' => ['11'],
            'serie B, tipo 13' => ['13'],
            'serie E, tipo 41' => ['41'],
            'serie E, tipo 43' => ['43'],
        ];
    }

    public static function volverAGuardar(): array
    {
        $casos = [];
        foreach (self::tiposPropios() as $nombre => [$tipo]) {
            $casos[$nombre . ', sin formulario'] = [$tipo, null];
            $casos[$nombre . ', llega el mismo número'] = [$tipo, 'mismo'];
            $casos[$nombre . ', llega otro número'] = [$tipo, 'otro'];
            $casos[$nombre . ', llega vacío'] = [$tipo, 'vacio'];
        }
        return $casos;
    }

    /** Comprueba tipo, número y vencimiento tal como quedan en la base de datos. */
    private function comprobar(FacturaProveedor $factura, string $numero, string $tipo): void
    {
        $guardada = $this->releer($factura);
        $this->assertSame($tipo, $guardada->tipocomprobante);
        $this->assertSame($numero, $guardada->numeroncf);
        $this->assertSame($this->fecha(self::RANGOS[$tipo][1]), $this->fecha($guardada->ncffechavencimiento));
    }

    private function correlativo(string $tipo): int
    {
        $rango = new NCFRango();
        $this->assertTrue($rango->load($this->rangos[$tipo]->id));
        return (int)$rango->correlativo;
    }

    private function crearRango(int $idempresa, string $tipo): void
    {
        $this->assertCount(0, NCFRango::all([
            Where::eq('idempresa', $idempresa),
            Where::eq('tipocomprobante', $tipo),
        ]), 'la base de pruebas ya tiene un rango del tipo ' . $tipo);

        [$serie, $vencimiento] = self::RANGOS[$tipo];
        $rango = new NCFRango();
        $rango->idempresa = $idempresa;
        $rango->tipocomprobante = $tipo;
        $rango->serie = $serie;
        $rango->solicitud = 1;
        $rango->secuenciainicio = 1;
        $rango->secuenciafin = 1000;
        $rango->correlativo = self::INICIO;
        $rango->estado = true;
        $rango->fechacreacion = date('Y-m-d');
        $rango->fechavencimiento = $vencimiento;
        $rango->usuariocreacion = 'admin';
        $this->assertTrue($rango->save(), 'no se guarda el rango ' . $tipo);
        $this->rangos[$tipo] = $rango;
    }

    /** Factura de emisión propia guardada una sola vez, con el número INICIO de su rango. */
    private function facturaGuardada(string $tipo): FacturaProveedor
    {
        $factura = $this->nuevaFactura($tipo);
        $this->crearRango($factura->idempresa, $tipo);
        $this->assertTrue($factura->save());
        $this->comprobar($factura, $this->ncf($tipo, self::INICIO), $tipo);
        $this->assertSame(self::INICIO + 1, $this->correlativo($tipo));
        return $this->releer($factura);
    }

    private function fecha(?string $fecha): string
    {
        return empty($fecha) ? '' : date('Y-m-d', strtotime($fecha));
    }

    private function manual(string $tipo): string
    {
        $serie = in_array($tipo, ['31', '41', '43'], true) ? 'E' : 'B';
        return $serie . $tipo . str_pad('999', 'E' === $serie ? 10 : 8, '0', STR_PAD_LEFT);
    }

    private function ncf(string $tipo, int $numero): string
    {
        $serie = self::RANGOS[$tipo][0];
        return $serie . $tipo . str_pad((string)$numero, 'E' === $serie ? 10 : 8, '0', STR_PAD_LEFT);
    }

    private function nuevaFactura(string $tipo): FacturaProveedor
    {
        $factura = new FacturaProveedor();
        $this->assertTrue($factura->setSubject($this->proveedor));
        $factura->tipocomprobante = $tipo;
        $this->facturas[] = $factura;
        return $factura;
    }

    private function releer(FacturaProveedor $factura): FacturaProveedor
    {
        $guardada = new FacturaProveedor();
        $this->assertTrue($guardada->load($factura->idfactura));
        return $guardada;
    }

    protected function setUp(): void
    {
        $this->request = $_REQUEST;
        $_REQUEST = [];

        $this->proveedor = $this->getRandomSupplier();
        // en PostgreSQL el valor por defecto de la columna llega con comillas y no cabe
        $this->proveedor->ncftipopago = '04';
        $this->assertTrue($this->proveedor->save(), 'no se guarda el proveedor');
    }

    protected function tearDown(): void
    {
        $_REQUEST = [];
        // los rangos primero: si otro borrado falla, no deben quedar para la siguiente prueba
        $rangos = $this->rangos;
        $facturas = $this->facturas;
        $this->rangos = [];
        $this->facturas = [];
        foreach ($rangos as $rango) {
            $this->assertTrue($rango->delete(), 'no se borra el rango');
        }
        foreach ($facturas as $factura) {
            if ($factura->exists()) {
                $this->assertTrue($factura->delete(), 'no se borra la factura');
            }
        }
        if ($this->proveedor && $this->proveedor->exists()) {
            $direccion = $this->proveedor->getDefaultAddress();
            $this->assertTrue($this->proveedor->delete(), 'no se borra el proveedor');
            if ($direccion->exists()) {
                $direccion->delete();
            }
        }
        $_REQUEST = $this->request;
        $this->logErrors();
    }
}
