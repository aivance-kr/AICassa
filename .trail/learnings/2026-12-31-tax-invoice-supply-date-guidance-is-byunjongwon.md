---
title: "Tax invoice supply-date guidance is always shown, not switched on by the 2027-07-01 effective date"
author: Byunjongwon
date: 2026-12-31
branch: feature/tax-invoice-supply-date
cost: { minutes: 1, tokens: 3507 }
id: l-68de7c06
scope: repo
status: active
src: agent
touches:
  - app/Views/admin/ledger/form.php
  - app/Services/ReceiptOcrService.php
---

## Decided
- The ledger form always tells people to enter the supply date for tax invoices, and to use the issue date when no separate supply date is printed. The fallback keeps the text correct for invoices issued before 2027-07-01, so no date branch is needed.
- The receipt reader follows the same rule, so the form and the reader cannot disagree.

## Tried and ruled out
- Switching the wording by effective date: people enter old invoices late, so a switch based on the day of entry shows the wrong text for them.

## Watch out
- The legal basis (VAT Act articles 32, 34 and 54) came from issue 101, not from reading the article text.
- The test covers only the prompt wording, not reading accuracy on a real invoice that shows both dates.

In the code: app/Views/admin/ledger/form.php (entryDateHelp), app/Services/ReceiptOcrService.php (buildPrompt)
