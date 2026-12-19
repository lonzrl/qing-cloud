<?php
/**
 * 兑换码生成结果（明文仅展示一次）
 * @var array|null $result
 */
?>
<div class="card">
    <div class="card-head">
        <h3>兑换码生成结果</h3>
        <div class="head-actions">
            <a class="btn btn-sm btn-ghost" href="<?= url('admin/redeem/list') ?>">返回兑换码列表</a>
        </div>
    </div>

    <?php if (!$result): ?>
        <div class="empty-line">没有待展示的生成结果。明文兑换码只在生成后展示一次，请重新生成并立即保存。</div>
    <?php else: ?>
        <div class="flash flash-warning" style="margin:0 22px 16px;">
            以下兑换码<b>仅本次展示</b>，刷新页面后将无法再次查看。请立即复制并妥善保存。
        </div>

        <div class="stat-row">
            <div class="stat-box"><span>批次号</span><b class="mono"><?= e($result['batch_no']) ?></b></div>
            <div class="stat-box"><span>面额</span><b class="c-price">¥<?= money($result['amount']) ?></b></div>
            <div class="stat-box"><span>数量</span><b><?= count($result['codes']) ?></b></div>
            <div class="stat-box"><span>有效期</span><b><?= $result['ttl_days'] ? (int)$result['ttl_days'] . ' 天' : '永久' ?></b></div>
        </div>

        <div style="padding:0 22px 18px;">
            <textarea id="codeBox" rows="14" readonly style="width:100%;font-family:monospace;"><?= e(implode("\n", $result['codes'])) ?></textarea>
            <div style="margin-top:12px;display:flex;gap:10px;flex-wrap:wrap;">
                <button type="button" class="btn btn-primary btn-sm" id="copyAll">一键复制全部</button>
                <form method="post" action="<?= url('admin/redeem/voidBatch') ?>" class="inline js-confirm"
                      data-confirm="确认作废本批次所有未使用的兑换码？">
                    <?= \App\Auth::csrfField() ?>
                    <input type="hidden" name="batch_no" value="<?= e($result['batch_no']) ?>">
                    <button class="btn btn-sm btn-danger" type="submit">作废本批次</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($result): ?>
<script>
(function () {
    var btn = document.getElementById('copyAll');
    var box = document.getElementById('codeBox');
    if (!btn || !box) return;
    btn.addEventListener('click', function () {
        box.select();
        box.setSelectionRange(0, box.value.length);
        var ok = false;
        try { ok = document.execCommand('copy'); } catch (e) {}
        if (navigator.clipboard) {
            navigator.clipboard.writeText(box.value).catch(function () {});
            ok = true;
        }
        btn.textContent = ok ? '已复制' : '复制失败，请手动复制';
    });
})();
</script>
<?php endif; ?>
