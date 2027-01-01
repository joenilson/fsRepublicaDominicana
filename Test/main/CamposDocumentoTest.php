<?php

namespace FacturaScripts\Test\Plugins;

use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\Html;
use FacturaScripts\Core\Lib\MultiRequestProtection;
use FacturaScripts\Core\Translator;
use FacturaScripts\Dinamic\Model\FacturaCliente;
use FacturaScripts\Dinamic\Model\FacturaProveedor;
use FacturaScripts\Plugins\fsRepublicaDominicana\Mod\PurchasesFooterHTMLMod;
use FacturaScripts\Plugins\fsRepublicaDominicana\Mod\SalesFooterHTMLMod;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use FacturaScripts\Test\Traits\RandomDataTrait;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

require_once __DIR__ . '/PlantillaPdfStub.php';
require_once __DIR__ . '/TablasDePrueba.php';

/**
 * Número de comprobante y código de seguridad: guardado y presentación.
 */
final class CamposDocumentoTest extends TestCase
{
    use DefaultSettingsTrait;
    use LogErrorsTrait;
    use RandomDataTrait;
    use TablasDePrueba;

    private $documentos = [];

    private $request = [];

    private $sujetos = [];

    public static function clases(): array
    {
        return ['venta' => ['venta'], 'compra' => ['compra']];
    }

    public static function setUpBeforeClass(): void
    {
        self::setDefaultSettings();
        self::installAccountingPlan();
        self::crearTablas();
    }

    /** @dataProvider valores */
    public function testGuardado(string $clase, string $numero, string $numeroFinal, string $codigo, string $codigoFinal): void
    {
        $factura = $this->factura($clase);
        $factura->numeroncf = $numero;
        $factura->ecf_codigo_seguridad = $codigo;
        $this->assertTrue($factura->save());
        $this->assertGuardado($factura, $numeroFinal, $codigoFinal);

        $otraVez = $this->releer($factura);
        $this->assertTrue($otraVez->save());
        $this->assertGuardado($factura, $numeroFinal, $codigoFinal);
    }

    /** @dataProvider valores */
    public function testGuardadoDesdeElFormulario(string $clase, string $numero, string $numeroFinal, string $codigo, string $codigoFinal): void
    {
        $factura = $this->factura($clase);
        if ('venta' === $clase) {
            // en ventas el formulario llega al modelo por sus propiedades
            $factura->numeroncf = $numero;
            $factura->ecf_codigo_seguridad = $codigo;
        } else {
            $_REQUEST['numeroncfr'] = $numero;
            $_REQUEST['ecf_codigo_seguridadr'] = $codigo;
        }
        $this->assertTrue($factura->save());
        $this->assertGuardado($factura, $numeroFinal, $codigoFinal);
    }

    /** @dataProvider clases */
    public function testPieDeFactura(string $clase): void
    {
        $factura = $this->conValoresAlmacenados($clase);
        $mod = 'venta' === $clase ? SalesFooterHTMLMod::class : PurchasesFooterHTMLMod::class;

        foreach (['numeroncf', 'ecfCodigoSeguridad'] as $metodo) {
            $reflexion = new ReflectionMethod($mod, $metodo);
            $reflexion->setAccessible(true);
            $html = $reflexion->invoke(null, new Translator(), $factura);
            $this->assertStringContainsString('value="&lt;a&gt;&quot;x"', $html, $metodo);
            $this->assertStringNotContainsString('<a>', $html, $metodo);
        }
    }

    public function testPlantillaPdfConOtroValor(): void
    {
        $html = $this->pdf('<a>"x', '<a>"x');

        $this->assertStringContainsString('&lt;a&gt;&quot;x', $html);
        $this->assertStringNotContainsString('<a>', $html);
    }

    public function testPlantillaPdfConValorNormal(): void
    {
        $html = $this->pdf('B0200000999', '101000001');

        $this->assertStringContainsString('B0200000999', $html);
        $this->assertStringContainsString('101000001', $html);
        // para comparar la salida entre la rama y master
        fwrite(STDERR, PHP_EOL . 'PDF normal: ' . md5($html) . ' ' . strlen($html) . PHP_EOL);
    }

    /** @dataProvider clases */
    public function testVistaDeDevolucion(string $clase): void
    {
        $factura = $this->conValoresAlmacenados($clase);
        $linea = $factura->getNewLine();
        $linea->descripcion = 'linea';
        $linea->cantidad = 1;
        $linea->pvpunitario = 10;
        $this->assertTrue($linea->save());
        $db = new DataBase();
        $tabla = 'venta' === $clase ? 'lineasfacturascli' : 'lineasfacturasprov';
        $this->assertTrue($db->exec('UPDATE ' . $tabla . " SET descripcion = '<i>d</i>' WHERE idlinea = " . (int)$linea->idlinea));
        $factura = $this->releer($factura);
        $factura->observaciones = '<b>o</b>';

        $vista = new class([$factura]) {
            public $count = 1;
            public $cursor;

            public function __construct(array $cursor)
            {
                $this->cursor = $cursor;
            }

            public function getViewName(): string
            {
                return 'refunds';
            }
        };
        $fsc = new class($vista, $factura) {
            public $multiRequestProtection;
            public $views;
            private $vista;

            public function __construct($vista, $factura)
            {
                $this->vista = $vista;
                $this->views = [(object)['model' => $factura]];
                $this->multiRequestProtection = new MultiRequestProtection();
            }

            public function getCurrentView()
            {
                return $this->vista;
            }

            public function ncfmodificacion(): array
            {
                return [];
            }

            public function ncftipo(): array
            {
                return [];
            }

            public function ncftipoanulacion(): array
            {
                return [];
            }

            public function series(): array
            {
                return [];
            }
        };

        $nombre = 'venta' === $clase ? 'RefundFacturaCliente' : 'RefundFacturaProveedor';
        $html = Html::render('Tab/' . $nombre . '.html.twig', ['fsc' => $fsc]);

        $this->assertStringContainsString('&lt;a&gt;&quot;x', $html);
        $this->assertStringContainsString('&lt;b&gt;o', $html);
        $this->assertStringContainsString('&lt;i&gt;d', $html);
        foreach (['<a>"x', '<b>o</b>', '<i>d</i>'] as $crudo) {
            $this->assertStringNotContainsString($crudo, $html);
        }
    }

    public static function valores(): array
    {
        $casos = [];
        foreach (['venta', 'compra'] as $clase) {
            $casos[$clase . ', valor 1'] = [$clase, 'B0100000999', 'B0100000999', 'aB+c/9=', 'aB+c/9='];
            $casos[$clase . ', valor 2'] = [$clase, '<a>"x', '&lt;a&gt;&quot;x', '<a>"\'', '&lt;a&gt;&quot;&#39;'];
        }
        return $casos;
    }

    private function assertGuardado($factura, string $numero, string $codigo): void
    {
        $guardada = $this->releer($factura);
        $this->assertSame($numero, $guardada->numeroncf);
        $this->assertSame($codigo, $guardada->ecf_codigo_seguridad);
    }

    /** Factura cuyos valores ya están así en la base de datos. */
    private function conValoresAlmacenados(string $clase)
    {
        $factura = $this->factura($clase);
        $factura->numeroncf = 'B0100000999';
        $this->assertTrue($factura->save());
        $db = new DataBase();
        $this->assertTrue($db->exec('UPDATE ' . $factura::tableName() . " SET numeroncf = '<a>\"x',"
            . " ecf_codigo_seguridad = '<a>\"x' WHERE idfactura = " . (int)$factura->idfactura));
        return $this->releer($factura);
    }

    private function factura(string $clase)
    {
        if ('venta' === $clase) {
            $sujeto = $this->getRandomCustomer();
            $sujeto->ncftipopago = '17';
            $sujeto->tipocomprobante = '02';
            $factura = new FacturaCliente();
            $tipo = '02';
        } else {
            $sujeto = $this->getRandomSupplier();
            $sujeto->ncftipopago = '04';
            $factura = new FacturaProveedor();
            // NCF del proveedor: el número no sale de un rango
            $tipo = '01';
        }
        $this->assertTrue($sujeto->save());
        $this->sujetos[] = $sujeto;
        $this->assertTrue($factura->setSubject($sujeto));
        $factura->tipocomprobante = $tipo;
        $this->documentos[] = $factura;
        return $factura;
    }

    private function pdf(string $numero, string $cifnif): string
    {
        $clase = '\\FacturaScripts\\Plugins\\fsRepublicaDominicana\\Lib\\PlantillasPDF\\PlantillaDOM';
        $plantilla = new $clase();
        $plantilla->empresa = (object)[
            'nombre' => 'Empresa de prueba', 'tipoidfiscal' => 'RNC', 'cifnif' => '101000002',
            'telefono1' => '809-000-0000', 'telefono2' => '', 'email' => 'a@example.com',
            'web' => 'https://example.com/?a=1&b=2',
        ];
        $factura = new FacturaCliente();
        $factura->tipocomprobante = '02';
        $factura->numeroncf = $numero;
        $factura->ncffechavencimiento = '31-12-2030';
        $factura->fecha = '01-01-2027';
        $plantilla->headerModel = $factura;

        $sujeto = new class($cifnif) {
            public $cifnif;

            public function __construct(string $cifnif)
            {
                $this->cifnif = $cifnif;
            }

            public function getSubject()
            {
                return (object)['tipoidfiscal' => 'RNC'];
            }
        };

        $html = '';
        foreach (['headerLeft' => [], 'headerRight' => [], 'getSubjectIdFiscalStr' => [$sujeto]] as $metodo => $args) {
            $reflexion = new ReflectionMethod($plantilla, $metodo);
            $reflexion->setAccessible(true);
            $html .= $reflexion->invokeArgs($plantilla, $args);
        }
        return $html;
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
        $this->request = $_REQUEST;
        $_REQUEST = [];
    }

    protected function tearDown(): void
    {
        $this->logErrors();
        $_REQUEST = [];
        foreach (array_reverse($this->documentos) as $documento) {
            if ($documento->id() && $documento->exists()) {
                $documento->load($documento->id());
                $this->assertTrue($documento->delete());
            }
        }
        foreach ($this->sujetos as $sujeto) {
            $direccion = $sujeto->getDefaultAddress();
            $this->assertTrue($sujeto->delete());
            if ($direccion->exists()) {
                $direccion->delete();
            }
        }
        $this->documentos = [];
        $this->sujetos = [];
        $_REQUEST = $this->request;
    }
}
