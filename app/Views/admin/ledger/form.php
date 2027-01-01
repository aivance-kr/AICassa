<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<?php
    $bid    = $business['id'];
    $isEdit = $entry !== null;
    $action = $isEdit
        ? "/admin/businesses/{$bid}/ledger/" . $entry['id']
        : "/admin/businesses/{$bid}/ledger";
    $val = static fn (string $k, mixed $d = '') => old($k) ?? ($entry[$k] ?? $d);
    $curType     = (string) $val('entry_type', 'expense');
    $curAccount  = (string) $val('account_id');
    $curEvidence = (string) $val('evidence_type', 'tax_invoice');
    $curPartner  = (string) $val('partner_id');
?>
<h1><?= $isEdit ? '거래 수정' : '거래 입력' ?> <span class="muted">— <?= esc($business['name']) ?></span></h1>

<form class="card" method="post" action="<?= $action ?>">
    <?= csrf_field() ?>
    <input type="hidden" id="receipt_path" name="receipt_path" value="<?= esc($val('receipt_path')) ?>">

    <fieldset style="border:1px solid #e5e7eb; border-radius:8px; padding:12px 16px; margin-bottom:16px;">
        <legend class="muted" style="padding:0 6px;">영수증·세금계산서 사진으로 자동입력</legend>
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <input type="file" id="receipt_file" accept="image/jpeg,image/png,image/webp">
            <button type="button" id="scanBtn" class="btn secondary">AI 판독</button>
            <span id="scanStatus" class="muted"></span>
        </div>
        <p class="muted" style="margin:8px 0 0;">사진을 올리고 <strong>AI 판독</strong>을 누르면 아래 항목이 자동으로 채워집니다. 내용을 사진과 대조·확인한 뒤 저장하세요.</p>
    </fieldset>

    <label>구분 <span style="color:#dc2626">*</span></label>
    <div style="display:flex; gap:16px;">
        <label class="checkbox" style="margin:0;">
            <input type="radio" name="entry_type" value="income" <?= $curType === 'income' ? 'checked' : '' ?>> 수입
        </label>
        <label class="checkbox" style="margin:0;">
            <input type="radio" name="entry_type" value="expense" <?= $curType === 'expense' ? 'checked' : '' ?>> 비용
        </label>
    </div>

    <label for="entry_date">일자 <span style="color:#dc2626">*</span></label>
    <input type="date" id="entry_date" name="entry_date" value="<?= esc($val('entry_date')) ?>" aria-describedby="entryDateHelp" required>
    <small id="entryDateHelp" class="muted" style="display:block; margin-top:4px;">세금계산서는 작성일이 아니라 <strong>공급일</strong>(공급 연월일)을 적으세요. 공급일이 따로 없으면 작성일을 적습니다.</small>

    <label for="account_id">계정과목</label>
    <select id="account_id" name="account_id"><!-- JS로 채움 --></select>
    <small id="accountSuggest" class="muted" style="display:block; margin-top:4px;"></small>

    <label for="description">거래내용 <span style="color:#dc2626">*</span></label>
    <input type="text" id="description" name="description" value="<?= esc($val('description')) ?>" required>

    <label for="partner_id">거래처</label>
    <select id="partner_id" name="partner_id">
        <option value="">선택 안 함</option>
        <?php foreach ($partners as $p): ?>
            <option value="<?= (int) $p['id'] ?>" <?= $curPartner === (string) $p['id'] ? 'selected' : '' ?>><?= esc($p['name']) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="supply_amount">공급가액 <span style="color:#dc2626">*</span></label>
    <input type="text" id="supply_amount" name="supply_amount" inputmode="numeric" value="<?= esc($val('supply_amount')) ?>" required>

    <!-- 도우미 입력에는 name 을 두지 않는다: 장부에는 공급가액(총액)만 저장된다. -->
    <fieldset id="withholdingHelper" hidden style="border:1px solid #e5e7eb; border-radius:8px; padding:12px 16px; margin-top:12px;">
        <legend class="muted" style="padding:0 6px;">프리랜서 원천징수 계산(선택)</legend>
        <p class="muted" style="margin:0 0 8px;">프리랜서 대가라면 공급가액에 <strong>원천징수 전 총액</strong>을 적으세요. 실제로 보낸 금액을 적으면 비용이 실제보다 적게 기록됩니다.</p>
        <label for="withholding_type">소득 구분</label>
        <select id="withholding_type">
            <?php foreach ($withholdingTypes as $type): ?>
                <option value="<?= $type->value ?>"><?= esc($type->label()) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="withholding_date">대가 지급일</label>
        <input type="date" id="withholding_date">
        <small class="muted" style="display:block; margin-top:4px;">세율은 일한 날이 아니라 대가를 지급한 날로 정해집니다.</small>
        <p id="withholdingResult" aria-live="polite" style="margin:12px 0 0;"></p>
        <p class="muted" style="margin:8px 0 0;">원천징수는 세금을 미리 떼는 절차입니다. 원천징수액이 줄어도 받는 분이 내는 최종 세금은 그대로입니다.</p>
    </fieldset>

    <label for="evidence_type">증빙유형(비고)</label>
    <select id="evidence_type" name="evidence_type">
        <?php foreach ($evidenceTypes as $ev): ?>
            <option value="<?= $ev->value ?>" <?= $curEvidence === $ev->value ? 'selected' : '' ?>><?= esc($ev->label()) ?></option>
        <?php endforeach; ?>
    </select>

    <p class="muted" style="margin-top:12px;">
        부가세(자동계산): <strong id="vatPreview">0</strong> 원
        <br>과세증빙(세금계산서·신용카드·현금영수증)만 공급가액의 10%가 부과됩니다.
    </p>

    <div class="actions">
        <button type="submit" class="btn"><?= $isEdit ? '수정' : '입력' ?></button>
        <a href="/admin/businesses/<?= $bid ?>/ledger" class="btn secondary">취소</a>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const ACCOUNTS = {
    income: <?= json_encode(array_map(static fn ($a) => ['id' => (int) $a['id'], 'name' => $a['name']], $incomeAccounts)) ?>,
    expense: <?= json_encode(array_map(static fn ($a) => ['id' => (int) $a['id'], 'name' => $a['name']], $expenseAccounts)) ?>,
};
// 면세 증빙: 계산서/간이영수증/기타
const EXEMPT = ['invoice', 'simple_receipt', 'other'];
const CUR_ACCOUNT = <?= json_encode($curAccount) ?>;

const accountSelect = document.getElementById('account_id');
function renderAccounts() {
    const type = document.querySelector('input[name=entry_type]:checked').value;
    const list = ACCOUNTS[type] || [];
    accountSelect.innerHTML = '<option value="">선택 안 함</option>'
        + list.map(a => `<option value="${a.id}" ${String(a.id) === CUR_ACCOUNT ? 'selected' : ''}>${a.name}</option>`).join('');
}
function updateVat() {
    const raw = (document.getElementById('supply_amount').value || '').replace(/[, ]/g, '');
    const amount = parseInt(raw, 10) || 0;
    const ev = document.getElementById('evidence_type').value;
    const vat = EXEMPT.includes(ev) ? 0 : Math.trunc(Math.abs(amount) / 10) * (amount < 0 ? -1 : 1);
    document.getElementById('vatPreview').textContent = vat.toLocaleString();
}
document.querySelectorAll('input[name=entry_type]').forEach(r => r.addEventListener('change', renderAccounts));
document.getElementById('supply_amount').addEventListener('input', updateVat);
document.getElementById('evidence_type').addEventListener('change', updateVat);
renderAccounts();
updateVat();

// ── 프리랜서 원천징수 계산 도우미(지급수수료 전용, 저장하지 않음) ──────
const WITHHOLDING_URL = '/admin/businesses/<?= (int) $bid ?>/ledger/withholding';
const WITHHOLDING_ACCOUNTS = <?= json_encode($withholdingAccountIds) ?>;
const withholdingHelper = document.getElementById('withholdingHelper');
const withholdingDate = document.getElementById('withholding_date');
const withholdingResult = document.getElementById('withholdingResult');
const entryDate = document.getElementById('entry_date');
let withholdingDateEdited = false;
let withholdingTimer = null;
let withholdingSeq = 0;

function updateWithholding() {
    clearTimeout(withholdingTimer);
    const seq = ++withholdingSeq; // 늦게 도착한 이전 응답은 버린다.
    withholdingHelper.hidden = !WITHHOLDING_ACCOUNTS.includes(Number(accountSelect.value));
    withholdingResult.textContent = '';
    if (withholdingHelper.hidden) {
        return;
    }
    // 지급일을 따로 고르지 않았으면 거래 일자를 따라간다.
    if (!withholdingDateEdited) {
        withholdingDate.value = entryDate.value;
    }
    const amount = document.getElementById('supply_amount').value.replace(/[, ]/g, '');
    if (!/^[1-9]\d*$/.test(amount) || !withholdingDate.value) {
        withholdingResult.textContent = '공급가액과 지급일을 입력하면 계산됩니다.';
        return;
    }
    withholdingTimer = setTimeout(async () => {
        let message;
        try {
            const query = new URLSearchParams({
                amount,
                payment_date: withholdingDate.value,
                income_type: document.getElementById('withholding_type').value,
            });
            const res = await fetch(`${WITHHOLDING_URL}?${query}`);
            const data = await res.json();
            message = res.ok
                ? `원천징수액 ${data.total_tax.toLocaleString()}원`
                    + ` (소득세 ${data.income_tax.toLocaleString()}원 + 지방소득세 ${data.local_income_tax.toLocaleString()}원)`
                    + ` · 실지급액 ${data.net_amount.toLocaleString()}원`
                    + (data.small_amount_not_collected ? ' · 소득세가 1,000원 미만이라 원천징수하지 않습니다.' : '')
                : data.error.message;
        } catch (e) {
            message = '원천징수액을 계산하지 못했습니다.';
        }
        if (seq === withholdingSeq) {
            withholdingResult.textContent = message;
        }
    }, 250);
}
accountSelect.addEventListener('change', updateWithholding);
document.querySelectorAll('input[name=entry_type]').forEach(r => r.addEventListener('change', updateWithholding));
document.getElementById('supply_amount').addEventListener('input', updateWithholding);
document.getElementById('withholding_type').addEventListener('change', updateWithholding);
entryDate.addEventListener('change', updateWithholding);
withholdingDate.addEventListener('change', () => {
    withholdingDateEdited = withholdingDate.value !== '';
    updateWithholding();
});
updateWithholding();

// ── 영수증 사진 AI 판독 → 폼 자동채움 ──────────────────────────────
const RECOGNIZE_URL = '/admin/businesses/<?= (int) $bid ?>/ledger/receipts/recognize';
const CSRF_INPUT = document.querySelector('input[name="<?= csrf_token() ?>"]');
const scanBtn = document.getElementById('scanBtn');
const scanStatus = document.getElementById('scanStatus');

function setStatus(msg, isError = false) {
    scanStatus.textContent = msg;
    scanStatus.style.color = isError ? '#dc2626' : '';
}

scanBtn.addEventListener('click', async () => {
    const file = document.getElementById('receipt_file').files[0];
    if (!file) {
        setStatus('먼저 사진 파일을 선택하세요.', true);
        return;
    }

    const body = new FormData();
    body.append('receipt', file);

    scanBtn.disabled = true;
    setStatus('판독 중…');

    try {
        const res = await fetch(RECOGNIZE_URL, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_INPUT.value },
            body,
        });
        const data = await res.json();

        // CSRF 토큰은 매 POST마다 재생성되므로 새 값으로 갱신(이후 저장 제출 실패 방지).
        if (data.csrf_hash) {
            CSRF_INPUT.value = data.csrf_hash;
        }
        if (!res.ok) {
            setStatus((data.error && data.error.message) || '판독에 실패했습니다.', true);
            return;
        }

        applyResult(data);
    } catch (e) {
        setStatus('판독 요청 중 오류가 발생했습니다.', true);
    } finally {
        scanBtn.disabled = false;
    }
});

function applyResult(data) {
    setStatus('판독 완료 — 내용을 사진과 대조·확인하세요.');

    // 구분 → 계정과목 목록 재구성이 선행돼야 account_id 선택이 유효
    const typeRadio = document.querySelector(`input[name=entry_type][value=${data.entry_type}]`);
    if (typeRadio) {
        typeRadio.checked = true;
    }
    renderAccounts();

    if (data.entry_date) {
        document.getElementById('entry_date').value = data.entry_date;
    }
    document.getElementById('description').value = data.description || '';
    document.getElementById('supply_amount').value = data.supply_amount || '';
    if (data.evidence_type) {
        document.getElementById('evidence_type').value = data.evidence_type;
    }
    document.getElementById('receipt_path').value = data.receipt_path || '';

    accountSelect.value = data.account_id ? String(data.account_id) : '';

    const partnerSelect = document.getElementById('partner_id');
    if (data.partner_id) {
        partnerSelect.value = String(data.partner_id);
    } else {
        partnerSelect.value = '';
        if (data.partner_name) {
            setStatus(`미등록 거래처: "${data.partner_name}" — 필요 시 직접 등록하세요.`, true);
        }
    }

    updateVat();
    updateWithholding();
}

// ── 거래내용 → 계정과목 자동추천(수기 입력) ──────────────────────────
const CLASSIFY_URL = '/admin/businesses/<?= (int) $bid ?>/ledger/classify-account';
const descInput = document.getElementById('description');
const partnerSelect = document.getElementById('partner_id');
const suggestHint = document.getElementById('accountSuggest');
const SOURCE_LABEL = { history: '과거 이력', ai: 'AI 추천' };

function partnerName() {
    const opt = partnerSelect.options[partnerSelect.selectedIndex];
    return opt && opt.value ? opt.text : '';
}

// 거래내용 입력을 마치면(포커스 아웃) 계정과목이 비어 있을 때만 자동추천한다.
descInput.addEventListener('blur', async () => {
    const description = descInput.value.trim();
    if (!description || accountSelect.value) {
        return; // 내용이 없거나 이미 계정과목을 골랐으면 건드리지 않는다.
    }

    const body = new FormData();
    body.append('entry_type', document.querySelector('input[name=entry_type]:checked').value);
    body.append('description', description);
    body.append('partner_name', partnerName());

    suggestHint.textContent = '계정과목 추천 중…';
    try {
        const res = await fetch(CLASSIFY_URL, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_INPUT.value },
            body,
        });
        const data = await res.json();
        if (data.csrf_hash) {
            CSRF_INPUT.value = data.csrf_hash; // 매 POST마다 재생성되는 토큰 갱신
        }
        if (!res.ok || !data.account_id) {
            suggestHint.textContent = '';
            return;
        }
        // 사용자가 그 사이 직접 골랐다면 덮어쓰지 않는다.
        if (!accountSelect.value) {
            accountSelect.value = String(data.account_id);
            updateWithholding();
        }
        const label = SOURCE_LABEL[data.source] || '추천';
        suggestHint.textContent = `${label}: "${data.account_name}" (확인 후 저장하세요)`;
    } catch (e) {
        suggestHint.textContent = '';
    }
});
</script>
<?= $this->endSection() ?>
