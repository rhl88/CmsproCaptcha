<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>验证码体验 Demo</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <style>
        .demo-container { max-width: 900px; margin: 0 auto; }
        .demo-card { margin-bottom: 20px; }
        #captchaDisplay { min-height: 200px; display: flex; align-items: center; justify-content: center;
            background: #f8fafc; border-radius: 8px; border: 2px dashed #cbd5e1; padding: 24px; }
        #captchaDisplay img { border-radius: 6px; }
        .click-area { position: relative; display: inline-block; cursor: crosshair; }
        .click-mark { position: absolute; width: 22px; height: 22px; border-radius: 50%;
            background: rgba(37,99,235,0.3); border: 2px solid #2563eb; transform: translate(-50%, -50%);
            font-size: 11px; color: #2563eb; line-height: 18px; text-align: center; pointer-events: none; }
        .slider-area { position: relative; display: inline-block; }
        .slider-track { background: #e2e8f0; height: 40px; border-radius: 20px; position: relative; cursor: ew-resize; user-select: none; }
        .slider-thumb { width: 44px; height: 36px; background: linear-gradient(135deg,#2563eb,#3b82f6);
            border-radius: 18px; position: absolute; top: 2px; left: 0; cursor: grab; display: flex;
            align-items: center; justify-content: center; color: white; font-size: 16px; transition: box-shadow 0.15s; }
        .slider-thumb:active { cursor: grabbing; box-shadow: 0 2px 10px rgba(37,99,235,0.4); }
        .rotate-area { position: relative; display: inline-block; }
        #rotateWheel { width: 180px; height: 180px; border-radius: 50%; background: conic-gradient(from 0deg, #e2e8f0 0deg, transparent 90deg, #e2e8f0 90deg, transparent 180deg);
            position: relative; cursor: grab; user-select: none; touch-action: none; }
        #rotateWheel::before { content: ''; position: absolute; top: 50%; left: 50%; width: 60px; height: 60px;
            background: white; border-radius: 50%; transform: translate(-50%,-50%); box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .rotate-needle { position: absolute; top: 12px; left: 50%; width: 3px; height: 35px;
            background: #ef4444; transform-origin: bottom center; transform: translateX(-50%); border-radius: 2px; z-index: 2; }
        .result-badge { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 20px;
            font-size: 14px; font-weight: 600; }
        .result-success { background: #dcfce7; color: #166534; }
        .result-error { background: #fee2e2; color: #991b1b; }
        .mode-btn { transition: all 0.2s; }
        .mode-btn.active { background: #2563eb !important; color: white !important; border-color: #2563eb !important; }
        .log-entry { font-size: 13px; padding: 6px 10px; border-bottom: 1px solid #f1f5f9; }
        .log-entry:last-child { border-bottom: none; }
        .stat-number { font-size: 28px; font-weight: 700; color: #2563eb; }
    </style>
</head>
<body class="layui-layout-body">
<div class="pear-container demo-container">
    <!-- 模式选择 -->
    <div class="layui-card demo-card">
        <div class="layui-card-header">选择验证码模式</div>
        <div class="layui-card-body">
            <div id="modeButtons" style="display:flex;flex-wrap:wrap;">
                <button class="layui-btn mode-btn active" data-mode="image"><i class="fa fa-image"></i> 图片字符</button>
                <button class="layui-btn mode-btn layui-btn-normal" data-mode="math"><i class="fa fa-calculator"></i> 算术计算</button>
                <button class="layui-btn mode-btn layui-btn-normal" data-mode="chinese"><i class="fa fa-font"></i> 中文汉字</button>
                <button class="layui-btn mode-btn layui-btn-warm" data-mode="click"><i class="fa fa-hand-pointer-o"></i> 文字点选</button>
                <button class="layui-btn mode-btn layui-btn-warm" data-mode="slider"><i class="fa fa-arrows-h"></i> 滑块拼图</button>
                <button class="layui-btn mode-btn layui-btn-warm" data-mode="rotate"><i class="fa fa-refresh"></i> 旋转验证</button>
                <button class="layui-btn mode-btn layui-btn-danger" data-mode="click_button"><i class="fa fa-mouse-pointer"></i> 点击按钮</button>
            </div>
        </div>
    </div>

    <!-- 验证码展示区 -->
    <div class="layui-card demo-card">
        <div class="layui-card-header">
            验证码展示
            <span style="float:right;font-weight:normal;">
                <button class="layui-btn layui-btn-sm layui-btn-primary" id="refreshBtn">
                    <i class="fa fa-refresh"></i> 刷新验证码
                </button>
                <span style="color:#94a3b8;margin-left:10px;" id="timerHint"></span>
            </span>
        </div>
        <div class="layui-card-body">
            <div id="captchaDisplay">
                <span style="color:#94a3b8;"><i class="fa fa-arrow-up"></i> 点击上方按钮或「刷新验证码」开始体验</span>
            </div>

            <!-- 答案输入区（图片/算术/中文模式） -->
            <div id="inputArea" style="display:none;text-align:center;margin-top:20px;">
                <div style="display:inline-flex;align-items:center;gap:10px;">
                    <input type="text" id="answerInput" class="layui-input" style="width:200px;"
                        placeholder="请输入验证码..." autocomplete="off">
                    <button class="layui-btn layui-btn-normal" id="verifyBtn">
                        <i class="fa fa-check"></i> 校验
                    </button>
                </div>
            </div>

            <!-- 结果显示 -->
            <div id="resultArea" style="display:none;text-align:center;margin-top:16px;"></div>
        </div>
    </div>

    <!-- 统计面板 -->
    <div class="layui-card demo-card">
        <div class="layui-card-header">本次会话统计</div>
        <div class="layui-card-body">
            <div style="display:flex;justify-content:space-around;text-align:center;">
                <div><div class="stat-number" id="statTotal">0</div><div style="color:#64748b;font-size:13px;">总次数</div></div>
                <div><div class="stat-number" style="color:#16a34a;" id="statSuccess">0</div><div style="color:#64748b;font-size:13px;">通过</div></div>
                <div><div class="stat-number" style="color:#dc2626;" id="statFail">0</div><div style="color:#64748b;font-size:13px;">失败</div></div>
                <div><div class="stat-number" style="color:#7c3aed;" id="statRate">0%</div><div style="color:#64748b;font-size:13px;">通过率</div></div>
            </div>
        </div>
    </div>

    <!-- 操作日志 -->
    <div class="layui-card demo-card">
        <div class="layui-card-header">
            操作日志
            <span style="float:right;font-weight:normal;cursor:pointer;color:#94a3b8;" id="clearLogBtn">
                <i class="fa fa-trash-o"></i> 清空
            </span>
        </div>
        <div class="layui-card-body" style="padding:0;max-height:260px;overflow-y:auto;">
            <div id="logList"><div style="padding:20px;text-align:center;color:#94a3b8;">暂无记录</div></div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery', 'layer'], function(){
    var $ = layui.jquery;

    // 阻止页面上任何可能的隐式表单提交（避免 /undefined 404）
    $(document).on('submit', function(e){ e.preventDefault(); });

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    // 状态
    var currentMode = 'image';
    var currentKey = '';
    var stats = { total: 0, success: 0, fail: 0 };
    var logs = [];
    var countdownTimer = null;

    // ========== 模式切换 ==========
    $('.mode-btn').on('click', function(){
        $('.mode-btn').removeClass('active').addClass('layui-btn-normal layui-btn-warm layui-btn-danger');
        $(this).addClass('active').removeClass('layui-btn-normal layui-btn-warm layui-btn-danger');
        currentMode = $(this).data('mode');
        refreshCaptcha();
    });

    // ========== 刷新验证码 ==========
    $('#refreshBtn').on('click', refreshCaptcha);

    function refreshCaptcha() {
        $('#captchaDisplay').html('<span style="color:#94a3b8;"><i class="fa fa-spinner fa-spin"></i> 正在生成...</span>');
        $('#inputArea').hide();
        $('#resultArea').hide();
        if (countdownTimer) clearInterval(countdownTimer);
        $('#timerHint').text('');

        // 直接指定 driver 参数生成验证码
        $.post('/api/captcha/generate', { driver: currentMode }, function(res){
            if (res.code === 0) {
                renderCaptcha(res.data);
            } else {
                $('#captchaDisplay').html('<span style="color:#ef4444;">生成失败：' + (res.message || '未知错误') + '</span>');
            }
        }).fail(function(){
            $('#captchaDisplay').html('<span style="color:#ef4444;">请求失败</span>');
        });
    }

    // ========== 渲染不同类型的验证码 ==========
    function renderCaptcha(data) {
        currentKey = data.key || '';

        switch (currentMode) {

        case 'image':
        case 'math':
        case 'chinese':
            var html = '<div style="text-align:center;">';
            // 算术验证码图片内已绘制算式，无需重复显示文字
            if (data.question && currentMode !== 'math') {
                html += '<div style="font-size:16px;color:#475569;margin-bottom:12px;">' + data.question + '</div>';
            }
            if (data.hint) {
                html += '<div style="font-size:14px;color:#64748b;margin-bottom:12px;">' + data.hint + '</div>';
            }
            html += '<img src="' + data.image + '" style="border-radius:6px;border:1px solid #e2e8f0;">';
            html += '</div>';
            $('#captchaDisplay').html(html);
            $('#inputArea').show();
            $('#answerInput').val('').attr('placeholder', currentMode === 'math' ? '输入计算结果' : '请输入图中字符');
            break;

        case 'click':
            renderClickCaptcha(data);
            break;

        case 'slider':
            renderSliderCaptcha(data);
            break;

        case 'rotate':
            renderRotateCaptcha(data);
            break;

        case 'click_button':
            renderClickButton(data);
            break;
        }

        startCountdown(data.expires_in || 300);
    }

    // --- 文字点选 ---
    function renderClickCaptcha(data) {
        window._clickAnswers = [];
        var html = '<div style="text-align:center;">' +
            '<div style="font-size:14px;color:#2563eb;font-weight:bold;margin-bottom:12px;">' + (data.target_text || '') + '</div>' +
            '<div class="click-area" id="clickArea">' +
            '<img src="' + data.image + '" style="border-radius:6px;border:1px solid #e2e8f0;">' +
            '</div>' +
            '<div style="margin-top:10px;color:#64748b;font-size:13px;">' +
            '已点击：<span id="clickCount">0</span> 次 | ' +
            '<a href="javascript:;" style="color:#2563eb;" onclick="resetClick()">重置</a> | ' +
            '<a href="javascript:;" style="color:#2563eb;" onclick="refreshCaptcha()">刷新</a>' +
            '</div></div>';

        $('#captchaDisplay').html(html);
        $('#inputArea').show();
        $('#answerInput').val('');
        $('#answerInput').attr('placeholder', '点击图片中的文字后点校验');

        setTimeout(function() {
            $('#clickArea img').off('click.clickCaptcha').on('click.clickCaptcha', function(e) {
                var offset = $(this).offset();
                var x = Math.round(e.pageX - offset.left);
                var y = Math.round(e.pageY - offset.top);
                window._clickAnswers.push({ x: x, y: y });

                var mark = $('<div class="click-mark">' + window._clickAnswers.length + '</div>')
                    .css({ left: x, top: y });
                $('#clickArea').append(mark);
                $('#clickCount').text(window._clickAnswers.length);
            });
        }, 100);
    }

    window.resetClick = function() {
        window._clickAnswers = [];
        $('.click-mark').remove();
        $('#clickCount').text(0);
    };

    // --- 滑块拼图 ---
    var sliderAutoVerifyTimer = null;

    function renderSliderCaptcha(data) {
        window._sliderX = 0;
        var sliderY = data.slider_y || 60;
        var w = data.width || 280;

        var html = '<div class="slider-area" style="text-align:left;">' +
            '<div style="position:relative;margin-bottom:12px;display:inline-block;">' +
            '<img src="' + data.bg_image + '" style="border-radius:6px;border:1px solid #e2e8f0;display:block;">' +
            '<img src="' + data.slider_image + '" id="sliderPiece" style="position:absolute;top:' + sliderY + 'px;left:0;border-radius:4px;">' +
            '</div>' +
            '<div class="slider-track" id="sliderTrack" style="width:' + w + 'px;">' +
            '<div style="position:absolute;top:0;left:0;right:0;text-align:center;color:#94a3b8;font-size:12px;line-height:40px;pointer-events:none;z-index:1;" id="sliderHint">拖动滑块完成拼图</div>' +
            '<div class="slider-thumb" id="sliderThumb" style="position:relative;z-index:2;"><i class="fa fa-angle-double-right"></i></div>' +
            '</div></div>';

        $('#captchaDisplay').html(html);
        $('#inputArea').hide(); // 滑块模式不需要手动校验按钮

        initSlider(w);
    }

    function initSlider(trackWidth) {
        // 清理旧事件
        $(document).off('.sliderDemo');
        if (sliderAutoVerifyTimer) { clearTimeout(sliderAutoVerifyTimer); sliderAutoVerifyTimer = null; }

        var $track = $('#sliderTrack');
        var $thumb = $('#sliderThumb');
        var $piece = $('#sliderPiece');
        var $hint = $('#sliderHint');
        var dragging = false;
        var startX = 0;
        var thumbLeft = 0;
        var maxLeft = trackWidth - 44;

        function scheduleAutoVerify() {
            if (sliderAutoVerifyTimer) clearTimeout(sliderAutoVerifyTimer);
            sliderAutoVerifyTimer = setTimeout(function(){
                if (!dragging && window._sliderX > 5) {
                    $hint.html('<i class="fa fa-spinner fa-spin"></i> 校验中...');
                    doVerify(String(window._sliderX));
                }
            }, 1000);
        }

        $thumb.on('mousedown', function(e){
            dragging = true;
            startX = e.pageX;
            thumbLeft = parseInt($thumb.css('left')) || 0;
            if (sliderAutoVerifyTimer) clearTimeout(sliderAutoVerifyTimer);
            $hint.text('拖动滑块完成拼图');
            e.preventDefault();
        });

        $(document).on('mousemove.sliderDemo', function(e){
            if (!dragging) return;
            var delta = e.pageX - startX;
            var newLeft = Math.max(0, Math.min(maxLeft, thumbLeft + delta));
            $thumb.css('left', newLeft);
            $piece.css('left', newLeft);
            window._sliderX = newLeft;
        }).on('mouseup.sliderDemo', function(){
            if (dragging) {
                dragging = false;
                scheduleAutoVerify();
            }
        });
    }

    // --- 旋转验证 ---
    function renderRotateCaptcha(data) {
        window._rotateAngle = 0;

        var html = '<div class="rotate-area" style="text-align:center;">' +
            '<div style="margin-bottom:12px;color:#64748b;font-size:14px;">' + (data.hint || '') + '</div>' +
            '<div style="display:flex;align-items:center;justify-content:center;gap:10px;">' +
            '<button type="button" id="rotateLeft" title="向左旋转" ' +
            'style="width:36px;height:36px;border:1px solid #e2e8f0;border-radius:50%;background:#f8fafc;color:#2563eb;font-size:18px;line-height:1;cursor:pointer;flex:0 0 auto;">&#8634;</button>' +
            '<div style="position:relative;display:inline-block;">' +
            '<img src="' + data.image + '" id="rotateImg" style="border-radius:8px;border:1px solid #e2e8f0;width:' + (data.size || 160) + 'px;">' +
            '</div>' +
            '<button type="button" id="rotateRight" title="向右旋转" ' +
            'style="width:36px;height:36px;border:1px solid #e2e8f0;border-radius:50%;background:#f8fafc;color:#2563eb;font-size:18px;line-height:1;cursor:pointer;flex:0 0 auto;">&#8635;</button>' +
            '</div>' +
            '<div style="margin-top:16px;color:#475569;">' +
            '当前角度：<span id="rotateValue" style="font-weight:bold;color:#2563eb;">0</span>&deg;' +
            '&nbsp;&nbsp;<span style="color:#94a3b8;">|&nbsp;提示：点击按钮微调或按住连续旋转，使十字箭头朝上</span></div>' +
            '</div>';

        $('#captchaDisplay').html(html);
        $('#inputArea').show();
        $('#answerInput').val('');

        setTimeout(initRotate, 100);
    }

    function initRotate() {
        var $img = $('#rotateImg');
        var dragging = false;
        var startY = 0;

        // 旋转增量统一入口（CSS rotate 正值=顺时针）
        function apply(delta) {
            window._rotateAngle += delta;
            $img.css('transform', 'rotate(' + window._rotateAngle + 'deg)');
            $('#rotateValue').text(Math.round(((window._rotateAngle % 360) + 360) % 360));
        }

        // 左右按钮：单击 ±5° 微调，按住 400ms 后每 120ms 连续旋转
        $('#rotateLeft, #rotateRight').each(function () {
            var $btn = $(this);
            var step = $btn.attr('id') === 'rotateLeft' ? -5 : 5;
            var delayTimer = null, repeatTimer = null;

            function stopRepeat() {
                if (delayTimer) { clearTimeout(delayTimer); delayTimer = null; }
                if (repeatTimer) { clearInterval(repeatTimer); repeatTimer = null; }
            }

            $btn.on('mousedown touchstart', function (e) {
                e.preventDefault();
                apply(step);
                stopRepeat();
                delayTimer = setTimeout(function () {
                    repeatTimer = setInterval(function () { apply(step); }, 120);
                }, 400);
            });
            ['mouseup', 'mouseleave', 'touchend', 'touchcancel'].forEach(function (ev) {
                $btn.on(ev, stopRepeat);
            });
        });

        // 图片上下拖动同样可旋转
        $img.on('mousedown touchstart', function (e) {
            dragging = true;
            var oe = e.originalEvent;
            startY = (typeof e.pageY === 'number' && e.pageY) ? e.pageY
                : (oe.touches && oe.touches[0] ? oe.touches[0].pageY : 0);
            e.preventDefault();
        });

        $(document).on('mousemove.rotateDemo touchmove.rotateDemo', function (e) {
            if (!dragging) return;
            var oe = e.originalEvent;
            var y = (typeof e.pageY === 'number' && e.pageY) ? e.pageY
                : (oe.touches && oe.touches[0] ? oe.touches[0].pageY : null);
            if (y === null) return;
            apply((y - startY) * 1.5);
            startY = y;
        }).on('mouseup.rotateDemo touchend.rotateDemo touchcancel.rotateDemo', function () {
            dragging = false;
        });
    }

    // --- 点击按钮 ---
    function renderClickButton(data) {
        var html = '<div style="text-align:center;padding:30px;">' +
            '<p style="color:#64748b;margin-bottom:20px;font-size:15px;">' + (data.message || '点击下方按钮完成验证') + '</p>' +
            '<button type="button" class="layui-btn layui-btn-lg" id="theClickBtn" style="font-size:18px;border-radius:30px;background:linear-gradient(135deg,#2563eb,#7c3aed);">' +
            '<i class="fa fa-hand-pointer-o"></i> 点击完成验证' +
            '</button></div>';

        $('#captchaDisplay').html(html);
        $('#inputArea').hide();

        $('#theClickBtn').one('click', function(){
            $(this).prop('disabled', true)
                .html('<i class="fa fa-check-circle"></i> 验证通过')
                .css({ background: '#16a34a', cursor: 'default' });
            doVerify('clicked');
        });
    }

    // ========== 倒计时 ==========
    function startCountdown(seconds) {
        var remaining = seconds;
        function update() {
            if (remaining <= 0) {
                $('#timerHint').html('<span style="color:#ef4444;"><i class="fa fa-exclamation-triangle"></i> 已过期，请刷新</span>');
                clearInterval(countdownTimer);
                return;
            }
            var m = Math.floor(remaining / 60);
            var s = remaining % 60;
            $('#timerHint').html('<i class="fa fa-clock-o"></i> 剩余 ' + m + ':' + (s < 10 ? '0' : '') + s);
            remaining--;
        }
        update();
        countdownTimer = setInterval(update, 1000);
    }

    // ========== 校验 ==========
    $('#verifyBtn').on('click', function(){ doVerify($('#answerInput').val().trim()); });

    $('#answerInput').on('keydown', function(e){ if (e.keyCode === 13) { e.preventDefault(); doVerify($(this).val().trim()); } });

    function doVerify(answer) {
        if (!currentKey) {
            layer.msg('请先刷新验证码', { icon: 2 }); return;
        }

        // 根据模式组装答案
        var actualAnswer = answer;
        if (currentMode === 'click') {
            actualAnswer = JSON.stringify(window._clickAnswers || []);
        } else if (currentMode === 'slider') {
            actualAnswer = String(window._sliderX || 0);
        } else if (currentMode === 'rotate') {
            actualAnswer = String(Math.round(window._rotateAngle || 0));
        }

        $.post('/api/captcha/verify', { key: currentKey, answer: actualAnswer }, function(res){
            showResult(res.code === 0, res.message || (res.code === 0 ? '验证通过' : '验证失败'));
            addLog(currentMode, res.code === 0);

            stats.total++;
            if (res.code === 0) stats.success++; else stats.fail++;
            updateStats();

            // 自动刷新
            setTimeout(refreshCaptcha, 1200);
        }).fail(function(){
            showResult(false, '网络请求失败');
        });
    }

    // ========== 结果展示 ==========
    function showResult(success, message) {
        var icon = success ? 'fa-check-circle' : 'fa-times-circle';
        var cls = success ? 'result-success' : 'result-error';
        $('#resultArea').html(
            '<span class="result-badge ' + cls + '">' +
            '<i class="fa ' + icon + '"></i> ' + message + '</span>'
        ).show();
    }

    // ========== 统计更新 ==========
    function updateStats() {
        $('#statTotal').text(stats.total);
        $('#statSuccess').text(stats.success);
        $('#statFail').text(stats.fail);
        var rate = stats.total > 0 ? Math.round(stats.success / stats.total * 100) : 0;
        $('#statRate').text(rate + '%');
    }

    // ========== 日志 ==========
    function addLog(mode, success) {
        var modeNames = {
            image: '图片字符', math: '算术计算', chinese: '中文汉字',
            click: '文字点选', slider: '滑块拼图', rotate: '旋转验证', click_button: '点击按钮'
        };
        var time = new Date().toLocaleTimeString('zh-CN', { hour12: false });
        logs.unshift({ time: time, mode: modeNames[mode] || mode, success: success });
        renderLogs();
    }

    function renderLogs() {
        if (logs.length === 0) {
            $('#logList').html('<div style="padding:20px;text-align:center;color:#94a3b8;">暂无记录</div>');
            return;
        }
        var html = '';
        for (var i = 0; i < Math.min(logs.length, 50); i++) {
            var log = logs[i];
            html += '<div class="log-entry">' +
                '<span style="color:#94a3b8;margin-right:12px;">' + log.time + '</span>' +
                '<span style="background:#f1f5f9;padding:2px 8px;border-radius:4px;font-size:12px;margin-right:10px;">' + log.mode + '</span>' +
                (log.success ?
                    '<span style="color:#16a34a;"><i class="fa fa-check"></i> 通过</span>' :
                    '<span style="color:#dc2626;"><i class="fa fa-times"></i> 失败</span>') +
                '</div>';
        }
        $('#logList').html(html);
    }

    $('#clearLogBtn').on('click', function(){
        logs = [];
        stats = { total: 0, success: 0, fail: 0 };
        updateStats();
        renderLogs();
        layer.msg('已清空', { icon: 1 });
    });
});
</script>
</body>
</html>
