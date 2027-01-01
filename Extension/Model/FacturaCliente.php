<?php
/**
 * Copyright (C) 2020-2027 joenilson.
 *
 * This library is free software; you can redistribute it and/or
 * modify it under the terms of the GNU Lesser General Public
 * License as published by the Free Software Foundation; either
 * version 3 of the License, or (at your option) any later version.
 *
 * This library is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the GNU
 * Lesser General Public License for more details.
 *
 * You should have received a copy of the GNU Lesser General Public
 * License along with this library; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston,
 * MA 02110-1301  USA
 */

namespace FacturaScripts\Plugins\fsRepublicaDominicana\Extension\Model;

use Cassandra\Date;
use Closure;
use FacturaScripts\Core\Tools;
use FacturaScripts\Plugins\fsRepublicaDominicana\Model\NCFModificacion;
use FacturaScripts\Plugins\fsRepublicaDominicana\Model\NCFRango;
use FacturaScripts\Plugins\fsRepublicaDominicana\Model\NCFTipo;
use FacturaScripts\Dinamic\Model\Cliente;
use FacturaScripts\Plugins\fsRepublicaDominicana\Lib\DGII\CommonModelFunctions;

/**
 * Description of FacturaCliente
 *
 * @author joenilson
 */
class FacturaCliente
{
    public $ecf_codigo_seguridad = null;

    public $ecf_estado_dgii = null;

    /**
     * @var \DateTime
     */
    public $ecf_fecha_firma = null;

    public $ecf_pdf_firmado = null;

    public $ecf_trackid = null;

    public $ecf_xml_firmado = null;

    /**
     * @var string
     */
    public $facturarectnumero2;

    /**
     * @var string
     */
    public $ncfcodigomodificacion;

    /**
     * @var Date
     */
    public $ncffechavencimiento;

    /**
     *
     * @var string
     */
    public $ncftipoanulacion;

    /**
     *
     * @var string
     */
    public $ncftipomovimiento;

    /**
     *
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

    public function all(): Closure
    {
        return function () {
            $this->facturarectnumero2 = '';
            /** @var \FacturaScripts\Dinamic\Model\FacturaCliente $this */
            if ($this->idfacturarect !== '' || $this->idfacturarect !== null) {
                $this->loadFromData(['facturarectnumero2' => 'SI' ]);
                $this->facturarectnumero2 = $this::findWhere(['idfacturarect', $this->idfacturarect])->numero2;
            } else {
                $this->loadFromData(['facturarectnumero2' => 'NO HAY']);
            }
            return $this;
        };
    }

    public function descripcionTipoComprobante(): Closure
    {
        return function () {
            $ncftipocomprobante = new NCFTipo();
            $ncftipocomprobante->load($this->tipocomprobante);
            return $ncftipocomprobante->descripcion;
        };
    }

    /**
     * Antes de guardar: limpia los datos fiscales heredados por una devolución nueva, asigna el NCF del rango si
     * la factura no tiene número y valida las notas de crédito y de débito.
     *
     * Una nota de débito (33) nueva conserva sus datos si no tiene número o si es distinto del de la factura que
     * modifica. La devolución de una nota 33 también llega con tipo 33, pero con el número copiado: se limpia.
     *
     * @return Closure devuelve false, e impide guardar, si no existe el cliente, si no hay un rango disponible para
     *                 el tipo de comprobante o si la nota no es válida
     */
    public function saveBefore(): Closure
    {
        return function () {
            if (null !== $this->codigorect && $this->idfactura === null) {
                $notaDebito = $this->tipocomprobante === '33';
                if ($notaDebito && !empty($this->numeroncf)) {
                    // sin la factura original no se puede saber si el número es copiado
                    $original = \FacturaScripts\Dinamic\Model\FacturaCliente::find($this->idfacturarect);
                    $notaDebito = $original && $original->numeroncf !== $this->numeroncf;
                }
                if (!$notaDebito) {
                    $this->cleanRefundData();
                }
            }
            $cliente = new Cliente();
            $actualCliente = $cliente::find($this->codcliente);

            if (null === $actualCliente) {
                Tools::log()->error("no-customer-found");
                return false;
            }

            $this->numeroncf = Tools::noHtml($this->numeroncf);
            $this->ecf_codigo_seguridad = Tools::noHtml($this->ecf_codigo_seguridad);
            $this->tipocomprobante = $this->tipocomprobante ?? $actualCliente->tipocomprobante;
            $this->tipocomprobante = $_REQUEST['tipocomprobanter'] ?? $this->tipocomprobante;
            $this->ecf_fecha_firma = $_REQUEST['ecf_fecha_firmar'] ?? $this->ecf_fecha_firma;
            $this->ecf_fecha_firma = (empty($this->ecf_fecha_firma) ? null : $this->ecf_fecha_firma);
            if ($this->tipocomprobante !== '' && \in_array($this->numeroncf, ['', null], true)) {
                $tipocomprobante = NCFTipo::TIPO_VENTA_PREDETERMINADO;
                if (($this->tipocomprobante !== null) === true) {
                    $tipocomprobante = $this->tipocomprobante;
                } elseif (($this->tipocomprobante === null) === true) {
                    $tipocomprobante = $actualCliente->tipocomprobante;
                }

                $ncfrango = new NCFRango();
                if (!CommonModelFunctions::setCFRango($actualCliente, $ncfrango, $tipocomprobante, $this)) return false;

                $arrayNCFTypes = ['03','04', '33', '34'];
                if (\in_array($this->tipocomprobante, $arrayNCFTypes) === true) {
                    $this->ncftipoanulacion = $_REQUEST['ncftipoanulacionr'] ?? $this->ncftipoanulacion;
                    $this->ncffechavencimiento = $_REQUEST['ncffechavencimientor'] ?? $this->ncffechavencimiento;
                }
                if (\in_array($this->tipocomprobante, ['33', '34'], true)) {
                    $this->ncfcodigomodificacion = $_REQUEST['ncfcodigomodificacionr'] ?? $this->ncfcodigomodificacion;
                }
            }
            $this->ncfcodigomodificacion = \in_array(
                $this->ncfcodigomodificacion,
                NCFModificacion::codigosPorTipoComprobante($this->tipocomprobante),
                true
            ) ? $this->ncfcodigomodificacion : null;
            $this->ncffechavencimiento = ($this->ncffechavencimiento === '') ? null : $this->ncffechavencimiento;
            if (!CommonModelFunctions::validateNote($this)) {
                return false;
            }
            return $this;
        };
    }

    protected function cleanRefundData(): Closure
    {
        return function () {
            // Una rectificativa no hereda el NCF ni el tipo de la factura original: es una nota de crédito
            // (04, o 34 si la original es electrónica), salvo que se haya indicado otro tipo expresamente.
            $original = \FacturaScripts\Dinamic\Model\FacturaCliente::find($this->idfacturarect);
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
