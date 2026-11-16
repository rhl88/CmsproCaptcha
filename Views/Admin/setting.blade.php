<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>验证码设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    /* 选项卡内容区与内嵌面板样式 */
    .captcha-tab-content { padding: 18px 0 0; }
    .panel-block { border: 1px solid #eef2f7; border-radius: 6px; padding: 16px 18px; background: #fff; }
    .panel-block .panel-title { font-size: 14px; font-weight: 600; color: #1e293b; margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px solid #f1f5f9; }
    .panel-block .panel-title i { color: #16b777; margin-right: 6px; }
    .doc-toolbar { text-align: right; margin-bottom: 12px; }
    .doc-section { margin-bottom: 18px; }
    .doc-section:last-child { margin-bottom: 0; }
    .doc-section-title { font-weight: 600; margin-bottom: 8px; color: #1e293b; }
    .doc-section-title i { color: #16b777; margin-right: 6px; }
    .doc-box { background: #f8fafc; border-radius: 6px; padding: 12px 16px; font-size: 13px; color: #475569; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">
            验证码设置
            <span style="float:right;font-weight:normal;">
                <a href="/admin/cmspro/captcha/demo" target="_blank" class="layui-btn layui-btn-sm layui-btn-warm" style="vertical-align:middle;">
                    <i class="fa fa-flask"></i> 体验 Demo
                </a>
            </span>
        </div>
        <div class="layui-card-body">
            <div class="layui-tab layui-tab-brief" lay-filter="captchaTab">
                <ul class="layui-tab-title">
                    <li class="layui-this"><i class="fa fa-cog"></i> 基本设置</li>
                    <li><i class="fa fa-book"></i> 接口文档</li>
                </ul>
                <div class="layui-tab-content captcha-tab-content">

                    {{-- 选项卡一：基本设置（配置表单 + 预览效果） --}}
                    <div class="layui-tab-item layui-show">
                        <form class="layui-form" lay-filter="captchaFilter" id="captchaForm">
                            <div class="layui-form-item">
                                <label class="layui-form-label">验证码模式</label>
                                <div class="layui-input-block">
                                    <select name="driver" lay-filter="driver" lay-verify="required">
                                        <option value="">请选择</option>
                                        <option value="image">图片字符验证码</option>
                                        <option value="math">算术计算验证码</option>
                                        <option value="chinese">中文汉字验证码</option>
                                        <option value="click">文字点选验证码</option>
                                        <option value="slider">滑块拼图验证码</option>
                                        <option value="rotate">旋转验证码</option>
                                        <option value="click_button">点击按钮验证码</option>
                                    </select>
                                </div>
                            </div>

                            <div class="layui-form-item">
                                <label class="layui-form-label">存储方式</label>
                                <div class="layui-input-block">
                                    <select name="storage" lay-verify="required">
                                        <option value="session">Session 存储</option>
                                        <option value="cache">Cache/Redis 存储</option>
                                    </select>
                                </div>
                            </div>

                            <div class="layui-form-item">
                                <label class="layui-form-label">字符长度</label>
                                <div class="layui-input-block">
                                    <input type="number" name="length" class="layui-input" placeholder="2-6" min="2" max="6" value="4">
                                </div>
                            </div>

                            <div class="layui-form-item" id="mathDifficultyField">
                                <label class="layui-form-label">算术难度</label>
                                <div class="layui-input-block">
                                    <select name="math_difficulty">
                                        <option value="easy">简单（一位数）</option>
                                        <option value="hard">困难（两位数）</option>
                                    </select>
                                </div>
                            </div>

                            <div class="layui-form-item">
                                <label class="layui-form-label">有效期（秒）</label>
                                <div class="layui-input-block">
                                    <input type="number" name="expires_in" class="layui-input" placeholder="60-3600" min="60" max="3600" value="300">
                                </div>
                            </div>

                            <div class="layui-form-item">
                                <label class="layui-form-label">最大尝试次数</label>
                                <div class="layui-input-block">
                                    <input type="number" name="max_attempts" class="layui-input" placeholder="1-20" min="1" max="20" value="5">
                                </div>
                            </div>

                            <div class="layui-form-item" id="noiseLevelField">
                                <label class="layui-form-label">干扰强度</label>
                                <div class="layui-input-block">
                                    <select name="noise_level">
                                        <option value="low">低</option>
                                        <option value="medium" selected>中</option>
                                        <option value="high">高</option>
                                    </select>
                                </div>
                            </div>

                            <div class="layui-form-item">
                                <label class="layui-form-label">字体大小(px)</label>
                                <div class="layui-input-block">
                                    <input type="number" name="font_size" class="layui-input" placeholder="10-40" min="10" max="40" value="20">
                                </div>
                            </div>

                            <div class="layui-form-item" id="caseSensitiveField">
                                <label class="layui-form-label">大小写敏感</label>
                                <div class="layui-input-block">
                                    <input type="checkbox" name="case_sensitive" lay-skin="switch" lay-text="ON|OFF" value="1">
                                </div>
                            </div>

                            <div class="layui-form-item" id="imageSizeField">
                                <label class="layui-form-label">图片尺寸</label>
                                <div class="layui-input-inline" style="width: 100px;">
                                    <input type="number" name="image_width" class="layui-input" placeholder="宽" min="80" max="400" value="120">
                                </div>
                                <div class="layui-form-mid">-</div>
                                <div class="layui-input-inline" style="width: 100px;">
                                    <input type="number" name="image_height" class="layui-input" placeholder="高" min="30" max="200" value="40">
                                </div>
                            </div>

                            <div class="layui-form-item" id="sliderImageDirField" style="display:none;">
                                <label class="layui-form-label">滑块拼图图片目录</label>
                                <div class="layui-input-block">
                                    <input type="text" name="slider_image_dir" class="layui-input"
                                        placeholder="留空默认使用 public/apps/cmspro.captcha/slider 目录"
                                        style="max-width:500px;" value="">
                                    <div class="layui-form-mid layui-word-aux">支持 jpg/png/gif/webp 格式，每次随机选取一张。建议尺寸 ≥ 280×180px</div>
                                </div>
                            </div>

                            <div class="layui-form-item" id="rotateImageDirField" style="display:none;">
                                <label class="layui-form-label">旋转验证图片目录</label>
                                <div class="layui-input-block">
                                    <input type="text" name="rotate_image_dir" class="layui-input"
                                        placeholder="留空默认使用 public/apps/cmspro.captcha/rotate 目录"
                                        style="max-width:500px;" value="">
                                    <div class="layui-form-mid layui-word-aux">支持 jpg/png/gif/webp 格式，每次随机选取一张。建议尺寸 ≥ 160×160px（正方形更佳）</div>
                                </div>
                            </div>

                            <div class="layui-form-item">
                                <div class="layui-input-block">
                                    <button class="layui-btn layui-btn-normal" lay-submit lay-filter="saveConfig">
                                        <i class="fa fa-save"></i> 保存配置
                                    </button>
                                    <button type="button" class="layui-btn layui-btn-warm" id="previewBtn">
                                        <i class="fa fa-eye"></i> 预览效果
                                    </button>
                                </div>
                            </div>
                        </form>

                        {{-- 预览区域 --}}
                        <div class="panel-block" style="margin-top:18px;">
                            <div class="panel-title"><i class="fa fa-eye"></i>预览效果</div>
                            <div id="previewArea" style="text-align:center;min-height:100px;padding:20px;">
                                <span style="color:#999;">点击「预览效果」查看当前配置下的验证码样式</span>
                            </div>
                        </div>
                    </div>

                    {{-- 选项卡二：接口文档（接入说明） --}}
                    <div class="layui-tab-item">
                        <div class="doc-toolbar">
                            <button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="copyUsageBtn">
                                <i class="fa fa-copy"></i> 复制集成代码
                            </button>
                        </div>

                        <div id="usageArea">
                            <!-- 当前配置摘要 -->
                            <div class="doc-section">
                                <div class="doc-section-title"><i class="fa fa-cog"></i>当前配置</div>
                                <div id="configSummary" class="doc-box">加载中…</div>
                            </div>

                            <!-- API 端点 -->
                            <div class="doc-section">
                                <div class="doc-section-title"><i class="fa fa-plug"></i>API 端点</div>
                                <div class="doc-box">
                                    <div style="margin-bottom:6px;">
                                        <span style="display:inline-block;background:#16a34a;color:#fff;padding:1px 8px;border-radius:3px;font-size:12px;font-weight:600;">POST</span>
                                        <code style="color:#1e293b;">{{ url('/api/captcha/generate') }}</code>
                                        <span style="color:#94a3b8;margin-left:8px;">生成验证码</span>
                                    </div>
                                    <div>
                                        <span style="display:inline-block;background:#16a34a;color:#fff;padding:1px 8px;border-radius:3px;font-size:12px;font-weight:600;">POST</span>
                                        <code style="color:#1e293b;">{{ url('/api/captcha/verify') }}</code>
                                        <span style="color:#94a3b8;margin-left:8px;">校验验证码</span>
                                    </div>
                                </div>
                            </div>

                            <!-- 请求参数 -->
                            <div class="doc-section">
                                <div class="doc-section-title"><i class="fa fa-list-alt"></i>请求参数</div>
                                <div class="doc-box">
                                    <div style="margin-bottom:10px;color:#64748b;font-weight:600;">生成验证码 POST /api/captcha/generate</div>
                                    <table class="layui-table" style="margin:0;" lay-size="sm">
                                        <thead><tr><th width="120">参数</th><th width="80">类型</th><th width="80">必填</th><th>说明</th></tr></thead>
                                        <tbody>
                                            <tr><td><code>driver</code></td><td>string</td><td>否</td><td>指定验证码模式，可选值：image / math / chinese / click / slider / rotate / click_button。不传则使用后台默认配置</td></tr>
                                        </tbody>
                                    </table>
                                    <div style="margin-top:12px;margin-bottom:10px;color:#64748b;font-weight:600;">校验验证码 POST /api/captcha/verify</div>
                                    <table class="layui-table" style="margin:0;" lay-size="sm">
                                        <thead><tr><th width="120">参数</th><th width="80">类型</th><th width="80">必填</th><th>说明</th></tr></thead>
                                        <tbody>
                                            <tr><td><code>key</code></td><td>string</td><td>是</td><td>生成时返回的验证码标识</td></tr>
                                            <tr><td><code>answer</code></td><td>mixed</td><td>是</td><td id="answerDesc">用户答案</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- 前端集成代码 -->
                            <div class="doc-section">
                                <div class="doc-section-title"><i class="fa fa-code"></i>前端集成代码</div>
                                <pre id="integrationCode" style="background:#1e293b;color:#e2e8f0;border-radius:6px;padding:16px;font-size:12px;line-height:1.6;overflow-x:auto;max-height:400px;white-space:pre;margin:0;"></pre>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'element', 'jquery', 'layer'], function(){
    var form = layui.form;
    var element = layui.element;
    var layer = layui.layer;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    // 页面加载时获取当前配置
    $.get('/admin/cmspro/captcha/api/config', function(res){
        if(res.code === 0){
            form.val('captchaFilter', res.data);
            toggleFields(res.data.driver);
            renderUsageInfo(res.data);
        }
    });

    // 模式切换时显示/隐藏相关字段
    form.on('select(driver)', function(data){
        toggleFields(data.value);
    });

    function toggleFields(driver) {
        var showForImage = ['image', 'chinese', 'math'];
        $('#noiseLevelField').toggle($.inArray(driver, showForImage) !== -1);
        $('#caseSensitiveField').toggle(driver === 'image');
        $('#mathDifficultyField').toggle($.inArray(driver, ['math']) !== -1);
        $('#imageSizeField').toggle($.inArray(driver, showForImage) !== -1);
        $('#sliderImageDirField').toggle(driver === 'slider');
        $('#rotateImageDirField').toggle(driver === 'rotate');
    }

    // 保存配置
    form.on('submit(saveConfig)', function(data){
        $.ajax({
            url: '/admin/cmspro/captcha/api/config',
            type: 'POST',
            data: data.field,
            success: function(res){
                if(res.code === 0){
                    layer.msg('保存成功', {icon: 1});
                    renderUsageInfo(data.field);
                } else {
                    layer.msg(res.message || '保存失败', {icon: 2});
                }
            },
            error: function(){
                layer.msg('网络错误', {icon: 2});
            }
        });
        return false;
    });

    // 预览效果
    $('#previewBtn').on('click', function(){
        var formData = form.val('captchaFilter');

        $.ajax({
            url: '/admin/cmspro/captcha/api/config',
            type: 'POST',
            data: formData,
            success: function(){
                $.post('/admin/cmspro/captcha/api/preview', {}, function(res){
                    if(res.code === 0){
                        renderPreview(res.data);
                    } else {
                        $('#previewArea').html('<span style="color:red">' + (res.message || '预览失败') + '</span>');
                    }
                });
            }
        });
    });

    function renderPreview(data) {
        var html = '';
        var type = data.type || 'image';

        switch(type) {
            case 'image':
            case 'math':
            case 'chinese':
            case 'rotate':
                html = '<img src="' + data.image + '" style="border-radius:4px;border:1px solid #ddd;">';
                if(data.question) {
                    html = '<div style="margin-bottom:8px;font-size:14px;color:#666;">' + data.question + '</div>' + html;
                }
                if(data.hint) {
                    html = '<div style="margin-bottom:8px;font-size:14px;color:#666;">' + data.hint + '</div>' + html;
                }
                break;
            case 'click':
                html = '<div>' +
                    '<img src="' + data.image + '" style="border-radius:4px;border:1px solid #ddd;cursor:pointer;">' +
                    '<div style="margin-top:8px;font-size:14px;color:#2563eb;font-weight:bold;">' + (data.target_text || '') + '</div></div>';
                break;
            case 'slider':
                html = '<div style="display:inline-block;text-align:left;">' +
                    '<div style="position:relative;margin-bottom:10px;">' +
                    '<img src="' + data.bg_image + '" style="border-radius:4px;border:1px solid #ddd;">' +
                    '<img src="' + data.slider_image + '" style="position:absolute;top:' + data.slider_y + 'px;left:0;border-radius:4px;">' +
                    '</div>' +
                    '<div style="background:#e2e8f0;height:36px;border-radius:18px;position:relative;">' +
                    '<div style="background:#2563eb;width:40px;height:32px;border-radius:16px;position:absolute;top:2px;left:0;display:flex;align-items:center;justify-content:center;">' +
                    '<i class="fa fa-arrow-right" style="color:#fff;"></i></div></div></div>';
                break;
            case 'click_button':
                html = '<button type="button" class="layui-btn layui-btn-normal layui-btn-lg" disabled>' +
                    '<i class="fa fa-check-circle"></i> ' + (data.message || '点击按钮完成验证') + '</button>';
                break;
        }

        $('#previewArea').html(html);
    }

    // ========== 接口文档 ==========
    var modeNames = {
        image: '图片字符验证码', math: '算术计算验证码', chinese: '中文汉字验证码',
        click: '文字点选验证码', slider: '滑块拼图验证码', rotate: '旋转验证码', click_button: '点击按钮验证码'
    };

    var answerDescMap = {
        image: '字符串，用户输入的图片字符',
        math: '字符串，算术计算结果（纯数字）',
        chinese: '字符串，用户输入的中文汉字',
        click: 'JSON 数组，点击坐标，如 [{"x":10,"y":20},{"x":50,"y":60}]',
        slider: '字符串，滑块 X 偏移像素值，如 "128"',
        rotate: '字符串，旋转角度值，如 "90"',
        click_button: '固定字符串 "clicked"'
    };

    function renderUsageInfo(config) {
        var driver = config.driver || 'image';

        // 配置摘要
        var summaryItems = [
            ['验证码模式', modeNames[driver] || driver],
            ['存储方式', config.storage === 'cache' ? 'Cache/Redis' : 'Session'],
            ['有效期', (config.expires_in || 300) + ' 秒'],
            ['最大尝试次数', config.max_attempts || 5],
        ];
        if ($.inArray(driver, ['image', 'chinese', 'math']) !== -1) {
            summaryItems.push(['字符长度', config.length || 4]);
        }
        if (driver === 'image') {
            summaryItems.push(['大小写敏感', config.case_sensitive === '1' ? '是' : '否']);
        }
        if (driver === 'math') {
            summaryItems.push(['算术难度', config.math_difficulty === 'hard' ? '困难（两位数）' : '简单（一位数）']);
        }
        var summaryHtml = summaryItems.map(function(item) {
            return '<span style="margin-right:20px;"><strong>' + item[0] + '：</strong>' + item[1] + '</span>';
        }).join('');
        $('#configSummary').html(summaryHtml);

        // answer 参数说明
        $('#answerDesc').text(answerDescMap[driver] || '用户答案');

        // 前端集成代码
        var code = generateIntegrationCode(driver, config);
        $('#integrationCode').text(code);
    }

    function generateIntegrationCode(driver, config) {
        var lines = [];
        lines.push('<!-- 验证码前端集成示例（' + (modeNames[driver] || driver) + '模式） -->');
        lines.push('');
        lines.push('<!-- 1. HTML 结构 -->');
        lines.push('<div id="captchaContainer">');
        lines.push('  <img id="captchaImg" src="" alt="验证码" style="cursor:pointer;" onclick="refreshCaptcha()">');
        lines.push('  <input type="text" id="captchaAnswer" placeholder="请输入验证码">');
        lines.push('  <button onclick="verifyCaptcha()">提交验证</button>');
        lines.push('</div>');

        lines.push('');
        lines.push('// 2. JavaScript 逻辑');
        lines.push('var captchaKey = "";');
        lines.push('');
        lines.push('// 生成验证码');
        lines.push('function refreshCaptcha() {');
        lines.push('  $.post("/api/captcha/generate", { driver: "' + driver + '" }, function(res) {');
        lines.push('    if (res.code === 0) {');
        lines.push('      captchaKey = res.data.key;');

        switch (driver) {
            case 'image':
            case 'math':
            case 'chinese':
                lines.push('      $("#captchaImg").attr("src", res.data.image);');
                if (driver === 'math') {
                    lines.push('      // 算术题题目');
                    lines.push('      console.log(res.data.question);');
                }
                break;
            case 'click':
                lines.push('      $("#captchaImg").attr("src", res.data.image);');
                lines.push('      // 显示目标文字：res.data.target_text');
                lines.push('      // 点击图片记录坐标，存入 clickAnswers 数组');
                break;
            case 'slider':
                lines.push('      // 背景图：res.data.bg_image');
                lines.push('      // 滑块图：res.data.slider_image');
                lines.push('      // 滑块 Y 坐标：res.data.slider_y');
                break;
            case 'rotate':
                lines.push('      $("#captchaImg").attr("src", res.data.image);');
                lines.push('      // 拖动旋转图片，记录旋转角度');
                break;
            case 'click_button':
                lines.push('      // 显示按钮，点击即验证');
                break;
        }

        lines.push('    }');
        lines.push('  });');
        lines.push('}');
        lines.push('');
        lines.push('// 校验验证码');
        lines.push('function verifyCaptcha() {');

        switch (driver) {
            case 'image':
            case 'math':
            case 'chinese':
                lines.push('  var answer = $("#captchaAnswer").val().trim();');
                break;
            case 'click':
                lines.push('  var answer = JSON.stringify(clickAnswers);  // [{"x":10,"y":20},...]');
                break;
            case 'slider':
                lines.push('  var answer = String(sliderX);  // 滑块 X 偏移像素值');
                break;
            case 'rotate':
                lines.push('  var answer = String(Math.round(rotateAngle));  // 旋转角度');
                break;
            case 'click_button':
                lines.push('  var answer = "clicked";');
                break;
        }

        lines.push('  $.post("/api/captcha/verify", { key: captchaKey, answer: answer }, function(res) {');
        lines.push('    if (res.code === 0) {');
        lines.push('      // 验证通过');
        lines.push('      console.log("验证通过");');
        lines.push('    } else {');
        lines.push('      // 验证失败，刷新验证码');
        lines.push('      refreshCaptcha();');
        lines.push('    }');
        lines.push('  });');
        lines.push('}');
        lines.push('');
        lines.push('// 页面加载时生成验证码');
        lines.push('refreshCaptcha();');

        return lines.join('\n');
    }

    // 复制集成代码
    $('#copyUsageBtn').on('click', function(){
        var code = $('#integrationCode').text();
        if (!code) { layer.msg('暂无代码可复制', {icon: 2}); return; }
        if (navigator.clipboard) {
            navigator.clipboard.writeText(code).then(function(){
                layer.msg('已复制到剪贴板', {icon: 1});
            });
        } else {
            var textarea = document.createElement('textarea');
            textarea.value = code;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
            layer.msg('已复制到剪贴板', {icon: 1});
        }
    });
});
</script>
</body>
</html>