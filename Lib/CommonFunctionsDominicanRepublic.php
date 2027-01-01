<?php
/*
 * Copyright (C) 2022-2027 Joe Nilson <joenilson@gmail.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Lesser General Public License for more details.
 * You should have received a copy of the GNU Lesser General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

namespace FacturaScripts\Plugins\fsRepublicaDominicana\Lib;

use FacturaScripts\Dinamic\Model\FacturaProveedor;
use FacturaScripts\Dinamic\Model\NCFTipo;
use FacturaScripts\Dinamic\Model\Join\FiscalReport606;
use FacturaScripts\Dinamic\Model\Join\FiscalReport607;
use FacturaScripts\Dinamic\Model\Join\FiscalReport608;
use FacturaScripts\Plugins\fsRepublicaDominicana\Interfaces\CommonFunctionsInterface;
use FacturaScripts\Core\Where;
use FacturaScripts\Core\Tools;

use FacturaScripts\Dinamic\Model\NCFRango;
use FacturaScripts\Plugins\fsRepublicaDominicana\Model\NCFTipoAnulacion;
use FacturaScripts\Plugins\fsRepublicaDominicana\Model\NCFTipoMovimiento;

class CommonFunctionsDominicanRepublic implements CommonFunctionsInterface
{
    public function checkDateFormat($dateValue)
    {
        $year = (substr($dateValue, 4, 1) === '-')
            ? substr($dateValue, 0, 4)
            : substr($dateValue, 6, 4);
        $month = (substr($dateValue, 4, 1) === '-')
            ? substr($dateValue, 5, 2)
            : substr($dateValue, 3, 2);

        return [$year, $month];
    }

    public function exportTXT(
        string $report,
        string $fileName,
        string $rncCompany,
        string $yearReport,
        string $monthReport,
        array $whereReport
    ) {
        if (file_exists($fileName)) {
            unlink($fileName);
        }
        $dataCounter = 0;
        $fp = fopen($fileName, "w");
        switch ($report) {
            case "606":
                $this->exportTXT606(
                    $fp,
                    $rncCompany,
                    $yearReport,
                    $monthReport,
                    $whereReport
                );
                break;
            case "607":
            default:
                $this->exportTXT607(
                    $fp,
                    $rncCompany,
                    $yearReport,
                    $monthReport,
                    $whereReport
                );
                break;
            case "608":
                $this->exportTXT608(
                    $fp,
                    $rncCompany,
                    $yearReport,
                    $monthReport,
                    $whereReport
                );
                break;
        }
        fclose($fp);
        return true;
    }

    /**
     * Imprime en JSON si la empresa tiene rangos activos del tipo: {"existe":[{"fechavencimiento":...}]},
     * con un elemento por rango, o {"existe":false}.
     *
     * @param string $tipoComprobante
     * @param int $idempresa
     * @throws \JsonException
     */
    public static function ncfCorrelativo($tipoComprobante, $idempresa)
    {
        $tipocomprobante = new NCFRango();
        $where = [
            Where::eq('tipocomprobante', $tipoComprobante),
            Where::eq('idempresa', $idempresa),
            Where::eq('estado', 1)
        ];
        $comprobante = $tipocomprobante->all($where);
        if ($comprobante) {
            $rangos = array_map(
                static fn($rango) => ['fechavencimiento' => $rango->fechavencimiento],
                array_values($comprobante)
            );
            echo json_encode(['existe' => $rangos], JSON_THROW_ON_ERROR);
        } else {
            echo json_encode(['existe' => false], JSON_THROW_ON_ERROR);
        }
    }

    public static function ncfFechaVencimiento()
    {
        // TODO: Implement ncfFechaVencimiento() method.
    }

    public static function ncfRango()
    {
        // TODO: Implement ncfRango() method.
    }

    /**
     * @deprecated since 1.37, ya no la llama el JavaScript. Se eliminará en 1.38.
     */
    public static function ncfTipoAnulacion(string $tipoAnulacion)
    {
        $where = [Where::eq('codigo', $tipoAnulacion)];
        $tipoAnulaciones = new NCFTipoAnulacion();
        $anulaciones = $tipoAnulaciones->all($where);
        if ($anulaciones) {
            echo \json_encode(['anulaciones' => $anulaciones], JSON_THROW_ON_ERROR);
        } else {
            echo '';
        }
    }

    /**
     * @throws \JsonException
     */
    public static function ncfTipoCliente(string $cliente)
    {
        $NCFTipo = new NCFTipo();
        $tipoCliente = $NCFTipo->tipoCliente($cliente);
        if ($tipoCliente) {
            echo json_encode(['infocliente' => $tipoCliente], JSON_THROW_ON_ERROR);
        } else {
            echo '';
        }
    }

    /**
     * Imprime en JSON los tipos de comprobante de un uso. No imprime nada si el uso no es válido o no hay tipos.
     *
     * @param string $tipoComprobante ventas, compras o contribuyente
     * @throws \JsonException
     * @deprecated since 1.37, el plugin ya no la llama.
     */
    public static function ncfTipoComprobante($tipoComprobante)
    {
        if (false === \in_array($tipoComprobante, ['ventas', 'compras', 'contribuyente'], true)) {
            return;
        }

        $where = [Where::eq($tipoComprobante, 'Y')];
        $tipoComprobantes = new NCFTipo();
        $lista = $tipoComprobantes->all($where);
        if ($lista) {
            echo json_encode(['tipocomprobantes' => $lista], JSON_THROW_ON_ERROR);
        } else {
            echo '';
        }
    }

    /**
     * @throws \JsonException
     * @deprecated since 1.37, ya no la llama el JavaScript. Se eliminará en 1.38.
     */
    public static function ncfTipoMovimiento(string $tipoMovimiento)
    {
        $tipomovimiento = new NCFTipoMovimiento();
        $where = [Where::eq('tipomovimiento', $tipoMovimiento)];
        $movimientos = $tipomovimiento->all($where);
        if ($movimientos) {
            echo json_encode(['movimientos' => $movimientos], JSON_THROW_ON_ERROR);
        } else {
            echo '';
        }
    }

    /**
     * @throws \JsonException
     * @deprecated since 1.37, ya no la llama el JavaScript. Se eliminará en 1.38.
     */
    public static function ncfTipoPago(string $tipoPago)
    {
        $where = [Where::eq('tipopago', $tipoPago)];
        $tipoPagos = new NCFTipoPago();
        $pagos = $tipoPagos->all($where);
        if ($pagos) {
            echo \json_encode(['pagos' => $pagos], JSON_THROW_ON_ERROR);
        } else {
            echo '';
        }
    }

    public static function verifyDocument($ncf, $proveedor): void
    {
        if ($ncf !== "") {
            $facturasProveedores = new FacturaProveedor();
            $where = [
                Where::eq('numeroncf', $ncf),
                Where::eq('codproveedor', $proveedor)
            ];
            $verificacion = $facturasProveedores->all($where);
            if (!$verificacion) {
                echo json_encode(['success' => true], JSON_THROW_ON_ERROR);
            } else {
                $message = "Factura: " . $verificacion[0]->idfactura . " Fecha: " . $verificacion[0]->fecha;
                echo json_encode(['error' => true, 'message' => $message], JSON_THROW_ON_ERROR);
            }
        }
    }

    /**
     * Monto con dos decimales, o vacío si no hay monto (la DGII pide dejar en blanco el campo sin valor).
     *
     * @param mixed $value
     */
    private function amountOrBlank($value): string
    {
        return empty($value) ? '' : number_format((float)$value, 2, '.', '');
    }

    /**
     * @param mixed $fp
     * @param string $rncCompany
     * @param string $yearReport
     * @param string $monthReport
     * @param array $whereReport
     * @return void
     */
    protected function exportTXT606(
        &$fp,
        string $rncCompany,
        string $yearReport,
        string $monthReport,
        array $whereReport
    ): void
    {
        $reportData = new FiscalReport606();
        $data = $reportData->all($whereReport);
        $dataCounter = count($data);
        fwrite(
            $fp,
            sprintf(
                "%s|%s|%4s%2s|%s\r\n",
                '606',
                $rncCompany,
                $yearReport,
                $monthReport,
                $dataCounter
            )
        );

        foreach ($data as $line) {
            $ncfModifica = ($line->ncfmodifica) ? substr($line->ncfmodifica, -11, 11) : "";
            $fechaPago = ($line->fechapago === '') ? $line->fechapago : $line->fecha;
            // Campo 14 (ITBIS llevado al costo): solo si el contribuyente decide no tomarlo como adelanto.
            // Hoy no hay dato que lo indique, así que va en blanco y todo el ITBIS queda por adelantar (campo 15).
            $itbisCosto = 0.0;
            $itbisPorAdelantar = (float)$line->itbis - $itbisCosto;
            fwrite(
                $fp,
                sprintf(
                    "%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s\r\n",
                    $line->cifnif,
                    $line->tipoid,
                    $line->tipocompra,
                    substr((string)$line->ncf, -11, 11),
                    $ncfModifica,
                    $line->fecha,
                    $fechaPago,
                    number_format($line->totalservicios, 2, ".", ""),
                    number_format($line->totalbienes, 2, ".", ""),
                    number_format($line->base, 2, ".", ""),
                    number_format($line->itbis, 2, ".", ""),
                    $this->amountOrBlank($line->itbisretenido), // 12 ITBIS retenido
                    "",                                          // 13 ITBIS sujeto a proporcionalidad
                    $this->amountOrBlank($itbisCosto),           // 14 ITBIS llevado al costo
                    $this->amountOrBlank($itbisPorAdelantar),    // 15 ITBIS por adelantar
                    "",                                          // 16 ITBIS percibido
                    $line->tiporetencionisr,                     // 17 tipo de retención ISR
                    $this->amountOrBlank($line->rentaretenido),  // 18 monto retención renta
                    "", "", "", "",                              // 19 ISR percibido, 20 selectivo, 21 otros, 22 propina
                    $line->tipopago                              // 23 forma de pago
                ));
        }
    }

    /**
     * @param mixed $fp
     * @param string $rncCompany
     * @param string $yearReport
     * @param string $monthReport
     * @param array $whereReport
     * @return void
     */
    protected function exportTXT607(
        &$fp,
        string $rncCompany,
        string $yearReport,
        string $monthReport,
        array $whereReport
    ): void
    {
        $reportData = new FiscalReport607();
        $data = $reportData->all($whereReport);
        $dataCounter = count($data);
        fwrite(
            $fp,
            sprintf(
                "%s|%s|%4s%2s|%s\r\n",
                '607',
                $rncCompany,
                $yearReport,
                $monthReport,
                $dataCounter
            )
        );
        foreach ($data as $line) {
            // Las notas de crédito (04 y 34) se informan con importes positivos
            fwrite(
                $fp,
                sprintf(
                    "%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s|%s\r\n",
                    $line->cifnif,
                    $line->tipoid,
                    substr((string)$line->ncf, -11, 11),
                    substr((string)$line->ncfmodifica, -11, 11),
                    1,
                    $line->fecha,
                    $line->fecharetencion,
                    number_format($line->base, 2, ".", ""),
                    number_format($line->itbis, 2, ".", ""),
                    $this->amountOrBlank($line->itbisretenido), "", $this->amountOrBlank($line->rentaretenido), "", "", "", "",
                    number_format(abs($line->totalefectivo), 2, ".", ""),
                    number_format(abs($line->totalcheque), 2, ".", ""),
                    number_format(abs($line->totaltarjeta), 2, ".", ""),
                    number_format(abs($line->totalcredito), 2, ".", ""),
                    number_format(abs($line->totalbonos), 2, ".", ""),
                    number_format(abs($line->totalpermuta), 2, ".", ""),
                    number_format(abs($line->totalotrasformas), 2, ".", "")
                ));
        }
    }

    /**
     * @param mixed $fp
     * @param string $rncCompany
     * @param string $yearReport
     * @param string $monthReport
     * @param array $whereReport
     * @return void
     */
    protected function exportTXT608(
        &$fp,
        string $rncCompany,
        string $yearReport,
        string $monthReport,
        array $whereReport
    ): void {
        $reportData = new FiscalReport608();
        $data = $reportData->all($whereReport);
        $dataCounter = count($data);
        fwrite(
            $fp,
            sprintf(
                "%s|%s|%4s%2s|%s\r\n",
                '608',
                $rncCompany,
                $yearReport,
                $monthReport,
                $dataCounter
            )
        );
        foreach ($data as $line) {
            fwrite(
                $fp,
                sprintf(
                    "%s|%s|%s\r\n",
                    substr((string)$line->ncf, -11, 11),
                    $line->fecha,
                    $line->tipoanulacion
                )
            );
        }
    }
}


