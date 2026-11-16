# CmsPro 验证码应用技术文档

> **应用标识**：`cmspro.captcha`
> **应用版本**：1.1.3
> **适用框架**：CmsPro v5+
> **最后更新**：2026-11-06

---

## 目录

1. [概述](#1-概述)
2. [快速开始](#2-快速开始)
3. [架构说明](#3-架构说明)
4. [验证码模式详解](#4-验证码模式详解)
5. [API 接口文档](#5-api-接口文档)
6. [后台配置指南](#6-后台配置指南)
7. [前端集成指南](#7-前端集成指南)
8. [PHP 端集成指南](#8-php-端集成指南)
9. [安全机制](#9-安全机制)
10. [常见问题 FAQ](#10-常见问题-faq)

---

## 1. 概述

### 1.1 功能介绍

CmsPro 验证码应用（`cmspro.captcha`）是 CmsPro 系统的内置验证码服务模块，提供**7 种验证码驱动模式**，覆盖从传统字符输入到现代交互式验证的完整场景。该应用采用策略模式设计，支持灵活切换验证方式，可广泛应用于用户登录、注册、表单提交、敏感操作确认等需要人机验证的场景。

### 1.2 适用场景

| 场景 | 推荐模式 | 说明 |
|------|----------|------|
| 用户登录/注册 | `image` 或 `math` | 传统输入式，用户体验好 |
| 后台管理登录 | `chinese` 或 `math` | 增加破解难度 |
| 高安全级别操作 | `slider` 或 `rotate` | 交互式验证，安全性高 |
| 移动端表单 | `click` | 触屏友好 |
| 开发/测试环境 | `click_button` | 快速通过，提升开发效率 |
| 防机器人爬虫 | `slider` | 有效抵御自动化攻击 |

### 1.3 特性列表

- **多模式支持**：7 种验证码驱动，满足不同安全等级和用户体验需求
- **前端指定模式**：生成接口支持 `driver` 参数，同一应用可同时使用多种验证码模式
- **策略模式架构**：驱动可插拔，易于扩展新的验证码类型
- **存储抽象**：支持 Session 和 Cache 两种存储后端，适配不同部署场景
- **GD 图形绘制**：使用 PHP GD 库绘制验证码图片，无需外部依赖
- **TTF 字体渲染**：支持 TrueType 字体，输出更美观的验证码图片
- **干扰元素**：可配置的干扰线、噪点强度，平衡安全性与可读性
- **频率限制**：IP 级别频率限制，防止暴力破解
- **尝试次数限制**：单次验证码最大尝试次数控制
- **防重放机制**：验证成功立即删除，防止重复使用
- **过期自动失效**：可配置的有效期，超时自动作废
- **验证日志记录**：完整的验证日志，便于审计和问题排查
- **后台可视化配置**：11 项配置参数，支持实时预览效果

---

## 2. 快速开始

### 2.1 安装步骤

验证码应用作为 CmsPro 内置应用，安装流程如下：

```bash
# 1. 进入 CmsPro 项目目录
cd /path/to/cmspro

# 2. 通过应用商店或手动启用应用
# 应用代码位于：app/Apps/CmsproCaptcha/

# 3. 执行数据库迁移（自动创建日志表）
php artisan migrate --path=app/Apps/CmsproCaptcha/Migrations

# 4. 清除缓存
php artisan cache:clear
php artisan config:clear
```

### 2.2 基本使用示例

#### 最简调用（AJAX 方式）

```javascript
// 1. 生成验证码（可指定模式，不传则使用后台默认配置）
async function getCaptcha() {
    const res = await fetch('/api/captcha/generate', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ driver: 'image' })  // 指定模式：image/math/chinese/click/slider/rotate/click_button
    });
    const data = await res.json();
    
    // 保存 key 用于后续校验
    window.captchaKey = data.data.key;
    
    // 显示验证码图片
    document.getElementById('captcha-img').src = data.data.image;
}

// 2. 提交时校验验证码
async function submitForm() {
    const answer = document.getElementById('captcha-input').value;
    
    const res = await fetch('/api/captcha/verify', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            key: window.captchaKey,
            answer: answer
        })
    });
    
    const data = await res.json();
    if (data.code === 0) {
        // 验证通过，继续提交表单
        console.log('验证码正确');
    } else {
        // 验证失败，提示用户并刷新验证码
        alert(data.message);
        getCaptcha();
    }
}
```

#### HTML 表单模板

```html
<form id="login-form" onsubmit="return false;">
    <div class="form-group">
        <label>用户名</label>
        <input type="text" name="username" />
    </div>
    
    <div class="form-group">
        <label>密码</label>
        <input type="password" name="password" />
    </div>
    
    <div class="form-group">
        <label>验证码</label>
        <div class="captcha-wrapper">
            <img id="captcha-img" src="" alt="验证码" onclick="getCaptcha()" />
            <input type="text" id="captcha-input" name="captcha_answer" placeholder="请输入验证码" />
        </div>
    </div>
    
    <button type="button" onclick="submitForm()">登录</button>
</html>

<script>
// 页面加载时获取验证码
window.onload = getCaptcha;
</script>
```

---

## 3. 架构说明

### 3.1 整体架构图

```
┌─────────────────────────────────────────────────────────────────┐
│                        客户端（浏览器/APP）                       │
└──────────────────────────┬──────────────────────────────────────┘
                           │ HTTP Request
                           ▼
┌─────────────────────────────────────────────────────────────────┐
│                      路由层（Routes）                             │
│  ┌────────────────────┐  ┌────────────────────────────────────┐ │
│  │ api.php（公开接口） │  │ admin.php（后台管理）                │ │
│  │ - POST generate   │  │ - GET / （设置页面）                 │ │
│  │ - POST verify     │  │ - GET/POST api/config              │ │
│  └────────┬───────────┘  │ - POST api/preview                 │ │
│           │              └──────────────┬─────────────────────┘ │
└───────────┼────────────────────────────┼────────────────────────┘
            ▼                            ▼
┌─────────────────────────────────────────────────────────────────┐
│                    控制器层（Controllers）                         │
│  ┌─────────────────────┐  ┌──────────────────────────────────┐  │
│  │ CaptchaController   │  │ Admin\SettingController          │  │
│  │ - generate()        │  │ - index() / getConfig()           │  │
│  │ - verify()          │  │ - updateConfig() / preview()      │  │
│  └──────────┬──────────┘  └──────────────┬───────────────────┘  │
└─────────────┼────────────────────────────┼──────────────────────┘
              ▼                            │
┌─────────────────────────────────────────────────────────────────┐
│                   核心服务层（CaptchaService）                     │
│  ┌──────────────────────────────────────────────────────────┐   │
│  │  CaptchaService                                           │   │
│  │  ├── generate(?driver)  → 生成验证码（可指定模式）       │   │
│  │  ├── verify()    → 校验验证码                              │   │
│  │  └── getConfig() → 读取配置                                │   │
│  └──────────────────────────┬───────────────────────────────┘   │
└─────────────────────────────┼───────────────────────────────────┘
              │
      ┌───────┴───────┬───────────────┐
      ▼               ▼               ▼
┌──────────┐  ┌──────────────┐  ┌──────────────┐
│ 驱动层   │  │ 存储层       │  │ 数据层       │
│(Drivers) │  │(Storages)    │  │(Models)      │
│          │  │              │  │              │
│•Image    │  │•Session      │  │•CaptchaLog   │
│•Math     │  │•Cache        │  │              │
│•Chinese  │  │              │  │              │
│•Click    │  │              │  │              │
│•Slider   │  │              │  │              │
│•Rotate   │  │              │  │              │
│•ClickBtn │  │              │  │              │
└──────────┘  └──────────────┘  └──────────────┘
```

### 3.2 核心类说明

| 类名 | 路径 | 职责 |
|------|------|------|
| `CaptchaService` | 根目录 | 核心调度器，负责生成/校验/配置读取 |
| `CaptchaData` | 根目录 | 验证码数据载体（DTO） |
| `CaptchaDriverInterface` | Contracts/ | 驱动接口定义（策略模式） |
| `StorageInterface` | Contracts/ | 存储接口定义 |
| `ImageDriver` | Drivers/ | 图片字符验证码 |
| `MathDriver` | Drivers/ | 算术计算验证码 |
| `ChineseDriver` | Drivers/ | 中文汉字验证码 |
| `ClickDriver` | Drivers/ | 文字点选验证码 |
| `SliderDriver` | Drivers/ | 滑块拼图验证码 |
| `RotateDriver` | Drivers/ | 旋转验证码 |
| `ClickButtonDriver` | Drivers/ | 点击按钮验证码 |
| `SessionStorage` | Storages/ | Session 存储实现 |
| `CacheStorage` | Storages/ | Cache 存储实现 |
| `CaptchaLog` | Models/ | 验证日志模型 |

### 3.3 数据流图

#### 生成流程

```
客户端请求生成
      │
      ▼
CaptchaController::generate()
      │
      ├─→ IP 频率限制检查（每分钟10次）
      │       │
      │       └─→ 超限返回 429 错误
      │
      ▼
CaptchaService::generate(?driver)
      │
      ├─→ 读取配置（getConfig）
      ├─→ 解析驱动（resolveDriver，优先使用前端指定的 driver）
      ├─→ Driver->generate(config)  →  CaptchaData
      ├─→ Storage->store(key, data, ttl)  存储到后端
      └─→ Driver->render(data)  →  返回渲染数据
              │
              ▼
         返回 JSON 响应
         { key, type, image, ... }
```

#### 校验流程

```
客户端提交答案
      │
      ▼
CaptchaController::verify()
      │
      ├─→ 参数校验（key 必填）
      │
      ▼
CaptchaService::verify(key, answer)
      │
      ├─→ Storage->get(key)  →  获取存储数据
      │       │
      │       └─→ 不存在返回 false
      │
      ├─→ 过期检查（expires_at）
      │       │
      │       └─→ 已过期删除并返回 false
      │
      ├─→ 尝试次数检查（max_attempts）
      │       │
      │       └─→ 超限删除并返回 false
      │
      ├─→ Driver->verify(answer, storedAnswer)
      │       │
      │       └─→ 异常捕获，返回 false
      │
      ├─→ 成功：Storage->delete(key)  ←  防重放
      │
      ▼
 记录日志（CaptchaLog）
      │
      ▼
 返回 JSON 响应
```

---

## 4. 验证码模式详解

### 4.1 ImageDriver — 图片字符验证码

#### 原理说明

使用 PHP GD 库在画布上绘制随机英文字符，添加干扰线和噪点防止 OCR 识别。排除易混淆字符（0/O、1/I/l/L），使用 TTF 字体渲染。

#### 关键参数

| 参数 | 类型 | 默认值 | 说明 |
|------|------|--------|------|
| length | int | 4 | 字符长度（2-6） |
| image_width | int | 120 | 图片宽度（px） |
| image_height | int | 40 | 图片高度（px） |
| font_size | int | 20 | 字体大小（px） |
| noise_level | string | medium | 干扰强度：low/medium/high |
| case_sensitive | bool | false | 是否区分大小写 |

#### 生成响应示例

```json
{
    "code": 0,
    "message": "ok",
    "data": {
        "key": "captcha_a1b2c3d4e5f6...",
        "type": "image",
        "image": "data:image/png;base64,iVBORw0KGgo...",
        "width": 120,
        "height": 40,
        "expires_in": 300
    }
}
```

#### 前端集成代码

```html
<div class="captcha-image">
    <img id="captcha-img" src="" alt="验证码" style="cursor:pointer" />
    <span onclick="refreshCaptcha()">换一张</span>
</div>
<input type="text" id="captcha-answer" placeholder="请输入图片中的字符" />

<script>
let captchaKey = '';

async function refreshCaptcha() {
    const res = await fetch('/api/captcha/generate', { method: 'POST' });
    const json = await res.json();
    if (json.code === 0) {
        captchaKey = json.data.key;
        document.getElementById('captcha-img').src = json.data.image;
    }
}

async function verifyCaptcha() {
    const answer = document.getElementById('captcha-answer').value;
    const res = await fetch('/api/captcha/verify', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ key: captchaKey, answer })
    });
    return await res.json();
}

// 初始化
refreshCaptcha();
</script>
```

---

### 4.2 MathDriver — 算术计算验证码

#### 原理说明

生成随机加减法算式（如 `3 + 5 = ?`），将算式绘制为图片。用户需计算结果并输入。支持 easy（个位数）和 hard（两位数）两种难度。算式已绘制在图片内，前端无需再重复渲染 `question` 文字（官方演示页与 SSO 验证码组件均已按此处理），该字段仅保留给需要文字提示的集成场景。

#### 关键参数

| 参数 | 类型 | 默认值 | 说明 |
|------|------|--------|------|
| math_difficulty | string | easy | 难度：easy（1-9）、hard（10-99） |
| image_width | int | 120 | 图片宽度 |
| image_height | int | 40 | 图片高度 |
| font_size | int | 20 | 字体大小 |
| noise_level | string | medium | 干扰强度 |

#### 生成响应示例

```json
{
    "code": 0,
    "message": "ok",
    "data": {
        "key": "captcha_math_xxxx...",
        "type": "math",
        "image": "data:image/png;base64,...",
        "question": "7 + 3 = ?",
        "width": 120,
        "height": 40,
        "expires_in": 300
    }
}
```

#### 前端集成代码

```html
<div class="captcha-math">
    <img id="math-captcha-img" src="" alt="算式验证码" />
    <input type="number" id="math-answer" placeholder="输入计算结果" />
</div>

<script>
let mathKey = '';

async function refreshMath() {
    const res = await fetch('/api/captcha/generate', { method: 'POST' });
    const json = await res.json();
    if (json.code === 0 && json.data.type === 'math') {
        mathKey = json.data.key;
        document.getElementById('math-captcha-img').src = json.data.image;
        // 可选：显示文字版题目
        console.log('题目:', json.data.question);
    }
}
refreshMath();
</script>
```

---

### 4.3 ChineseDriver — 中文汉字验证码

#### 原理说明

从 500+ 常用中文汉字库中随机选取汉字，使用 GD 库配合 TTF 字体绘制中文验证码图片。相比英文验证码，中文验证码对 OCR 攻击具有更强的防御能力。

#### 关键参数

| 参数 | 类型 | 默认值 | 说明 |
|------|------|--------|------|
| length | int | 4 | 汉字数量（2-4） |
| image_width | int | 140 | 图片宽度 |
| image_height | int | 50 | 图片高度 |
| font_size | int | 22 | 字体大小 |
| noise_level | string | medium | 干扰强度 |

#### 生成响应示例

```json
{
    "code": 0,
    "message": "ok",
    "data": {
        "key": "captcha_cn_xxxx...",
        "type": "chinese",
        "image": "data:image/png;base64,...",
        "width": 140,
        "height": 50,
        "expires_in": 300
    }
}
```

#### 前端集成代码

```html
<div class="captcha-chinese">
    <img id="cn-captcha-img" src="" alt="中文验证码" />
    <input type="text" id="cn-answer" placeholder="请输入图片中的汉字" />
</div>

<script>
// 与 ImageDriver 集成方式相同，仅 UI 提示文案不同
</script>
```

---

### 4.4 ClickDriver — 文字点选验证码

#### 原理说明

在画布上随机分布多个中文汉字，要求用户按指定顺序依次点击目标汉字。前端需记录点击坐标并提交。后端通过坐标匹配（容差 ±15px）判断正误。

#### 关键参数

| 参数 | 类型 | 默认值 | 说明 |
|------|------|--------|------|
| length | int | 4 | 目标点击字符数（2-5） |

#### 生成响应示例

```json
{
    "code": 0,
    "message": "ok",
    "data": {
        "key": "captcha_click_xxxx...",
        "type": "click",
        "image": "data:image/png;base64,...",
        "target_text": "请依次点击：春、天、花、开",
        "width": 280,
        "height": 180,
        "expires_in": 300
    }
}
```

#### 前端集成代码

```html
<div class="captcha-click">
    <p id="click-hint">请依次点击指定文字</p>
    <div style="position:relative;display:inline-block">
        <img id="click-canvas" src="" alt="点选验证码" style="cursor:crosshair" />
    </div>
</div>

<script>
let clickKey = '';
let clickPoints = [];

async function refreshClick() {
    const res = await fetch('/api/captcha/generate', { method: 'POST' });
    const json = await res.json();
    if (json.code === 0 && json.data.type === 'click') {
        clickKey = json.data.key;
        clickPoints = [];
        document.getElementById('click-canvas').src = json.data.image;
        document.getElementById('click-hint').textContent = json.data.target_text;
    }
}

// 监听点击事件，记录坐标
document.getElementById('click-canvas').addEventListener('click', async function(e) {
    const rect = this.getBoundingClientRect();
    const x = Math.round(e.clientX - rect.left);
    const y = Math.round(e.clientY - rect.top);
    
    clickPoints.push({ x, y });
    
    // 当点击次数达到目标数量时自动提交
    // 注意：实际应根据目标文字数量判断
});

async function verifyClick() {
    const res = await fetch('/api/captcha/verify', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ key: clickKey, answer: clickPoints })
    });
    return await res.json();
}

refreshClick();
</script>
```

---

### 4.5 SliderDriver — 滑块拼图验证码

#### 原理说明

生成带缺口的背景图和对应的滑块拼图块。用户拖动滑块到缺口位置完成验证。后端通过 x 坐标匹配（容差 ±5px）判断正误。

#### 关键参数

此模式使用固定尺寸：背景图 280×180px，滑块 44×44px。

#### 生成响应示例

```json
{
    "code": 0,
    "message": "ok",
    "data": {
        "key": "captcha_slider_xxxx...",
        "type": "slider",
        "bg_image": "data:image/png;base64,...",
        "slider_image": "data:image/png;base64,...",
        "slider_y": 85,
        "width": 280,
        "height": 180,
        "expires_in": 300
    }
}
```

#### 前端集成代码

```html
<div class="captcha-slider">
    <div id="slider-container" style="position:relative;width:280px;height:180px;overflow:hidden;border:1px solid #ddd">
        <img id="slider-bg" src="" style="width:100%;display:block" />
        <img id="slider-piece" src="" style="position:absolute;left:0;top:85px;width:44px;height:44px;cursor:grab" />
    </div>
    <div id="slider-track" style="margin-top:10px;height:40px;background:#e8e8e8;border-radius:20px;position:relative">
        <div id="slider-btn" style="position:absolute;left:0;top:0;width:40px;height:40px;background:#3b82f6;border-radius:50%;cursor:grab;display:flex;align-items:center;justify-content:center;color:#fff;font-size:20px">→</div>
        <span style="position:absolute;width:100%;text-align:center;line-height:40px;color:#999;pointer-events:none">拖动滑块完成拼图</span>
    </div>
</div>

<script>
let sliderKey = '';
let isDragging = false;

async function refreshSlider() {
    const res = await fetch('/api/captcha/generate', { method: 'POST' });
    const json = await res.json();
    if (json.code === 0 && json.data.type === 'slider') {
        sliderKey = json.data.key;
        document.getElementById('slider-bg').src = json.data.bg_image;
        document.getElementById('slider-piece').src = json.data.slider_image;
        document.getElementById('slider-piece').style.top = json.data.slider_y + 'px';
        resetSlider();
    }
}

function resetSlider() {
    document.getElementById('slider-btn').style.left = '0';
    document.getElementById('slider-piece').style.left = '0';
}

// 拖拽逻辑（简化版，实际项目建议使用成熟组件如 layui-slider 等）
const track = document.getElementById('slider-track');
const btn = document.getElementById('slider-btn');
const piece = document.getElementById('slider-piece');

btn.addEventListener('mousedown', () => isDragging = true);
document.addEventListener('mouseup', async () => {
    if (!isDragging) return;
    isDragging = false;
    
    // 计算滑块位置对应的 x 坐标
    const btnLeft = parseInt(btn.style.left || 0);
    const trackWidth = track.offsetWidth - btn.offsetWidth;
    const imgWidth = 280 - 44; // 背景宽度 - 滑块宽度
    const answerX = Math.round((btnLeft / trackWidth) * imgWidth);
    
    // 提交验证
    const res = await fetch('/api/captcha/verify', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ key: sliderKey, answer: answerX })
    });
    const json = await res.json();
    if (json.code !== 0) {
        alert(json.message);
        refreshSlider();
    } else {
        alert('验证通过！');
    }
});

document.addEventListener('mousemove', (e) => {
    if (!isDragging) return;
    const rect = track.getBoundingClientRect();
    let x = e.clientX - rect.left - 20;
    x = Math.max(0, Math.min(x, rect.width - 40));
    btn.style.left = x + 'px';
    
    // 同步移动滑块图片
    const pieceX = (x / (rect.width - 40)) * (280 - 44);
    piece.style.left = pieceX + 'px';
});

refreshSlider();
</script>
```

---

### 4.6 RotateDriver — 旋转验证码

#### 原理说明

生成一张随机旋转一定角度（-180° ~ 180°）的图片，图片中心叠加**红色十字箭头标记**（白色描边 + 半透明圆形底衬，指向正上方 = 正确方向，随图片一起旋转，程序图案与自定义图片均会叠加）。用户通过拖动或两侧左旋/右旋按钮将图片转回十字箭头朝上即可，后端通过角度匹配（容差 ±8°）判断正误。

#### 关键参数

此模式使用固定尺寸：160×160px。

#### 生成响应示例

```json
{
    "code": 0,
    "message": "ok",
    "data": {
        "key": "captcha_rotate_xxxx...",
        "type": "rotate",
        "image": "data:image/png;base64,...",
        "hint": "请旋转图片使十字箭头朝上",
        "size": 160,
        "expires_in": 300
    }
}
```

#### 前端集成代码

```html
<div class="captcha-rotate">
    <p style="color:#666;margin-bottom:8px">点击左右按钮或拖动旋转图片，使十字箭头朝上 ↑</p>
    <div id="rotate-container" style="width:160px;height:160px;margin:0 auto;overflow:hidden;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.1)">
        <img id="rotate-img" src="" style="width:100%;height:100%;transition:transform 0.05s linear" />
    </div>
</div>

<script>
let rotateKey = '';
let currentAngle = 0;
let startAngle = 0;
let isRotating = false;

async function refreshRotate() {
    const res = await fetch('/api/captcha/generate', { method: 'POST' });
    const json = await res.json();
    if (json.code === 0 && json.data.type === 'rotate') {
        rotateKey = json.data.key;
        document.getElementById('rotate-img').src = json.data.image;
        currentAngle = 0;
        updateRotation(0);
    }
}

function updateRotation(angle) {
    document.getElementById('rotate-img').style.transform = `rotate(${angle}deg)`;
}

// 旋转交互逻辑（基于鼠标/触摸位置计算角度）
const container = document.getElementById('rotate-container');

function getAngle(e) {
    const rect = container.getBoundingClientRect();
    const centerX = rect.left + rect.width / 2;
    const centerY = rect.top + rect.height / 2;
    const clientX = e.touches ? e.touches[0].clientX : e.clientX;
    const clientY = e.touches ? e.touches[0].clientY : e.clientY;
    return Math.atan2(clientY - centerY, clientX - centerX) * 180 / Math.PI;
}

container.addEventListener('mousedown', (e) => {
    isRotating = true;
    startAngle = getAngle(e) - currentAngle;
});
container.addEventListener('touchstart', (e) => {
    isRotating = true;
    startAngle = getAngle(e) - currentAngle;
});

document.addEventListener('mousemove', (e) => {
    if (!isRotating) return;
    currentAngle = getAngle(e) - startAngle;
    updateRotation(currentAngle);
});
document.addEventListener('touchmove', (e) => {
    if (!isRotating) return;
    currentAngle = getAngle(e) - startAngle;
    updateRotation(currentAngle);
});

document.addEventListener('mouseup', async () => {
    if (!isRotating) return;
    isRotating = false;
    
    // 归一化角度到 -180~180
    let normalizedAngle = ((currentAngle % 360) + 360) % 360;
    if (normalizedAngle > 180) normalizedAngle -= 360;
    
    const res = await fetch('/api/captcha/verify', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ key: rotateKey, answer: Math.round(normalizedAngle) })
    });
    const json = await res.json();
    if (json.code !== 0) {
        alert(json.message);
        refreshRotate();
    } else {
        alert('验证通过！');
    }
});
document.addEventListener('touchend', async () => {
    // 与 mouseup 相同逻辑
});

refreshRotate();
</script>
```

---

### 4.7 ClickButtonDriver — 点击按钮验证码

#### 原理说明

最简单的验证码模式，仅需用户点击按钮即可通过。适用于开发测试环境或低安全需求场景。**生产环境不建议使用**。

#### 特点

- 无需输入任何内容
- 始终返回验证通过
- 仅用于测试/调试目的

#### 生成响应示例

```json
{
    "code": 0,
    "message": "ok",
    "data": {
        "key": "captcha_clickbtn_xxxx...",
        "type": "click_button",
        "message": "点击按钮完成验证",
        "expires_in": 300
    }
}
```

#### 前端集成代码

```html
<div class="captcha-clickbtn">
    <button id="verify-btn" onclick="quickVerify()">点击完成验证</button>
    <span id="btn-status"></span>
</div>

<script>
let btnKey = '';

async function quickVerify() {
    const res = await fetch('/api/captcha/generate', { method: 'POST' });
    const json = await res.json();
    if (json.code === 0) {
        btnKey = json.data.key;
        
        // 直接提交验证（始终通过）
        const verifyRes = await fetch('/api/captcha/verify', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ key: btnKey, answer: 'clicked' })
        });
        const verifyJson = await verifyRes.json();
        document.getElementById('btn-status').textContent = 
            verifyJson.code === 0 ? '✅ 验证通过' : '❌ ' + verifyJson.message;
    }
}
</script>
```

---

## 5. API 接口文档

### 5.1 公共 API（无需认证）

#### 5.1.1 生成验证码

**接口地址**：`POST /api/captcha/generate`

**请求参数**：

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| driver | string | 否 | 指定验证码模式，可选值：image / math / chinese / click / slider / rotate / click_button。不传则使用后台默认配置 |

**说明**：通过 `driver` 参数可在同一应用中同时使用多种验证码模式，前端按需指定即可，无需修改后台配置。

**响应格式**：

| 字段 | 类型 | 说明 |
|------|------|------|
| code | int | 状态码，0 表示成功 |
| message | string | 提示信息 |
| data.key | string | 验证码唯一标识（后续校验必传） |
| data.type | string | 验证码类型（image/math/chinese/click/slider/rotate/click_button） |
| data.image | string | base64 编码的图片（image/math/chinese 类型） |
| data.bg_image | string | 背景图片 base64（slider 类型） |
| data.slider_image | string | 滑块图片 base64（slider 类型） |
| data.slider_y | int | 滑块 Y 坐标（slider 类型） |
| data.target_text | string | 点选提示文字（click 类型） |
| data.question | string | 算式文本（math 类型） |
| data.hint | string | 操作提示（rotate 类型） |
| data.width | int | 图片宽度 |
| data.height | int | 图片高度 |
| data.size | int | 图片尺寸（rotate 类型） |
| data.expires_in | int | 有效期（秒） |

**成功响应示例**：

```json
{
    "code": 0,
    "message": "ok",
    "data": {
        "key": "captcha_abc123def456...",
        "type": "image",
        "image": "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAA...",
        "width": 120,
        "height": 40,
        "expires_in": 300
    }
}
```

**错误响应**：

| HTTP 状态码 | 错误码 | 说明 |
|-------------|--------|------|
| 429 | 40002 | 操作过于频繁，请稍后再试（超过 IP 频率限制） |
| 500 | 40000 | 验证码生成失败（内部错误） |

**调用示例（cURL）**：

```bash
# 使用后台默认模式
curl -X POST http://your-domain.com/api/captcha/generate \
  -H "Content-Type: application/json"

# 指定滑块模式
curl -X POST http://your-domain.com/api/captcha/generate \
  -H "Content-Type: application/json" \
  -d '{"driver":"slider"}'
```

**调用示例（JavaScript）**：

```javascript
// 使用后台默认模式
const response = await fetch('/api/captcha/generate', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' }
});

// 指定验证码模式
const response = await fetch('/api/captcha/generate', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ driver: 'slider' })
});
const result = await response.json();
console.log(result.data.key);    // 保存用于校验
console.log(result.data.type);   // 返回实际使用的模式
```

---

#### 5.1.2 校验验证码

**接口地址**：`POST /api/captcha/verify`

**请求参数**：

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| key | string | 是 | 生成接口返回的唯一标识 |
| answer | mixed | 是 | 用户提交的答案（字符串/数组/数字，根据类型而定） |

**请求示例**：

```bash
# 字符验证码
curl -X POST http://your-domain.com/api/captcha/verify \
  -H "Content-Type: application/json" \
  -d '{"key":"captcha_abc123...","answer":"A3K9"}'

# 滑块验证码（answer 为 x 坐标数值）
curl -X POST http://your-domain.com/api/captcha/verify \
  -H "Content-Type: application/json" \
  -d '{"key":"captcha_slider...","answer":156}'

# 点选验证码（answer 为坐标数组）
curl -X POST http://your-domain.com/api/captcha/verify \
  -H "Content-Type: application/json" \
  -d '{"key":"captcha_click...","answer":[{"x":120,"y":80},{"x":200,"y":45}]}'
```

**成功响应**：

```json
{
    "code": 0,
    "message": "验证通过",
    "data": null
}
```

**失败响应**：

| HTTP 状态码 | 错误码 | 说明 |
|-------------|--------|------|
| 200 | 40001 | 验证码错误或已过期 / 缺少验证码标识 |

**错误响应示例**：

```json
{
    "code": 40001,
    "message": "验证码错误或已过期",
    "data": null
}
```

---

### 5.2 后台管理 API（需管理员认证）

#### 5.2.1 获取配置

**接口地址**：`GET /admin/cmspro/captcha/api/config`

**权限要求**：管理员认证

**响应示例**：

```json
{
    "code": 0,
    "message": "success",
    "data": {
        "driver": "image",
        "storage": "session",
        "length": "4",
        "math_difficulty": "easy",
        "expires_in": "300",
        "max_attempts": "5",
        "noise_level": "medium",
        "font_size": "20",
        "case_sensitive": "0",
        "image_width": "120",
        "image_height": "40"
    }
}
```

---

#### 5.2.2 更新配置

**接口地址**：`POST /admin/cmspro/captcha/api/config`

**权限要求**：管理员认证

**请求参数**：

| 参数 | 类型 | 必填 | 验证规则 | 说明 |
|------|------|------|----------|------|
| driver | string | 是 | in:image,math,chinese,click,slider,rotate,click_button | 验证码驱动类型 |
| storage | string | 是 | in:session,cache | 存储方式 |
| length | int | 否 | min:2,max:6 | 字符长度 |
| math_difficulty | string | 否 | in:easy,hard | 数学难度 |
| expires_in | int | 否 | min:60,max:3600 | 有效期（秒） |
| max_attempts | int | 否 | min:1,max:20 | 最大尝试次数 |
| noise_level | string | 否 | in:low,medium,high | 干扰强度 |
| font_size | int | 否 | min:10,max:40 | 字体大小 |
| case_sensitive | string | 否 | - | 是否区分大小写（"1"=是） |
| image_width | int | 否 | min:80,max:400 | 图片宽度 |
| image_height | int | 否 | min:30,max:200 | 图片高度 |

**请求示例**：

```bash
curl -X POST http://your-domain.com/admin/cmspro/captcha/api/config \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -d '{
    "driver": "slider",
    "storage": "cache",
    "expires_in": 180,
    "max_attempts": 3
  }'
```

**成功响应**：

```json
{
    "code": 0,
    "message": "配置保存成功",
    "data": null
}
```

---

#### 5.2.3 预览验证码

**接口地址**：`POST /admin/cmspro/captcha/api/preview`

**权限要求**：管理员认证

**说明**：使用当前配置生成一个验证码用于预览效果，不写入正式存储。

**响应格式**：与公开生成接口一致。

---

### 5.3 错误码一览表

| 错误码 | HTTP 状态码 | 说明 | 处理建议 |
|--------|-------------|------|----------|
| 0 | 200 | 成功 | 正常处理 |
| 40000 | 500 | 服务器内部错误 | 检查服务端日志 |
| 40001 | 200 | 验证码错误或已过期 | 提示用户重新获取验证码 |
| 40002 | 429 | 操作过于频繁 | 提示用户稍后再试，增加倒计时 |

---

## 6. 后台配置指南

### 6.1 配置项总览

访问路径：`后台管理 → 应用中心 → 验证码 → 设置`

设置页分为两个选项卡：

| 选项卡 | 内容 |
|--------|------|
| 基本设置 | 下方配置项表单、保存配置、预览效果（页内直接展示当前配置下的验证码样式） |
| 接口文档 | 当前配置摘要、API 端点、请求参数说明，以及按所选模式动态生成的前端集成代码（可一键复制） |

| 配置项 | 配置键 | 类型 | 默认值 | 说明 |
|--------|--------|------|--------|------|
| 验证码类型 | driver | select | image | 选择验证码驱动模式 |
| 存储方式 | storage | select | session | 验证码数据存储位置 |
| 字符长度 | length | number | 4 | 字符/汉字/目标数长度 |
| 数学难度 | math_difficulty | select | easy | 算术验证码难度 |
| 有效期 | expires_in | number | 300 | 验证码有效期（秒） |
| 最大尝试次数 | max_attempts | number | 5 | 单个验证码最大尝试次数 |
| 干扰强度 | noise_level | select | medium | 干扰线/噪点密度 |
| 字体大小 | font_size | number | 20 | 验证码字体大小（px） |
| 区分大小写 | case_sensitive | switch | off | 是否区分大小写 |
| 图片宽度 | image_width | number | 120 | 验证码图片宽度（px） |
| 图片高度 | image_height | number | 40 | 验证码图片高度（px） |
| 滑块拼图图片目录 | slider_image_dir | text | 空 | 滑块拼图自定义背景图片目录 |
| 旋转验证图片目录 | rotate_image_dir | text | 空 | 旋转验证码自定义图片目录 |

### 6.2 各配置项详细说明

#### 6.2.1 验证码类型（driver）

**可选值**：

| 值 | 名称 | 安全等级 | 适用场景 |
|----|------|----------|----------|
| image | 图片字符 | ⭐⭐⭐ | 通用场景，兼容性好 |
| math | 算术计算 | ⭐⭐⭐⭐ | 登录/注册，略高于字符 |
| chinese | 中文汉字 | ⭐⭐⭐⭐⭐ | 高安全场景，OCR 难度高 |
| click | 文字点选 | ⭐⭐⭐⭐ | 移动端友好 |
| slider | 滑块拼图 | ⭐⭐⭐⭐⭐ | 高安全，防自动化 |
| rotate | 旋转验证 | ⭐⭐⭐⭐⭐ | 高安全，交互性好 |
| click_button | 点击按钮 | ⭐ | 测试/开发环境 |

**推荐值**：
- 生产环境：`slider` 或 `image`
- 测试环境：`click_button`

#### 6.2.2 存储方式（storage）

**可选值**：

| 值 | 名称 | 说明 | 适用场景 |
|----|------|------|----------|
| session | Session 存储 | 使用 Laravel Session，依赖 Cookie | 单服务器部署、常规 Web 应用 |
| cache | Cache 存储 | 使用 Laravel Cache（Redis/Memcached等） | 多服务器集群、分布式部署、API 服务 |

**注意事项**：
- `session` 模式依赖客户端 Cookie，跨域场景可能有问题
- `cache` 模式无状态，更适合 API 化的前后端分离架构
- 切换存储方式后，已生成的验证码将失效

#### 6.2.3 字符长度（length）

**取值范围**：2 - 6

**影响范围**：ImageDriver、MathDriver（不影响）、ChineseDriver、ClickDriver

**推荐值**：

| 场景 | 推荐值 | 说明 |
|------|--------|------|
| 日常使用 | 4 | 平衡安全性和用户体验 |
| 高安全 | 5-6 | 增加破解难度 |
| 移动端 | 3-4 | 减少输入负担 |

#### 6.2.4 数学难度（math_difficulty）

**可选值**：

| 值 | 范围 | 示例 | 适用人群 |
|----|------|------|----------|
| easy | 1-9 | `3 + 5 = ?`, `8 - 2 = ?` | 所有用户 |
| hard | 10-99 | `23 + 45 = ?`, `67 - 18 = ?` | 需要更高难度时 |

**注意**：减法确保结果非负（自动交换被减数和减数）。

#### 6.2.5 有效期（expires_in）

**取值范围**：60 - 3600（秒）

**推荐值**：

| 场景 | 推荐值 | 说明 |
|------|--------|------|
| 登录验证 | 120-180 | 2-3 分钟足够 |
| 表单提交 | 300 | 5 分钟标准值 |
| 敏感操作 | 60-120 | 缩短有效期提高安全性 |

#### 6.2.6 最大尝试次数（max_attempts）

**取值范围**：1 - 20

**说明**：单个验证码允许的最大错误尝试次数，超过后自动失效。

**推荐值**：

| 场景 | 推荐值 | 说明 |
|------|--------|------|
| 通用 | 3-5 | 允许少量手误 |
| 高安全 | 1-2 | 严格限制 |
| 宽松 | 8-10 | 用户体验优先 |

#### 6.2.7 干扰强度（noise_level）

**可选值**及效果：

| 值 | 干扰线数 | 噪点数 | 效果描述 |
|----|----------|--------|----------|
| low | 2 条 | 30 个 | 轻微干扰，清晰易读 |
| medium | 4 条 | 80 个 | 中等干扰，推荐值 |
| high | 8 条 | 150 个 | 强干扰，较难识别 |

**影响范围**：ImageDriver、MathDriver、ChineseDriver

**注意**：过高的干扰强度可能导致正常用户也难以识别，建议根据实际反馈调整。

#### 6.2.8 字体大小（font_size）

**取值范围**：10 - 40（px）

**影响范围**：所有图片类型的驱动

**推荐值**：

| 图片尺寸 | 推荐字体 | 说明 |
|----------|----------|------|
| 小型（100×35） | 14-16 | 紧凑显示 |
| 标准（120×40） | 18-22 | 默认推荐 |
| 大型（200×60） | 24-32 | 更清晰的显示 |

#### 6.2.9 区分大小写（case_sensitive）

**可选值**：`1`（开启）/ `0`（关闭），默认关闭

**影响范围**：仅 ImageDriver（图片字符验证码）

**行为说明**：
- **关闭（`0`）**：生成时随机字符为大小写混合，图片上按原样绘制；校验时用户输入会先经
  `mb_strtolower(trim())` 归一，再与存储答案比较。因此输入 `abcd` 与 `ABCD` 均可通过。
- **开启（`1`）**：校验时不做任何大小写转换，用户必须按图片上显示的原始大小写输入。

**实现位置**：
- 生成：`Drivers/ImageDriver.php::generate()`，存储答案始终与图片绘制字符一致；
- 归一：`CaptchaService::verify()` 依据 `case_sensitive` 决定是否转小写，驱动内只做严格比较。

> **注意**：该配置为开关型字段，Layui 的 switch 在未勾选时不会提交该字段，
> 后端 `updateConfig` 已按「是否提交」显式判定布尔值，保证开关能真正关闭。

**建议**：默认关闭（`0`），降低用户输入门槛。开启时可提高安全性约 26 倍（理论上），但会显著增加用户挫败感。

#### 6.2.10 图片宽度/高度（image_width / image_height）

**取值范围**：
- 宽度：80 - 400 px
- 高度：30 - 200 px

**影响范围**：ImageDriver、MathDriver、ChineseDriver

**注意**：
- SliderDriver 和 RotateDriver 使用固定尺寸，不受此配置影响
- ClickDriver 使用固定尺寸 280×180
- 过小的尺寸可能导致文字重叠，过大会增加传输体积

#### 6.2.11 滑块拼图图片目录（slider_image_dir）

**说明**：滑块拼图验证码的自定义背景图片目录。默认使用程序生成的占位图片，配置后从指定目录中随机选取真实图片作为滑块背景。

- **默认值**：空（使用程序生成图片）
- **默认目录**：`public/apps/cmspro.captcha/slider`，应用内置图片位于 `Assets/slider/`
- **支持格式**：jpg / png / gif / webp
- **建议尺寸**：≥280×180px

#### 6.2.12 旋转验证图片目录（rotate_image_dir）

**说明**：旋转验证码的自定义图片目录。默认使用程序生成的方向性图片，配置后从指定目录中随机选取真实图片用于旋转验证。

- **默认值**：空（使用程序生成图片）
- **默认目录**：`public/apps/cmspro.captcha/rotate`，应用内置图片位于 `Assets/rotate/`
- **支持格式**：jpg / png / gif / webp
- **建议尺寸**：≥160×160px（正方形更佳）

### 6.3 推荐配置方案

#### 方案一：通用网站（推荐）

```json
{
    "driver": "image",
    "storage": "session",
    "length": 4,
    "expires_in": 300,
    "max_attempts": 5,
    "noise_level": "medium",
    "font_size": 20,
    "case_sensitive": "0",
    "image_width": 120,
    "image_height": 40
}
```

#### 方案二：高安全后台

```json
{
    "driver": "slider",
    "storage": "cache",
    "length": 4,
    "expires_in": 120,
    "max_attempts": 3,
    "noise_level": "high",
    "font_size": 20
}
```

#### 方案三：移动端 APP

```json
{
    "driver": "click",
    "storage": "cache",
    "length": 3,
    "expires_in": 180,
    "max_attempts": 5
}
```

#### 方案四：开发/测试环境

```json
{
    "driver": "click_button",
    "storage": "session",
    "expires_in": 300,
    "max_attempts": 10
}
```

---

## 7. 前端集成指南

### 7.1 通用封装函数

以下是一个通用的验证码封装，支持所有模式：

```javascript
/**
 * CmsPro 验证码前端工具类
 */
class CmsProCaptcha {
    constructor(options = {}) {
        this.apiBase = options.apiBase || '/api/captcha';
        this.onRefresh = options.onRefresh || (() => {});
        this.onVerify = options.onVerify || (() => {});
        this.currentKey = null;
        this.currentType = null;
        this.currentData = null;
    }

    /**
     * 生成新验证码
     * @param {string|null} driver 指定验证码模式，不传则使用后台默认配置
     * @returns {Promise<Object>} 验证码数据
     */
    async generate(driver = null) {
        try {
            const body = driver ? { driver } : {};
            const res = await fetch(`${this.apiBase}/generate`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(body)
            });
            const json = await res.json();

            if (json.code === 0) {
                this.currentKey = json.data.key;
                this.currentType = json.data.type;
                this.currentData = json.data;
                this.onRefresh(json.data);
                return json.data;
            } else {
                throw new Error(json.message || '生成失败');
            }
        } catch (error) {
            console.error('验证码生成失败:', error);
            throw error;
        }
    }

    /**
     * 校验验证码
     * @param {*} answer 用户答案
     * @returns {Promise<boolean>} 是否通过
     */
    async verify(answer) {
        if (!this.currentKey) {
            throw new Error('请先生成验证码');
        }

        try {
            const res = await fetch(`${this.apiBase}/verify`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    key: this.currentKey,
                    answer: answer
                })
            });
            const json = await res.json();
            const passed = json.code === 0;

            this.onVerify(passed, json);

            if (!passed) {
                // 验证失败自动刷新
                await this.generate();
            }

            return passed;
        } catch (error) {
            console.error('验证码校验失败:', error);
            throw error;
        }
    }

    /**
     * 获取当前验证码类型
     */
    getType() {
        return this.currentType;
    }
}

// 使用示例
const captcha = new CmsProCaptcha({
    onRefresh: (data) => {
        console.log('验证码已刷新:', data.type);
        // 根据 type 渲染不同的 UI
        switch (data.type) {
            case 'image':
            case 'math':
            case 'chinese':
                document.getElementById('captcha-display').innerHTML =
                    `<img src="${data.image}" />`;
                break;
            case 'slider':
                // 渲染滑块UI...
                break;
            case 'click':
                // 渲染点选UI...
                break;
            case 'rotate':
                // 渲染旋转UI...
                break;
            case 'click_button':
                document.getElementById('captcha-display').innerHTML =
                    `<button onclick="handleQuickVerify()">点击验证</button>`;
                break;
        }
    },
    onVerify: (passed, response) => {
        if (passed) {
            console.log('✅ 验证通过');
        } else {
            console.log('❌ 验证失败:', response.message);
        }
    }
});

// 初始化（使用后台默认模式）
captcha.generate();

// 或指定模式
captcha.generate('slider');
```

### 7.2 Layui 集成示例

```html
@verbatim
<div class="layui-form-item">
    <label class="layui-form-label">验证码</label>
    <div class="layui-input-inline" style="width: 150px">
        <input type="text" name="captcha" lay-verify="required" 
               placeholder="请输入验证码" autocomplete="off" 
               class="layui-input" id="captcha-input" />
    </div>
    <div class="layui-input-inline" style="width: 120px;vertical-align:middle">
        <img id="captcha-img" src="" style="cursor:pointer;height:38px;border-radius:4px" 
             title="点击刷新" onclick="refreshLayuiCaptcha()" />
    </div>
</div>
@endverbatim

<script>
let layuiCaptchaKey = '';

async function refreshLayuiCaptcha() {
    const res = await fetch('/api/captcha/generate', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ driver: 'image' })  // 指定图片模式
    });
    const json = await res.json();
    if (json.code === 0) {
        layuiCaptchaKey = json.data.key;
        document.getElementById('captcha-img').src = json.data.image;
    }
}

// Layui 表单提交
layui.use(['form', 'layer'], function(){
    var form = layui.form;
    var layer = layui.layer;
    
    form.on('submit(login)', async function(data){
        // 先验证验证码
        const verifyRes = await fetch('/api/captcha/verify', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                key: layuiCaptchaKey,
                answer: data.field.captcha
            })
        });
        const verifyJson = await verifyRes.json();
        
        if (verifyJson.code !== 0) {
            layer.msg(verifyJson.message, {icon: 2});
            refreshLayuiCaptcha();
            return false;
        }
        
        // 验证码通过，继续提交表单
        // ...
    });
});

// 页面加载时初始化
refreshLayuiCaptcha();
</script>
```

### 7.3 Vue 3 集成示例

```vue
<template>
    <div class="captcha-component">
        <!-- 图片验证码 -->
        <template v-if="captchaType === 'image' || captchaType === 'math' || captchaType === 'chinese'">
            <div class="captcha-image-wrap">
                <img :src="captchaImage" @click="handleRefresh" class="captcha-img" />
                <span class="refresh-tip" @click="handleRefresh">换一张</span>
            </div>
            <input v-model="userAnswer" type="text" :placeholder="placeholderText" />
        </template>

        <!-- 滑块验证码 -->
        <template v-if="captchaType === 'slider'">
            <div class="slider-captcha" ref="sliderContainer">
                <img :src="bgImage" class="slider-bg" />
                <img :src="sliderImage" class="slider-piece" 
                     :style="{ top: sliderY + 'px', left: sliderPosX + 'px' }" />
                <div class="slider-track" ref="sliderTrack">
                    <div class="slider-btn" ref="sliderBtn"
                         :style="{ left: btnPosX + 'px' }"
                         @mousedown="startDrag"
                         @touchstart.prevent="startDrag">
                        »
                    </div>
                </div>
            </div>
        </template>

        <!-- 点击按钮 -->
        <template v-if="captchaType === 'click_button'">
            <button @click="handleQuickVerify" class="btn-verify">
                {{ verified ? '✅ 已验证' : '点击完成验证' }}
            </button>
        </template>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';

const emit = defineEmits(['verified']);

// 状态
const captchaKey = ref('');
const captchaType = ref('');
const captchaImage = ref('');
const bgImage = ref('');
const sliderImage = ref('');
const sliderY = ref(0);
const userAnswer = ref('');
const verified = ref(false);

// 滑块相关
const sliderPosX = ref(0);
const btnPosX = ref(0);
const isDragging = ref(false);

// 计算属性
const placeholderText = computed(() => {
    switch (captchaType.value) {
        case 'math': return '输入计算结果';
        case 'chinese': return '输入图片中的汉字';
        default: return '请输入验证码';
    }
});

// 方法
async function handleRefresh() {
    const res = await fetch('/api/captcha/generate', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ driver: 'image' })  // 指定模式，或省略使用后台默认
    });
    const json = await res.json();
    if (json.code === 0) {
        const d = json.data;
        captchaKey.value = d.key;
        captchaType.value = d.type;
        captchaImage.value = d.image || '';
        bgImage.value = d.bg_image || '';
        sliderImage.value = d.slider_image || '';
        sliderY.value = d.slider_y || 0;
        verified.value = false;
        userAnswer.value = '';
        resetSlider();
    }
}

async function handleVerify(answer) {
    const res = await fetch('/api/captcha/verify', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ key: captchaKey.value, answer })
    });
    const json = await res.json();
    if (json.code === 0) {
        verified.value = true;
        emit('verified', true);
    } else {
        ElMessage.error(json.message);
        handleRefresh();
    }
    return json.code === 0;
}

async function handleQuickVerify() {
    await handleRefresh();
    await handleVerify('clicked');
}

// 滑块拖拽逻辑（简化版）
function startDrag(e) { isDragging.value = true; /* ... */ }
// ... 拖拽实现省略，参考前文 SliderDriver 集成代码 ...

function resetSlider() {
    sliderPosX.value = 0;
    btnPosX.value = 0;
}

onMounted(() => {
    handleRefresh();
});
</script>
```

---

## 8. PHP 端集成指南

### 8.1 在其他应用中调用 CaptchaService

#### 基本用法

```php
use App\Apps\CmsproCaptcha\CaptchaService;

class LoginController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function doLogin(Request $request)
    {
        // 1. 验证验证码
        $captchaService = new CaptchaService();
        $captchaValid = $captchaService->verify(
            $request->input('captcha_key'),
            $request->input('captcha_answer')
        );

        if (!$captchaValid) {
            return back()->withErrors(['captcha' => '验证码错误或已过期']);
        }

        // 2. 验证码通过，继续业务逻辑
        // ...
    }
}
```

#### 在中间件中使用

```php
<?php

namespace App\Http\Middleware;

use App\Apps\CmsproCaptcha\CaptchaService;
use Closure;
use Illuminate\Http\Request;

class VerifyCaptchaMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // 只对 POST 请求进行验证码校验
        if ($request->isMethod('post')) {
            $key = $request->input('captcha_key');
            $answer = $request->input('captcha_answer');

            if (empty($key) || empty($answer)) {
                return response()->json([
                    'code' => 40001,
                    'message' => '请完成验证码验证'
                ], 400);
            }

            $captchaService = new CaptchaService();
            if (!$captchaService->verify($key, $answer)) {
                return response()->json([
                    'code' => 40001,
                    'message' => '验证码错误或已过期'
                ], 400);
            }
        }

        return $next($request);
    }
}
```

#### 注册中间件

```php
// app/Http/Kernel.php 或 RouteServiceProvider
protected $routeMiddleware = [
    'captcha.verify' => \App\Http\Middleware\VerifyCaptchaMiddleware::class,
];

// 路由使用
Route::post('/login', [LoginController::class, 'doLogin'])
    ->middleware('captcha.verify');

Route::post('/register', [RegisterController::class, 'store'])
    ->middleware('captcha.verify');
```

### 8.2 读取当前配置

```php
$captchaService = new CaptchaService();
$config = $captchaService->getConfig();

// 输出:
// [
//     'driver' => 'image',
//     'storage' => 'session',
//     'length' => 4,
//     'math_difficulty' => 'easy',
//     'expires_in' => 300,
//     'max_attempts' => 5,
//     'noise_level' => 'medium',
//     'font_size' => 20,
//     'case_sensitive' => false,
//     'image_width' => 120,
//     'image_height' => 40,
// ]
```

### 8.3 直接生成验证码（用于自定义接口）

```php
use App\Apps\CmsproCaptcha\CaptchaService;

$captchaService = new CaptchaService();

// 使用后台默认配置生成
$data = $captchaService->generate();

// 或指定模式生成
$data = $captchaService->generate('slider');

// $data 结构:
// [
//     'key' => 'captcha_xxxxxx...',      // 唯一标识
//     'type' => 'slider',                 // 实际使用的类型
//     'bg_image' => 'data:image/png;base64,...',
//     'slider_image' => 'data:image/png;base64,...',
//     'slider_y' => 85,
//     'expires_in' => 300,
// ]

// 将 key 传递给前端，用户提交时带回校验
$isValid = $captchaService->verify($data['key'], $userInput);
```

### 8.4 自定义验证逻辑

如果需要在其他应用中实现特殊的验证逻辑，可以直接实例化特定的 Driver：

```php
use App\Apps\CmsproCaptcha\Drivers\ImageDriver;
use App\Apps\CmsproCaptcha\CaptchaData;

// 直接使用 ImageDriver
$driver = new ImageDriver();
$config = [
    'length' => 6,
    'image_width' => 160,
    'image_height' => 50,
    'noise_level' => 'high',
    'font_size' => 24,
];

$captchaData = $driver->generate($config);

// 获取答案（注意：生产环境中不应直接暴露答案）
$answer = $captchaData->answer;  // 如 "A3K9M2"

// 获取渲染数据
$renderData = $driver->render($captchaData);
// ['image' => 'data:image/png;base64,...', 'width' => 160, 'height' => 50]

// 校验（不区分大小写比较）
$result = $driver->verify('a3k9m2', $answer);
// bool(true)  — 假设 case_sensitive = false
```

---

## 9. 安全机制

### 9.1 安全措施详解

#### 9.1.1 IP 频率限制

- **机制**：使用 Laravel RateLimiter 实现
- **规则**：同一 IP 地址每分钟最多请求 **10 次**生成接口
- **触发后果**：返回 HTTP 429 状态码
- **防护对象**：防止恶意用户频繁刷验证码消耗服务器资源
- **配置位置**：`CaptchaController::generate()` 方法

```php
// 核心实现
RateLimiter::attempt(
    'captcha-generate:' . $request->ip(),
    $perMinute = 10,
    function () { return true; }
);
```

#### 9.1.2 单次验证码尝试次数限制

- **机制**：每次校验递增计数器
- **规则**：单个验证码最多允许 **5 次**（可配置）错误尝试
- **触发后果**：超过限制后验证码自动删除，需重新获取
- **防护对象**：防止暴力枚举答案
- **配置项**：`max_attempts`

```php
// 核心实现
$currentAttempts = $this->storage->incrementAttempts($key);
if ($currentAttempts > $maxAttempts) {
    $this->storage->delete($key);
    return false;
}
```

#### 9.1.3 防重放机制

- **机制**：验证成功后立即从存储中删除验证码数据
- **效果**：同一个验证码只能使用一次
- **防护对象**：防止截获有效验证码后重复使用

```php
if ($result) {
    $this->storage->delete($key);  // 立即删除
}
```

#### 9.1.4 过期自动失效

- **机制**：每个验证码带有过期时间戳
- **规则**：默认 **300 秒**（5分钟）有效期
- **效果**：超时的验证码在校验时会被拒绝并清理
- **配置项**：`expires_in`

```php
// 校验时检查
if (time() > ($stored['expires_at'] ?? 0)) {
    $this->storage->delete($key);
    return false;
}
```

#### 9.1.5 验证日志记录

- **机制**：每次校验都会记录日志到数据库
- **记录内容**：验证码 Key、类型、IP 地址、结果、时间
- **用途**：安全审计、异常检测、问题排查
- **存储表**：`app_cmspro_captcha_logs`

```php
CaptchaLog::create([
    'key' => substr($key, 0, 64),
    'type' => $config['driver'],
    'ip' => $request->ip(),
    'result' => $result ? 1 : 0,
    'attempt_count' => 1,
]);
```

#### 9.1.6 易混淆字符排除

- **机制**：ImageDriver 自动排除易混淆字符
- **排除列表**：`0, O, o, 1, I, i, L, l`
- **可用字符集**：`ABCDEFGHJKMNPQRSTUVWXYZ23456789`
- **效果**：降低用户输入错误率

### 9.2 安全最佳实践建议

#### ✅ 推荐做法

1. **生产环境使用高安全模式**
   - 优先选择 `slider`、`rotate`、`chinese` 等高安全驱动
   - 设置较短的有效期（120-180秒）
   - 减少最大尝试次数（3次）

2. **使用 Cache 存储**
   - 分布式部署时必须使用 `cache` 模式
   - 确保 Cache 驱动（Redis）配置了适当的过期策略

3. **HTTPS 强制使用**
   - 验证码 API 务必通过 HTTPS 传输
   - 防止中间人截获验证码图片和 Key

4. **定期清理日志**
   - 验证日志表会持续增长，建议定期归档或清理
   - 可设置定时任务清理 30 天前的日志

5. **监控异常行为**
   - 关注单一 IP 的高频失败记录
   - 关注异常时段的大量验证请求

#### ❌ 避免做法

1. **不要在前端硬编码答案**
   - 绝对不要将验证码答案返回给前端
   - 不要在 URL 参数或 Cookie 中传递敏感信息

2. **不要延长有效期过长**
   - 最长不超过 10 分钟（600秒）
   - 过长的有效期增加被利用的风险

3. **不要在生产环境使用 click_button**
   - 此模式无任何安全保障
   - 仅限开发和测试环境使用

4. **不要忽略验证码校验**
   - 即使有其他安全措施（如 CSRF Token），也不应跳过验证码
   - 验证码是多层防御的重要组成部分

### 9.3 已知安全边界

| 威胁向量 | 防护等级 | 说明 |
|----------|----------|------|
| OCR 识别 | 中-高 | Image/Math/Chinese 有干扰元素；Slider/Rotate 为交互式 |
| 暴力枚举 | 高 | 频率限制 + 尝试次数限制 + 过期机制 |
| 重放攻击 | 高 | 一次性使用，验证即销毁 |
| 中间人攻击 | 取决于传输层 | 必须配合 HTTPS 使用 |
| 机器学习识别 | 中 | Slider/Rotate 相对更难自动化 |

---

## 10. 常见问题 FAQ

### Q1: 验证码图片显示不出来怎么办？

**可能原因及解决方案**：

1. **GD 库未安装**
   ```bash
   # 检查 GD 扩展是否加载
   php -m | grep gd
   
   # Ubuntu/Debian 安装
   sudo apt-get install php-gd
   
   # CentOS/RHEL 安装
   sudo yum install php-gd
   ```

2. **字体文件缺失**
   - 确认 `Assets/fonts/captcha.ttf` 文件存在
   - 缺失时会降级使用内建字体，但显示效果较差

3. **base64 数据过大**
   - 检查图片尺寸配置是否过大
   - 建议宽度不超过 200px

4. **输出缓冲问题**
   - 确认 `ob_start()` / `ob_get_clean()` 正常工作
   - 检查是否有提前输出的内容

---

### Q2: 验证码总是校验失败？

**排查步骤**：

1. **确认 Key 传递正确**
   - 前端必须保存生成接口返回的 `key`
   - 校验时必须携带相同的 `key`

2. **检查大小写问题**
   - 若「大小写敏感」为关闭（`0`），输入小写应当可以正常通过；
     若此时小写仍失败，先核查数据库实际值：
     ```sql
     SELECT value FROM config_items WHERE code = 'app_cmspro_captcha_case_sensitive';
     ```
   - 该字段为开关型，未勾选时前端不提交，历史缺陷会导致永远停留在 `'1'`（无法关闭），
     现已修复为「未提交即视为关闭」。若线上仍为 `'1'` 且并非本意，
     可通过后台重新保存一次（切换一次开关）或直接更新：
     ```sql
     UPDATE config_items SET value = '0' WHERE code = 'app_cmspro_captcha_case_sensitive';
     ```
   - 建议默认关闭此选项以改善用户体验

3. **检查是否过期**
   - 默认有效期 300 秒（5分钟）
   - 用户操作过慢会导致验证码过期

4. **检查尝试次数**
   - 默认最多 5 次尝试机会
   - 超过后验证码自动失效

5. **查看日志定位问题**
   ```sql
   SELECT * FROM app_cmspro_captcha_logs 
   ORDER BY create_time DESC LIMIT 20;
   ```

---

### Q3: 如何切换验证码类型？

**方法一：后台配置**

1. 登录后台管理系统
2. 进入「应用中心」→「验证码」→「设置」
3. 在「验证证码类型」下拉框中选择目标类型
4. 保存配置

**方法二：直接修改数据库**

```sql
UPDATE config_items 
SET value = 'slider' 
WHERE code = 'app_cmspro_captcha_driver';
```

修改后清除缓存生效：
```bash
php artisan cache:clear
```

---

### Q4: Session 和 Cache 存储如何选择？

| 对比维度 | Session | Cache |
|----------|---------|-------|
| 实现复杂度 | 低 | 中 |
| 跨服务器共享 | ❌ 不支持 | ✅ 支持 |
| 依赖 Cookie | ✅ 需要 | ❌ 不需要 |
| 内存占用 | 随用户量线性增长 | 受 TTL 控制 |
| 适用场景 | 单机部署 | 集群/API 服务 |

**选择建议**：
- 传统单体 Web 应用 → `session`
- 前后端分离 / API 服务 / 多服务器部署 → `cache`

---

### Q5: 如何自定义验证码样式？

**调整图片尺寸**：

```php
// 通过后台配置或直接修改
'image_width' => 160,   // 加宽
'image_height' => 50,   // 加高
```

**调整干扰强度**：

```php
'noise_level' => 'high'  // low / medium / high
```

**更换字体文件**：

将自定义 TTF 字体文件放入 `Assets/fonts/` 目录，然后修改各 Driver 中的字体路径引用：

```php
$fontFile = __DIR__ . '/../Assets/fonts/your-custom-font.ttf';
```

**注意**：修改核心 Driver 代码属于侵入性变更，建议通过继承方式扩展：

```php
use App\Apps\CmsproCaptcha\Drivers\ImageDriver as BaseImageDriver;

class CustomImageDriver extends BaseImageDriver
{
    protected function getFontFile(): string
    {
        return resource_path('fonts/my-font.ttf');
    }
}
```

---

### Q6: 验证码在高并发下性能如何？

**性能特点**：

1. **CPU 密集型操作**：GD 绘图消耗 CPU 资源
2. **内存占用**：每张图片约 50-200KB（base64 后）
3. **存储压力**：Session 模式随在线用户增长

**优化建议**：

1. **启用 OPcache**：加速 PHP 代码执行
2. **使用 Redis 作为 Cache 驱动**：高性能读写
3. **合理设置过期时间**：缩短 TTL 减少存储占用
4. **考虑异步生成**：极高并发场景可预生成验证码池
5. **监控资源使用**：关注 CPU 和内存指标

**预估性能**（参考值）：

| 环境 | QPS（生成接口） |
|------|-----------------|
| 2核4G | ~100-200 |
| 4核8G | ~300-500 |
| 8核16G | ~800-1500 |

*注：实际性能受图片尺寸、干扰强度等因素影响*

---

### Q7: 如何添加自定义验证码驱动？

按照策略模式，只需实现 `CaptchaDriverInterface` 接口：

```php
<?php

namespace App\Apps\CmsproCaptcha\Drivers;

use App\Apps\CmsproCaptcha\CaptchaData;
use App\Apps\CmsproCaptcha\Contracts\CaptchaDriverInterface;

class MyCustomDriver implements CaptchaDriverInterface
{
    public function generate(array $config): CaptchaData
    {
        // 1. 生成验证码逻辑
        // 2. 返回 CaptchaData 对象
        
        return CaptchaData::create(
            key: 'custom_' . bin2hex(random_bytes(8)),
            answer: 'correct_answer',
            renderData: [
                // 渲染所需的数据
            ],
            ttl: $config['expires_in'] ?? 300
        );
    }

    public function verify(mixed $answer, mixed $storedData): bool
    {
        // 校验逻辑
        return true;
    }

    public function render(CaptchaData $data): array
    {
        return $data->renderData;
    }
}
```

然后在 `CaptchaService` 的 `DRIVER_MAP` 中注册：

```php
private const DRIVER_MAP = [
    // ... 已有驱动
    'my_custom' => \App\Apps\CmsproCaptcha\Drivers\MyCustomDriver::class,
];
```

---

### Q8: 数据库日志表结构？

```sql
CREATE TABLE `app_cmspro_captcha_logs` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `key` varchar(64) NOT NULL COMMENT '验证码标识（截断）',
    `type` varchar(20) NOT NULL DEFAULT '' COMMENT '验证码类型',
    `ip` varchar(45) NOT NULL DEFAULT '' COMMENT '客户端IP',
    `result` tinyint NOT NULL DEFAULT 0 COMMENT '结果：0失败 1成功',
    `attempt_count` int NOT NULL DEFAULT 0 COMMENT '尝试次数',
    `create_time` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ip` (`ip`),
    KEY `idx_create_time` (`create_time`),
    KEY `idx_result` (`result`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='验证码验证日志';
```

---

### Q9: 验证码支持国际化/多语言吗？

当前版本的验证码文字提示为中文。如需支持多语言：

1. **前端提示文字**：在前端代码中根据语言切换文案即可
2. **中文汉字验证码**：本身即为中文，不支持切换为其他语言
3. **算术验证码**：使用阿拉伯数字和运算符号，天然跨语言
4. **图片字符验证码**：使用英文字母，可考虑增加多语言字符集

---

### Q10: 如何禁用验证码功能？

**临时禁用（不改代码）**：

将驱动设置为 `click_button` 模式，用户只需点击即可通过：

```sql
UPDATE config_items 
SET value = 'click_button' 
WHERE code = 'app_cmspro_captcha_driver';
```

**代码层面跳过**：

在业务逻辑中判断配置：

```php
$captchaService = new CaptchaService();
$config = $captchaService->getConfig();

if ($config['driver'] === 'click_button') {
    // 跳过真正的验证码校验
    $captchaValid = true;
} else {
    $captchaValid = $captchaService->verify($key, $answer);
}
```

---

## 附录

### A. 文件结构索引

```
app/Apps/CmsproCaptcha/
├── Assets/
│   └── fonts/
│       └── captcha.ttf              # TTF 字体文件
├── Config/
│   └── captcha.php                  # 默认配置文件
├── Contracts/
│   ├── CaptchaDriverInterface.php   # 驱动接口定义
│   └── StorageInterface.php         # 存储接口定义
├── Controllers/
│   ├── Admin/
│   │   └── SettingController.php    # 后台设置控制器
│   └── CaptchaController.php        # 公开 API 控制器
├── Drivers/
│   ├── ChineseDriver.php            # 中文汉字验证码
│   ├── ClickButtonDriver.php        # 点击按钮验证码
│   ├── ClickDriver.php              # 文字点选验证码
│   ├── ImageDriver.php              # 图片字符验证码
│   ├── MathDriver.php               # 算术计算验证码
│   ├── RotateDriver.php             # 旋转验证码
│   └── SliderDriver.php             # 滑块拼图验证码
├── Migrations/
│   └── 2026_06_15_000001_create_app_cmspro_captcha_logs_table.php
├── Models/
│   └── CaptchaLog.php               # 日志模型
├── Routes/
│   ├── admin.php                    # 后台路由
│   └── api.php                      # 公开 API 路由
├── Storages/
│   ├── CacheStorage.php             # Cache 存储实现
│   └── SessionStorage.php           # Session 存储实现
├── Views/
│   └── Admin/
│       ├── demo.blade.php          # Demo 体验页面
│       └── setting.blade.php       # 后台设置页面
├── CaptchaData.php                  # 数据传输对象
├── CaptchaService.php               # 核心服务类
├── Install.php                      # 安装/卸载脚本
├── ServiceProvider.php              # 服务提供者
├── icon.svg                         # 应用图标
└── manifest.json                    # 应用清单
```

### B. 版本历史

| 版本 | 日期 | 变更说明 |
|------|------|----------|
| 1.1.3 | 2026-11-06 | 修复图片字符验证码大小写校验：①`ImageDriver::verify()` 不再无条件转小写，改为由 `CaptchaService` 依据 `case_sensitive` 配置归一；②修复后台「大小写敏感」开关无法关闭（Layui 未勾选不提交字段，后端按空值跳过导致永远停留 `'1'`）；③生成时存储答案改为与图片绘制字符一致 |
| 1.1.0 | 2026-08-12 | 文档审查更新：补充 `slider_image_dir`、`rotate_image_dir` 两个新增配置项说明（滑块/旋转自定义图片目录），后台配置项由 11 项更新为 13 项 |
| 1.0.0 | 2026-06-15 | 初始版本，包含 7 种验证码驱动 |

### C. 相关链接

- [CmsPro 官方文档](../README.md)
- [CmsPro 应用开发规范](./CmsPro-v5-应用开发文档.md)
- [设计规格说明书](./superpowers/specs/2026-06-15-cmspro-captcha-design.md)

---

> **文档维护**：本文档由 CmsPro 团队维护，如有疑问或建议请联系开发团队。
> **最后更新**：2026-08-12
