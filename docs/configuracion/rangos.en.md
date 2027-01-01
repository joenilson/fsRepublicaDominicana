# NCF ranges

The **NCF master** (*Accounting → Dominican Republic → NCF master*) stores the sequences authorized to you by the
DGII. The plugin takes the next number of the active range every time an invoice is saved.

![NCF master](../assets/img/ncf-rangos.png)

## Range fields

| Field | Description |
|-------|-------------|
| **Receipt type** | NCF type the range belongs to (see [catalog](../referencia/tipos-comprobante.md)). |
| **Series** | `B` for paper receipts and `E` for electronic ones (e-CF). |
| **Request / Authorization** | Numbers issued by the DGII when authorizing the sequence. |
| **Start / End sequence** | Limits of the authorized sequence. |
| **Current sequence** | Next number to use. Incremented by the plugin. |
| **Expiry date** | Validity of the sequence. Copied to the invoice as the NCF expiry date. |
| **Status** | Only active ranges are used when invoicing. |

## Generated NCF format

The NCF is built as **series + type + zero-padded sequence**:

| Series | Sequence length | Example |
|--------|-----------------|---------|
| `B` (paper) | 8 digits | `B0100000001` |
| `E` (electronic) | 10 digits | `E310000000001` |

## How the range is chosen

When saving an invoice without NCF, the plugin looks, for the invoice's company (the one of the warehouse chosen on the invoice) and receipt type, for an **active**
range whose current sequence does not exceed the end sequence. If none is found it shows the error
*no NCF range for the type* and the invoice is not saved.

!!! tip "Do not run out of sequence"
    Load the next authorization before the current range is exhausted. With an exhausted range and no other active
    one, invoices of that type cannot be issued.

The current sequence may reach the end of the range: the last number (equal to the *end sequence*) can still be used.
After that the range is exhausted and another one must be loaded.

## Several companies in one installation

Each company uses only its own ranges. The company of an invoice comes from the warehouse chosen on it, and the
plugin looks for the range in that company. A range of another company is not used, even if it has the same receipt
type and the same series.

That is why two companies can have the same NCF number. What cannot repeat is the NCF within one company: two sales
invoices of that company cannot have the same number.

### Loading the range of another company

A new range is saved in the company of the user who creates it. The NCF master has no company field: neither the
list nor the range form shows which company each range belongs to. If the user has no assigned company, the range
goes to the default company.

To load the range of another company, sign in with a user assigned to that company and create the range from there.

### When updating the plugin

Versions before 1.41 took the range of the default company, not the one of the invoice's company. With 1.41:

- A company without its own ranges cannot invoice a receipt type until it loads its ranges.
- Invoices that already received numbers from another company are not corrected automatically. Review them with your
  accountant.
- If a range's current sequence points to a number already used by a sales invoice of that company, the sale is not
  saved. Adjust the sequence so it points to the next free number.

## Receipt types generated on purchases

On **supplier** invoices the NCF is typed by whoever records the invoice, except for receipts your own company issues
(**11**, **13**, **41** and **43**): for those the plugin takes the number from your ranges.
