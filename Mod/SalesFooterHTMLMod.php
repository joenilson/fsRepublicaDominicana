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

namespace FacturaScripts\Plugins\fsRepublicaDominicana\Mod;

use FacturaScripts\Core\Contract\SalesModInterface;
use FacturaScripts\Core\Translator;
use FacturaScripts\Core\Model\Base\SalesDocument;
use FacturaScripts\Core\Model\User;
use FacturaScripts\Core\Request;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\Cliente;
use FacturaScripts\Dinamic\Model\Empresa;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\FacturaCliente;
use FacturaScripts\Plugins\fsRepublicaDominicana\Model\NCFModificacion;
use FacturaScripts\Plugins\fsRepublicaDominicana\Lib\DocumentAssets;
use FacturaScripts\Plugins\fsRepublicaDominicana\Model\NCFTipo;
use FacturaScripts\Plugins\fsRepublicaDominicana\Model\NCFTipoAnulacion;
use FacturaScripts\Plugins\fsRepublicaDominicana\Model\NCFTipoMovimiento;
use FacturaScripts\Plugins\fsRepublicaDominicana\Model\NCFTipoPago;

class SalesFooterHTMLMod implements SalesModInterface
{
    public function apply(SalesDocument &$model, array $formData): void
    {
        
    }

    public function applyBefore(SalesDocument &$model, array $formData): void
    {
        if ($model->modelClassName() === 'FacturaCliente') {
            $model->numeroncf = isset($formData['numeroncf']) ? (string)$formData['numeroncf'] : $model->numeroncf;
            $model->tipocomprobante = isset($formData['tipocomprobante']) ? (string)$formData['tipocomprobante'] : $model->tipocomprobante;
            $model->ncffechavencimiento = isset($formData['ncffechavencimiento']) ? (string)$formData['ncffechavencimiento'] : $model->ncffechavencimiento;
            $model->ncftipopago = isset($formData['ncftipopago']) ? (string)$formData['ncftipopago'] : $model->ncftipopago;
            $model->ncftipomovimiento = isset($formData['ncftipomovimiento']) ? (string)$formData['ncftipomovimiento'] : $model->ncftipomovimiento;
            $model->ncftipoanulacion = isset($formData['ncftipoanulacion']) ? (string)$formData['ncftipoanulacion'] : $model->ncftipoanulacion;
            $model->ecf_fecha_firma = isset($formData['ecf_fecha_firma']) ? (string)$formData['ecf_fecha_firma'] : $model->ecf_fecha_firma;
            $model->ecf_codigo_seguridad = isset($formData['ecf_codigo_seguridad']) ? (string)$formData['ecf_codigo_seguridad'] : $model->ecf_codigo_seguridad;
            $model->ncfcodigomodificacion = isset($formData['ncfcodigomodificacion']) ? (string)$formData['ncfcodigomodificacion'] : $model->ncfcodigomodificacion;
            if ($model->tipocomprobante === '33') {
                $facturaModificada = new FacturaCliente();
                if (!empty($formData['idfacturarect'])
                    && $facturaModificada->load((int)$formData['idfacturarect'])
                    && $facturaModificada->codcliente === $model->codcliente
                    && (int)$facturaModificada->idempresa === (int)$model->idempresa
                    && (int)$facturaModificada->idfactura !== (int)$model->idfactura
                ) {
                    $model->idfacturarect = $facturaModificada->idfactura;
                    $model->codigorect = $facturaModificada->codigo;
                }
            } elseif (!self::mostrarCodigoModificacion($model)) {
                $model->ncfcodigomodificacion = null;
            }
            if (!in_array($model->ncfcodigomodificacion, NCFModificacion::codigosPorTipoComprobante($model->tipocomprobante), true)) {
                $model->ncfcodigomodificacion = null;
            }
        }
        self::applyNewCustomerTipo($model, $formData);
        $model->totalexento = isset($formData['totalexento']) ? (float)$formData['totalexento'] : $model->totalexento;
        $model->totaladdedtaxes = isset($formData['totaladdedtaxes']) ? (float)$formData['totaladdedtaxes'] : $model->totaladdedtaxes;
        $model->totalplustaxes = isset($formData['totalplustaxes']) ? (float)$formData['totalplustaxes'] : $model->totalplustaxes;
    }

    public function assets(): void
    {
        DocumentAssets::load();
    }

    public function newBtnFields(): array
    {
        return [];
    }

    public function newFields(): array
    {
        return ['numeroncf', 'tipocomprobante', 'ncffechavencimiento', 'ncftipopago', 'ncftipomovimiento',
            'ncftipoanulacion', 'idfacturarect', 'ncfcodigomodificacion', 'cifnif_empresa'];
    }

    public function newModalFields(): array
    {
        return [];
    }

    public function renderField(SalesDocument $model, string $field): ?string
    {
        $i18n = new Translator();
        switch ($field) {
            case "total":
                return self::renderTotal($model)
                    . '</div><div class="row g-2">'
                    . self::ecfFechaFirma($i18n, $model)
                    . self::ecfCodigoSeguridad($i18n, $model)
                    . self::inputTotalExento($i18n, $model)
                    . self::inputTotalAddedTaxes($i18n, $model)
                    . self::inputTotalPlusTaxes($i18n, $model);
        }

        if ($model->modelClassName() === 'FacturaCliente') {
            switch ($field) {
                case "numeroncf":
                    return self::numeroncf($i18n, $model);
                case "tipocomprobante":
                    return self::tipoComprobante($i18n, $model);
                case "ncffechavencimiento":
                    return self::ncfFechaVencimiento($i18n, $model) . '</div><div class="row g-2">';
                case "ncftipopago":
                    return self::ncfTipoPago($i18n, $model);
                case "ncftipomovimiento":
                    return self::ncfTipoMovimiento($i18n, $model);
                case "ncftipoanulacion":
                    return self::ncfTipoAnulacion($i18n, $model) . '</div><div class="row g-2">';
                case "idfacturarect":
                    return self::facturaModificada($i18n, $model);
                case "ncfcodigomodificacion":
                    return self::ncfCodigoModificacion($i18n, $model) . '</div><div class="row g-2">';
                case "btnLoadXmlEcf":
                    return self::btnLoadXmlEcf($i18n, $model);
                case "cifnif_empresa":
                    return self::cifnifEmpresa($i18n, $model);
                default:
                    return null;
            }
        }
        return null;
    }

    /**
     * Cliente creado desde el modal de la factura: se le asigna el tipo de comprobante elegido (el cliente ya se
     * guardó con el predeterminado) y la factura lo toma. Solo se aceptan tipos de venta que suman.
     *
     * Solo actúa en la petición `create-customer`: el núcleo comprueba el permiso para crear clientes, crea el
     * cliente y entonces reutiliza el flujo `set-customer` con el código del cliente recién creado. Con cualquier
     * otra petición (por ejemplo elegir un cliente existente) no se toca ningún cliente, aunque el formulario
     * lleve el campo del modal.
     */
    private static function applyNewCustomerTipo(SalesDocument $model, array $formData): void
    {
        $tipo = (string)($formData['newcustomer_tipocomprobante'] ?? '');
        if ($tipo === '' || empty($formData['codcliente'])
            || Request::createFromGlobals()->input('action', '') !== 'create-customer') {
            return;
        }

        $valid = false;
        foreach ((new NCFTipo())->allFor('ventas', 'suma') as $row) {
            if ($row->tipocomprobante === $tipo) {
                $valid = true;
                break;
            }
        }

        $cliente = new Cliente();
        if (false === $valid || false === $cliente->load((string)$formData['codcliente'])) {
            return;
        }

        if ($cliente->tipocomprobante !== $tipo) {
            $cliente->tipocomprobante = $tipo;
            $cliente->save();
        }
        if ($model->modelClassName() === 'FacturaCliente') {
            $model->tipocomprobante = $tipo;
        }
    }

    private static function btnLoadXmlEcf(Translator $i18n, SalesDocument $model): string
    {
        return '<div class="row align-items-start">'
            . '<div class="col-sm-5 text-start">'
            . '<label for="xmlFile" class="form-label">'
            . '<i class="fa-solid fa-file-code me-1 text-primary"></i> Archivo XML de e-Factura'
            . '</label>'
            . '<div class="input-group">'
            . '    <input type="file" class="form-control" id="xmlFile" name="xmlFile" onchange="enableParseIfReady()" '
            . ' accept=".xml,text/xml,application/xml">'
            . '    <div class="invalid-feedback">Seleccione un archivo XML válido.</div>'
            . '<button type="button" id="btnParseXml" onclick="btnParseClick()" class="btn btn-danger" disabled>'
            . '<i class="fas fa-fw fa-file-code"></i>'
            . $i18n->trans('btn-load-xml-ecf')
            . '</button>'
            . '</div>'
            . '</div></div>';
    }

    private static function cifnifEmpresa(Translator $i18n, SalesDocument $model): string
    {
        $empresa = new Empresa();
        $cifnifEmpresa = "";
        if ($empresa->load($model->idempresa)) {
            $cifnifEmpresa = $empresa->cifnif;
        }
        return '<input type="hidden" class="form-control" id="cifnif_empresa" name="cifnif_empresa" value="' . Tools::noHtml($cifnifEmpresa) . '" readonly>';
    }

    private static function ecfCodigoSeguridad(Translator $i18n, SalesDocument $model): string
    {
        $attributes = ($model->editable) ? 'name="ecf_codigo_seguridad" maxlength="64"' : 'disabled=""';
        return '<div class="col-sm-6 col-md-4 col-lg">'
            . '<div class="mb-2">'
            . $i18n->trans('desc-ecf_codigo_seguridad')
            . '<div class="input-group">'
            . '<input type="text" ' . $attributes . ' value="' . Tools::noHtml($model->ecf_codigo_seguridad) . '" class="form-control"/>'
            . '</div>'
            . '</div>'
            . '</div>';
    }

    private static function ecfFechaFirma(Translator $i18n, SalesDocument $model): string
    {
        $attributes = ($model->editable) ? 'name="ecf_fecha_firma" maxlength="32"' : 'disabled=""';
        $ecfFechaFirma = ($model->ecf_fecha_firma)
            ? date('Y-m-d\TH:i', strtotime($model->ecf_fecha_firma))
            : '';
        return '<div class="col-sm-6 col-md-4 col-lg">'
            . '<div class="mb-2">'
            . $i18n->trans('desc-ecf_fecha_firma')
            . '<div class="input-group">'
            . '<input type="datetime-local" ' . $attributes . ' value="' . $ecfFechaFirma . '" step="1"  class="form-control"/>'
            . '</div>'
            . '</div>'
            . '</div>';
    }

    private static function facturaModificada(Translator $i18n, SalesDocument $model): string
    {
        $display = self::mostrarNotaDebito($model) ? '' : ' d-none';
        $facturas = empty($model->codcliente) ? [] : FacturaCliente::all([
            Where::eq('codcliente', $model->codcliente),
            Where::eq('idempresa', $model->idempresa),
            Where::notEq('idfactura', (int)$model->idfactura),
        ], ['fecha' => 'DESC', 'idfactura' => 'DESC'], 0, 200);

        $options = ['<option value="">------</option>'];
        foreach ($facturas as $row) {
            $label = $row->codigo
                . (empty($row->numeroncf) ? '' : ' - ' . $row->numeroncf)
                . ' - ' . $row->fecha;
            $selected = ((int)$row->idfactura === (int)$model->idfacturarect) ? ' selected=""' : '';
            $options[] = '<option value="' . $row->idfactura . '"' . $selected . '>' . Tools::noHtml($label) . '</option>';
        }

        $attributes = $model->editable ? 'name="idfacturarect"' : 'name="idfacturarect" disabled=""';
        return '<div class="col-sm-4' . $display . '" id="divIdFacturaRect">'
            . '<div class="mb-3">'
            . $i18n->trans('ncf-invoice-to-modify')
            . '<select ' . $attributes . ' class="form-select">' . implode('', $options) . '</select>'
            . '</div>'
            . '</div>';
    }

    private static function infoCliente($codcliente)
    {
        $cliente = new Cliente();
        $actualCliente = $cliente::find($codcliente);
        if ('' !== $actualCliente) {
            return $actualCliente;
        }
        return null;
    }

    private static function inputTotalAddedTaxes(Translator $i18n, SalesDocument $model): string
    {
        $attributes = 'name="totaladdedtaxes" disabled=""';
        return '<div class="col-sm-6 col-md-4 col-lg">'
            . '<div class="mb-2">'
            . $i18n->trans('desc-total-added-taxes')
            . '<input type="text" '. $attributes. ' value="'.$model->totaladdedtaxes.'" class="form-control">'
            . '</div>'
            . '</div>';
    }

    private static function inputTotalExento(Translator $i18n, SalesDocument $model): string
    {
        $attributes = 'name="totalexento" disabled=""';
        return '<div class="col-sm-6 col-md-4 col-lg">'
            . '<div class="mb-2">'
            . $i18n->trans('desc-total-exento')
            . '<input type="text" '. $attributes. ' value="'.$model->totalexento.'" class="form-control">'
            . '</div>'
            . '</div>';
    }

    private static function inputTotalPlusTaxes(Translator $i18n, SalesDocument $model): string
    {
        $attributes = 'name="totalplustaxes" disabled=""';
        return '<div class="col-sm-6 col-md-4 col-lg">'
            . '<div class="mb-2">'
            . $i18n->trans('desc-total-plustaxes')
            . '<input type="text" '. $attributes. ' value="'.$model->totalplustaxes.'" class="form-control">'
            . '</div>'
            . '</div>';
    }

    /**
     * Notas electrónicas que llevan código de modificación: débito (33) y crédito (34).
     */
    private static function mostrarCodigoModificacion(SalesDocument $model): bool
    {
        return in_array($model->tipocomprobante, ['33', '34'], true);
    }

    private static function mostrarNotaDebito(SalesDocument $model): bool
    {
        return $model->tipocomprobante === '33';
    }

    private static function ncfCodigoModificacion(Translator $i18n, SalesDocument $model): string
    {
        $display = self::mostrarCodigoModificacion($model) ? '' : ' d-none';
        $codigos = NCFModificacion::codigosPorTipoComprobante('33');
        $options = ['<option value="">------</option>'];
        foreach ((new NCFModificacion())->all([], ['codigo' => 'ASC']) as $row) {
            // un código inactivo solo se ofrece si es el del documento, para no perderlo al volver a guardar
            $guardado = $row->codigo === $model->ncfcodigomodificacion;
            if (!in_array($row->codigo, $codigos, true) || (!$row->estado && !$guardado)) {
                continue;
            }
            $selected = $guardado ? ' selected=""' : '';
            $options[] = '<option value="' . Tools::noHtml($row->codigo) . '"' . $selected . '>'
                . $row->codigo . ' - ' . Tools::noHtml($row->descripcion) . '</option>';
        }

        $attributes = $model->editable ? 'name="ncfcodigomodificacion"' : 'name="ncfcodigomodificacion" disabled=""';
        return '<div class="col-sm-4' . $display . '" id="divNcfCodigoModificacion">'
            . '<div class="mb-3">'
            . $i18n->trans('ncf-modification-code')
            . '<select ' . $attributes . ' class="form-select">' . implode('', $options) . '</select>'
            . '</div>'
            . '</div>';
    }

    private static function ncfFechaVencimiento(Translator $i18n, SalesDocument $model): string
    {
        $attributes = ($model->editable && $model->numero2 === '') ? 'name="ncffechavencimiento"' : 'name="ncffechavencimiento" disabled=""';
        $ncfFechaVencimiento = ($model->ncffechavencimiento)
            ? date('Y-m-d', strtotime($model->ncffechavencimiento))
            : '';
        return '<div class="col-sm-2">'
            . '<div class="mb-3">' . $i18n->trans('due-date')
            . '<input type="date" ' . $attributes . ' value="' . $ncfFechaVencimiento . '" class="form-control"/>'
            . '</div>'
            . '</div>';
    }

    private static function ncfTipoAnulacion(Translator $i18n, SalesDocument $model): string
    {
        $NCFTipoAnulacion = new NCFTipoAnulacion();
        $tipoAnulacion = $NCFTipoAnulacion->all();
        if (count($tipoAnulacion) === 0) {
            return '';
        }

        $invoiceTipoAnulacion = ($model->ncftipoanulacion) ?: "";

        $options = ['<option value="">------</option>'];
        foreach ($tipoAnulacion as $row) {
            $options[] = ($row->codigo === $invoiceTipoAnulacion) ?
                '<option value="' . Tools::noHtml($row->codigo) . '" selected="">' . Tools::noHtml($row->descripcion) . '</option>' :
                '<option value="' . Tools::noHtml($row->codigo) . '">' . Tools::noHtml($row->descripcion) . '</option>';
        }

        $attributes = $model->editable ? 'name="ncftipoanulacion"' : 'disabled=""';
        return '<div class="col-sm-4">'
            . '<div class="mb-3">'
            . $i18n->trans('ncf-cancellation-type')
            . '<select ' . $attributes . ' class="form-select">' . implode('', $options) . '</select>'
            . '</div>'
            . '</div>';
    }

    private static function ncfTipoMovimiento(Translator $i18n, SalesDocument $model): string
    {
        $NCFTipoMovimiento = new NCFTipoMovimiento();
        $tipoMovimiento = $NCFTipoMovimiento->findAllByTipomovimiento('VEN');
        if (count($tipoMovimiento) === 0) {
            return '';
        }

        $invoiceTipoMovimiento = ($model->ncftipomovimiento) ?: "1";

        $options = ['<option value="">------</option>'];
        foreach ($tipoMovimiento as $row) {
            $options[] = ($row->codigo === $invoiceTipoMovimiento) ?
                '<option value="' . Tools::noHtml($row->codigo) . '" selected="">' . Tools::noHtml($row->descripcion) . '</option>' :
                '<option value="' . Tools::noHtml($row->codigo) . '">' . Tools::noHtml($row->descripcion) . '</option>';
        }

        $attributes = $model->editable ? 'name="ncftipomovimiento" required=""' : 'disabled=""';
        return '<div class="col-sm-4">'
            . '<div class="mb-3">'
            . $i18n->trans('ncf-movement-type')
            . '<select ' . $attributes . ' class="form-select">' . implode('', $options) . '</select>'
            . '</div>'
            . '</div>';
    }

    private static function ncfTipoPago(Translator $i18n, SalesDocument $model): string
    {
        $NCFTipoPago = new NCFTipoPago();
        $tipoPago = $NCFTipoPago->findAllByTipopago('01');
        if (count($tipoPago) === 0) {
            return '';
        }

        $cliente = self::infoCliente($model->codcliente);

        if ($model->ncftipopago) {
            $invoiceTipoPago = $model->ncftipopago;
        } else {
            $invoiceTipoPago = ($cliente->ncftipopago !== '') ? $cliente->ncftipopago : "17";
        }

        $options = ['<option value="">------</option>'];
        foreach ($tipoPago as $row) {
            $options[] = ($row->codigo === $invoiceTipoPago) ?
                '<option value="' . Tools::noHtml($row->codigo) . '" selected="">' . Tools::noHtml($row->descripcion) . '</option>' :
                '<option value="' . Tools::noHtml($row->codigo) . '">' . Tools::noHtml($row->descripcion) . '</option>';
        }

        $attributes = $model->editable ? 'name="ncftipopago" required=""' : 'disabled=""';
        return '<div class="col-sm-4">'
            . '<div class="mb-3">'
            . $i18n->trans('ncf-payment-type')
            . '<select ' . $attributes . ' class="form-select">' . implode('', $options) . '</select>'
            . '</div>'
            . '</div>';
    }

    private static function numeroncf(Translator $i18n, SalesDocument $model): string
    {
        $attributes = ($model->editable) ? 'name="numeroncf" maxlength="20"' : 'disabled=""';
        return empty($model->codcliente) ? '' : '<div class="col-sm-3">'
            . '<div class="mb-3">'
            . $i18n->trans('desc-numeroncf-sales')
            . '<input type="text" ' . $attributes . ' value="' . Tools::noHtml($model->numeroncf) . '" class="form-control"/>'
            . '</div>'
            . '</div>';
    }

    private static function renderTotal(SalesDocument $model): string
    {
        $nf0 = Tools::settings('default', 'decimals', 2);
        return '<div class="col-sm-6 col-md-4 col-lg-2" lang="es_DO">'
            . '<div class="mb-2">' . Tools::trans('total')
            . '<input type="text" name="total" value="' . number_format($model->total, $nf0, '.','') . '" class="form-control" disabled/>'
            . '</div>'
            . '</div>';
    }

    private static function tipoComprobante(Translator $i18n, SalesDocument $model): string
    {
        $tipoComprobante = NCFTipo::allVentas();
        if (count($tipoComprobante) === 0) {
            return '';
        }

        $cliente = self::infoCliente($model->codcliente);
        $cliente->tipocomprobante = ($cliente->tipocomprobante === null) ? NCFTipo::TIPO_VENTA_PREDETERMINADO : $cliente->tipocomprobante;

        $invoiceTipoComprobante = ($model->tipocomprobante !== null) ? $model->tipocomprobante : $cliente->tipocomprobante;
        if (!$model->editable) {
            $invoiceTipoComprobante = $model->tipocomprobante;
        } elseif ($model->editable === true && ($cliente->tipocomprobante !== $model->tipocomprobante) && $model->tipocomprobante !== null) {
            $invoiceTipoComprobante = $model->tipocomprobante;
        } elseif ($model->editable === true && ($cliente->tipocomprobante === $model->tipocomprobante) && $model->tipocomprobante !== null) {
            $invoiceTipoComprobante = $cliente->tipocomprobante;
        }

        $options = ['<option value="">------</option>'];
        foreach ($tipoComprobante as $row) {
            $options[] = ($row->tipocomprobante === $invoiceTipoComprobante) ?
                '<option value="' . Tools::noHtml($row->tipocomprobante) . '" selected="">' . Tools::noHtml($row->descripcion) . '</option>' :
                '<option value="' . Tools::noHtml($row->tipocomprobante) . '">' . Tools::noHtml($row->descripcion) . '</option>';
        }

        $attributes = ($model->editable || $model->numeroncf === '') ?
            'id="tipocomprobante" name="tipocomprobante" required=""' :
            'disabled=""';
        $attributes .= ' data-idempresa="' . (int)$model->idempresa . '"';

        return '<div class="col-sm-3">'
            . '<div class="mb-3">'
            . $i18n->trans('tipocomprobante')
            . '<select ' . $attributes . ' class="form-select">' . implode('', $options) . '</select>'
            . '</div>'
            . '</div>';
    }
}
