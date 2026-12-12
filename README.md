[![GitHub release](https://img.shields.io/github/v/release/murenyous/lxlovobbs)](https://github.com/murenyous/lxlovobbs/releases/latest)
[![Download](https://img.shields.io/badge/Download-lxlovo--1.8.1-blue)](https://github.com/murenyous/lxlovobbs/releases/download/v1.8.1/lxlovobbs-1.8.1.zip)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)

# lxlovobbs · lxlovo 论坛

<p align="center">
  <strong>一个完全开源、完全免费的 PHP 论坛与原生 Android 客户端。</strong><br>
  Material 3 · PHP 8.2 · MySQL · Kotlin + Jetpack Compose
</p>

<p align="center">
  <a href="https://bbs.lxlovo.top">在线站点</a> ·
  <a href="https://github.com/murenyou">作者 GitHub</a> ·
  <a href="LICENSE">MIT License</a>
</p>

---

## 项目信息

| 项目 | 内容 |
| --- | --- |
| 中文名 | lxlovo 论坛 |
| 仓库名 | lxlovobbs |
| 作者 | **murenyou** |
| GitHub | https://github.com/murenyou |
| 邮箱 | 2728984538@qq.com |
| 官网 | https://bbs.lxlovo.top |
| 当前版本 | 1.8.3 |
| 开源协议 | MIT |

> 本项目保留原作者 **murenyou** 的署名与项目信息。二次开发请保留 `LICENSE` 和本 README 中的作者信息。

---

## 项目组成

```text
lxlovobbs/
├── app/              PHP 应用层：路由、数据库、业务模块
├── views/            网页模板（Material 3 风格）
├── assets/           网页 CSS / JS / 图片
├── android/          原生 Android 客户端（Kotlin + Jetpack Compose）
├── database/         版本升级 SQL
├── scripts/          定时任务脚本
├── install.sql       完整安装数据库
├── index.php         前台入口
├── admin.php         后台入口
├── api.php           App JSON API
└── config.example.php 配置示例
```

## 功能

### 社区

- 注册、登录、邮箱验证、找回密码
- 文章发布、编辑、点赞、收藏、打赏、评论、回复
- 板块、置顶、精华、关注与粉丝
- 用户等级、经验、金币、签到、勋章
- 通知中心、私信、图片与语音私信
- 游戏中心、锻造、排行榜
- 账号关联、会员商城
- 应用商店：应用发布、版本、评分评论、收藏、举报、下载管理

### 管理后台

- 用户与内容管理
- 举报、申诉、审核
- 应用管理与应用举报
- 勋章、站点、图标、游戏排行榜设置
- 邮件、SMTP、AI 审核、注册开关等系统设置

### Android 客户端

- 原生 Kotlin + Jetpack Compose，不是 WebView 套壳
- Material 3 组件与主题
- 首页、文章、我的三栏导航
- 文章、评论、私信、通知、签到、排行、商城、游戏、应用
- 图片查看、语音消息、下载管理、应用商店
- 固定竖屏

> 应用商店入口在 1.8.1 暂时隐藏，功能保留在「我的 → 我的应用」和侧边栏「我的应用」。

## 环境要求

- PHP 8.2+
- MySQL 5.7+ / MariaDB 10.4+
- PHP 扩展：PDO MySQL、mbstring、curl、gd、fileinfo、json
- Android 构建：JDK 17、Android SDK 35、Gradle 8.7

## 快速部署

### 1. 上传代码

将网站文件上传到站点根目录。

### 2. 配置

```bash
cp config.example.php config.php
```

编辑 `config.php`：

```php
'db' => [
    'host' => '127.0.0.1',
    'port' => 3306,
    'name' => '你的数据库名',
    'user' => '你的数据库用户',
    'pass' => '你的数据库密码',
],
'site_url' => 'https://你的域名',
```

### 3. 导入数据库

```bash
mysql -u你的用户 -p 你的数据库 < install.sql
```

升级旧版本：

```bash
mysql -u你的用户 -p 你的数据库 < database/update-1.8.1.sql
```

### 4. 目录权限

```bash
chmod -R 775 uploads storage
```

### 5. 访问

```text
前台：https://你的域名/
后台：https://你的域名/admin.php
App API：https://你的域名/api.php
```

首次进入后台按提示初始化管理员。

## Android 构建

```bash
cd android
echo "sdk.dir=/path/to/android-sdk" > local.properties
./gradlew :app:assembleRelease
```

APK 输出：

```text
android/app/build/outputs/apk/release/app-release.apk
```

客户端 API 地址在 `android/app/build.gradle` 的 `BuildConfig` 中配置：

```gradle
buildConfigField "String", "SITE_URL", "\"https://bbs.lxlovo.top/\""
buildConfigField "String", "API_URL", "\"https://bbs.lxlovo.top/api.php\""
```

## 定时任务

```cron
*/10 * * * * php /path/to/scripts/ai-cron.php
0 3 * * * php /path/to/scripts/audit-cleanup.php
```

## 安全

- 不要提交 `config.php`、数据库密码、SMTP 密码、API Key
- `uploads/` 只允许上传白名单类型
- 生产环境关闭 `debug`
- 建议启用 HTTPS
- 发现安全问题请私下联系作者，不要公开 Issue 披露利用细节

## 贡献

欢迎提交 Issue 和 Pull Request。

1. Fork 仓库
2. 创建分支：`git checkout -b feature/your-feature`
3. 提交：`git commit -m "feat: your feature"`
4. 推送并发起 Pull Request

## 开源协议

[MIT License](LICENSE) © 2026 murenyou

---

<p align="center">如果这个项目对你有帮助，欢迎 Star ⭐</p>
