<?php

namespace FacturaScripts\Test\Plugins;

use FacturaScripts\Core\Base\MiniLog;
use FacturaScripts\Core\DataSrc\Empresas;
use FacturaScripts\Core\Lib\BusinessDocumentGenerator;
use FacturaScripts\Core\Lib\Calculator;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Controller\EditFacturaCliente;
use FacturaScripts\Dinamic\Controller\EditFacturaProveedor;
use FacturaScripts\Dinamic\Model\AlbaranCliente;
use FacturaScripts\Dinamic\Model\Almacen;
use FacturaScripts\Dinamic\Model\Asiento;
use FacturaScripts\Dinamic\Model\DocTransformation;
use FacturaScripts\Dinamic\Model\Ejercicio;
use FacturaScripts\Dinamic\Model\Empresa;
use FacturaScripts\Dinamic\Model\FacturaCliente;
use FacturaScripts\Dinamic\Model\FacturaProveedor;
use FacturaScripts\Dinamic\Model\FormaPago;
use FacturaScripts\Dinamic\Model\LineaAlbaranCliente;
use FacturaScripts\Dinamic\Model\LineaFacturaCliente;
use FacturaScripts\Dinamic\Model\LineaFacturaProveedor;
use FacturaScripts\Dinamic\Model\NCFRango;
use FacturaScripts\Dinamic\Model\PagoCliente;
use FacturaScripts\Dinamic\Model\PagoProveedor;
use FacturaScripts\Dinamic\Model\Partida;
use FacturaScripts\Dinamic\Model\ReciboCliente;
use FacturaScripts\Dinamic\Model\ReciboProveedor;
use FacturaScripts\Plugins\fsRepublicaDominicana\Lib\CommonFunctionsDominicanRepublic;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use FacturaScripts\Test\Traits\RandomDataTrait;
use PHPUnit\Framework\TestCase;

/**
 * Rangos de NCF y e-NCF con dos empresas en la misma base de datos. Ver T03 en specs/PLAN.md.
 * La empresa «A» es la predeterminada y «B» la segunda. El rango de A empieza en 100 y el de B en 500.
 */
final class NCFRangoMultiempresaTest extends TestCase
{
    use DefaultSettingsTrait;
    use LogErrorsTrait;
    use RandomDataTrait;

    private const COMPRAS = ['11', '13', '41', '43'];

    private const INICIO_A = 100;

    private const INICIO_B = 500;

    private const VENCE_A = '2030-06-30';

    private const VENCE_B = '2031-09-30';

    private const VENTAS = ['01', '02', '31', '32'];

    /** @var array documentos creados, en orden */
    private $documentos = [];

    /** @var int */
    private $idA;

    /** @var int */
    private $idB = 0;

    /** @var array ajustes y $_REQUEST previos */
    private $previo = [];

    /** @var NCFRango[] */
    private $rangos = [];

    /** @var array clientes y proveedores creados */
    private $sujetos = [];

    public static function ncfDeProveedor(): array
    {
        return ['serie B' => ['01', 'B0100000999'], 'serie E' => ['31', 'E310000000999']];
    }

    public static function notasDeCredito(): array
    {
        return ['serie B, 04 de una 02' => ['02', '04'], 'serie E, 34 de una 32' => ['32', '34']];
    }

    public static function peticiones(): array
    {
        return [
            'ventas B' => [EditFacturaCliente::class, '02'],
            'ventas E' => [EditFacturaCliente::class, '32'],
            'compras B' => [EditFacturaProveedor::class, '11'],
            'compras E' => [EditFacturaProveedor::class, '41'],
        ];
    }

    public static function setUpBeforeClass(): void
    {
        self::setDefaultSettings();
        self::installAccountingPlan();

        // las tablas no se pueden crear dentro de la transacción que guarda un documento
        new FacturaCliente();
        new FacturaProveedor();
        new LineaFacturaCliente();
        new LineaFacturaProveedor();
        new AlbaranCliente();
        new LineaAlbaranCliente();
        new ReciboCliente();
        new ReciboProveedor();
        new PagoCliente();
        new PagoProveedor();
        new Asiento();
        new Partida();
        new DocTransformation();
        new NCFRango();
    }

    public static function sinRangoUtilizable(): array
    {
        $casos = [];
        foreach (self::todosLosTipos() as $nombre => [$tipo]) {
            foreach (['sin rango', 'inactivo', 'agotado'] as $estado) {
                $casos[$nombre . ', ' . $estado] = [$tipo, $estado];
            }
        }
        return $casos;
    }

    /**
     * Petición busca_correlativo de un usuario de la empresa A, con y sin idempresa.
     *
     * @dataProvider peticiones
     */
    public function testBuscaCorrelativo(string $clase, string $tipo): void
    {
        $this->dosEmpresas($tipo);
        $casos = [
            'idempresa de B' => [(string)$this->idB, $this->idB],
            'idempresa de A' => [(string)$this->idA, $this->idA],
            'sin idempresa' => [null, $this->idA],
            'idempresa 0' => ['0', $this->idA],
            'idempresa no numérico' => ['abc', $this->idA],
        ];
        foreach ($casos as [$enviado, $esperada]) {
            $_REQUEST = ['tipocomprobante' => $tipo];
            if (null !== $enviado) {
                $_REQUEST['idempresa'] = $enviado;
            }
            $controlador = new $clase(substr($clase, strrpos($clase, '\\') + 1));
            $controlador->empresa = Empresas::get($this->idA);
            ob_start();
            $controlador->pipeFalse('execPreviousAction', 'busca_correlativo');
            $this->assertRangosDe($esperada, $tipo, ob_get_clean());
        }
    }

    /** @dataProvider tiposVenta */
    public function testCaso01VentaDeLaSegundaEmpresa(string $tipo): void
    {
        $this->dosEmpresas($tipo);

        $factura = $this->facturar($this->idB, $tipo);

        $this->comprobar($factura, $this->idB, $tipo, self::INICIO_B, self::VENCE_B);
        $this->assertSame(self::INICIO_B + 1, $this->correlativo($this->idB, $tipo));
        $this->assertSame(self::INICIO_A, $this->correlativo($this->idA, $tipo), 'se movió el rango de la otra empresa');
    }

    /** @dataProvider ncfDeProveedor */
    public function testCaso02CompraConNcfDelProveedorNoConsume(string $tipo, string $numero): void
    {
        $this->dosEmpresas($tipo);
        $this->dosEmpresasRangos('31' === $tipo ? '41' : '11');

        $factura = $this->nueva($this->idB, $tipo);
        $factura->numeroncf = $numero;
        $this->assertTrue($this->guardar($factura), $this->errores());

        $this->assertSame($numero, $this->releer($factura)->numeroncf);
        foreach ($this->rangos as $rango) {
            $this->assertTrue($rango->load($rango->id));
            $inicio = (int)$rango->idempresa === $this->idA ? self::INICIO_A : self::INICIO_B;
            $this->assertSame($inicio, (int)$rango->correlativo, 'consume el rango ' . $rango->tipocomprobante);
        }
    }

    /** @dataProvider tiposCompra */
    public function testCaso02CompraPropiaDeLaSegundaEmpresa(string $tipo): void
    {
        $this->dosEmpresas($tipo);

        $factura = $this->facturar($this->idB, $tipo);

        $this->comprobar($factura, $this->idB, $tipo, self::INICIO_B, self::VENCE_B);
        $this->assertSame(self::INICIO_B + 1, $this->correlativo($this->idB, $tipo));
        $this->assertSame(self::INICIO_A, $this->correlativo($this->idA, $tipo), 'se movió el rango de la otra empresa');
    }

    /** @dataProvider todosLosTipos */
    public function testCaso03CorrelativosIndependientes(string $tipo): void
    {
        $this->dosEmpresas($tipo);

        foreach ([0, 1] as $vuelta) {
            $a = $this->facturar($this->idA, $tipo);
            $this->comprobar($a, $this->idA, $tipo, self::INICIO_A + $vuelta, self::VENCE_A);
            $b = $this->facturar($this->idB, $tipo);
            $this->comprobar($b, $this->idB, $tipo, self::INICIO_B + $vuelta, self::VENCE_B);
        }
        $this->assertSame(self::INICIO_A + 2, $this->correlativo($this->idA, $tipo));
        $this->assertSame(self::INICIO_B + 2, $this->correlativo($this->idB, $tipo));
    }

    /** @dataProvider todosLosTipos */
    public function testCaso04OtraPredeterminada(string $tipo): void
    {
        $this->dosEmpresas($tipo);
        $this->predeterminada($this->idB, $this->almacen($this->idB));

        $a = $this->facturar($this->idA, $tipo);
        $this->comprobar($a, $this->idA, $tipo, self::INICIO_A, self::VENCE_A);
        $b = $this->facturar($this->idB, $tipo);
        $this->comprobar($b, $this->idB, $tipo, self::INICIO_B, self::VENCE_B);
        $this->assertSame(self::INICIO_A + 1, $this->correlativo($this->idA, $tipo));
        $this->assertSame(self::INICIO_B + 1, $this->correlativo($this->idB, $tipo));
    }

    /** @dataProvider todosLosTipos */
    public function testCaso05ElUltimoNumeroSePuedeUsar(string $tipo): void
    {
        $this->segundaEmpresa();
        $this->rango($this->idA, $tipo, self::INICIO_A);
        $this->rango($this->idB, $tipo, self::INICIO_B, self::INICIO_B);

        $factura = $this->facturar($this->idB, $tipo);
        $this->comprobar($factura, $this->idB, $tipo, self::INICIO_B, self::VENCE_B);

        $otra = $this->nueva($this->idB, $tipo);
        $this->assertFalse($this->guardar($otra), 'se guardó con el rango agotado');
        $this->assertSame(self::INICIO_A, $this->correlativo($this->idA, $tipo));
    }

    /** @dataProvider sinRangoUtilizable */
    public function testCaso05SinRangoUtilizable(string $tipo, string $estado): void
    {
        $this->segundaEmpresa();
        $this->rango($this->idA, $tipo, self::INICIO_A);
        if ('inactivo' === $estado) {
            $this->rango($this->idB, $tipo, self::INICIO_B, 1000, false);
        } elseif ('agotado' === $estado) {
            $this->rango($this->idB, $tipo, 1001, 1000);
        }

        $factura = $this->nueva($this->idB, $tipo);
        MiniLog::clear();
        $this->assertFalse($this->guardar($factura), 'se guardó con el número ' . $factura->numeroncf);

        $this->assertContains(Tools::lang()->trans('no-ncf-range-for-' . $tipo), $this->mensajes());
        $this->assertCount(0, $this->guardadas($factura), 'la factura quedó en la base de datos');
        $this->assertSame(self::INICIO_A, $this->correlativo($this->idA, $tipo));
        if ('sin rango' !== $estado) {
            $this->assertSame('agotado' === $estado ? 1001 : self::INICIO_B, $this->correlativo($this->idB, $tipo));
        }
    }

    /** @dataProvider tiposVenta */
    public function testCaso06MismoNcfEnDosEmpresas(string $tipo): void
    {
        $this->segundaEmpresa();
        $this->rango($this->idA, $tipo, self::INICIO_A);
        $this->rango($this->idB, $tipo, self::INICIO_A);

        $a = $this->facturar($this->idA, $tipo);
        $b = $this->facturar($this->idB, $tipo);
        $this->assertSame($this->ncf($tipo, self::INICIO_A), $this->releer($a)->numeroncf);
        $this->assertSame($this->ncf($tipo, self::INICIO_A), $this->releer($b)->numeroncf);

        $repetida = $this->nueva($this->idB, $tipo);
        $repetida->numeroncf = $this->ncf($tipo, self::INICIO_A);
        $this->assertFalse($this->guardar($repetida), 'la misma empresa repite un NCF');
        $this->assertCount(1, FacturaCliente::all([
            Where::eq('idempresa', $this->idB),
            Where::eq('numeroncf', $this->ncf($tipo, self::INICIO_A)),
        ]));
    }

    /** @dataProvider tiposVenta */
    public function testCaso07FacturaDesdeAlbaran(string $tipo): void
    {
        $this->dosEmpresas($tipo);
        $albaran = $this->preparar(new AlbaranCliente(), $this->idB, $this->cliente($tipo));
        $this->assertTrue($this->guardar($albaran), $this->errores());

        $generador = new BusinessDocumentGenerator();
        $this->assertTrue($generador->generate($albaran, 'FacturaCliente'), $this->errores());
        $documentos = $generador->getLastDocs();
        $factura = end($documentos);
        $this->documentos[] = $factura;

        $this->comprobar($factura, $this->idB, $tipo, self::INICIO_B, self::VENCE_B);
        $this->assertSame(self::INICIO_B + 1, $this->correlativo($this->idB, $tipo));
        $this->assertSame(self::INICIO_A, $this->correlativo($this->idA, $tipo));
    }

    /** @dataProvider notasDeCredito */
    public function testCaso07NotaDeCredito(string $tipo, string $tipoNota): void
    {
        $this->dosEmpresas($tipo);
        $this->dosEmpresasRangos($tipoNota);
        $original = $this->facturar($this->idB, $tipo);
        $original = $this->releer($original);

        // mismos pasos que EditFacturaCliente::newRefundAction()
        $nota = new FacturaCliente();
        $nota->loadFromData($original->toArray(), $original::dontCopyFields());
        $nota->codigorect = $original->codigo;
        $nota->codserie = 'R';
        $nota->idfacturarect = $original->idfactura;
        $this->assertTrue($nota->setDate($original->fecha, $original->hora));
        $this->documentos[] = $nota;
        $this->assertTrue($nota->save(), $this->errores());
        foreach ($original->getLines() as $linea) {
            $nueva = $nota->getNewLine($linea->toArray());
            $nueva->cantidad = 0 - $linea->cantidad;
            $nueva->idlinearect = $linea->idlinea;
            $this->assertTrue($nueva->save(), $this->errores());
        }
        $lineas = $nota->getLines();
        $this->assertTrue(Calculator::calculate($nota, $lineas, true), $this->errores());

        $this->comprobar($nota, $this->idB, $tipoNota, self::INICIO_B, null);
        $this->assertSame(self::INICIO_B + 1, $this->correlativo($this->idB, $tipoNota));
        $this->assertSame(self::INICIO_A, $this->correlativo($this->idA, $tipoNota));
        $this->assertSame(self::INICIO_B + 1, $this->correlativo($this->idB, $tipo));
    }

    /** @dataProvider todosLosTipos */
    public function testCaso08VolverAGuardar(string $tipo): void
    {
        $this->dosEmpresas($tipo);
        $facturas = [$this->facturar($this->idA, $tipo), $this->facturar($this->idB, $tipo)];

        foreach ($facturas as $factura) {
            $guardada = $this->releer($factura);
            $numero = $guardada->numeroncf;
            $_REQUEST['tipocomprobanter'] = $tipo;
            $this->assertTrue($guardada->save(), $this->errores());
            $lineas = $guardada->getLines();
            $this->assertTrue(Calculator::calculate($guardada, $lineas, true), $this->errores());
            $this->assertSame($numero, $this->releer($factura)->numeroncf);
        }
        $this->assertSame(self::INICIO_A + 1, $this->correlativo($this->idA, $tipo));
        $this->assertSame(self::INICIO_B + 1, $this->correlativo($this->idB, $tipo));
    }

    /** @dataProvider todosLosTipos */
    public function testCaso09NcfCorrelativoSoloDeLaEmpresa(string $tipo): void
    {
        $this->dosEmpresas($tipo);

        foreach ([$this->idA, $this->idB] as $idempresa) {
            ob_start();
            CommonFunctionsDominicanRepublic::ncfCorrelativo($tipo, $idempresa);
            $this->assertRangosDe($idempresa, $tipo, ob_get_clean());
        }
    }

    /** @dataProvider todosLosTipos */
    public function testCaso10UnaSolaEmpresa(string $tipo): void
    {
        $this->assertCount(1, Empresa::all(), 'quedan empresas de otra prueba');
        $this->rango($this->idA, $tipo, self::INICIO_A);

        foreach ([0, 1] as $vuelta) {
            $factura = $this->facturar($this->idA, $tipo);
            $this->comprobar($factura, $this->idA, $tipo, self::INICIO_A + $vuelta, self::VENCE_A);
        }
        $this->assertSame(self::INICIO_A + 2, $this->correlativo($this->idA, $tipo));
    }

    public static function tiposCompra(): array
    {
        return [
            'compras B 11' => ['11'],
            'compras B 13' => ['13'],
            'compras E 41' => ['41'],
            'compras E 43' => ['43'],
        ];
    }

    public static function tiposVenta(): array
    {
        return [
            'ventas B 01' => ['01'],
            'ventas B 02' => ['02'],
            'ventas E 31' => ['31'],
            'ventas E 32' => ['32'],
        ];
    }

    public static function todosLosTipos(): array
    {
        return self::tiposVenta() + self::tiposCompra();
    }

    private function almacen(int $idempresa): string
    {
        foreach (Almacen::all([Where::eq('idempresa', $idempresa)]) as $almacen) {
            return $almacen->codalmacen;
        }
        $this->fail('la empresa ' . $idempresa . ' no tiene almacén');
    }

    private function assertRangosDe(int $idempresa, string $tipo, string $salida): void
    {
        $respuesta = json_decode($salida, true);
        $this->assertIsArray($respuesta, 'respuesta no válida: ' . $salida);
        $this->assertIsArray($respuesta['existe'], 'no devuelve rangos');
        $this->assertCount(1, $respuesta['existe']);
        // solo llega el vencimiento, distinto en cada empresa: identifica de cuál es el rango
        $this->assertSame(['fechavencimiento'], array_keys($respuesta['existe'][0]));
        $this->assertNotSame(self::VENCE_A, self::VENCE_B);
        $this->assertSame(
            $idempresa === $this->idA ? self::VENCE_A : self::VENCE_B,
            date('Y-m-d', strtotime($respuesta['existe'][0]['fechavencimiento']))
        );
    }

    private function cliente(string $tipo)
    {
        $cliente = $this->getRandomCustomer();
        // en PostgreSQL los valores por defecto de estas columnas llegan con comillas y no caben
        $cliente->ncftipopago = '17';
        $cliente->tipocomprobante = $tipo;
        $this->assertTrue($cliente->save(), 'no se guarda el cliente: ' . $this->errores());
        $this->sujetos[] = $cliente;
        return $cliente;
    }

    private function comoCompra(): bool
    {
        return 0 === strpos($this->getName(false), 'testCaso02CompraConNcf');
    }

    private function comprobar($factura, int $idempresa, string $tipo, int $numero, ?string $vence): void
    {
        $guardada = $this->releer($factura);
        $this->assertSame($idempresa, (int)$guardada->idempresa);
        $this->assertSame($tipo, $guardada->tipocomprobante);
        $this->assertSame($this->ncf($tipo, $numero), $guardada->numeroncf);
        if (null !== $vence) {
            $this->assertSame($vence, date('Y-m-d', strtotime((string)$guardada->ncffechavencimiento)));
        }
    }

    private function correlativo(int $idempresa, string $tipo): int
    {
        $rango = new NCFRango();
        $this->assertTrue($rango->load($this->rangos[$idempresa . '-' . $tipo]->id));
        return (int)$rango->correlativo;
    }

    private function dosEmpresas(string $tipo): void
    {
        $this->segundaEmpresa();
        $this->dosEmpresasRangos($tipo);
    }

    private function dosEmpresasRangos(string $tipo): void
    {
        $this->rango($this->idA, $tipo, self::INICIO_A);
        $this->rango($this->idB, $tipo, self::INICIO_B);
    }

    private function errores(): string
    {
        return implode(' | ', $this->mensajes());
    }

    private function facturar(int $idempresa, string $tipo)
    {
        $factura = $this->nueva($idempresa, $tipo);
        $this->assertTrue($this->guardar($factura), 'no se guarda la factura: ' . $this->errores());
        return $factura;
    }

    /** Facturas guardadas del cliente o proveedor de esta factura. */
    private function guardadas($factura): array
    {
        $campo = $factura instanceof FacturaCliente ? 'codcliente' : 'codproveedor';
        return $factura::all([Where::eq($campo, $factura->{$campo})]);
    }

    /** Guarda como el núcleo: cabecera, una línea y Calculator con guardado. */
    private function guardar($documento): bool
    {
        if (false === $documento->save()) {
            return false;
        }
        $linea = $documento->getNewLine();
        $linea->descripcion = 'Linea de prueba';
        $linea->cantidad = 2;
        $linea->pvpunitario = 100;
        if (false === $linea->save()) {
            return false;
        }
        $lineas = $documento->getLines();
        return Calculator::calculate($documento, $lineas, true);
    }

    private function mensajes(): array
    {
        return array_column(MiniLog::read('', ['error', 'warning', 'critical']), 'message');
    }

    private function ncf(string $tipo, int $numero): string
    {
        $serie = $this->serie($tipo);
        return $serie . $tipo . str_pad((string)$numero, 'E' === $serie ? 10 : 8, '0', STR_PAD_LEFT);
    }

    /** Factura nueva, sin guardar. El tipo decide si es de venta o de compra. */
    private function nueva(int $idempresa, string $tipo)
    {
        $esCompra = in_array($tipo, self::COMPRAS, true) || ($this->comoCompra() && in_array($tipo, ['01', '31'], true));
        $factura = $esCompra
            ? $this->preparar(new FacturaProveedor(), $idempresa, $this->proveedor())
            : $this->preparar(new FacturaCliente(), $idempresa, $this->cliente($tipo));
        $factura->tipocomprobante = $tipo;
        return $factura;
    }

    private function predeterminada($idempresa, $codalmacen): void
    {
        Tools::settingsSet('default', 'idempresa', $idempresa);
        Tools::settingsSet('default', 'codalmacen', $codalmacen);
        Tools::settingsSave();
    }

    /** La factura se asigna a su empresa por el almacén, como en la aplicación. */
    private function preparar($documento, int $idempresa, $sujeto)
    {
        $this->assertTrue($documento->setSubject($sujeto));
        $this->assertTrue($documento->setWarehouse($this->almacen($idempresa)));
        $this->assertTrue($documento->setDate($documento->fecha, $documento->hora));
        foreach (FormaPago::all([Where::eq('idempresa', $idempresa)], [], 0, 0) as $formaPago) {
            $documento->codpago = $formaPago->codpago;
            break;
        }
        $this->assertSame($idempresa, (int)$documento->idempresa);
        $this->documentos[] = $documento;
        return $documento;
    }

    private function proveedor()
    {
        $proveedor = $this->getRandomSupplier();
        $proveedor->ncftipopago = '04';
        $this->assertTrue($proveedor->save(), 'no se guarda el proveedor: ' . $this->errores());
        $this->sujetos[] = $proveedor;
        return $proveedor;
    }

    private function rango(int $idempresa, string $tipo, int $correlativo, int $fin = 1000, bool $estado = true): void
    {
        $rango = new NCFRango();
        $rango->idempresa = $idempresa;
        $rango->tipocomprobante = $tipo;
        $rango->serie = $this->serie($tipo);
        $rango->solicitud = 1;
        $rango->secuenciainicio = 1;
        $rango->secuenciafin = $fin;
        $rango->correlativo = $correlativo;
        $rango->estado = $estado;
        $rango->fechacreacion = date('Y-m-d');
        $rango->fechavencimiento = $idempresa === $this->idA ? self::VENCE_A : self::VENCE_B;
        $rango->usuariocreacion = 'admin';
        $this->assertTrue($rango->save(), 'no se guarda el rango ' . $tipo);
        $this->rangos[$idempresa . '-' . $tipo] = $rango;
    }

    private function releer($documento)
    {
        $clase = get_class($documento);
        $guardado = new $clase();
        $this->assertTrue($guardado->load($documento->id()));
        return $guardado;
    }

    private function segundaEmpresa(): void
    {
        $empresa = new Empresa();
        $empresa->nombre = 'Segunda empresa de prueba';
        $empresa->nombrecorto = 'Segunda';
        $empresa->cifnif = '101000002';
        $this->assertTrue($empresa->save(), 'no se crea la segunda empresa: ' . $this->errores());
        $this->idB = (int)$empresa->idempresa;
        $this->assertNotSame($this->idA, $this->idB);
        $this->assertNotEmpty($this->almacen($this->idB));
    }

    private function serie(string $tipo): string
    {
        return in_array($tipo, ['31', '32', '33', '34', '41', '43'], true) ? 'E' : 'B';
    }

    protected function setUp(): void
    {
        $this->previo = [
            'request' => $_REQUEST,
            'idempresa' => Tools::settings('default', 'idempresa'),
            'codalmacen' => Tools::settings('default', 'codalmacen'),
        ];
        $_REQUEST = [];
        $this->idA = (int)$this->previo['idempresa'];
        $this->idB = 0;
        MiniLog::clear();
    }

    protected function tearDown(): void
    {
        $this->logErrors();
        $_REQUEST = [];
        $this->predeterminada($this->previo['idempresa'], $this->previo['codalmacen']);

        foreach ($this->rangos as $rango) {
            $rango->delete();
        }
        $this->rangos = [];

        $pendientes = array_reverse($this->documentos);
        $this->documentos = [];
        foreach ($pendientes as $documento) {
            if ($documento->id() && $documento->exists()) {
                $documento->load($documento->id());
                $this->assertTrue($documento->delete(), 'no se borra el documento ' . $documento->codigo);
            }
        }
        foreach ($this->sujetos as $sujeto) {
            $direccion = $sujeto->getDefaultAddress();
            $this->assertTrue($sujeto->delete(), 'no se borra el cliente o proveedor');
            if ($direccion->exists()) {
                $direccion->delete();
            }
        }
        $this->sujetos = [];

        if ($this->idB) {
            foreach (Ejercicio::all([Where::eq('idempresa', $this->idB)]) as $ejercicio) {
                $this->assertTrue($ejercicio->delete(), 'no se borra el ejercicio de la segunda empresa');
            }
            $empresa = new Empresa();
            $this->assertTrue($empresa->load($this->idB));
            $this->assertTrue($empresa->delete(), 'no se borra la segunda empresa');
        }
        $_REQUEST = $this->previo['request'];
    }
}
