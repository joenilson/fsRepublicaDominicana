# Version 1.40: posting ITBIS and ISR withholdings to accounting

**Requirements:** FacturaScripts 2026 or later and PHP 8.2 or later. Tested on FacturaScripts 2026.8.

This update covers versions 1.39 and 1.40, both about the accounting entries of invoices with a withholding.
Amounts, the 606 and 607 reports and the PDF do not change.

## What's new

**1.39: invoices with an ITBIS withholding can now be posted to accounting.**
Sales and purchase invoices with an ITBIS withholding (`RETEN30` and `RETEN100`) were saved with the right amounts
but **did not create the accounting entry**. FacturaScripts showed *No se ha encontrado la retención del 5.4% en
Contabilidad → Retenciones* (or 18 %) and deleted the entry. The entry is now created.

**1.40: ISR withholdings get their subaccounts automatically.**
When the plugin is installed or updated, the `RETISR1` to `RETISR9` withholdings that have no subaccount get the
sales subaccount `01040001` and the purchase subaccount `02010609`, as long as those subaccounts exist in your chart
of accounts. If a withholding already has another subaccount, it is not changed.

**Documentation:** new [common errors](../referencia/errores-comunes.md) page with these cases and other frequent
messages.

## Why some setup is needed

For an invoice with a withholding to create its entry, **every withholding needs a sales subaccount and a purchase
subaccount**. Without them FacturaScripts shows *Subcuenta de retenciones no encontrada* and the invoice is left
without an entry. The Dominican Republic chart of accounts that FacturaScripts installs does not include those
subaccounts, so they have to be created.

## Step 1: create the accounts in the fiscal year's chart of accounts

In **Accounting → Accounts**:

| Type | Code | Description | Under |
|------|------|-------------|-------|
| Account | `010804` | Impuestos retenidos por terceros (taxes withheld by third parties) | `0108` Otros Activos |
| Subaccount | `01080401` | ITBIS retenido por clientes (ITBIS withheld by customers) | `010804` |
| Subaccount | `01040001` | ISR retenido por clientes (ISR withheld by customers) | `0104` Anticipo impuesto sobre la renta |
| Subaccount | `02010608` | Retención ITBIS a terceros por pagar (ITBIS withheld, payable) | `020106` Retenciones y acumulaciones por pagar |
| Subaccount | `02010609` | Retención ISR a terceros por pagar (ISR withheld, payable) | `020106` Retenciones y acumulaciones por pagar |

- The **sales** ones (`01080401` and `01040001`) are **assets**: what the customer withholds from you is a balance in
  your favor with the DGII, offset in the IT-1 and IR-2.
- The **purchase** ones (`02010608` and `02010609`) are **liabilities**: what you withhold from the supplier must be
  paid to the DGII (IT-1 and IR-17).

!!! tip "Option for ITBIS withheld on purchases"
    The chart already has the subaccount `02010602` "ITBIS" under `020106`. If you prefer to use it, do not create
    `02010608` and set it as the purchase subaccount of `RETEN30` and `RETEN100` in step 3. Use one or the other,
    not both, so all withheld ITBIS ends up in the same subaccount.

The codes match the Dominican Republic chart of accounts that FacturaScripts installs, with 8-digit subaccounts. If
your chart is different or your subaccounts have another length, use the equivalent codes and assign the
subaccounts by hand to every withholding in step 3.

## Step 2: update the plugin

1. Upload the version 1.40 ZIP in **Admin → Plugins**.
2. Press **Rebuild**.

When rebuilding, `RETISR1` to `RETISR9` get `01040001` and `02010609`. If you created the subaccounts after
updating, press **Rebuild** again. See [installation](../instalacion.md).

## Step 3: check the withholdings

In **Accounting → Withholdings** it should look like this:

| Withholding | Sales subaccount | Purchase subaccount | Who sets it? |
|-------------|------------------|---------------------|--------------|
| `RETEN30` | `01080401` | `02010608` (or `02010602`) | **You, by hand** |
| `RETEN100` | `01080401` | `02010608` (or `02010602`) | **You, by hand** |
| `RETISR1` to `RETISR9` | `01040001` | `02010609` | The plugin, on rebuild |

If you created your own withholdings, assign them the right subaccounts depending on whether they are ITBIS or ISR.
See [withholdings](../configuracion/retenciones.md).

## Step 4: every new fiscal year

When you open a new fiscal year, check that these subaccounts exist in it too.

## Invoices left without an entry

Invoices with a withholding saved before this setup can be posted again from the invoice itself, after following
the steps above.

!!! warning
    Do not create a 5.4 % withholding to get rid of the old message: update the plugin and save the invoice again.

## If you use the IRPF / IRPFPR special accounts

If your chart has accounts marked with the special accounts `IRPF` (sales) and `IRPFPR` (purchases) and you do not
create the subaccounts from step 1, nothing changes: the plugin does not assign subaccounts that do not exist, and
the withholdings keep using those special accounts. Keep in mind that withheld ITBIS and withheld ISR are then mixed
in the same account.

---

Details on the messages and how FacturaScripts finds the subaccount:
[the invoice with a withholding is saved but not posted to accounting](../referencia/errores-comunes.md#the-invoice-with-a-withholding-is-saved-but-not-posted-to-accounting).

Check the location of the accounts in your chart of accounts with your accountant.
