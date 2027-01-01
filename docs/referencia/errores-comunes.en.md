# Common errors

Messages that FacturaScripts or the plugin often show, why they appear and how to fix them.

## The invoice with a withholding is saved but not posted to accounting

When saving or issuing an invoice with an ISR or ITBIS withholding, messages like these appear and the invoice is
left **without an accounting entry**:

- *Subcuenta de retenciones no encontrada* (withholding subaccount not found, sales)
- *Subcuenta de retenciones (provisión) … no encontrada en el ejercicio 2026* (purchases)
- *Error en las líneas de retención de ventas* / *Error en las líneas de retención de compras*
- *Eliminado Asiento …* (entry deleted)

The invoice amounts, the 606/607 reports and the PDF are correct. What is missing is the accounting setup:
FacturaScripts does not know which subaccount to post the withheld amount to.

### How FacturaScripts finds the subaccount

1. The **withholding's subaccount**, in **Accounting → Withholdings**:
    - *Sales withholding subaccount*: what the customer withholds from you (a balance in your favor with the DGII).
    - *Purchase withholding subaccount*: what you withhold from the supplier (a payable to the DGII).
2. If the withholding has no subaccount, the fiscal year's **special account**, in **Accounting → Accounts**
   (*Special account* field):
    - `IRPF` for sales.
    - `IRPFPR` for purchases.

If it finds neither, no entry is created.

### Fix

- **Recommended:** open every withholding you use (`RETEN30`, `RETEN100`, `RETISR1`…`RETISR9` or your own) and set
  the sales and purchase subaccounts. That keeps withheld ITBIS and withheld ISR in separate subaccounts, the way
  they are filed (IT-1 and IR-17).
    - The plugin's ISR withholdings (`RETISR1`…`RETISR9`) get `01040001` (sales) and `02010609` (purchases)
      automatically when the plugin is installed or updated, if those subaccounts exist and the withholding has no
      other one. If you create them later, press *Rebuild* in **Admin → Plugins**.
- **Alternative:** in the fiscal year's chart of accounts, mark one account with the special account `IRPF` and
  another with `IRPFPR`. Every withholding without its own subaccount goes there.

The setup is **per fiscal year**: when you open a new year, check that the subaccounts exist in it.

Once configured, the invoices that were left without an entry can be posted again from the invoice itself.

!!! note "ITBIS withholdings before version 1.39"
    Up to version 1.38, invoices with an ITBIS withholding (`RETEN30`, `RETEN100`) also showed
    *No se ha encontrado la retención del 5.4% en Contabilidad → Retenciones* (or 18 %), even though the withholding
    existed. The plugin stores the ITBIS withholding as a percentage of the net amount (30 % of 18 % ITBIS = 5.4 %)
    and FacturaScripts removed the withholding code from the line. Since version 1.39 the line keeps it. Do not
    create a 5.4 % withholding to get rid of the message: update the plugin and save the invoice again.

## No NCF range for …

*No hay rango de NCF para Facturas con Valor Fiscal* (or for the matching receipt type) appears when saving an
invoice whose receipt type has no active range for the invoice's company.

Create or enable the range in **NCF ranges** for that company and type, with numbers left and a valid expiry date.
See [NCF ranges](../configuracion/rangos.md).

The company that counts is the invoice's one, the one of the warehouse chosen on it. If the range exists but belongs to
another company, the NCF master does not show which company each range belongs to: load the range with a user assigned to the invoice's company.

## The sale is not saved because the NCF already exists

A sales invoice is not saved if its NCF is already used by another invoice of the same company. It happens when a
range's current sequence points to a number an earlier invoice already used, for example after loading a new range.

Check the range's sequence for that company and adjust it to the next free number. Two different companies can have the
same number. See [NCF ranges](../configuracion/rangos.md#several-companies-in-one-installation).

## The credit or debit note cannot be saved

| Message | What to fix |
|---------|-------------|
| *Una nota de crédito debe restar: el importe tiene que ser negativo.* | Enter the quantities or amount as negative. |
| *Una nota de débito debe sumar: el importe tiene que ser positivo.* | Enter the quantities or amount as positive. |
| *La nota de crédito (…) supera el saldo de la factura que modifica …* | The active credit notes together cannot exceed the invoice total. |
| *La factura que modifica la nota debe ser vigente (no anulada) y del mismo cliente o proveedor, empresa y divisa.* | Pick the right invoice in *Invoice to modify*. |

See [credit and debit notes](../facturas/notas.md).

## Columns, translations or catalogs missing after an update

After uploading a new plugin version, missing fields, untranslated text or incomplete catalogs (receipt types,
additional taxes, withholdings) mean FacturaScripts was not rebuilt.

Go to **Admin → Plugins** and press **Rebuild**. See [installation](../instalacion.md).
