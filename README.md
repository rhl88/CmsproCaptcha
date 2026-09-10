# 验证码 应用文档

> 应用ID：`cmspro.captcha` | 文档版本：1.1.0 | 应用版本：1.1.0 | 依赖：PHP ≥ 8.3, CmsPro ≥ 5.0.0

- 官方地址：https://www.cmspro.cn/apps/cmspro.captcha
- 本应用是 CmsPro v5 生态的人机验证组件应用，基于 CMSPRO 运行，请先安装 [CMSPRO](https://www.cmspro.cn/help/2)

## 1. 应用概述

多功能验证码应用，为其他应用提供统一的人机验证能力（生成 + 校验 API）：

- **7 种验证码模式**：图片字符、算术计算、中文汉字、文字点选、滑块拼图、旋转验证（图片中心叠加红色十字箭头标记正确方向）、点击按钮
- **双存储驱动**：Session 存储（默认）/ Cache 存储，可配置切换
- **安全机制**：一次性消费防重放、验证尝试次数限制、过期自动失效
- **后台管理**：验证码设置（默认模式/存储方式/过期时长/尝试次数/自定义图片目录等）+ 演示页（`/admin/cmspro/captcha/demo`，全模式可视化预览体验）
- **标准扩展接口**：`CaptchaService::generate()` 生成 / `verify()` 校验，供 SSO 登录、注册等场景按位置接入

## 2. 目录结构

```
CmsproCaptcha/
├── CaptchaService.php                # 核心服务：生成/校验/存储解析
├── CaptchaData.php                   # 验证码数据对象（key/answer/renderData/ttl）
├── Contracts/
│   ├── CaptchaDriverInterface.php    # 驱动接口（generate/verify/render）
│   └── StorageInterface.php          # 存储接口（store/get/delete 等）
├── Drivers/                          # 7 种验证码驱动
│   ├── ImageDriver.php               # 图片字符验证码
│   ├── MathDriver.php                # 算术计算验证码
│   ├── ChineseDriver.php             # 中文汉字验证码
│   ├── ClickDriver.php               # 文字点选验证码
│   ├── SliderDriver.php              # 滑块拼图验证码
│   ├── RotateDriver.php              # 旋转验证码（十字箭头标记正确方向）
│   └── ClickButtonDriver.php         # 点击按钮验证码
├── Storages/
│   ├── SessionStorage.php            # Session 存储（默认）
│   └── CacheStorage.php              # Cache 存储
├── Config/captcha.php                # 默认配置值
├── Controllers/
│   ├── CaptchaController.php         # 公开 API（生成/校验）
│   └── Admin/SettingController.php   # 后台设置与演示页
├── Models/CaptchaLog.php             # 验证日志模型
├── Migrations/                       # 应用表迁移（app_cmspro_captcha_ 前缀）
├── Routes/
│   ├── admin.php                     # 后台路由（设置/演示页）
│   └── api.php                       # 公开 API 路由（/api/captcha/*）
├── Assets/
│   ├── fonts/captcha.ttf             # 验证码字体
│   ├── rotate/                       # 旋转验证自定义图片目录示例
│   └── slider/                       # 滑块验证自定义图片目录示例
├── Views/Admin/
│   ├── setting.blade.php             # 后台设置页
│   └── demo.blade.php                # 演示页（全模式预览体验）
├── Install.php                       # 安装/卸载逻辑
├── manifest.json                     # 应用元数据唯一声明源
└── doc/                              # 应用文档
```

## 3. 应用文档

| 文档 | 说明 |
|------|------|
| [CmsPro-captcha-验证码应用文档.md](doc/CmsPro-captcha-验证码应用文档.md) | 应用完整技术文档（架构/驱动/配置/集成） |
| [CmsPro-验证码-使用指南.md](doc/CmsPro-验证码-使用指南.md) | 安装、配置、功能验证指南 |
| [CmsPro-验证码-扩展指南.md](doc/CmsPro-验证码-扩展指南.md) | CaptchaService 调用等扩展接口说明 |
