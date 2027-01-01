<?php

namespace FacturaScripts\Test\Plugins;

use FacturaScripts\Core\Base\MiniLog;
use FacturaScripts\Core\Lib\Calculator;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\FacturaCliente;
use FacturaScripts\Dinamic\Model\FacturaProveedor;
use FacturaScripts\Plugins\fsRepublicaDominicana\Mod\PurchasesFooterHTMLMod;
use FacturaScripts\Plugins\fsRepublicaDominicana\Mod\SalesFooterHTMLMod;
use FacturaScripts\Plugins\fsRepublicaDominicana\Model\NCFModificacion;
use FacturaScripts\Plugins\fsRepublicaDominicana\Model\NCFRango;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use FacturaScripts\Test\Traits\RandomDataTrait;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/TablasDePrueba.php';

/**
 * Código de modificación en las notas de débito (33) y de crédito (34), en ventas y compras.
 */
final class CodigoModificacionNotasTest extends TestCase
{
    use DefaultSettingsTrait;
    use LogErrorsTrait;
    use RandomDataTrait;
    use TablasDePrueba;

    private const TIPOS = [
        '', '01', '02', '03', '04', '11', '12', '13', '14', '15', '31', '32', '33', '34', '41', '43', '44', '45', '46', '47',
    ];

    private $documentos = [];

    private $estados = [];

    private $numero = 0;

    private $rangos = [];

    private $request = [];

    private $sujetos = [];

    public static function clases(): array
    {
        return ['venta' => ['venta'], 'compra' => ['compra']];
    }

    public static function clasesYCodigos(): array
    {
        $casos = [];
        foreach (['venta', 'compra'] as $clase) {
            foreach (['1', '2', '3'] as $codigo) {
                $casos[$clase . ', código ' . $codigo] = [$clase, $codigo];
            }
        }
        return $casos;
    }

    public static function devoluciones(): array
    {
        return [
            'de una 01' => ['01', '04', null],
            'de una 31' => ['31', '34', null],
            'de una 33' => ['33', '34', null],
            'de una 31, con código del formulario' => ['31', '34', '3'],
            'de una 33, con código del formulario' => ['33', '34', '3'],
            '33 expresa con el número de la 31' => ['31', '33', null],
        ];
    }

    public static function notasPorClase(): array
    {
        return [
            'venta, 33' => ['venta', '33'],
            'venta, 34' => ['venta', '34'],
            'compra, 33' => ['compra', '33'],
            'compra, 34' => ['compra', '34'],
        ];
    }

    public static function primerosGuardados(): array
    {
        return [
            'sobre una 31, sin número' => ['31', ''],
            'sobre una 31, con número propio' => ['31', 'E330000000500'],
            'sobre otra 33, sin número' => ['33', ''],
            'sobre otra 33, con número propio' => ['33', 'E330000000500'],
        ];
    }

    public static function setUpBeforeClass(): void
    {
        self::setDefaultSettings();
        self::installAccountingPlan();
        self::crearTablas();
    }

    /** Caso 9. @dataProvider notasPorClase */
    public function testCodigoInactivoDelDocumentoSeConserva(string $clase, string $tipo): void
    {
        if ('34' === $tipo) {
            [, $nota] = $this->notaDeCredito($clase);
        } else {
            $sujeto = $this->sujeto($clase);
            $this->rango($clase, $this->factura($clase, $sujeto, '33')->idempresa, '33');
            $nota = $this->factura($clase, $sujeto, '33');
            $this->assertTrue($nota->save());
        }
        $nota = $this->releer($nota);
        $nota->ncfcodigomodificacion = '2';
        $this->assertTrue($nota->save());
        $this->desactivar('2');
        $this->desactivar('3');

        $mod = 'venta' === $clase ? new SalesFooterHTMLMod() : new PurchasesFooterHTMLMod();
        foreach ([['ncfcodigomodificacion' => '2'], []] as $formulario) {
            $editada = $this->releer($nota);
            $html = (string)$mod->renderField($editada, 'ncfcodigomodificacion');
            $this->assertFalse($this->oculto($html, 'divNcfCodigoModificacion'));
            preg_match_all('/<option value="([^"]*)"( selected="")?>/', $html, $opciones);
            $this->assertSame(['', '1', '2'], $opciones[1]);
            $this->assertSame(['', '', ' selected=""'], $opciones[2]);

            $this->aplicar($clase, $editada, $formulario);
            $this->assertSame('2', $editada->ncfcodigomodificacion);
            $this->assertTrue($editada->save());
            $this->assertSame('2', $this->releer($nota)->ncfcodigomodificacion);
        }

        // un documento sin ese código no lo ofrece
        $sinCodigo = $this->releer($nota);
        $sinCodigo->ncfcodigomodificacion = '1';
        $html = (string)$mod->renderField($sinCodigo, 'ncfcodigomodificacion');
        preg_match_all('/<option value="([^"]*)"( selected="")?>/', $html, $opciones);
        $this->assertSame(['', '1'], $opciones[1]);
    }

    /** Caso 8. @dataProvider devoluciones */
    public function testDevolucionNoHeredaDatosFiscales(string $tipoOriginal, string $tipoNota, ?string $codigo): void
    {
        $sujeto = $this->sujeto('venta');
        $original = $this->facturaConLinea('venta', $sujeto, $tipoOriginal, 2);
        $codigoOriginal = ['31' => '4', '33' => '2'][$tipoOriginal] ?? null;
        $original->ncfcodigomodificacion = $codigoOriginal;
        $original->ecf_fecha_firma = '2027-01-01 08:00:00';
        $original->ecf_codigo_seguridad = 'HEREDA';
        $this->assertTrue($original->save());
        $original = $this->releer($original);
        $this->assertSame($codigoOriginal, $original->ncfcodigomodificacion);
        $this->assertSame('HEREDA', $original->ecf_codigo_seguridad);
        $this->assertNotEmpty($original->numeroncf);
        $this->rango('venta', $original->idempresa, $tipoNota);

        // como EditFacturaCliente::newRefundAction()
        $nota = new FacturaCliente();
        $nota->loadFromData($original->toArray(), $original::dontCopyFields());
        $nota->codigorect = $original->codigo;
        $nota->idfacturarect = $original->idfactura;
        $nota->setDate(date('d-m-Y'), date('H:i:s'));
        if ('33' === $tipoNota) {
            $nota->tipocomprobante = '33';
            $this->assertSame($original->numeroncf, $nota->numeroncf);
        }
        if (null !== $codigo) {
            $_REQUEST['ncfcodigomodificacionr'] = $codigo;
        }
        $this->documentos[] = $nota;
        $this->assertTrue($nota->save());

        $guardada = $this->releer($nota);
        $this->assertSame($tipoNota, $guardada->tipocomprobante);
        $this->assertNotSame($original->numeroncf, $guardada->numeroncf);
        $serie = '04' === $tipoNota ? 'B04' : 'E' . $tipoNota;
        $this->assertStringStartsWith($serie, (string)$guardada->numeroncf);
        $this->assertSame($codigo, $guardada->ncfcodigomodificacion);
        $this->assertEmpty($guardada->ecf_fecha_firma);
        $this->assertEmpty($guardada->ecf_codigo_seguridad);
        $this->assertEquals($original->idfactura, $guardada->idfacturarect);
    }

    /** Caso 1. @dataProvider clasesYCodigos */
    public function testGuardadoEnLaNotaDeCredito(string $clase, string $codigo): void
    {
        [$original, $nota] = $this->notaDeCredito($clase);

        $this->aplicar($clase, $nota, ['tipocomprobante' => '34', 'ncfcodigomodificacion' => $codigo]);
        $this->assertSame($codigo, $nota->ncfcodigomodificacion, 'applyBefore() borra el código');
        $this->assertTrue($nota->save());

        $guardada = $this->releer($nota);
        $this->assertSame('34', $guardada->tipocomprobante);
        $this->assertSame($codigo, $guardada->ncfcodigomodificacion);
        $this->assertEquals($original->idfactura, $guardada->idfacturarect);
        $this->assertLessThan(0, $guardada->total);
    }

    /** Caso 4. @dataProvider clases */
    public function testLaNotaDeCreditoNoCambiaSuFacturaOriginal(string $clase): void
    {
        [$original, $nota, $sujeto] = $this->notaDeCredito($clase);
        $otra = $this->facturaConLinea($clase, $sujeto, '31', 2);
        $antes = $this->releer($nota);
        $this->assertSame($original->codigo, $antes->codigorect);

        $editada = $this->releer($nota);
        $this->aplicar($clase, $editada, [
            'tipocomprobante' => '34',
            'ncfcodigomodificacion' => '2',
            'idfacturarect' => (string)$otra->idfactura,
        ]);
        $this->assertEquals($original->idfactura, $editada->idfacturarect);
        $this->assertSame($original->codigo, $editada->codigorect);
        $this->assertTrue($editada->save());

        $guardada = $this->releer($nota);
        $this->assertEquals($original->idfactura, $guardada->idfacturarect);
        $this->assertSame($original->codigo, $guardada->codigorect);
    }

    /** Caso 5. @dataProvider clasesYCodigos */
    public function testNotaDeDebitoGuardaCodigoYFactura(string $clase, string $codigo): void
    {
        $sujeto = $this->sujeto($clase);
        $original = $this->facturaConLinea($clase, $sujeto, '31', 2);
        $this->rango($clase, $original->idempresa, '33');
        $nota = $this->factura($clase, $sujeto, '33');

        $this->aplicar($clase, $nota, [
            'tipocomprobante' => '33',
            'ncfcodigomodificacion' => $codigo,
            'idfacturarect' => (string)$original->idfactura,
        ]);
        $this->assertTrue($nota->save());

        $guardada = $this->releer($nota);
        $this->assertSame('33', $guardada->tipocomprobante);
        $this->assertSame($codigo, $guardada->ncfcodigomodificacion);
        $this->assertEquals($original->idfactura, $guardada->idfacturarect);
        $this->assertSame($original->codigo, $guardada->codigorect);

        // volver a guardar sin los campos no los pierde
        $this->aplicar($clase, $guardada, []);
        $this->assertTrue($guardada->save());
        $otraVez = $this->releer($nota);
        $this->assertSame($codigo, $otraVez->ncfcodigomodificacion);
        $this->assertEquals($original->idfactura, $otraVez->idfacturarect);
    }

    /** Caso 5, sobre una nota de débito que ya está guardada. @dataProvider clasesYCodigos */
    public function testNotaDeDebitoGuardadaAceptaCodigoYFactura(string $clase, string $codigo): void
    {
        $sujeto = $this->sujeto($clase);
        $original = $this->facturaConLinea($clase, $sujeto, '31', 2);
        $this->rango($clase, $original->idempresa, '33');
        $nota = $this->factura($clase, $sujeto, '33');
        $this->assertTrue($nota->save());

        $editada = $this->releer($nota);
        $this->aplicar($clase, $editada, [
            'tipocomprobante' => '33',
            'ncfcodigomodificacion' => $codigo,
            'idfacturarect' => (string)$original->idfactura,
        ]);
        $this->assertTrue($editada->save());

        $guardada = $this->releer($nota);
        $this->assertSame($codigo, $guardada->ncfcodigomodificacion);
        $this->assertEquals($original->idfactura, $guardada->idfacturarect);
        $this->assertSame($original->codigo, $guardada->codigorect);

        // volver a guardar sin los campos no los pierde
        $this->aplicar($clase, $guardada, []);
        $this->assertTrue($guardada->save());
        $otraVez = $this->releer($nota);
        $this->assertSame($codigo, $otraVez->ncfcodigomodificacion);
        $this->assertEquals($original->idfactura, $otraVez->idfacturarect);
    }

    /** Caso 7. @dataProvider primerosGuardados */
    public function testPrimerGuardadoDeLaNotaDeDebito(string $tipoOriginal, string $numero): void
    {
        $sujeto = $this->sujeto('venta');
        $original = $this->facturaConLinea('venta', $sujeto, $tipoOriginal, 2);
        $this->rango('venta', $original->idempresa, '33');
        $vencimientoPropio = date('Y-m-d', strtotime('+3 months'));
        $vencimientoRango = date('Y-m-d', strtotime($this->rangos['33']->fechavencimiento));
        // la original 33 ya consumió un número del mismo rango
        $this->assertTrue($this->rangos['33']->load($this->rangos['33']->id));
        $siguiente = (int)$this->rangos['33']->correlativo;

        $nota = $this->factura('venta', $sujeto, '33');
        $formulario = [
            'tipocomprobante' => '33',
            'idfacturarect' => (string)$original->idfactura,
            'ncfcodigomodificacion' => '3',
            'ncftipopago' => '02',
            'ncftipomovimiento' => '3',
            'ecf_fecha_firma' => '2027-01-01T10:30',
            'ecf_codigo_seguridad' => 'aB3dE9',
            'numeroncf' => $numero,
        ];
        if ('' !== $numero) {
            $formulario['ncffechavencimiento'] = $vencimientoPropio;
        }
        $this->aplicar('venta', $nota, $formulario);
        $this->assertTrue($nota->save());

        $guardada = $this->releer($nota);
        $this->assertSame('33', $guardada->tipocomprobante);
        $this->assertEquals($original->idfactura, $guardada->idfacturarect);
        $this->assertSame($original->codigo, $guardada->codigorect);
        $this->assertSame('3', $guardada->ncfcodigomodificacion);
        $this->assertSame('02', $guardada->ncftipopago);
        $this->assertSame('3', $guardada->ncftipomovimiento);
        $this->assertSame('aB3dE9', $guardada->ecf_codigo_seguridad);
        $this->assertNotEmpty($guardada->ecf_fecha_firma);
        $this->assertSame('2027-01-01 10:30', date('Y-m-d H:i', strtotime($guardada->ecf_fecha_firma)));
        $this->assertSame(
            '' === $numero ? 'E33' . str_pad((string)$siguiente, 10, '0', STR_PAD_LEFT) : $numero,
            $guardada->numeroncf
        );
        $this->assertSame(
            '' === $numero ? $vencimientoRango : $vencimientoPropio,
            date('Y-m-d', strtotime($guardada->ncffechavencimiento))
        );
    }

    /** Caso 3. @dataProvider valoresNoAdmitidos */
    public function testValoresNoAdmitidos(string $clase, string $tipo, string $codigo): void
    {
        $factura = 'venta' === $clase ? new FacturaCliente() : new FacturaProveedor();
        $factura->tipocomprobante = $tipo;

        $this->aplicar($clase, $factura, ['tipocomprobante' => $tipo, 'ncfcodigomodificacion' => $codigo]);

        $this->assertNull($factura->ncfcodigomodificacion);
    }

    /** Caso 3, guardado en la base de datos. @dataProvider clases */
    public function testValorNoAdmitidoNoQuedaGuardado(string $clase): void
    {
        [, $nota] = $this->notaDeCredito($clase);
        foreach (['4', '5', '9'] as $codigo) {
            $otra = $this->releer($nota);
            $otra->ncfcodigomodificacion = '2';
            $this->assertTrue($otra->save());
            $this->aplicar($clase, $otra, ['ncfcodigomodificacion' => $codigo]);
            $this->assertTrue($otra->save());
            $this->assertNull($this->releer($nota)->ncfcodigomodificacion, $codigo);
        }
    }

    /** Caso 6, selector de la factura a modificar. @dataProvider tiposPorClase */
    public function testVisibilidadDeLaFacturaAModificar(string $clase, string $tipo): void
    {
        $html = $this->html($clase, $tipo, 'idfacturarect');

        $this->assertSame('33' === $tipo, !$this->oculto($html, 'divIdFacturaRect'));
    }

    /** Caso 6, selector del código. @dataProvider tiposPorClase */
    public function testVisibilidadDelCodigo(string $clase, string $tipo): void
    {
        $html = $this->html($clase, $tipo, 'ncfcodigomodificacion');
        $visible = in_array($tipo, ['33', '34'], true);

        $this->assertSame($visible, !$this->oculto($html, 'divNcfCodigoModificacion'));
        preg_match_all('/<option value="([^"]*)"( selected="")?>/', $html, $opciones);
        $this->assertSame(['', '1', '2', '3'], $opciones[1]);
        $this->assertSame(['', '', ' selected=""', ''], $opciones[2]);
        $this->assertStringContainsString('name="ncfcodigomodificacion"', $html);
    }

    /** Caso 2. @dataProvider clases */
    public function testVolverAGuardarLaNotaDeCredito(string $clase): void
    {
        [, $nota] = $this->notaDeCredito($clase);
        $nota->ncfcodigomodificacion = '1';
        $this->assertTrue($nota->save());
        $numero = $this->releer($nota)->numeroncf;

        $pasos = [
            'sin el campo conserva' => [[], '1'],
            'otro válido lo cambia' => [['ncfcodigomodificacion' => '3'], '3'],
            'sin el campo conserva el nuevo' => [[], '3'],
            'vacío lo vacía' => [['ncfcodigomodificacion' => ''], null],
            'sin el campo sigue vacío' => [[], null],
        ];
        foreach ($pasos as $paso => [$formulario, $esperado]) {
            $otra = $this->releer($nota);
            $this->aplicar($clase, $otra, $formulario);
            $this->assertTrue($otra->save(), $paso);
            $guardada = $this->releer($nota);
            $this->assertSame($esperado, $guardada->ncfcodigomodificacion, $paso);
            $this->assertSame($numero, $guardada->numeroncf, $paso);
        }
    }

    public static function tiposPorClase(): array
    {
        $casos = [];
        foreach (['venta', 'compra'] as $clase) {
            foreach (self::TIPOS as $tipo) {
                $casos[$clase . ', tipo ' . ($tipo === '' ? 'vacío' : $tipo)] = [$clase, $tipo];
            }
        }
        return $casos;
    }

    public static function valoresNoAdmitidos(): array
    {
        $casos = [];
        foreach (['venta', 'compra'] as $clase) {
            foreach (['4', '5', '9'] as $codigo) {
                $casos[$clase . ', 34 con ' . $codigo] = [$clase, '34', $codigo];
            }
            foreach (['03', '04', '31', '32'] as $tipo) {
                $casos[$clase . ', ' . $tipo . ' con 1'] = [$clase, $tipo, '1'];
            }
        }
        return $casos;
    }

    private function aplicar(string $clase, &$factura, array $formulario): void
    {
        $mod = 'venta' === $clase ? new SalesFooterHTMLMod() : new PurchasesFooterHTMLMod();
        $mod->applyBefore($factura, $formulario);
    }

    /** Desactiva un código del catálogo compartido; tearDown() restaura su estado. */
    private function desactivar(string $codigo): void
    {
        $modificacion = new NCFModificacion();
        $this->assertTrue($modificacion->load($codigo));
        $this->estados[$codigo] = $this->estados[$codigo] ?? $modificacion->estado;
        $modificacion->estado = false;
        $this->assertTrue($modificacion->save());
    }

    private function factura(string $clase, $sujeto, ?string $tipo)
    {
        $factura = 'venta' === $clase ? new FacturaCliente() : new FacturaProveedor();
        $this->assertTrue($factura->setSubject($sujeto));
        $factura->tipocomprobante = $tipo;
        if ('compra' === $clase && null !== $tipo) {
            // NCF del proveedor: no sale de un rango
            $factura->numeroncf = 'E' . $tipo . str_pad((string)++$this->numero, 10, '0', STR_PAD_LEFT);
        }
        $this->documentos[] = $factura;
        return $factura;
    }

    private function facturaConLinea(string $clase, $sujeto, string $tipo, int $cantidad)
    {
        $factura = $this->factura($clase, $sujeto, $tipo);
        if ('venta' === $clase) {
            $this->rango($clase, $factura->idempresa, $tipo);
        }
        $this->assertTrue($factura->save());
        $this->linea($factura, $cantidad);
        return $this->releer($factura);
    }

    private function html(string $clase, string $tipo, string $campo): string
    {
        $factura = 'venta' === $clase ? new FacturaCliente() : new FacturaProveedor();
        $factura->tipocomprobante = $tipo;
        $factura->ncfcodigomodificacion = '2';
        $mod = 'venta' === $clase ? new SalesFooterHTMLMod() : new PurchasesFooterHTMLMod();
        return (string)$mod->renderField($factura, $campo);
    }

    private function linea($factura, int $cantidad): void
    {
        $linea = $factura->getNewLine();
        $linea->descripcion = 'linea';
        $linea->cantidad = $cantidad;
        $linea->pvpunitario = 100;
        $this->assertTrue($linea->save());
        $lineas = $factura->getLines();
        $this->assertTrue(Calculator::calculate($factura, $lineas, true));
    }

    /** Factura original e-CF y su nota de crédito, creada como la devolución del núcleo. */
    private function notaDeCredito(string $clase): array
    {
        $sujeto = $this->sujeto($clase);
        $original = $this->facturaConLinea($clase, $sujeto, '31', 2);
        if ('venta' === $clase) {
            $this->rango($clase, $original->idempresa, '34');
        }
        // en ventas el plugin asigna el 34 al guardar la devolución; en compras lo elige el usuario
        $nota = $this->factura($clase, $sujeto, 'venta' === $clase ? null : '34');
        $nota->idfacturarect = $original->idfactura;
        $nota->codigorect = $original->codigo;
        $this->assertTrue($nota->save());
        $this->assertSame('34', $nota->tipocomprobante);
        $this->linea($nota, -1);
        return [$original, $this->releer($nota), $sujeto];
    }

    private function oculto(string $html, string $id): bool
    {
        $this->assertSame(1, preg_match('/<div class="([^"]*)" id="' . $id . '">/', $html, $clases), $id);
        return in_array('d-none', explode(' ', $clases[1]), true);
    }

    private function rango(string $clase, $idempresa, string $tipo): void
    {
        if ('venta' !== $clase || isset($this->rangos[$tipo])) {
            return;
        }
        $this->assertCount(0, NCFRango::all([
            Where::eq('idempresa', $idempresa),
            Where::eq('tipocomprobante', $tipo),
        ]), 'la base de pruebas ya tiene un rango del tipo ' . $tipo);

        $rango = new NCFRango();
        $rango->idempresa = $idempresa;
        $rango->tipocomprobante = $tipo;
        $rango->serie = in_array($tipo, ['01', '04'], true) ? 'B' : 'E';
        $rango->solicitud = 1;
        $rango->secuenciainicio = 1;
        $rango->secuenciafin = 1000;
        $rango->correlativo = 1;
        $rango->estado = true;
        $rango->fechacreacion = date('Y-m-d');
        $rango->fechavencimiento = date('Y-m-d', strtotime('+1 year'));
        $rango->usuariocreacion = 'admin';
        $this->assertTrue($rango->save(), 'no se guarda el rango ' . $tipo);
        $this->rangos[$tipo] = $rango;
    }

    private function releer($factura)
    {
        $clase = get_class($factura);
        $guardada = new $clase();
        $this->assertTrue($guardada->load($factura->id()));
        return $guardada;
    }

    protected function setUp(): void
    {
        // sin los avisos del borrado anterior, logErrors() solo muestra los de cada prueba
        MiniLog::clear();
        $this->request = $_REQUEST;
        $_REQUEST = [];
    }

    private function sujeto(string $clase)
    {
        if ('venta' === $clase) {
            $sujeto = $this->getRandomCustomer();
            $sujeto->ncftipopago = '17';
            $sujeto->tipocomprobante = '31';
        } else {
            $sujeto = $this->getRandomSupplier();
            // en PostgreSQL el valor por defecto de la columna llega con comillas y no cabe
            $sujeto->ncftipopago = '04';
        }
        $this->assertTrue($sujeto->save());
        $this->sujetos[] = $sujeto;
        return $sujeto;
    }

    protected function tearDown(): void
    {
        $this->logErrors();
        $_REQUEST = [];
        foreach ($this->estados as $codigo => $estado) {
            $modificacion = new NCFModificacion();
            $this->assertTrue($modificacion->load((string)$codigo));
            $modificacion->estado = $estado;
            $this->assertTrue($modificacion->save(), 'no se restaura el código ' . $codigo);
        }
        $this->estados = [];
        // los rangos primero: si otro borrado falla, no deben quedar para la siguiente prueba
        foreach ($this->rangos as $rango) {
            $this->assertTrue($rango->delete(), 'no se borra el rango');
        }
        $this->rangos = [];
        foreach (array_reverse($this->documentos) as $documento) {
            if ($documento->id() && $documento->exists()) {
                $documento->load($documento->id());
                $this->assertTrue($documento->delete(), 'no se borra la factura');
            }
        }
        foreach ($this->sujetos as $sujeto) {
            $direccion = $sujeto->getDefaultAddress();
            $this->assertTrue($sujeto->delete(), 'no se borra el cliente o proveedor');
            if ($direccion->exists()) {
                $direccion->delete();
            }
        }
        $this->documentos = [];
        $this->sujetos = [];
        $_REQUEST = $this->request;
    }
}
