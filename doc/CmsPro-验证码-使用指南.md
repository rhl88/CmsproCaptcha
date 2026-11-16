# CmsPro-验证码-使用指南

> 版本：1.1.3 | 更新日期：2026-11-06
> 应用版本：1.1.3 | 应用 ID：cmspro.captcha

---

## 一、环境要求

| 项目 | 要求 |
|------|------|
| 系统 | CmsPro v5.0.0+ |
| PHP | >= 8.3 |
| PHP 扩展 | GD（图形绘制）、FreeType（TTF 字体渲染） |
| 数据库 | MySQL（`app_cmspro_captcha_logs` 业务表） |
| 依赖应用 | 无 |

---

## 二、安装

### 2.1 安装步骤

1. 将应用目录放置于 `app/Apps/CmsproCaptcha/`。
2. 在 CmsPro 后台「应用管理」中安装本应用。
3. 安装过程自动执行数据库迁移。

### 2.2 安装后检查

- 后台出现「验证码设置」菜单。
- 公开 API `/api/captcha/*` 可访问。

---

## 三、功能验证

### 3.1 后台验证

| 验证项 | 操作 | 预期结果 |
|--------|------|----------|
| 基本设置 | 验证码设置 → 基本设置 | 配置验证码模式/存储/长度/有效期等，页内「预览效果」区域实时查看样式 |
| 接口文档 | 验证码设置 → 接口文档 | 查看当前配置摘要、API 端点与请求参数、按模式生成的前端集成代码（可一键复制） |
| 演示 | 验证码设置右上角「体验 Demo」 | 新窗口打开 Demo 页，预览当前验证码效果 |

### 3.2 验证码模式验证

支持 7 种模式：

| 模式 | 说明 |
|------|------|
| `image` | 图片字符验证码 |
| `math` | 算术计算验证码 |
| `chinese` | 中文汉字验证码 |
| `click` | 文字点选验证码 |
| `slider` | 滑块拼图验证码 |
| `rotate` | 旋转验证码 |
| `click_button` | 点击按钮验证码 |

### 3.3 API 验证

| 验证项 | 接口 | 预期结果 |
|--------|------|----------|
| 生成验证码 | `GET/POST /api/captcha/generate` | 返回验证码渲染数据（含 key） |
| 校验验证码 | `POST /api/captcha/verify` | 校验通过返回成功 |

---

## 四、卸载验证

1. 在 CmsPro 后台「应用管理」卸载本应用。
2. 卸载过程自动回滚 `app_cmspro_captcha_logs` 业务表。
3. 卸载后检查：
   - 后台「验证码设置」菜单消失。
   - 公开 API `/api/captcha/*` 不可访问。

---

## 五、目录结构

```
app/Apps/CmsproCaptcha/
├── Contracts/                 # 驱动/存储接口定义
├── Controllers/
│   ├── Admin/                 # 后台设置控制器
│   └── CaptchaController.php  # 公开 API 控制器
├── Drivers/                   # 7 种验证码驱动
├── Storages/                  # Session/Cache 存储
├── Migrations/                # 数据库迁移文件
├── Models/                    # CaptchaLog 模型
├── Routes/                    # admin.php / api.php
├── Views/                     # Admin/ 模板
├── Assets/                    # 字体/图片资源
├── CaptchaService.php         # 验证码核心服务
├── CaptchaData.php            # 验证码数据类
├── Install.php                # 安装/卸载/升级
├── ServiceProvider.php        # 服务提供者
└── manifest.json              # 应用清单
```

---

## 六、常见问题

### 6.1 验证码图片无法生成？

确认 PHP 已安装 GD 扩展和 FreeType 支持。

### 6.2 验证码校验失败？

1. 确认验证码未过期（默认 300 秒）。
2. 确认尝试次数未超限（默认 5 次）。
3. 确认 `key` 与 `answer` 参数正确。

### 6.3 分布式部署验证码不生效？

将存储方式切换为 Cache/Redis（`storage=cache`），Session 存储仅适用于单机部署。

### 6.4 如何自定义滑块/旋转图片？

在配置中设置 `slider_image_dir`/`rotate_image_dir` 指向自定义图片目录，留空使用程序生成图片。

---

## 七、版本历史

| 版本 | 日期 | 变更内容 |
|------|------|----------|
| 1.1.3 | 2026-11-06 | 修复图片字符验证码大小写校验与后台「大小写敏感」开关无法关闭的问题 |
| 1.0.1 | 2026-08-13 | 当前版本（验证码） |
