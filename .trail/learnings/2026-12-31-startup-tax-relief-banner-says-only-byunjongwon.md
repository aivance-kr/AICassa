---
title: "Startup tax relief banner says only that ledger filing avoids the estimated-filing exclusion, not that the relief requirements are met"
author: Byunjongwon
date: 2026-12-31
branch: feature/startup-tax-relief-notice
cost: { minutes: 6, tokens: 103708 }
id: l-a697d7a3
scope: repo
status: active
src: agent
touches:
  - app/Views/admin/reports/tax_forms.php
  - app/DTOs/BusinessData.php
  - app/Services/BusinessService.php
  - app/Controllers/Admin/BusinessController.php
  - app/Models/BusinessModel.php
  - app/Views/admin/businesses/form.php
  - tests/feature/AdminBusinessFlowTest.php
  - app/Services/TaxQaService.php
---

## Decided
- The banner does not say "filing with this ledger meets the requirements", as the issue first proposed. Ledger filing is only one condition, and businesses required to keep double-entry books do not satisfy it with a simplified ledger.
- The banner shows for every fiscal year, because people filing for 2026 need to start a ledger in January 2027.
- Opening date, startup relief and youth startup are optional records only. Nothing calculates from them until the regional rates are fixed by decree.

## Tried and ruled out
- Showing the banner only when the business is marked as eligible: existing businesses all start unmarked, so the people who need it would miss it.

## Watch out
- The regional split (zones 1 to 4) and the industry scope of the 15% rate were not fixed by decree as of 2026-12-31. Update the guide document when they are.
- The start of the estimated-filing exclusion (tax years from 2027-01-01) was checked against a PwC summary of the reform proposal and a tax commentary citing the law promulgated on 2026-12-22, not the article text itself.

In the code: app/Views/admin/reports/tax_forms.php, docs/창업중소기업_세액감면_안내.md, app/DTOs/BusinessData.php
