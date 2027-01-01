<?php
/*
 * Copyright (C) 2021-2027 Joe Nilson <joenilson@gmail.com>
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

namespace FacturaScripts\Plugins\fsRepublicaDominicana\Extension\Model;

use Closure;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\NCFModificacion;
use FacturaScripts\Dinamic\Model\NCFRango;
use FacturaScripts\Dinamic\Model\NCFTipo;
use FacturaScripts\Dinamic\Model\NCFTipoMovimiento;
use FacturaScripts\Dinamic\Model\Proveedor;
use FacturaScripts\Plugins\fsRepublicaDominicana\Lib\DGII\CommonModelFunctions;

/**
 * @property $codproveedor
 */
class FacturaProveedor
{
    public $ecf_aprobacion_comercial = null;

    public $ecf_codigo_seguridad = null;

    public $ecf_estado_dgii = null;

    public $ecf_fecha_firma = null;

    public $ecf_pdf_firmado = null;

    public $ecf_recibido = null;

    public $ecf_trackid = null;

    public $ecf_xml_firmado = null;

    /**
     * @var string
     */
    public $ncfcodigomodificacion;

    /**
     * @var date
     */
    public $ncffechavencimiento;

    /**
     * @var string
     */
    public $ncftipoanulacion;

    /**
     * @var string
     */
    public $ncftipomovimiento;

    /**
     * @var string
     */
    public $ncftipopago;

    /**
     * @var string
     */
    public $numeroncf;

    /**
     * Código DGII del tipo de retención en ISR (formato 606).
     * @var string
     */
    public $rdtiporetisr;

    /**
     * ISR retenido en el documento (retención de tipo ISR).
     * @var float
     */
    public $rdtotalretisr;

    /**
     * ITBIS retenido en el documento (retención de tipo ITBIS).
     * @var float
     */
    public $rdtotalretitbis;

    /**
     * @var string
     */
    public $tipocomprobante;

    public $totaladdedtaxes;

    public $totalexento;

    public $totalplustaxes;

    public function descripcionTipoComprobante(): Closure
    {
        return function () {
            $ncftipocomprobante = new NCFTipo();
            $ncftipocomprobante->load($this->tipocomprobante);
            return $ncftipocomprobante->descripcion;
        };
    }

    public function saveBefore(): Closure
    {
        return function () {
            $ArrayTipoNCFCompras = NCFTipo::EMISION_PROPIA_COMPRAS;
            $ncfrango = new NCFRango();
            $proveedor = new Proveedor();
            $actualProveedor = $proveedor::find($this->codproveedor);

            if (null === $actualProveedor) {
                Tools::log()->error("no-supplier-found");
                return false;
            }

            $this->tipocomprobante = $_REQUEST['tipocomprobanter'] ?? $this->tipocomprobante;
            $this->numeroncf = Tools::noHtml($_REQUEST['numeroncfr'] ?? $this->numeroncf);
            $this->ecf_fecha_firma = $_REQUEST['ecf_fecha_firmar'] ?? $this->ecf_fecha_firma;
            $this->ecf_fecha_firma = (empty($this->ecf_fecha_firma) ? null : $this->ecf_fecha_firma);
            $this->ecf_codigo_seguridad = Tools::noHtml(
                $_REQUEST['ecf_codigo_seguridadr'] ?? $this->ecf_codigo_seguridad
            );
            $tipocomprobante = $this->tipocomprobante;
            if ($tipocomprobante && \in_array($tipocomprobante, $ArrayTipoNCFCompras, true)) {
                // Se relee de la base de datos: loadFromData() puede cambiar los valores de getOriginal()
                $guardada = empty($this->idfactura)
                    ? null
                    : \FacturaScripts\Dinamic\Model\FacturaProveedor::find($this->idfactura);
                if ($guardada && $guardada->tipocomprobante === $tipocomprobante && !empty($guardada->numeroncf)) {
                    // El número ya lo asignó el rango: se conserva con su vencimiento y no se consume otro
                    $this->numeroncf = $guardada->numeroncf;
                    $this->ncffechavencimiento = $guardada->ncffechavencimiento;
                } elseif (!CommonModelFunctions::setCFRango($actualProveedor, $ncfrango, $tipocomprobante, $this)) {
                    return false;
                }
            }
            if (\in_array($this->tipocomprobante, ['03', '04', '33', '34'], true)) {
                $this->ncftipoanulacion = $_REQUEST['ncftipoanulacionr'] ?? $this->ncftipoanulacion;
                $this->ncffechavencimiento = $_REQUEST['ncffechavencimientor'] ?? $this->ncffechavencimiento;
            }
            if (\in_array($this->tipocomprobante, ['33', '34'], true)) {
                $this->ncfcodigomodificacion = $_REQUEST['ncfcodigomodificacionr'] ?? $this->ncfcodigomodificacion;
            }
            $this->ncfcodigomodificacion = \in_array(
                $this->ncfcodigomodificacion,
                NCFModificacion::codigosPorTipoComprobante($this->tipocomprobante),
                true
            ) ? $this->ncfcodigomodificacion : null;
            $this->ncffechavencimiento = $this->ncffechavencimiento !== '' ? $this->ncffechavencimiento : null;
            if (!CommonModelFunctions::validateNote($this)) {
                return false;
            }
        };
    }

    protected function cleanRefundData(): Closure
    {
        return function () {
            // Una rectificativa no hereda el NCF ni el tipo de la factura original: es una nota de crédito
            // (04, o 34 si la original es electrónica), salvo que se haya indicado otro tipo expresamente.
            $original = \FacturaScripts\Dinamic\Model\FacturaProveedor::find($this->idfacturarect);
            $originalTipo = $original ? $original->tipocomprobante : null;
            $explicito = $this->tipocomprobante !== null && $this->tipocomprobante !== $originalTipo;
            $this->numeroncf = '';
            $this->ncfcodigomodificacion = null;
            $this->tipocomprobante = $explicito
                ? $this->tipocomprobante
                : NCFTipo::tipoNotaCredito($originalTipo ?? $this->tipocomprobante);
            $this->ncffechavencimiento = null;
            $this->ncftipomovimiento = null;
            $this->ncftipopago = null;
            $this->ecf_fecha_firma = null;
            $this->ecf_codigo_seguridad = null;
        };
    }
}