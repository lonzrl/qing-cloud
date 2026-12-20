<?php /** 首页（阿里云风格） */
$siteName = $__site['site_name'] ?? '晴云';
?>

<div class="home-page">

<section class="home-hero">
    <div class="home-hero-bg" aria-hidden="true"></div>
    <div class="wrap home-hero-inner">
        <div class="home-hero-content">
            <span class="home-eyebrow"><i></i>IPv6 线路 · 支付后自动交付</span>
            <h1 class="home-title">
                <span class="grad">QingCloud</span>
                <span class="cn">晴云主机</span>
            </h1>
            <p class="home-desc">
                下单支付完成后，系统自动从库存分配面板登录地址、账号与密码，
                在订单详情页即时展示，无需提交工单等待人工开通。
            </p>
            <div class="home-hero-actions">
                <a class="home-btn home-btn-primary" href="<?= url('product/list') ?>">
                    <span>立即选购</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 18L18 6"/><path d="M9 6h9v9"/></svg>
                </a>
                <a class="home-btn home-btn-ghost" href="#products">查看套餐价格</a>
            </div>

            <div class="home-stats">
                <div><strong><?= number_format($stats['products']) ?></strong><span>在售套餐</span></div>
                <div><strong><?= number_format($stats['stock']) ?></strong><span>可用库存</span></div>
                <div><strong><?= number_format($stats['orders']) ?></strong><span>累计订单</span></div>
                <div><strong><?= number_format($stats['users']) ?></strong><span>注册用户</span></div>
            </div>
        </div>

        <div class="home-hero-art" aria-hidden="true">
            <span class="ha-orbit ha-orbit-1"></span>
            <span class="ha-orbit ha-orbit-2"></span>
            <div class="ha-panel">
                <div class="ha-panel-head">
                    <span class="ha-dot"></span>
                    订单已交付
                    <em>自动分配</em>
                </div>
                <div class="ha-row"><span>面板地址</span><b>http://[IPv6]:8888/…</b></div>
                <div class="ha-row"><span>面板账号</span><b>admin_****</b></div>
                <div class="ha-row"><span>面板密码</span><b>••••••••••</b></div>
                <div class="ha-progress"><i></i></div>
                <div class="ha-panel-foot">支付成功 · 库存分配 · 0 秒等待</div>
            </div>
            <div class="ha-float ha-float-a">
                <svg viewBox="0 0 24 24"><path d="M4 12.5l5 5L20 6.5"/></svg>
                支付成功
            </div>
            <div class="ha-float ha-float-b">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 2.5 15.4 0 18M12 3c-2.5 2.6-2.5 15.4 0 18"/></svg>
                IPv6 已就绪
            </div>
        </div>
    </div>
</section>

<section class="home-features">
    <div class="wrap">
        <div class="home-feature-grid">
            <div class="home-feature">
                <div class="hf-icon hf-icon-1">
                    <svg viewBox="0 0 36 36"><rect x="5" y="7" width="26" height="22" rx="6" fill="currentColor"/><path d="M11 14h14M11 19h10M11 24h6" stroke="#fff" stroke-width="2.2" stroke-linecap="round"/><circle cx="26" cy="24" r="3.4" fill="#fde047"/></svg>
                </div>
                <h3>支付后自动交付</h3>
                <p>库存实时分配，订单详情页立即展示面板信息，支持逐项复制或一键复制全部。</p>
            </div>
            <div class="home-feature">
                <div class="hf-icon hf-icon-2">
                    <svg viewBox="0 0 36 36"><rect x="4" y="7" width="28" height="22" rx="5" fill="currentColor"/><path d="M7 14h10M7 19h7" stroke="#fff" stroke-width="2" stroke-linecap="round"/><circle cx="25" cy="19" r="6" fill="#fff" fill-opacity=".22"/><path d="M25 15v8M21 19h8" stroke="#fff" stroke-width="2" stroke-linecap="round"/></svg>
                </div>
                <h3>签到赚积分 · 积分兑余额</h3>
                <p>每日签到领取 CUS 积分，按比例兑换为本站余额，余额支付更灵活。</p>
            </div>
            <div class="home-feature">
                <div class="hf-icon hf-icon-3">
                    <svg viewBox="0 0 36 36"><circle cx="18" cy="18" r="12" fill="currentColor"/><path d="M6 18h24M18 6c3.4 3.6 3.4 20.4 0 24M18 6c-3.4 3.6-3.4 20.4 0 24" stroke="#fff" stroke-width="1.8" fill="none"/></svg>
                </div>
                <h3>IPv6 精品线路</h3>
                <p>面板与主机均提供 IPv6 地址，下单前请确认本地网络环境已支持 IPv6 访问。</p>
            </div>
            <div class="home-feature">
                <div class="hf-icon hf-icon-4">
                    <svg viewBox="0 0 36 36"><rect x="6" y="6" width="24" height="7" rx="2.5" fill="currentColor"/><rect x="6" y="15" width="24" height="7" rx="2.5" fill="currentColor" fill-opacity=".82"/><rect x="6" y="24" width="24" height="7" rx="2.5" fill="currentColor" fill-opacity=".64"/><circle cx="10.5" cy="9.5" r="1.3" fill="#fff"/><circle cx="10.5" cy="18.5" r="1.3" fill="#fff"/><circle cx="10.5" cy="27.5" r="1.3" fill="#fff"/><path d="M15 9.5h10M15 18.5h10M15 27.5h10" stroke="#fff" stroke-opacity=".8" stroke-width="1.5" stroke-linecap="round"/></svg>
                </div>
                <h3>宝塔面板 · 开箱即用</h3>
                <p>预装宝塔 Linux 面板，网站、数据库、FTP 与 SSL 证书均可自助管理。</p>
            </div>
        </div>
    </div>
</section>

<section class="wrap home-products" id="products">
    <div class="home-section-head">
        <div>
            <span class="home-eyebrow"><i></i>产品与定价</span>
            <h2>在售套餐</h2>
            <p>价格与库存实时同步，库存耗尽的套餐无法下单</p>
        </div>
        <a class="home-more" href="<?= url('product/list') ?>">查看全部商品
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
    </div>

    <?php if (!empty($categories)): ?>
    <nav class="cat-entry" aria-label="商品分类快捷入口">
        <?php foreach ($categories as $c):
            $ico   = \App\Models\Category::iconPath((string)$c['icon']);
            $style = \App\Models\Category::colorStyle($c);
        ?>
        <a class="cat-entry-card"<?= $style !== '' ? ' style="' . e($style) . '"' : '' ?>
           href="<?= url('product/list', ['category' => (int)$c['id']]) ?>">
            <?php if ($ico !== ''): ?>
            <span class="ce-ico" aria-hidden="true">
                <svg viewBox="0 0 24 24"><?= $ico /* 白名单键，路径为程序内置常量 */ ?></svg>
            </span>
            <?php endif; ?>
            <span class="ce-body">
                <b><?= e($c['name']) ?></b>
                <?php if (trim((string)$c['description']) !== ''): ?>
                    <em><?= e($c['description']) ?></em>
                <?php endif; ?>
            </span>
            <span class="ce-count"><?= (int)$c['product_count'] ?> 款</span>
        </a>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>

    <?php if (!$products): ?>
        <div class="empty-state">暂无上架商品</div>
    <?php else: ?>
    <div class="product-grid">
        <?php foreach ($products as $p):
            $tags = array_filter(array_map('trim', explode(',', $p['tags'])));
            $available = (int)$p['stock_mode'] === 1 ? $p['stock_count'] : 9999;
        ?>
        <div class="product-card">
            <?php if ($p['original_price'] > 0 && $p['original_price'] > $p['price']): ?>
                <div class="discount-badge">
                    省 <?= money($p['original_price'] - $p['price']) ?> 元
                </div>
            <?php endif; ?>

            <div class="product-head">
                <h3><?= e($p['name']) ?></h3>
                <?php if ($p['subtitle'] !== ''): ?>
                    <p class="product-subtitle"><?= e($p['subtitle']) ?></p>
                <?php endif; ?>
            </div>

            <?php if ($tags): ?>
            <div class="product-tags">
                <?php foreach ($tags as $t): ?><span class="tag"><?= e($t) ?></span><?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="product-price">
                <span class="cur">¥</span><span class="num"><?= money($p['price']) ?></span>
                <?php if ($p['original_price'] > $p['price']): ?>
                    <span class="origin">¥<?= money($p['original_price']) ?></span>
                <?php endif; ?>
            </div>

            <?php if ($p['spec'] !== ''): ?>
                <div class="product-spec"><?= e($p['spec']) ?></div>
            <?php endif; ?>

            <ul class="product-meta">
                <li><span>可用库存</span>
                    <b class="<?= $available <= 0 ? 'text-danger' : 'text-ok' ?>">
                        <?= (int)$p['stock_mode'] === 1 ? $available . ' 台' : '不限量' ?>
                    </b>
                </li>
                <li><span>发货方式</span><b><?= (int)$p['auto_deliver'] === 1 ? '自动发货' : '人工发货' ?></b></li>
                <li><span>已售</span><b><?= number_format((int)$p['sales']) ?> 台</b></li>
            </ul>

            <a class="btn btn-primary btn-block <?= ($available <= 0 && (int)$p['stock_mode'] === 1) ? 'disabled' : '' ?>"
               href="<?= url('product/show', ['id' => (int)$p['id']]) ?>">
                <?= ($available <= 0 && (int)$p['stock_mode'] === 1) ? '暂时缺货' : '立即购买' ?>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>

<section class="home-steps" id="steps">
    <div class="wrap">
        <div class="home-section-head center">
            <div>
                <span class="home-eyebrow"><i></i>开通流程</span>
                <h2>四步完成开通</h2>
                <p>全程自助完成，无需人工介入</p>
            </div>
        </div>
        <div class="home-flow">
            <div class="home-flow-item">
                <span class="hf-num">01</span>
                <h4>选择套餐</h4>
                <p>确认配置、有效期与库存，加入订单</p>
            </div>
            <div class="home-flow-item">
                <span class="hf-num">02</span>
                <h4>CUS 登录</h4>
                <p>使用 CUS 账号直接登录，注册登录均在站内完成</p>
            </div>
            <div class="home-flow-item">
                <span class="hf-num">03</span>
                <h4>完成支付</h4>
                <p>积分兑换余额后使用余额支付，系统自动发货</p>
            </div>
            <div class="home-flow-item">
                <span class="hf-num">04</span>
                <h4>获取面板</h4>
                <p>订单详情页查看并复制面板登录信息</p>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($__site['site_notice'])): ?>
<section class="wrap home-notice">
    <div class="home-notice-box">
        <h3>购买须知</h3>
        <p><?= nl2br(e($__site['site_notice'])) ?></p>
    </div>
</section>
<?php endif; ?>

</div>
