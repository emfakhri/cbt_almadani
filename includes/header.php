<?php require_once __DIR__.'/../config/config.php';require_once __DIR__.'/../config/session.php';$page_title=$page_title??APP_NAME; ?><!doctype html><html lang='id'><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title><?=htmlspecialchars($page_title)?> - <?=APP_NAME?></title><link rel='stylesheet' href='<?=BASE_URL?>assets/vendor/fontawesome-free/css/all.min.css'><link rel='stylesheet' href='<?=BASE_URL?>assets/css/sb-admin-2.css'><link rel='stylesheet' href='<?=BASE_URL?>assets/css/custom.css'></head><body><div id='wrapper' class='d-flex'>
<?php if (!empty($_SESSION['user_id'])): ?>
<script>
(function () {
    const heartbeatUrl = '<?= BASE_URL ?>auth/heartbeat.php';
    function sendHeartbeat() {
        fetch(heartbeatUrl, {method: 'GET', credentials: 'same-origin', cache: 'no-store'}).catch(function () {});
    }
    setInterval(sendHeartbeat, 60000);
})();
</script>
<?php endif; ?>
