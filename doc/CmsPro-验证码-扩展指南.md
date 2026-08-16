# CmsPro-验证码-扩展指南

> 版本：1.0.0 | 更新日期：2026-08-13
> 应用版本：1.0.1 | 应用 ID：cmspro.captcha

---

## 一、概述

CmsPro 验证码（CmsproCaptcha）是 CmsPro 系统的内置验证码服务模块，提供 7 种验证码驱动模式，可广泛应用于用户登录、注册、表单提交、敏感操作确认等需要人机验证的场景。本指南面向需要将验证码能力集成到其他应用/页面的开发者，说明如何通过 CaptchaService、公开 API 等扩展接口进行集成。

本应用提供两类扩展入口：
1. **Service 层**：`App\Apps\CmsproCaptcha\CaptchaService` 核心服务。
2. **公开 API**：`/api/captcha/*` 生成/校验接口。

---

## 二、前置检查

在调用验证码扩展接口前，请确认：

1. 应用已安装并启用。
2. PHP 已安装 GD 扩展和 FreeType 支持。
3. 数据库中存在 `app_cmspro_captcha_logs` 业务表。

---

## 三、Service 层调用

### 3.1 CaptchaService

| 项 | 说明 |
|----|------|
| 命名空间 | `App\Apps\CmsproCaptcha\CaptchaService` |
| 职责 | 验证码生成/校验/配置读取 |

### 3.2 公开方法

| 方法 | 说明 |
|------|------|
| `generate(?string $driver = null)` | 生成验证码（前端可指定模式，无效回退默认配置） |
| `verify(string $key, mixed $answer)` | 校验验证码 |
| `getConfig()` | 获取当前配置 |

### 3.3 调用示例

```php
use App\Apps\CmsproCaptcha\CaptchaService;

// 通过容器解析服务
$captchaService = app(CaptchaService::class);

// 生成验证码（使用默认配置）
$captcha = $captchaService->generate();
// 返回 ['key' => ..., 'type' => ..., 'expires_in' => ..., ...渲染数据]

// 生成指定模式验证码
$captcha = $captchaService->generate('slider');

// 校验验证码
$passed = $captchaService->verify($key, $answer);
```

---

## 四、钩子扩展点

本应用**未注册自定义钩子**（`manifest.json` 未声明 `hooks` 字段，无 `Hooks.php` 文件）。

---

## 五、辅助函数

本应用未提供全局辅助函数（无 `helpers.php`）。相关配置通过 `ConfigItem` 读取：

```php
// 读取验证码配置
\App\Models\ConfigItem::where('code', 'app_cmspro_captcha_driver')->value('value');
\App\Models\ConfigItem::where('code', 'app_cmspro_captcha_storage')->value('value');
```

---

## 六、模型引用

其他应用（同库）可直接引用本应用的 Eloquent 模型：

| 模型 | 命名空间 | 对应表 |
|------|----------|--------|
| `CaptchaLog` | `App\Apps\CmsproCaptcha\Models\CaptchaLog` | `app_cmspro_captcha_logs` |

---

## 七、注意事项

1. **前端指定模式**：`generate()` 支持 `driver` 参数，同一应用可同时使用多种验证码模式；无效模式自动回退到后台默认配置。
2. **存储抽象**：支持 Session 和 Cache 两种存储后端，分布式部署建议使用 Cache。
3. **安全机制**：验证码有过期时间（默认 300 秒）和最大尝试次数（默认 5 次），超限自动失效。
4. **驱动扩展**：可通过实现 `CaptchaDriverInterface` 扩展新的验证码类型，并在 `DRIVER_MAP` 中注册。
5. **存储扩展**：可通过实现 `StorageInterface` 扩展新的存储后端。

---

## 八、版本与更新日志

| 版本 | 日期 | 变更内容 |
|------|------|----------|
| 1.0.1 | 2026-08-13 | 当前版本（验证码） |
