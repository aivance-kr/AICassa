---
title: "Tax parameter changes are kept as history, and the not-a-tax-agent notice is one shared sentence"
author: Byunjongwon
date: 2026-12-31
branch: feature/tax-guidance-notice
cost: { minutes: 7, tokens: 89988 }
id: l-b18a29bc
scope: repo
status: active
src: agent
touches:
  - app/Config/TaxForm.php
  - app/Services/TaxParameterService.php
  - app/Controllers/Operator/TaxParameterController.php
  - app/Services/TaxQaService.php
  - app/Views/home.php
  - app/Views/operator/tax_parameters/show.php
  - tests/feature/TaxParameterServiceTest.php
  - app/Controllers/Admin/ReportController.php
  - app/Views/admin/reports/tax_forms_print.php
---

## Decided
- The notice that this service is not tax representation and does not fix the tax due comes from one shared sentence, so screens, prints and Excel cannot drift apart.
- Forms show the base year of the tax rules actually used in the calculation, which can be older than the tax year.
- Only values that really changed are recorded. The edit form sends JSON back re-indented, so comparing raw text would log changes nobody made.
- Adding a year is one history entry naming the year it was copied from, not one entry per parameter.

## Tried and ruled out
- Linking history to a user record: operators sign in with server credentials and have no account row, so the operator id is stored as text.

## Watch out
- Changes made by the seeder or directly in the database are not recorded.
- There is no terms-of-service page in this project, so the notice is not in any terms yet.

In the code: app/Config/TaxForm.php, app/Services/TaxParameterService.php, app/Models/TaxParameterChangeModel.php
