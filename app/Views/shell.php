<!doctype html>
<html lang="vi" data-theme="light">
<head>
<meta name="vizo-base" content="<?=htmlspecialchars(BASE_PATH, ENT_QUOTES)?>">
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#f5f7f8"><title>Vizo · Không gian học tập</title>
<link rel="stylesheet" href="<?=htmlspecialchars(BASE_PATH, ENT_QUOTES)?>/assets/vendor/bootstrap.min.css"><link rel="stylesheet" href="<?=htmlspecialchars(BASE_PATH, ENT_QUOTES)?>/assets/vendor/datatables.min.css"><link rel="stylesheet" href="<?=htmlspecialchars(BASE_PATH, ENT_QUOTES)?>/assets/fonts.css"><link rel="stylesheet" href="<?=htmlspecialchars(BASE_PATH, ENT_QUOTES)?>/assets/app.css">
<script src="<?=htmlspecialchars(BASE_PATH, ENT_QUOTES)?>/assets/preferences.js"></script>
<script src="<?=htmlspecialchars(BASE_PATH, ENT_QUOTES)?>/assets/vendor/sweetalert2.min.js" defer></script><script src="<?=htmlspecialchars(BASE_PATH, ENT_QUOTES)?>/assets/vendor/chart.min.js" defer></script><script src="<?=htmlspecialchars(BASE_PATH, ENT_QUOTES)?>/assets/vendor/jquery.min.js" defer></script><script src="<?=htmlspecialchars(BASE_PATH, ENT_QUOTES)?>/assets/vendor/datatables.min.js" defer></script><script src="<?=htmlspecialchars(BASE_PATH, ENT_QUOTES)?>/assets/autosave.js" defer></script><script src="<?=htmlspecialchars(BASE_PATH, ENT_QUOTES)?>/assets/app.js?v=<?=htmlspecialchars(\Vizo\Core\Contract::version(), ENT_QUOTES)?>" defer></script>
</head><body>
<a class="skip" href="#main">Đến nội dung chính</a>
<div id="app"><header class="site-header"><div class="shell"><a class="brand" href="/">VIZO</a></div></header><main class="shell" id="main" aria-busy="true"><h1>Đang mở Vizo…</h1><div class="skeleton"></div><div class="skeleton short"></div></main></div>
<dialog id="settings" aria-labelledby="settings-title"><div class="dialog-inner"><div class="dialog-head"><h2 id="settings-title">Giao diện và khả năng đọc</h2><button class="btn secondary" data-action="close-settings">Đóng</button></div><p>Áp dụng trên mọi trang Vizo của trình duyệt này.</p><label class="field">Màu giao diện<select id="theme-choice" aria-label="Màu giao diện"><option value="light">Sáng</option><option value="dark">Tối</option><option value="system">Theo thiết bị</option></select></label><label class="check"><input id="large-choice" type="checkbox">Tăng cỡ chữ</label><label class="check"><input id="motion-choice" type="checkbox">Giảm chuyển động</label><p class="small">Lần truy cập đầu dùng nền sáng. Vizo cũng tôn trọng cài đặt giảm chuyển động của thiết bị.</p></div></dialog>
<div id="toast" role="status" aria-live="polite"></div>
<noscript><p class="shell">Vizo cần JavaScript để lưu đáp án và kết nối với máy chủ. Bật JavaScript rồi tải lại trang.</p></noscript>
</body></html>
