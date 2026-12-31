---
title: "Freelancer withholding rates follow the payment date, and small amounts are still withheld"
author: Byunjongwon
date: 2026-12-31
branch: feature/withholding-calculator
cost: { minutes: 13, tokens: 188179 }
id: l-125ebe17
scope: repo
status: active
src: agent
touches:
  - app/Config/Routes.php
  - app/Controllers/Admin/LedgerController.php
  - app/Controllers/Admin/WithholdingController.php
  - app/Views/admin/ledger/form.php
  - tests/feature/AdminLedgerFlowTest.php
  - app/Config/Services.php
  - app/Config/Withholding.php
  - app/DTOs/WithholdingResult.php
  - app/Enums/WithholdingIncomeType.php
  - app/Services/WithholdingCalculatorService.php
---

## Decided
- The rate follows the day the fee is paid, so it lives apart from the fiscal-year tax rules. Mixing them would apply the wrong rate to work done in 2026 and paid in 2027.
- Income tax drops amounts below 10 won first; local tax is 10% of that truncated figure, then truncated again. Basis: 국고금 관리법 47조, 지방세법 103조의13, 지방회계법 55조.
- The form asks the server for the result instead of repeating the rates in the browser, so the boundary date exists once.
- The helper only calculates. The ledger stores the gross amount.

## Tried and ruled out
- Citing the official form as the sole basis for truncation: the wording appears on other forms in the 별지 제23호서식 family, not on the one for resident business income.

## Watch out
- As of 2026-12-31 the amended text of 소득세법 129조 was not read directly (the law site returned no article text). The 2% rate rests on the issue and press reports.
- Taxes under 1,000 won are not zeroed. 소득세법 86조 excludes some business income from that exemption by decree; whether freelance services are on that list was not confirmed.

In the code: app/Config/Withholding.php, app/Services/WithholdingCalculatorService.php, GET ledger/withholding
