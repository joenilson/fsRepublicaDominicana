<?php

namespace FacturaScripts\Test\Plugins;

use FacturaScripts\Core\Base\ControllerPermissions;
use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\Base\MiniLog;
use FacturaScripts\Core\Lib\MultiRequestProtection;
use FacturaScripts\Core\Plugins;
use FacturaScripts\Core\Response;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Controller\EditFacturaCliente;
use FacturaScripts\Dinamic\Controller\EditFacturaProveedor;
use FacturaScripts\Dinamic\Controller\ListNCFRango;
use FacturaScripts\Dinamic\Controller\ListNCFTipo;
use FacturaScripts\Dinamic\Controller\ListNCFTipoAnulacion;
use FacturaScripts\Dinamic\Controller\ListNCFTipoMovimiento;
use FacturaScripts\Dinamic\Controller\ListNCFTipoPago;
use FacturaScripts\Dinamic\Model\Ejercicio;
use FacturaScripts\Dinamic\Model\Empresa;
use FacturaScripts\Dinamic\Model\NCFRango;
use FacturaScripts\Dinamic\Model\NCFTipo;
use FacturaScripts\Dinamic\Model\NCFTipoAnulacion;
use FacturaScripts\Dinamic\Model\NCFTipoMovimiento;
use FacturaScripts\Dinamic\Model\NCFTipoPago;
use FacturaScripts\Plugins\fsRepublicaDominicana\Lib\DGII\CommonModelFunctions;
use FacturaScripts\Dinamic\Model\User;
use FacturaScripts\Plugins\fsRepublicaDominicana\Lib\CommonFunctionsDominicanRepublic;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use PHPUnit\Framework\TestCase;

/**
 * Acciones de los listados de NCF y consultas auxiliares.
 */
final class ListadosNCFTest extends TestCase
{
    use DefaultSettingsTrait;
    use LogErrorsTrait;
    use TablasDePrueba;

    private const EXITO = 'Rango nuevo guardado exitosamente';

    private const NICK = 'prueba';

    private $globales = [];

    private $idA;

    private $idB;

    public static function ambientes(): array
    {
        return ['produccion' => ['produccion'], 'certificacion' => ['certificacion'], 'pruebas' => ['pruebas']];
    }

    public static function catalogos(): array
    {
        $casos = [];
        $listados = [
            'tipos' => [ListNCFTipo::class, 'rd_ncftipo', 'tipocomprobante', [
                'tipocomprobante' => 'ZZ', 'descripcion' => 'marca', 'estado' => true, 'clasemovimiento' => 'suma',
                'ventas' => 'N', 'compras' => 'N', 'contribuyente' => 'N']],
            'anulación' => [ListNCFTipoAnulacion::class, 'rd_ncftipoanulacion', 'codigo', [
                'codigo' => 'ZZ', 'descripcion' => 'marca', 'estado' => true]],
            'movimiento' => [ListNCFTipoMovimiento::class, 'rd_ncftipomovimiento', 'codigo', [
                'tipomovimiento' => 'COM', 'codigo' => 'ZZ', 'descripcion' => 'marca', 'estado' => true]],
            'pago' => [ListNCFTipoPago::class, 'rd_ncftipopagos', 'codigo', [
                'tipopago' => '01', 'codigo' => 'ZZ', 'descripcion' => 'marca', 'estado' => true]],
        ];
        foreach ($listados as $nombre => $datos) {
            foreach (['con permiso y token' => 0, 'variante 1' => 1, 'variante 2' => 2, 'variante 3' => 3, 'variante 4' => 4] as $caso => $variante) {
                $casos[$nombre . ', ' . $caso] = array_merge($datos, [$variante]);
            }
        }
        return $casos;
    }

    public static function modelosDeCatalogo(): array
    {
        return [
            'tipos' => [NCFTipo::class, ListNCFTipo::class, ['tipocomprobante' => 'ZZ', 'descripcion' => 'marca',
                'estado' => true, 'clasemovimiento' => 'suma', 'ventas' => 'N', 'compras' => 'N',
                'contribuyente' => 'N']],
            'anulación' => [NCFTipoAnulacion::class, ListNCFTipoAnulacion::class, [
                'codigo' => 'ZZ', 'descripcion' => 'marca', 'estado' => true]],
            'movimiento' => [NCFTipoMovimiento::class, ListNCFTipoMovimiento::class, [
                'tipomovimiento' => 'COM', 'codigo' => 'ZZ', 'descripcion' => 'marca', 'estado' => true]],
            'pago' => [NCFTipoPago::class, ListNCFTipoPago::class, [
                'tipopago' => '01', 'codigo' => 'ZZ', 'descripcion' => 'marca', 'estado' => true]],
        ];
    }

    public static function setUpBeforeClass(): void
    {
        self::setDefaultSettings();
        self::crearTablas();
    }

    public function testAlta(): void
    {
        $this->pedir(ListNCFRango::class, $this->alta());

        $rangos = NCFRango::all();
        $this->assertCount(1, $rangos, $this->errores());
        $this->assertSame($this->idB, (int)$rangos[0]->idempresa);
        $this->assertSame(self::NICK, $rangos[0]->usuariocreacion);
        $this->assertSame(date('Y-m-d'), date('Y-m-d', strtotime($rangos[0]->fechacreacion)));
        $this->assertSame('E', $rangos[0]->serie);
        $this->assertSame('31', $rangos[0]->tipocomprobante);
        $this->assertSame(7, (int)$rangos[0]->correlativo);
        $this->assertSame(900, (int)$rangos[0]->secuenciafin);
        $this->assertContains(self::EXITO, $this->mensajes());
    }

    public function testAltaConCamposDelServidorEnviados(): void
    {
        $this->pedir(ListNCFRango::class, $this->alta([
            'idempresa' => (string)$this->idA,
            'usuariocreacion' => 'otro',
            'fechacreacion' => '2000-01-01',
        ]));

        $rangos = NCFRango::all();
        $this->assertCount(1, $rangos);
        $this->assertSame($this->idB, (int)$rangos[0]->idempresa);
        $this->assertSame(self::NICK, $rangos[0]->usuariocreacion);
        $this->assertSame(date('Y-m-d'), date('Y-m-d', strtotime($rangos[0]->fechacreacion)));
    }

    public function testAltaConIdExistente(): void
    {
        $this->pedir(ListNCFRango::class, $this->alta());
        $primero = NCFRango::all()[0];
        $antes = $primero->toArray();
        MiniLog::clear();

        $this->pedir(ListNCFRango::class, $this->alta(['id' => (string)$primero->id, 'correlativo' => '50']));

        $releido = new NCFRango();
        $this->assertTrue($releido->load($primero->id));
        $this->assertSame($antes, $releido->toArray());
        $this->assertSame(2, NCFRango::count());
    }

    /**
     * Campo que añade FeRepublicaDominicana al alta. Sin ese plugin, el envío se ignora.
     *
     * @dataProvider ambientes
     */
    public function testAltaConTipoDeRango(string $tiporango): void
    {
        $this->pedir(ListNCFRango::class, $this->alta(['tiporango' => $tiporango]));

        $rangos = NCFRango::all();
        $this->assertCount(1, $rangos, $this->errores());
        if (Plugins::isEnabled('FeRepublicaDominicana')) {
            $this->assertSame($tiporango, $rangos[0]->tiporango);
        } else {
            $this->assertArrayNotHasKey('tiporango', $rangos[0]->getModelFields());
        }
    }

    /**
     * Sin permiso (1), sin token (2), con token no válido (3) o ya usado (4) no se crea nada.
     *
     * @dataProvider variantes
     */
    public function testAltaNoAdmitida(int $variante): void
    {
        $token = $this->token();
        if (4 === $variante) {
            $this->pedir(ListNCFRango::class, $this->alta(), $token);
            $this->assertSame(1, NCFRango::count());
            MiniLog::clear();
        }
        $antes = NCFRango::count();

        $enviado = [1 => null, 2 => '', 3 => 'abc|def', 4 => $token][$variante];
        $this->pedir(ListNCFRango::class, $this->alta(), $enviado, 1 !== $variante);

        $this->assertSame($antes, NCFRango::count());
        $this->assertNotContains(self::EXITO, $this->mensajes());
    }

    public function testAltaQueNoSeGuarda(): void
    {
        $datos = $this->alta();
        unset($datos['tipocomprobante'], $datos['solicitud']);
        $this->pedir(ListNCFRango::class, $datos);

        $this->assertSame(0, NCFRango::count());
        $this->assertNotContains(self::EXITO, $this->mensajes());
        $this->assertContains(Tools::lang()->trans('record-save-error'), $this->mensajes());
    }

    public function testBuscaTipoSinRespuesta(): void
    {
        $this->assertSame('', $this->pedir(ListNCFTipo::class, ['action' => 'busca_tipo', 'tipodocumento' => 'ventas']));

        foreach ([EditFacturaCliente::class, EditFacturaProveedor::class] as $clase) {
            $_REQUEST = ['action' => 'busca_tipo', 'tipodocumento' => 'ventas'];
            $controlador = new $clase(substr($clase, strrpos($clase, '\\') + 1));
            ob_start();
            $controlador->pipeFalse('execPreviousAction', 'busca_tipo');
            $this->assertSame('', ob_get_clean(), $clase);
        }
    }

    /**
     * El listado no avisa de éxito si no se puede guardar.
     *
     * @dataProvider modelosDeCatalogo
     */
    public function testListadoConRestauracionQueFalla(string $modelo, string $listado, array $marca): void
    {
        $this->conCatalogo($modelo, $marca, function (DataBase $db, array $antes) use ($modelo, $listado) {
            $tabla = $modelo::tableName();
            $this->assertTrue($db->exec('ALTER TABLE ' . $tabla
                . ' ADD CONSTRAINT bloqueo_de_prueba CHECK (false) NOT VALID'));
            try {
                MiniLog::clear();
                $this->pedir($listado, ['action' => 'restore-data']);
            } finally {
                $db->exec('ALTER TABLE ' . $tabla . ' DROP CONSTRAINT bloqueo_de_prueba');
            }

            $this->assertSame($antes, $this->filas($db, $tabla));
            $this->assertNotContains(Tools::lang()->trans('restored-original-data'), $this->mensajes());
            $this->assertContains(Tools::lang()->trans('record-save-error'), $this->mensajes());
        });
    }

    public function testListadoDeRangosNoAtiendeBuscaCorrelativo(): void
    {
        $this->pedir(ListNCFRango::class, $this->alta());
        $this->assertSame(1, NCFRango::count());

        $salida = $this->pedir(ListNCFRango::class, ['action' => 'busca_correlativo', 'tipocomprobante' => '31']);

        $this->assertSame('', $salida);
    }

    /**
     * Una fila no válida, al final: devuelve false y quedan todas las filas, también la añadida a mano.
     *
     * @dataProvider modelosDeCatalogo
     */
    public function testRestauracionConFilaNoValida(string $modelo, string $listado, array $marca): void
    {
        $this->conCatalogo($modelo, $marca, function (DataBase $db, array $antes) use ($modelo, $marca) {
            $nueva = array_merge($marca, ['codigo' => 'ZY', 'tipocomprobante' => 'ZY']);
            $nueva = array_intersect_key($nueva, $marca);

            $this->assertFalse(CommonModelFunctions::restoreCatalog($modelo, [$nueva, []]));

            $this->assertFalse($db->inTransaction());
            $this->assertSame($antes, $this->filas($db, $modelo::tableName()));
        });
    }

    /**
     * Con una transacción ya abierta no la confirma ni la deshace.
     *
     * @dataProvider transaccionAbierta
     */
    public function testRestauracionDentroDeUnaTransaccion(string $modelo, array $marca, bool $validas): void
    {
        $this->conCatalogo($modelo, $marca, function (DataBase $db, array $antes) use ($modelo, $marca, $validas) {
            $this->assertTrue($db->beginTransaction());
            try {
                $resultado = CommonModelFunctions::restoreCatalog($modelo, $validas ? [$marca] : [[]]);
                $this->assertSame($validas, $resultado);
                $this->assertTrue($db->inTransaction(), 'se cerró la transacción de quien llama');
            } finally {
                if ($db->inTransaction()) {
                    $db->rollback();
                }
            }
            // si la hubiera confirmado, el rollback no devolvería las filas
            $this->assertSame($antes, $this->filas($db, $modelo::tableName()));
        });
    }

    /** @dataProvider catalogos */
    public function testRestaurarCatalogo(string $clase, string $tabla, string $clave, array $marca, int $variante): void
    {
        // crea las tablas de los catálogos
        $controlador = new $clase(substr($clase, strrpos($clase, '\\') + 1));
        new \FacturaScripts\Dinamic\Model\NCFTipo();
        new \FacturaScripts\Dinamic\Model\NCFTipoAnulacion();
        new \FacturaScripts\Dinamic\Model\NCFTipoMovimiento();
        new \FacturaScripts\Dinamic\Model\NCFTipoPago();

        $db = new DataBase();
        $original = $db->select('SELECT * FROM ' . $tabla);
        try {
            $this->insertar($db, $tabla, $marca);
            $post = ['action' => 'restore-data'];
            $token = $this->token();
            if (4 === $variante) {
                $this->pedir($clase, $post, $token);
                $db->exec('DELETE FROM ' . $tabla . ' WHERE ' . $clave . " = 'ZZ'");
                $this->insertar($db, $tabla, $marca);
            }
            $enviado = [0 => $token, 1 => $token, 2 => '', 3 => 'abc|def', 4 => $token][$variante];
            $this->pedir($clase, $post, $enviado, 1 !== $variante);

            $marcas = count($db->select('SELECT * FROM ' . $tabla . ' WHERE ' . $clave . " = 'ZZ'"));
            $total = count($db->select('SELECT * FROM ' . $tabla));
            if (0 === $variante) {
                $this->assertSame(0, $marcas, 'no restaura: ' . $this->errores());
                $this->assertSame(count($original), $total, 'filas del catálogo tras restaurar: ' . $this->errores());
            } else {
                $this->assertSame(1, $marcas, 'el catálogo cambió');
            }
        } finally {
            $db->exec('DELETE FROM ' . $tabla);
            foreach ($original as $fila) {
                $this->insertar($db, $tabla, $fila);
            }
        }
    }

    /** @dataProvider usos */
    public function testTiposDeComprobantePorUso(string $uso, bool $responde): void
    {
        ob_start();
        CommonFunctionsDominicanRepublic::ncfTipoComprobante($uso);
        $salida = ob_get_clean();

        if ($responde) {
            $this->assertNotEmpty(json_decode($salida, true)['tipocomprobantes']);
        } else {
            $this->assertSame('', $salida);
        }
    }

    public static function transaccionAbierta(): array
    {
        $casos = [];
        foreach (self::modelosDeCatalogo() as $nombre => $datos) {
            $casos[$nombre . ', filas válidas'] = [$datos[0], $datos[2], true];
            $casos[$nombre . ', fila no válida'] = [$datos[0], $datos[2], false];
        }
        return $casos;
    }

    public static function usos(): array
    {
        return ['ventas' => ['ventas', true], 'compras' => ['compras', true], 'contribuyente' => ['contribuyente', true],
            'estado' => ['estado', false], 'descripcion' => ['descripcion', false], 'vacío' => ['', false],
            'tipocomprobante' => ['tipocomprobante', false]];
    }

    public static function variantes(): array
    {
        return ['variante 1' => [1], 'variante 2' => [2], 'variante 3' => [3], 'variante 4' => [4]];
    }

    private function alta(array $extra = []): array
    {
        return array_merge([
            'action' => 'ncf-rango-insert',
            'solicitud' => '1',
            'autorizacion' => '2',
            'tipocomprobante' => '31',
            'serie_nueva' => 'E',
            'secuenciainicio' => '1',
            'secuenciafin' => '900',
            'correlativo' => '7',
            'fechavencimiento' => '2030-12-31',
            'estado' => '1',
        ], $extra);
    }

    /** Ejecuta la prueba con una fila añadida a mano y deja el catálogo como estaba. */
    private function conCatalogo(string $modelo, array $marca, callable $prueba): void
    {
        new $modelo();
        $tabla = $modelo::tableName();
        $db = new DataBase();
        $original = $db->select('SELECT * FROM ' . $tabla);
        try {
            $this->insertar($db, $tabla, $marca);
            $prueba($db, $this->filas($db, $tabla));
        } finally {
            $db->exec('DELETE FROM ' . $tabla);
            foreach ($original as $fila) {
                $this->insertar($db, $tabla, $fila);
            }
        }
    }

    private function errores(): string
    {
        return implode(' | ', $this->mensajes());
    }

    private function filas(DataBase $db, string $tabla): array
    {
        $filas = array_map('json_encode', $db->select('SELECT * FROM ' . $tabla));
        sort($filas);
        return $filas;
    }

    private function insertar(DataBase $db, string $tabla, array $fila): void
    {
        $valores = array_map([$db, 'var2str'], array_values($fila));
        $this->assertTrue($db->exec('INSERT INTO ' . $tabla . ' (' . implode(',', array_keys($fila))
            . ') VALUES (' . implode(',', $valores) . ')'));
    }

    private function mensajes(): array
    {
        return array_column(MiniLog::read('', ['notice', 'warning', 'error']), 'message');
    }

    /**
     * Ejecuta el controlador como una petición POST de un usuario de la segunda empresa.
     *
     * @param ?string $token null: uno válido
     */
    private function pedir(string $clase, array $post, ?string $token = null, bool $puedeEditar = true): string
    {
        $post['multireqtoken'] = $token ?? $this->token();
        $_POST = $_REQUEST = $post;
        $_SERVER['REQUEST_METHOD'] = 'POST';
        (new MultiRequestProtection())->clearSeed();

        $usuario = new User();
        $usuario->nick = self::NICK;
        $usuario->idempresa = $this->idB;
        $usuario->admin = true;
        $permisos = new ControllerPermissions();
        $permisos->set(true, 1, true, $puedeEditar);

        $controlador = new $clase(substr($clase, strrpos($clase, '\\') + 1));
        $respuesta = new Response();
        ob_start();
        $controlador->privateCore($respuesta, $usuario, $permisos);
        $salida = ob_get_clean();
        $_POST = $_REQUEST = [];
        return $salida;
    }

    protected function setUp(): void
    {
        $this->globales = [$_GET, $_POST, $_REQUEST];
        $_GET = $_POST = $_REQUEST = [];
        $this->idA = (int)Tools::settings('default', 'idempresa');

        $empresa = new Empresa();
        $empresa->nombre = 'Segunda empresa de prueba';
        $empresa->nombrecorto = 'Segunda';
        $empresa->cifnif = '101000002';
        $this->assertTrue($empresa->save());
        $this->idB = (int)$empresa->idempresa;
        MiniLog::clear();
    }

    protected function tearDown(): void
    {
        $this->logErrors();
        [$_GET, $_POST, $_REQUEST] = $this->globales;
        foreach (NCFRango::all([], [], 0, 0) as $rango) {
            $this->assertTrue($rango->delete());
        }
        foreach (Ejercicio::all([Where::eq('idempresa', $this->idB)]) as $ejercicio) {
            $this->assertTrue($ejercicio->delete());
        }
        $empresa = new Empresa();
        $this->assertTrue($empresa->load($this->idB));
        $this->assertTrue($empresa->delete());
    }

    private function token(): string
    {
        $proteccion = new MultiRequestProtection();
        $proteccion->clearSeed();
        $proteccion->addSeed(self::NICK);
        $token = $proteccion->newToken();
        $proteccion->clearSeed();
        return $token;
    }
}
