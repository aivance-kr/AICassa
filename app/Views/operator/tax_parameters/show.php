<?= $this->extend('operator/layout') ?>

<?= $this->section('content') ?>
<?php
    // 카테고리별 그룹핑(모델이 category, sort_order 순으로 정렬해 전달)
    $grouped = [];
    foreach ($params as $p) {
        $grouped[(string) $p['category']][] = $p;
    }
    $catLabel = static fn (string $c): string => (\App\Enums\TaxParameterCategory::tryFrom($c)?->label()) ?? $c;
?>
<div class="toolbar">
    <a href="/operator/tax-parameters" class="btn secondary">← 목록</a>
    <a href="/operator/tax-parameters/<?= (int) $year ?>/edit" class="btn"><?= esc($year) ?>년 값 수정</a>
</div>
<h1><?= esc($year) ?>년 세법 파라미터</h1>
<p class="page-desc">계산에 실제 적용되는 값입니다. 수정하려면 우측 상단 버튼을 사용하세요.</p>

<?php foreach ($grouped as $cat => $rows): ?>
    <h2 style="font-size:15px; margin:22px 0 8px;">
        <span class="cat"><?= esc($catLabel($cat)) ?></span>
    </h2>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:30%;">파라미터</th>
                <th style="width:35%;">값</th>
                <th>설명</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $p): ?>
                <?php $isJson = \App\Enums\TaxParameterType::from((string) $p['value_type'])->isComplex(); ?>
                <tr>
                    <td>
                        <strong><?= esc($p['label']) ?></strong><br>
                        <span class="muted"><code><?= esc($p['param_key']) ?></code></span>
                    </td>
                    <td>
                        <?php if ($isJson): ?>
                            <pre style="margin:0; white-space:pre-wrap; font-size:12px;"><?= esc(json_encode(json_decode((string) $p['param_value'], true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                        <?php else: ?>
                            <?= esc($p['param_value']) ?><?php if ($p['unit'] !== null && $p['unit'] !== ''): ?><span class="unit"><?= esc($p['unit']) ?></span><?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td class="muted"><?= esc($p['description'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endforeach; ?>

<?php
    $labels = array_column($params, 'label', 'param_key');
    // 저장은 UTC, 화면은 한국 시간
    $kst = static fn (string $utc): string => (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Asia/Seoul'))->format('Y-m-d H:i');
?>
<h2 style="font-size:15px; margin:28px 0 8px;">변경 이력</h2>
<?php if ($history === []): ?>
    <p class="muted">기록된 변경이 없습니다.</p>
<?php else: ?>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:16%;">일시</th>
                <th style="width:14%;">운영자</th>
                <th style="width:22%;">항목</th>
                <th>변경 전</th>
                <th>변경 후</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($history as $h): ?>
                <tr>
                    <td><?= esc($kst((string) $h['created_at'])) ?></td>
                    <td><?= esc($h['changed_by']) ?></td>
                    <?php if ($h['action'] === \App\Enums\TaxParameterChangeAction::CreateYear->value): ?>
                        <td>연도 추가</td>
                        <td class="muted">-</td>
                        <td><?= esc($h['new_value']) ?>년 값 복제</td>
                    <?php else: ?>
                        <td><?= esc($labels[$h['param_key']] ?? $h['param_key']) ?></td>
                        <td style="word-break:break-all;"><?= esc($h['old_value']) ?></td>
                        <td style="word-break:break-all;"><?= esc($h['new_value']) ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?= $this->endSection() ?>
