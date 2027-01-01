---
title: "Monthly wage statement deadlines follow the payment year, and new form versions do not mean the form changed"
author: Byunjongwon
date: 2026-12-31
branch: feature/tax-form-2026-deadlines
cost: { minutes: 7, tokens: 148140 }
id: l-be07cd20
scope: repo
status: active
src: agent
touches:
  - app/Config/TaxForm.php
  - app/Views/admin/reports/tax_forms.php
  - app/Services/TaxFormService.php
  - app/Controllers/Admin/ReportController.php
  - app/Services/SummaryService.php
  - app/Views/admin/reports/business_status.php
  - app/Services/WithholdingCalculatorService.php
  - app/Config/Withholding.php
---

## Decided
- Deadline notices follow the year wages are paid, so their boundary years live apart from the fiscal-year form versions.
- Nothing is shown for payments before 2027: those are still filed twice a year, so a monthly deadline would be wrong.
- In 2028 the penalty grace is worded as applying only to businesses that pay withholding tax half-yearly. From 2029 there is none.
- The date shown is the statutory month end. The screen says in words that weekends and holidays push it to the next day, because the app has no holiday data (January 2027 pay is really due 2 March 2027).

## Tried and ruled out
- Waiting for a revised 2026 form before naming the version: no 2026 revision was found. The latest official form file found is dated 2023-03-20, now numbered 별지 제74호서식, not 제82호. The version strings only identify the year.

## Watch out
- Recheck the official form before the May 2027 filing season.
- The grace period and the 75% late-filing reduction rest on the issue, press and secondary sources; the article texts were not read directly. The tax service page does confirm monthly filing from January 2027 pay.

In the code: app/Config/TaxDeadline.php, app/Services/TaxDeadlineService.php, app/Config/TaxForm.php, SummaryService wage_months
