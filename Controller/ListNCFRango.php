<?php

/**
 * Copyright (C) 2019-2027 joenilson.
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

use FacturaScripts\Core\Lib\ExtendedController\ListController;
use FacturaScripts\Core\Tools;
use FacturaScripts\Plugins\fsRepublicaDominicana\Model\NCFRango;

/**
 * Description of ListNCFRango
 *
 * @author joenilson
 */
class ListNCFRango extends ListController
{
    public function execPreviousAction($action)
    {
        if ($action === 'ncf-rango-insert') {
            $this->insertRangoAction();
        }
        return parent::execPreviousAction($action);
    }

    public function getPageData(): array
    {
        $pageData = parent::getPageData();
        $pageData['menu'] = 'accounting';
        $pageData['submenu'] = 'Republica Dominicana';
        $pageData['title'] = 'ncf-master';
        $pageData['icon'] = 'fa-solid fa-list';
        
        return $pageData;
    }

    public function setCustomWidgetValues($viewName)
    {
        $customValues = [];
        $customValues[] = ['value'=>'', 'title'=>'-----------'];
        foreach (\range('A', 'Z') as $i) {
            $customValues[] = ['value'=>$i, 'title'=>$i];
        }
        $columnToModify = $this->views[$viewName]->columnModalForName('serie_nueva');
        if ($columnToModify) {
            $columnToModify->widget->setValuesFromArray($customValues);
        }
    }

    protected function createViews()
    {
        $this->addView('ListNCFRango', 'NCFRango');
        $this->addSearchFields('ListNCFRango', ['tipocomprobante']);
        $this->addOrderBy('ListNCFRango', ['tipocomprobante','correlativo'], 'tipocomprobante');
        
        $this->setSettings('ListNCFRango', 'modalInsert', 'ncf-rango-insert');
        $this->setCustomWidgetValues('ListNCFRango');
    }

    /**
     * Crea un rango con los campos del modal, incluidos los que añadan las extensiones de la vista.
     * La empresa, el usuario y la fecha de creación los pone el servidor.
     */
    private function insertRangoAction(): void
    {
        if (false === $this->permissions->allowUpdate) {
            Tools::log()->warning('not-allowed-modify');
            return;
        } elseif (false === $this->validateFormToken()) {
            return;
        }

        $data = [];
        foreach ($this->views['ListNCFRango']->getModals()['ncf-rango-insert']->columns as $column) {
            $value = $this->request->request->get($column->widget->fieldname);
            if (null !== $value) {
                $data[$column->widget->fieldname] = $value;
            }
        }
        $data['serie'] = $data['serie_nueva'] ?? null;
        $data['idempresa'] = $this->empresa->idempresa;
        $data['usuariocreacion'] = $this->user->nick;
        $data['fechacreacion'] = \date('Y-m-d');
        unset($data['serie_nueva'], $data['id']);

        $rangoNuevo = new NCFRango();
        $rangoNuevo->loadFromData($data);
        if (false === $rangoNuevo->save()) {
            Tools::log()->error('record-save-error');
            return;
        }
        Tools::log()->notice('Rango nuevo guardado exitosamente');
    }
}
