# UltraDev Blocklist for OpenMage

> Silent CPF/CNPJ and e-mail blocking at checkout for **OpenMage 20.x**, executed **before** any payment is processed.

![OpenMage](https://img.shields.io/badge/OpenMage-20.x-blue)
![PHP](https://img.shields.io/badge/PHP-%3E%3D8.1-777bb4)
![License](https://img.shields.io/badge/license-MIT-green)
![Version](https://img.shields.io/badge/version-1.0.0-orange)

---

## Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Directory Structure](#directory-structure)
- [Configuration](#configuration)
- [Usage](#usage)
- [How It Works](#how-it-works)
- [Privacy & Security](#privacy--security)
- [Logging](#logging)
- [Customizing Checkout Steps](#customizing-checkout-steps)
- [Uninstalling](#uninstalling)
- [Limitations & Notes](#limitations--notes)
- [License](#license)

---

## Overview

**UltraDev Blocklist** lets store admins maintain a list of customers (identified by **CPF/CNPJ** or **e-mail**) who must not be able to complete a purchase. When a blocked customer reaches checkout, the request is stopped **before any payment method is processed**, and a generic message is shown, one that does not reveal the reason for the block.

It is designed for Brazilian stores and is useful for fraud prevention, chargeback abusers, and repeat bad actors.

## Features

- 🚫 **Blocks by CPF/CNPJ and e-mail** (type `doc` and `email`)
- ⏱️ **Runs before payment**: works with any payment method
- 🛡️ **Two layers of protection**:
  1. Checkout steps (`saveBilling`, `savePayment`, `saveOrder`) are blocked as soon as the data appears
  2. A safety net on `sales_order_place_before` catches anything that slips through
- 🔐 **No plain-text storage**: values are stored only as an **HMAC-SHA256 hash** plus a **masked version** for admin recognition
- 🧾 **Admin grid** with hit counter, last-hit date, reason, and the admin user who created the entry
- 📥 **Bulk add**: paste one value per line
- 🧠 **Smart extraction**: scans POST data, quote, logged-in customer, billing address, and payment `additional_information` for fields like `taxvat`, `cpf`, `cnpj`, `vat_id`, `email`, etc.
- 🪵 **Optional log** with masked CPF and e-mail
- 🔌 **Extensible**: guard custom one-step checkouts by adding extra actions in the config
- ✅ **Fail-open design**: if anything breaks inside the module, the request goes through normally, so it never takes your checkout down
- 🔒 **ACL support** to control which admin roles can manage the list

## Requirements

| Requirement | Version |
|---|---|
| OpenMage | 20.x |
| PHP | >= 8.1 |
| Modules | `Mage_Sales`, `Mage_Checkout`, `Mage_Adminhtml` |

## Installation

### Option 1: Composer

The package is `ultradev/blocklist-openmage`. Add your repository (or use Packagist if published) and require it:

```bash
composer config repositories.ultradev-blocklist vcs https://github.com/<your-org>/ultradev-blocklist.git
composer require ultradev/blocklist-openmage
```

> The module uses [`magento-hackathon/magento-composer-installer`](https://github.com/magento-hackathon/magento-composer-installer) with the `copy` deploy strategy, so files are copied into your OpenMage root automatically.

### Option 2: modman

```bash
modman init
modman clone https://github.com/<your-org>/ultradev-blocklist.git
```

The included `modman` file maps:

```
app/code/community/UltraDev/Blocklist   app/code/community/UltraDev/Blocklist
app/etc/modules/UltraDev_Blocklist.xml  app/etc/modules/UltraDev_Blocklist.xml
```

### Option 3: Manual

Copy the folders into your OpenMage root, keeping the same paths:

```bash
cp -r app/code/community/UltraDev   /path/to/openmage/app/code/community/
cp    app/etc/modules/UltraDev_Blocklist.xml /path/to/openmage/app/etc/modules/
```

### After installing

1. Clear the cache:
   ```bash
   php vendor/bin/n98-magerun.phar cache:flush
   # or: System > Cache Management > Flush Magento Cache
   ```
2. Load any admin page: the setup script (`install-1.0.0.php`) runs automatically and creates the `ultradev_blocklist` table.
3. Log out and back into the admin so the new ACL resource is loaded.

## Directory Structure

```
.
├── composer.json
├── modman
└── app
    ├── etc
    │   └── modules
    │       └── UltraDev_Blocklist.xml
    └── code
        └── community
            └── UltraDev
                └── Blocklist
                    ├── Block
                    │   └── Adminhtml
                    │       ├── Blocklist.php
                    │       └── Blocklist
                    │           ├── Edit.php
                    │           ├── Grid.php
                    │           └── Edit
                    │               └── Form.php
                    ├── controllers
                    │   └── Adminhtml
                    │       └── Ultradev
                    │           └── BlocklistController.php
                    ├── etc
                    │   ├── adminhtml.xml
                    │   ├── config.xml
                    │   └── system.xml
                    ├── Helper
                    │   └── Data.php
                    ├── Model
                    │   ├── Entry.php
                    │   ├── Observer.php
                    │   └── Resource
                    │       ├── Entry.php
                    │       └── Entry
                    │           └── Collection.php
                    └── sql
                        └── ultradev_blocklist_setup
                            └── install-1.0.0.php
```

## Configuration

Go to **System > Configuration > Customers > UltraDev Bloqueio de Clientes** *(default scope only)*.

| Setting | Default | Description |
|---|---|---|
| **Ativar bloqueio** (Enable) | `Yes` | Master switch for the module. |
| **Gravar log das tentativas barradas** (Log blocked attempts) | `Yes` | Writes to `var/log/ultradev_blocklist.log` with masked CPF and e-mail. |
| **Mensagem exibida ao cliente** (Customer message) | *"Não foi possível finalizar o pedido com os dados informados. Tente outro meio de pagamento ou fale com o nosso suporte."* | Message shown on block. Use generic text that doesn't reveal the reason. |
| **Etapas extras do checkout** (Extra checkout steps) | *(empty)* | One action per line, in `route_controller_action` lowercase format. See [Customizing Checkout Steps](#customizing-checkout-steps). |

> **Note:** The admin interface is in Brazilian Portuguese.

## Usage

### Managing the blocklist

Go to **Customers > Bloqueio de Clientes**.

- **Add entries:** click *New*, choose the type (**CPF / CNPJ** or **E-mail**), paste one value per line, and optionally add a reason (up to 255 characters). Invalid and duplicate values are skipped, and a summary is shown after saving.
- **Review entries:** the grid shows type, masked value, reason, hits, last hit, creator, and creation date.
- **Remove entries:** use the action link on any row.

### Accepted formats

| Type | Accepted input | Normalized as |
|---|---|---|
| CPF / CNPJ | `123.456.789-09`, `12345678909`, `12.345.678/0001-90` | Digits only (must have 11 or 14 digits) |
| E-mail | `Someone@Example.com` | Lowercase (must be a valid e-mail) |

Formatting doesn't matter: `123.456.789-09` and `12345678909` match the same entry.

## How It Works

```
Customer ─► Checkout step ─► controller_action_predispatch ─► Blocklist match?
                                                                   │
                                   ┌───────────── yes ─────────────┤
                                   ▼                               ▼ no
                      Request stopped (AJAX JSON error     Request continues
                      or redirect to cart + message)               │
                                                                   ▼
                                                      Order placement begins
                                                                   │
                                                  sales_order_place_before
                                                                   │
                                                          Blocklist match?
                                                       yes ──► Exception thrown
                                                       no  ──► Payment processed
```

1. **`controller_action_predispatch`** (frontend): for guarded checkout actions, the module collects every CPF/CNPJ and e-mail it can find (quote, billing address, logged-in customer, POST body) and checks them against the table in a **single query**.
2. **`sales_order_place_before`**: a safety net that runs right before `Mage_Sales_Model_Order::place()` calls the payment method, covering any payment method and any custom flow that bypasses step 1.
3. On a match, the hit counter is incremented, the attempt is logged (if enabled), and the customer sees the configured message.
   - **AJAX requests** receive a JSON error in the same format the default checkout expects.
   - **Regular requests** are redirected to the cart with an error message.

### Fields scanned

| Type | Field names (case-insensitive) |
|---|---|
| CPF/CNPJ | `taxvat`, `customer_taxvat`, `vat_id`, `cpf`, `cnpj`, `cpf_cnpj`, `document`, `doc_number`, `mp_doc_number` |
| E-mail | `email`, `customer_email` |

Only fields with these names are read. Other data (such as card details) is never touched.

## Privacy & Security

- **No plain-text values** are stored. The table keeps only:
  - `value_hash`: HMAC-SHA256 of `type|normalized_value`, keyed with your store's encryption key (`global/crypt/key` from `app/etc/local.xml`)
  - `value_mask`: e.g. `123******09` or `jo***@example.com`, for admin recognition only
- Logs always use masked values.
- IP addresses are logged **for reference only**. They are **never** used to block anyone.
- Admin actions are protected by the ACL resource `customer/ultradev_blocklist`.

> ⚠️ **Important:** The hashes depend on your store's **encryption key**. If you change `global/crypt/key`, existing entries will stop matching and the list will need to be rebuilt. Keep a backup of the original values somewhere safe.

## Logging

When enabled, blocked attempts are written to:

```
var/log/ultradev_blocklist.log
```

Example:

```
Bloqueado em checkout_onepage_saveOrder: tipo=doc item=123******09 ip=203.0.113.10 email=jo***@example.com
```

Errors while querying the blocklist are also logged (and the request is let through).

## Customizing Checkout Steps

By default, the following actions are guarded:

```
checkout_onepage_savebilling
checkout_onepage_savepayment
checkout_onepage_saveorder
```

If you use a custom or one-step checkout, add its actions in **Etapas extras do checkout**, one per line, in lowercase `route_controller_action` format:

```
onestepcheckout_ajax_saveorder
mycheckout_index_placeorder
```

Even without this, the `sales_order_place_before` safety net still blocks the order. The extra actions just stop it earlier.

## Uninstalling

1. Remove the module files (or `composer remove ultradev/blocklist-openmage`).
2. Optionally drop the table and clean the setup entry:
   ```sql
   DROP TABLE IF EXISTS ultradev_blocklist;
   DELETE FROM core_resource WHERE code = 'ultradev_blocklist_setup';
   DELETE FROM core_config_data WHERE path LIKE 'ultradev_blocklist/%';
   ```
3. Flush the cache.

## Limitations & Notes

- Blocking is based on **CPF/CNPJ and e-mail only**: IP, address, and device fingerprinting are not used.
- The module hooks into the **frontend** only; orders created from the admin panel are not checked.
- Config values are available in **default scope** only (no per-website/store overrides).
- Third-party checkouts that use non-standard field names for the document number may need those names added to `DOC_KEYS` in `Helper/Data.php`.

## License

Released under the [MIT License](LICENSE).

---

Made with ☕ by [UltraDev](https://ultradev.com.br) · [contato@ultradev.com.br](mailto:contato@ultradev.com.br)
