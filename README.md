# 晴云 · MNBT 主机分销 IDC 系统

> 作者：**lonzrl** ｜ 版本：**v2.1.0** ｜ 基于 [LYcloud](https://github.com/xinshoubuwanm16/LYcloud) 二次开发

晴云是一套面向 MNBT（梦奈宝塔主机系统）上游的 **IDC 主机销售 / 分销系统**：
用户通过 **CUS 统一用户系统** 登录，选购主机套餐，支付成功后由系统自动调用 MNBT 接口开通主机，
并把面板登录信息展示在订单详情页、同步发送发货邮件。

- CUS 统一用户系统：<https://cus.lonzrl.top>
- CUS 接口文档：<https://cus.lonzrl.top/docs/02-api.md>

---

## 1. 功能概览

### 前台

| 模块 | 说明 |
| --- | --- |
| 账号体系 | CUS OAuth2 授权码登录；注册、登录、找回密码全部由 CUS 托管，本站不保存密码 |
| 商品 / 分类 | 分类筛选、商品详情、库存进度、销量、限购、有效期 |
| 下单支付 | **CUS 积分支付**、捐赠扫码（可选）、余额抵扣、0 元免费单 |
| 优惠券 | 满减券 / 折扣券、指定商品范围、领券中心、券包、先券后余额抵扣 |
| 余额 | 兑换码充值、每日签到奖励、余额流水、下单抵扣 |
| 个人中心 | 展示 CUS UID、积分余额，支持修改昵称、上传头像（同步 CUS） |
| 每日签到 | 每个自然日签到一次，奖励自动入账并写余额流水 |
| 我的订单 | 订单列表 / 详情、支付状态轮询、面板信息复制、MNBT 面板一键登录（服务端中转，不泄露密码） |
| 邮件通知 | 发货通知、到期前 7 天提醒（需配置 SMTP） |

### 后台

| 模块 | 说明 |
| --- | --- |
| 控制台 | 收入趋势、订单统计、库存预警、到期提示、MNBT 异常提示 |
| 商品 / 分类 | 商品 CRUD、分类体系、交付方式（库存池 / MNBT 实时开通 / 人工发货） |
| 库存 | 面板信息批量导入（`链接\|账号\|密码\|备注`）、库存分配与防超卖 |
| 订单 | 筛选、详情、手动发货、关闭、CSV 导出、MNBT 重试开通、捐赠核验 |
| 到期管理 | 7 天内到期 / 已到期订单、标记已删机 |
| 用户 | CUS 用户映射、启用 / 禁用、余额调整（带流水审计） |
| 兑换码 | 批量生成（面额 + 有效期）、明文一次性展示、整批作废、过期清理 |
| 优惠券 | 券模板、指定商品、定向发放、领取记录 |
| 系统设置 | 站点、CUS（含积分支付）、签到、捐赠收款码、SMTP、MNBT |

### MNBT 主机分销

商品交付方式选择 **「MNBT 实时开通」** 后：

1. 买家支付成功 → 事务提交后调用 MNBT 上游 API 开通主机；
2. 自动生成主机账号（商品前缀 + 订单号后缀，全局唯一）与随机强密码；
3. 面板信息写入 `ly_stocks`（`source=2`），订单详情可查看 / 一键登录；
4. 失败自动重试，超过 `max_retry` 次后标记失败并按规则退款；
5. 支持后台「手动重试开通」「代用户登录面板」。

> 上游凭据（接口地址、宝塔编号 `mn_bh`、API 密钥 `mn_key`、调用密钥 `mn_keye`）在
> **后台 → 系统设置 → MNBT 对接** 中配置，保存后可点「测试连接」验证。

---

## 2. 环境要求

| 组件 | 版本 |
| --- | --- |
| PHP | 8.0 ~ 8.3（推荐 8.2），需 `pdo_mysql`、`curl`、`openssl`、`mbstring`、`json`、`gd`、`bcmath` |
| MySQL | 5.7 / 8.0（utf8mb4） |
| Nginx | 任意稳定版（或 Apache + rewrite） |
| HTTPS | **必须**（CUS OAuth 回调与 MNBT 凭据传输都要求 HTTPS） |

Nginx 伪静态：

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

---

## 3. 部署步骤

1. 上传代码到站点根目录，确保 `config/`、`uploads/` 可写；
2. 浏览器访问 `https://你的域名/install.php`；
3. 填写数据库、管理员账号、站点名称；
4. 填写 CUS 站点地址与 `client_id` / `client_secret`（可先留空，安装后到后台补填）；
5. 安装完成后 **删除 `install.php` 与 `install/` 目录**；
6. 登录后台 `https://你的域名/index.php?r=admin/auth/login`。

也可以手动部署：复制 `config/config.php.example` 为 `config/config.php` 并填写数据库，
然后导入 `install/schema.sql`。

---

## 4. CUS 统一用户系统配置（必读）

### 4.1 在 CUS 后台创建 OAuth 应用

1. 登录 CUS 管理后台，创建一个 **OAuth 应用（机密客户端）**；
2. 记录 `client_id` 与 `client_secret`；
3. 把回调地址加入 `redirect_uri` 白名单，必须与下面完全一致：

```
https://你的域名/index.php?r=auth/callback
```

> 站点部署在子目录时，回调地址会带上子目录（以后台「系统设置 → CUS 用户系统」中显示的地址为准）。
> 协议、域名、路径、查询串必须逐字符一致，否则 CUS 会拒绝授权。

### 4.2 在晴云后台填写

**后台 → 系统设置 → CUS 用户系统**：

| 配置项 | 说明 |
| --- | --- |
| 启用 CUS 登录 | 开启 |
| CUS 站点地址 | `https://cus.lonzrl.top`（不要带结尾斜杠） |
| client_id | CUS 提供的应用 ID |
| client_secret | CUS 提供的应用密钥（留空表示不修改） |
| 授权 scope | 建议 `user:read user:email user:write points:read`（改昵称/头像需 user:write） |
| 管理 API Token | CUS 后台 API Token，`points:write`，用于积分支付扣减 |

保存后点「测试连接」，健康检查通过即可在前台点「登录 / 注册」跳转 CUS 授权。

### 4.3 登录流程

```
浏览器 → /index.php?r=auth/login
      → 302 CUS /oauth/authorize.php（带 state）
      → 用户授权 → 回调 /index.php?r=auth/callback&code=...&state=...
      → 服务端换 access_token → /api/user_info.php 取资料
      → 按 cus_uid 创建 / 绑定 ly_users → 写入本站会话
```

- 本站只保存 `cus_uid`、昵称、头像、邮箱，**不保存密码**；
- 首次登录自动建号，余额 / 优惠券从 0 开始；
- 老站点同邮箱的历史用户会在首次 CUS 登录时自动绑定 `cus_uid`。

---

## 5. 支付配置（CUS 积分支付）

| 通道 | 配置位置 | 说明 |
| --- | --- | --- |
| CUS 积分支付 | 系统设置 → CUS 用户系统 | 服务端用管理 API Token 扣减买家积分，扣减成功即发货 |
| 捐赠扫码 | 系统设置 → 捐赠收款 | 上传支付宝 / 微信收款码，买家声明付款后管理员核验（可选） |
| 余额 | 自动 | 兑换码 / 签到 / 后台调账入账，下单可抵扣 |
| 演示支付 | 系统设置 → 站点设置 | 仅测试用，生产环境请关闭 |

金额链：`订单总额 = 优惠券减免 + 余额抵扣 + 积分抵扣金额`。

积分支付配置：

1. 在 CUS 后台「API Token」创建 Token，scope 至少包含 `points:write`（建议 `user:read points:read points:write`）；
2. 后台「系统设置 → CUS 用户系统」填写管理 API Token 与兑换比例（默认 100 积分 = 1 元）；
3. 买家下单选择「CUS 积分支付」，系统按 `ceil(实付金额 × 比例)` 扣积分；
4. 扣减请求带订单号作为 `ref_id`，并加订单级锁防重复扣款；积分不足会直接提示。

> 积分扣减走 CUS 管理 API，`client_secret` 只用于登录，两者不要混用。

---

## 6. 签到 / 兑换码 / 优惠券

- **签到**：每个自然日一次，奖励金额在「系统设置 → 签到设置」配置（默认 ¥0.10），
  入账写 `ly_balance_logs`（`type=checkin`），前台「我的余额」页可签到并查看连续天数。
- **兑换码**：后台批量生成，数据库只存 `sha256` 与掩码，明文仅生成后展示一次；
  支持面额、有效期、批次作废、过期清理。
- **优惠券**：满减 / 折扣、全场 / 指定商品、每人限用、领取上限、领券中心、后台定向发放。

---

## 7. 目录结构

```
app/
  Auth.php              # 会话 / CSRF / 管理员认证
  Cus/CusClient.php     # CUS OAuth2 客户端
  Controllers/          # 前台 & 后台控制器
  Models/               # User / Product / Stock / Order / Coupon / RedeemCode / Checkin ...
  Mnbt/MnbtClient.php   # MNBT 上游 API
  Views/                # 前台 + 后台视图
assets/                 # CSS / JS / 图片
config/                 # 配置（安装向导生成 config.php）
install.php             # 安装向导入口
install/                # schema.sql + demo_data.sql
uploads/                # 上传（捐赠收款码等）
index.php               # 入口
```

---

## 8. 安全说明

- CUS OAuth `state` 一次性校验（10 分钟有效），防 CSRF；
- 本站不保存用户密码；CUS `client_secret` 仅存数据库设置，接口不返回明文；
- 后台全部写操作带 CSRF 校验；金额计算使用 bcmath，余额变动加行锁并写流水；
- 库存分配使用 `FOR UPDATE` 行锁，防超卖；
- MNBT 一键登录使用服务端 302 中转，页面源码与浏览器历史不出现面板密码；
- 生产环境请关闭「演示支付」，使用 HTTPS，删除 `install/` 目录。

---

## 9. 与 LYcloud 的差异

- 用户体系由本地邮箱注册改为 **CUS 统一用户系统**（OAuth2）；
- 移除本地注册、邮箱验证码、图形验证码、找回密码、后台重置用户密码；
- 新增 **每日签到**（余额奖励 + 流水）；
- 保留并强化 MNBT 主机分销、库存池、优惠券、兑换码、余额、订单到期体系；
- 全局品牌更名为 **晴云**，作者 **lonzrl**；
- 补齐上游缺失的后台视图（商品 / 库存 / 兑换码 / 用户 / 系统设置）。

---

## 10. 授权

Apache License 2.0，见 [LICENSE](LICENSE)。

> 二次开发：**lonzrl** ｜ 原项目：<https://github.com/xinshoubuwanm16/LYcloud>
