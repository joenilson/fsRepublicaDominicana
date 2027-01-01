# Version 1.41: NCF ranges by company and own-issue purchases

**Requirements:** FacturaScripts 2026 or later and PHP 8.2 or later. Tested on FacturaScripts 2026.95, PHP 8.2 and PostgreSQL.

This update fixes two things in the NCF. Sales and purchase invoices no longer take the range of the default
company, but the range of their own company. And own-issue purchases keep their number when they are saved again.
What came before is in [version 1.40](version-1-40.md).

## What's new

**The range comes from the invoice's company.**
An invoice's company is the one of the warehouse chosen in it. Before, the plugin took the range of the default
company, even when the invoice belonged to another company in the installation. Now each company uses only its own
ranges. A company with no ranges of its own cannot invoice a document type until it loads its ranges.

**Own-issue purchases do not use another number when saved again.**
Documents 11, 13, 41 and 43 take their number from the company's range. Before, each save used another number, even
with a single company. Now:

- A new invoice takes the next number of the range.
- When saved again with the same type, it keeps its number and its expiry date.
- When changed to another of these types, it takes the next number of the range for the new type. The previous
  number is not reused.

See [purchase invoices](../facturas/compras.en.md#receipts-issued-by-your-company).

## What to do when updating

1. Upload the version 1.41 ZIP from **Administrator → Plugins**.
2. Click **Rebuild**.
3. Load the NCF ranges of **each company** before invoicing. Do it with a user assigned to that company, because a new
   range is saved to the company of the user who creates it. See
   [NCF ranges](../configuracion/rangos.en.md#several-companies-in-one-installation).
4. Review with your accountant what was already numbered before this version:
   - Invoices that received numbers from the ranges of **another company**. The plugin does not correct them on its own.
   - The **numbers skipped in own-issue purchases**, because each save used one. The plugin does not recover or
     reassign them either.
5. If the payment types catalog was left empty by an earlier version, click **Restore original data** again.

!!! warning
    The update does not change numbers already assigned. If a sale does not save after loading the ranges, another
    invoice of the same company already uses its number: adjust the range's counter. See
    [common errors](../referencia/errores-comunes.en.md#the-sale-is-not-saved-because-the-ncf-already-exists).

## Other improvements

- **Restore original data** for payment types now works. Before, it could leave the catalog empty.
- The four catalogs no longer end up half-done if the restore fails.
- Security improvements.

## How it was verified

The `Test/main` tests passed with FacturaScripts 2026.95, PHP 8.2 and PostgreSQL. They cover several companies in one
installation, with B and E series, and the number of own-issue purchases when saved again. The restore-original-data
tests also passed. Not tested with MySQL.

---

Full changes in the [version 1.41 changelog](https://github.com/joenilson/fsRepublicaDominicana/blob/master/CHANGELOG-1.41.md).
