<?php
/*
 * Sustitutos mínimos de las clases de PlantillasPDF, que no está en el entorno de pruebas.
 * Permiten ejecutar los métodos de texto de PlantillaDOM sin generar el PDF.
 */

namespace FacturaScripts\Plugins\PlantillasPDF\Lib\PlantillasPDF {
    if (!class_exists(BaseTemplate::class)) {
        class BaseTemplate
        {
            public $empresa;

            public $format;

            public $headerModel;

            public $logoPath = 'logo.png';

            public $showHeaderTitle = false;

            public function combineAddress($model, $shipping = false): string
            {
                return 'direccion';
            }

            public function get($key)
            {
                return '';
            }

            public function isSketchInvoice(): bool
            {
                return false;
            }

            public function spacer(): string
            {
                return '';
            }
}
    }
}

namespace FacturaScripts\Dinamic\Lib\PlantillasPDF\Helper {
    if (!class_exists(PaymentMethodBankDataHelper::class)) {
        class PaymentMethodBankDataHelper
        {
            public static function get($model): string
            {
                return 'pago';
            }
        }
    }
}
