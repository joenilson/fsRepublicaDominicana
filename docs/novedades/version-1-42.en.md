# Version 1.42: modification code on notes

**Requirements:** FacturaScripts 2026 or later and PHP 8.2 or later. Tested on FacturaScripts 2026.95, PHP 8.2 and PostgreSQL.

This update fixes three things about the modification code of notes. What came before is in the
[version 1.41](version-1-41.md).

## What's new

**Electronic credit notes (34) keep their code.**
Before, saving a 34 note from the screen cleared its modification code and the selector did not appear.
Now the code 1, 2 or 3 is kept when saving and when saving again, for sales and purchases. The selector appears on the
invoice while the note is editable. See [credit and debit notes](../facturas/notas.en.md).

**A sales debit note 33 does not lose its data on the first save.**
If it was saved for the first time with the invoice to modify already chosen, the plugin treated it as a return and
cleared the modification code, the payment type, the movement type, the signing date and the security code. This bug was
already in 1.41.

**A disabled code stays visible on its document.**
The selector only offers active codes. A note that already has a disabled code shows it selected and keeps it when saved
again. See [modification codes](../referencia/codigos-modificacion.en.md).

## How the selectors behave

The modification code appears with types 33 and 34. The invoice to modify appears only with 33. When you change the type
by hand, each selector that becomes hidden is cleared, and the one that stays visible keeps its value. For example,
going from 33 to 34 keeps the code, and going from 34 to 04 hides and clears it.

## What to do when updating

1. Upload the ZIP of version 1.42 from **Administrator → Plugins**.
2. Click **Rebuild**.
3. Review the **34 credit notes** saved from the screen, for sales and purchases. If they were saved with 1.41, they may
   have lost the modification code. If it is empty and the note is still editable, choose the code and save the note.
4. Review the **sales debit notes 33** created with 1.41 or an earlier version. If they were saved for the first time with
   the invoice to modify already chosen, they may have lost the modification code, the payment type, the movement type,
   the signing date and the security code.

!!! warning
    The plugin does not recover that data on its own. Fill it in by hand from the receipt data and check with your
    accountant any notes that were already sent or registered.

## How it was verified

The `Test/main` tests passed with FacturaScripts 2026.95, PHP 8.2 and PostgreSQL. They cover the modification code of 33
and 34 notes, selector visibility and the first save of a sales debit note 33. In the browser, a 34 note kept its code
after saving and reloading, the code was kept when switching between 33 and 34, and a new 33 note saved the invoice to
modify and the code. For purchases, a 34 return kept its code. Not tested with MySQL, and the PDF was not reviewed.
