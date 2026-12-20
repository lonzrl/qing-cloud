<?php
/**
 * 提交工单
 * @var array $categories
 */
?>
<div class="wrap breadcrumb">
    <a href="<?= url('home/index') ?>">首页</a><span>/</span>
    <a href="<?= url('ticket/index') ?>">我的工单</a><span>/</span><em>提交工单</em>
</div>

<div class="wrap page-shell">
    <div class="page-head">
        <div>
            <h1>提交工单</h1>
            <p>请尽量描述清楚问题、订单号与已尝试的操作，便于快速定位。</p>
        </div>
        <a class="btn btn-outline" href="<?= url('ticket/index') ?>">返回工单列表</a>
    </div>

    <div class="panel">
        <form method="post" action="<?= url('ticket/create') ?>" class="form-stack">
            <?= \App\Auth::csrfField() ?>
            <div class="field">
                <label>问题标题</label>
                <input type="text" name="subject" maxlength="120" required placeholder="例如：订单支付成功但未收到面板信息">
            </div>
            <div class="field">
                <label>问题分类</label>
                <select name="category">
                    <?php foreach ($categories as $k => $label): ?>
                        <option value="<?= e($k) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>问题描述</label>
                <textarea name="content" rows="9" maxlength="5000" required placeholder="请填写订单号、报错信息、操作步骤等"></textarea>
                <small>5 ~ 5000 个字符</small>
            </div>
            <button class="btn btn-primary btn-lg" type="submit">提交工单</button>
        </form>
    </div>
</div>
