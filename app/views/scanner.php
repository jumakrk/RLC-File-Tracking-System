<header class="page-head">
  <div><h1>Scan files</h1><p class="muted">Point the camera at a label, or use a USB/Bluetooth scanner. Each scan is applied straight away.</p></div>
</header>

<div class="scanner-grid">
  <section class="card scanner-card">
    <div class="seg seg-lg" role="tablist" data-scan-mode>
      <button type="button" class="is-on" data-mode="take"><?= icon('handoff') ?>Take custody</button>
      <?php if (can('custody.return') || can('custody.desk_mode')): ?><button type="button" data-mode="return"><?= icon('return') ?>Check in</button><?php endif; ?>
      <button type="button" data-mode="lookup"><?= icon('search') ?>Just look up</button>
    </div>
    <div class="viewfinder" id="viewfinder">
      <div id="reader"></div>
      <div class="vf-frame" aria-hidden="true"><i></i><i></i><i></i><i></i><span class="vf-laser"></span></div>
      <div class="vf-idle" data-vf-idle>
        <?= icon('camera') ?>
        <button class="btn btn-orange btn-lg" data-start-camera>Start camera</button>
        <small class="muted">Works on phones and laptops. Your browser will ask for camera permission once.</small>
      </div>
    </div>
    <form class="manual-scan" data-manual-scan>
      <?= icon('qr') ?>
      <input name="code" placeholder="Scanner gun input, or type a file number" autocomplete="off" autofocus>
      <button class="btn btn-primary">Go</button>
    </form>
  </section>

  <section class="card">
    <header class="card-head"><h2>This session</h2><span class="muted small" data-scan-count>0 scans</span></header>
    <ol class="scan-log" data-scan-log>
      <li class="empty-sm" data-empty><?= icon('scan') ?><p>Scanned files appear here.</p></li>
    </ol>
  </section>
</div>
<?php $scripts = ['https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js', asset('js/scanner.js')]; ?>
