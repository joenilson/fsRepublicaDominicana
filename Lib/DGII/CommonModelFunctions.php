<?php
/*
 * Copyright (C) 2025-2027 Joe Nilson <joenilson at gmail.com>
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

namespace FacturaScripts\Plugins\fsRepublicaDominicana\Lib\DGII;

use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\EstadoDocumento;
use FacturaScripts\Dinamic\Model\Retencion;

class CommonModelFunctions
{
    /**
     * Sustituye todos los registros de un catálogo por los originales, en una sola transacción.
     *
     * @param string $modelClass clase del modelo del catálogo
     * @param array $rows registros originales, cada uno como [campo => valor]
     * @return bool false si no se puede borrar o guardar algún registro; en ese caso el catálogo no cambia, salvo
     *              que ya hubiera una transacción abierta: entonces debe deshacerla quien la abrió
     */
    public static function restoreCatalog(string $modelClass, array $rows): bool
    {
        $dataBase = new DataBase();
        $ownTransaction = false === $dataBase->inTransaction();
        if ($ownTransaction) {
            $dataBase->beginTransaction();
        }

        $done = $dataBase->exec('DELETE FROM ' . $modelClass::tableName() . ';');
        foreach ($rows as $row) {
            $done = $done && (new $modelClass($row))->save();
        }

        if ($ownTransaction && $done) {
            return $dataBase->commit();
        } elseif ($ownTransaction) {
            $dataBase->rollback();
        }
        return $done;
    }

    /**
     * Devuelve a la línea el código de la retención de ITBIS del cliente o proveedor.
     *
     * El plugin guarda la retención de ITBIS como porcentaje sobre el neto (30 % del ITBIS al 18 % = 5.4 %) y
     * FacturaScripts, al validar la línea, borra el código de retención porque no coincide con ese porcentaje.
     * Sin el código, la contabilidad busca una retención del 5.4 % y no genera el asiento. Se llama desde el
     * gancho test de las líneas de factura, que corre después de esa comprobación del núcleo.
     *
     * @param \FacturaScripts\Core\Model\Base\BusinessDocumentLine $line
     */
    public static function restoreItbisRetention($line): void
    {
        if (false === empty($line->codretencion) || (float)$line->irpf <= 0.0) {
            return;
        }

        $document = $line->getDocument();
        $subject = $document->exists() ? $document->getSubject() : null;
        if (null === $subject || empty($subject->codretencion)) {
            return;
        }

        $retention = new Retencion();
        if (false === $retention->load($subject->codretencion) || $retention->rdtipo !== RetencionCalculator::TIPO_ITBIS) {
            return;
        }

        if (RetencionCalculator::isItbisLineIrpf((float)$retention->porcentaje, (float)$line->iva, (float)$line->irpf)) {
            $line->codretencion = $retention->codretencion;
        }
    }

    /**
     * Asigna al documento el siguiente número del rango de su empresa y avanza el correlativo del rango.
     *
     * La empresa sale del documento ($document->idempresa), no del cliente o proveedor ni de la predeterminada.
     *
     * @param mixed $actualBusinessContact cliente o proveedor; no se usa, se conserva por compatibilidad
     * @param \FacturaScripts\Plugins\fsRepublicaDominicana\Model\NCFRango $ncfrango
     * @param string $tipocomprobante
     * @param \FacturaScripts\Core\Model\Base\BusinessDocument $document recibe numeroncf, ncffechavencimiento y
     *                                                                   tipocomprobante
     * @return bool false si la empresa no tiene un rango activo con números libres (registra el error
     *              no-ncf-range-for-XX y no cambia el documento) o si no se puede guardar el rango
     */
    public static function setCFRango($actualBusinessContact, $ncfrango, $tipocomprobante, &$document): bool
    {
        $ncfRangoToUse = $ncfrango->getByTipoComprobante($document->idempresa, $tipocomprobante);
        if (!$ncfRangoToUse) {
            Tools::log()->error("no-ncf-range-for-$tipocomprobante");
            return false;
        }
        $ncf = $ncfRangoToUse->generateNCF();
        $document->numeroncf = $ncf;
        $document->ncffechavencimiento = $ncfRangoToUse->fechavencimiento;
        $document->tipocomprobante = $ncfRangoToUse->tipocomprobante;
        $ncfRangoToUse->correlativo++;
        return $ncfRangoToUse->save();
    }

    /**
     * Valida una nota de crédito (04, 34) o de débito (03, 33) antes de guardarla. Ver NotaCreditoValidator.
     *
     * @param \FacturaScripts\Core\Model\Base\SalesDocument|\FacturaScripts\Core\Model\Base\PurchaseDocument $document
     */
    public static function validateNote($document): bool
    {
        $partyField = isset($document->codcliente) ? 'codcliente' : 'codproveedor';
        $original = null;
        $credited = ['neto' => 0.0, 'total' => 0.0];
        if (!empty($document->idfacturarect)) {
            $class = get_class($document);
            $invoice = new $class();
            if ($invoice->load($document->idfacturarect)) {
                $original = [
                    'neto' => (float)$invoice->neto,
                    'total' => (float)$invoice->total,
                    'party' => (string)$invoice->{$partyField},
                    'company' => (int)$invoice->idempresa,
                    'currency' => (string)$invoice->coddivisa,
                    'cancelled' => self::isCancelled($invoice),
                ];
                $where = [Where::eq('idfacturarect', $document->idfacturarect)];
                if (!empty($document->idfactura)) {
                    $where[] = Where::notEq('idfactura', $document->idfactura);
                }
                // Todo documento vigente con importe negativo que rectifica la factura cuenta como acreditado
                foreach ($invoice->all($where, [], 0, 0) as $other) {
                    if ((float)$other->total < 0 && !self::isCancelled($other)) {
                        $credited['total'] += abs((float)$other->total);
                        $credited['neto'] += abs((float)$other->neto);
                    }
                }
            }
        }

        $error = NotaCreditoValidator::validate(
            $document->tipocomprobante,
            (float)$document->neto,
            (float)$document->total,
            $original,
            [
                'party' => (string)$document->{$partyField},
                'company' => (int)$document->idempresa,
                'currency' => (string)$document->coddivisa,
            ],
            $credited
        );
        if ($error === null) {
            return true;
        }

        Tools::log()->error($error, [
            '%total%' => Tools::number(abs((float)$document->total)),
            '%original%' => Tools::number((float)($original['total'] ?? 0)),
            '%credited%' => Tools::number($credited['total']),
        ]);
        return false;
    }

    private static function isCancelled($document): bool
    {
        $state = new EstadoDocumento();
        return $state->load($document->idestado) && $state->nombre === 'Anulada';
    }
}
