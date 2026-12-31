---
title: "Card sales VAT credit is an estimate on the amount including VAT, and the restaurant notice goes by industry code"
author: Byunjongwon
date: 2026-12-31
branch: feature/card-sales-vat-credit
cost: { minutes: 9, tokens: 136361 }
id: l-96b5c02d
scope: repo
status: active
src: agent
touches:
  - app/Controllers/Admin/ReportController.php
  - app/Services/SummaryService.php
  - app/Views/admin/reports/business_status.php
  - app/Enums/EvidenceType.php
  - app/Services/TaxDeadlineService.php
  - app/Config/Withholding.php
  - app/Services/VatCalculatorService.php
  - tests/feature/AdminReportFlowTest.php
---

## Decided
The estimate applies the rate to card and cash receipt income including VAT, because the credit is based on the issued amount, not the supply amount. It is labelled as assuming the business qualifies, since the business record has no taxpayer type or prior-year revenue. The return to 1.0% and a 5 million won cap in 2028 is written as its own dated rule.

## Tried and ruled out
Matching restaurants by the word "음식" in the industry name: it misses chicken shops and cafes and also matches a furniture maker for restaurants.

## Watch out
Bakeries are left out of the restaurant notice because they fall under a different deemed input rate; bars are left out because entertainment bars are excluded and the codes do not separate the rest cleanly. That grouping is our reading of the code list, not an official mapping.
The rates and end dates came from issue 99 and were not checked again against the law text. Years before the current rate or cap began also use the 1.3% / 10 million won rule.

In the code: app/Config/VatCredit.php (cardSalesRules, restaurantCodePrefixes 5521/5523, nonRestaurantCodes 552301), app/Services/VatCreditService.php.
