<?php

/**
 * Copyright (C) 2019-2027 Joe Zegarra.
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

namespace FacturaScripts\Plugins\fsRepublicaDominicana\Controller;

use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Core\Lib\ExtendedController\ListController;
use FacturaScripts\Plugins\fsRepublicaDominicana\Model\NCFTipoMovimiento;

/**
 * Description of ListNCFTipoMovimiento
 *
 * @author Joe Zegarra
 */
class ListNCFTipoMovimiento extends ListController
{
    public function addRestoreButton($viewName)
    {
        $restoreButton = [
            'color' => 'danger',
            'icon' => 'fa-solid fa-undo',
            'label' => 'restore-original-data',
            'title' => 'restore-original-data',
            'type' => 'action',
            'action' => 'restore-data',
            'hint' => 'restore-original-data',
            'confirm' => true
        ];
        $this->addButton($viewName, $restoreButton);
    }

    public function getPageData(): array
    {
        $pageData = parent::getPageData();
        $pageData['menu'] = 'accounting';
        $pageData['submenu'] = 'Republica Dominicana';
        $pageData['title'] = 'ncf-movement-types';
        $pageData['icon'] = 'fa-solid fa-list';
        
        return $pageData;
    }

    protected function createViews()
    {
        $this->addView(
            'ListNCFTipoMovimiento-1',
            'NCFTipoMovimiento',
            'sales',
            'fa-solid fa-store'
        );
        $this->addSearchFields('ListNCFTipoMovimiento-1', ['tipomovimiento','codigo','descripcion']);
        $this->addOrderBy('ListNCFTipoMovimiento-1', ['id'], 'code');
        $this->addOrderBy('ListNCFTipoMovimiento-1', ['descripcion'], 'description');
        $this->addRestoreButton('ListNCFTipoMovimiento-1');
        
        $this->addView('ListNCFTipoMovimiento-2', 'NCFTipoMovimiento', 'purchases', 'fa-solid fa-credit-card');
        $this->addSearchFields('ListNCFTipoMovimiento-2', ['tipomovimiento','codigo','descripcion']);
        $this->addOrderBy('ListNCFTipoMovimiento-2', ['id'], 'code');
        $this->addOrderBy('ListNCFTipoMovimiento-2', ['descripcion'], 'description');
        $this->addRestoreButton('ListNCFTipoMovimiento-2');
    }

    protected function execPreviousAction($action)
    {
        switch ($action) {
            case 'restore-data':
                if (false === $this->permissions->allowUpdate) {
                    Tools::log()->warning('not-allowed-modify');
                    break;
                } elseif (false === $this->validateFormToken()) {
                    break;
                }
                if (false === $this->views['ListNCFTipoMovimiento-1']->model->restoreData()) {
                    Tools::log()->error('record-save-error');
                    break;
                }
                Tools::log()->notice('restored-original-data');
                break;
            case 'busca_movimiento':
                $this->setTemplate(false);
                $tipomovimiento = new NCFTipoMovimiento();
                $where = [Where::eq('tipomovimiento', $_REQUEST['tipomovimiento'])];
                $movimientos = $tipomovimiento->all($where);
                if ($movimientos) {
                    echo json_encode(['movimientos' => $movimientos]);
                } else {
                    echo '';
                }
                break;
            default:
                parent::execPreviousAction($action);
        }
    }

    protected function loadData($viewName, $view)
    {
        switch ($viewName) {
            case 'ListNCFTipoMovimiento-1':
                $where = [Where::eq('tipomovimiento', 'VEN')];
                $view->loadData('', $where);
                break;

            case 'ListNCFTipoMovimiento-2':
                $where = [Where::eq('tipomovimiento', 'COM')];
                $view->loadData('', $where);
                break;
        }
    }
}
