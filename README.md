# BUDGETANALYSE FOR [DOLIBARR ERP & CRM](https://www.dolibarr.org)

Follow the consumption of budgets in Dolibarr: define budget analysis axes (a budget amount over a period),
then allocate all or part of your invoices, orders, proposals and expense reports to them.
Each axis shows at a glance how much is allocated, how much remains and whether the budget is exceeded.

## Features

### Budget analysis axes

An axis is a budget to follow, for example "Vehicles 2026" or "Wood purchases".
It has:

- a reference, generated automatically (`BA000001`, `BA000002`, ...),
- a label and a description,
- a budget amount, **including tax (TTC)**,
- an optional period (start date and end date),
- a status (enabled or disabled).

The list of axes shows, for each axis, the budget, the amount already allocated, the remaining amount and a
completion gauge. The gauge turns orange from 80% and red from 100%, and an over-allocated axis is flagged
"Over-allocated". The list follows the standard Dolibarr lists: search filters, sorting (also on the
allocated amount), choice of columns, totals and mass deletion.

![List of budget analysis axes](img/exemple_list.png?raw=true "List of budget analysis axes")

The card of an axis shows the same figures, and its "Allocations" tab lists every object allocated to it.

### Allocations on Dolibarr objects

The module adds a "Budget analysis" tab on the card of:

| Object | Date used to choose the axes |
|---|---|
| Customer invoice | Invoice date |
| Supplier invoice | Invoice date |
| Customer order | Order date |
| Supplier order | Order date |
| Commercial proposal | Proposal date |
| Expense report | Start date of the expense report |

The tab shows the totals of the object (excluding and including tax), the amount already allocated and the
amount not allocated yet, the existing allocations, and a form to add a new one: choose an axis, enter an
amount including tax and an optional note.

![Allocation of a supplier order](img/exemple_affectation.png?raw=true "Allocation of a supplier order")

One object can be split over several axes, and one axis receives allocations from many objects.

### Business rules

- Only **enabled** axes whose **period includes the date of the object** are offered.
- The total allocated on an object cannot exceed its **total including tax**.
- Allocating more than the remaining budget of an axis is allowed, but a warning is displayed and the axis
  then appears as over-allocated.
- The budget amount of an axis cannot be negative, and its end date cannot be before its start date.
- An axis that still has allocations cannot be deleted: delete its allocations first.
- When an invoice, order, proposal or expense report is deleted, its allocations are deleted with it, so the
  amounts allocated on the axes stay right.
- The tab of an object is only reachable by users who are allowed to read this object.

### Permissions

| Permission | Allows to |
|---|---|
| Read budget analysis axes | See the menu, the list and the cards of the axes |
| Create/Update budget analysis axes | Create and modify axes |
| Delete budget analysis axes | Delete axes |
| Read budget allocations | See the "Budget analysis" tab on the objects |
| Create/Delete budget allocations | Add and remove allocations |

The menus of the module are for internal users only.

## Translations

The module is available in English (`langs/en_US`) and French (`langs/fr_FR`).
Translations can be completed manually by editing the files in the `langs` directory of the module.
All the translation files must contain the same keys as `langs/en_US/budgetanalyse.lang` (this is checked by
the pre-commit hooks, see below).

## Installation

Prerequisites:

- Dolibarr ERP & CRM 25 or higher. You can download it from [dolibarr.org](https://www.dolibarr.org).
- PHP 8.4 or higher.

### From the ZIP file and GUI interface

If the module is a ready-to-deploy zip file, so with a name `module_budgetanalyse-version.zip` (e.g., when
downloading it from a marketplace like [Dolistore](https://www.dolistore.com)), go to menu
`Home> Setup> Modules> Deploy external module` and upload the zip file.

### From a GIT repository

Clone the repository into the `custom` directory of Dolibarr (`$dolibarr_main_document_root_alt`):

```shell
cd ..../htdocs/custom
git clone <url of the repository> budgetanalyse
```

### Final steps

Using your browser:

- Log into Dolibarr as a super-administrator
- Go to "Setup" > "Modules"
- Find the module "Budget Analysis" and enable it
- Give the permissions of the module to your users or groups

The module has no setup page to fill: once enabled, use the new top menu "Budget Analysis" to create your
first axes, then the "Budget analysis" tab of your objects to allocate them.

## Development

The module follows the structure of the Dolibarr module builder and the rules described in
[AGENTS.md](AGENTS.md).

Pre-commit hooks, inspired by the ones of Dolibarr, check the code before each commit: PHP syntax and coding
standard (phpcs/phpcbf with the Dolibarr ruleset in `dev/setup/codesniffer`), spelling (codespell), SQL files
(sqlfluff), YAML files, secrets (gitleaks) and the consistency of the translation files.

```shell
pre-commit install      # once
pre-commit run -a       # run all the checks on all the files
```

`phpcs` and `phpcbf` must be in your `PATH` (for example `~/.config/composer/vendor/bin` when installed with
Composer).

## Licenses

### Main code

GPLv3 or (at your option) any later version. See file COPYING for more information.

### Documentation

All texts and readme's are licensed under [GFDL](https://www.gnu.org/licenses/fdl-1.3.en.html).
