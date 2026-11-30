<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<title>File labels · RLC Advocates LLP</title>
<link rel="stylesheet" href="https://api.fontshare.com/v2/css?f[]=satoshi@500,700&display=swap">
<style>
  @page { size: <?= $layout === 'sheet' ? 'A4' : '62mm 29mm' ?>; margin: 0; } /* A4 3 x 8 sheets (e.g. 70 x 37 mm, 24 per sheet) are edge-to-edge */
  * { box-sizing: border-box; }
  body { margin: 0; font-family: 'Satoshi', Arial, sans-serif; color: #0A1628; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .toolbar { position: sticky; top: 0; display: flex; gap: 12px; align-items: center; padding: 12px 16px; background: #0D1D1F; color: #fff; font-size: 14px; }
  .toolbar button { background: #FF5D00; color: #fff; border: 0; border-radius: 8px; padding: 8px 16px; font: inherit; font-weight: 700; cursor: pointer; }
  .sheet { display: grid; grid-template-columns: repeat(3, 70mm); grid-auto-rows: 37mm; width: 210mm; margin: 0 auto; }
  .spine .label { width: 62mm; height: 29mm; page-break-after: always; }
  .label { display: grid; grid-template-columns: auto 1fr; gap: 2.5mm; align-items: center; padding: 2.5mm 3mm; overflow: hidden; position: relative; }
  .sheet .label { width: 70mm; height: 37mm; }
  .label .qr { width: 26mm; height: 26mm; }
  .spine .label .qr { width: 23mm; height: 23mm; }
  .label .qr img, .label .qr canvas { width: 100% !important; height: 100% !important; }
  .meta { min-width: 0; display: flex; flex-direction: column; gap: 0.8mm; }
  .no { font-weight: 700; font-size: 10.5pt; letter-spacing: -0.01em; line-height: 1.1; word-break: break-all; }
  .vol { display: inline-block; background: #FF5D00; color: #fff; border-radius: 1mm; padding: 0 1.2mm; font-size: 7pt; margin-left: 1mm; vertical-align: middle; }
  .title { font-size: 7pt; line-height: 1.2; max-height: 3.6em; overflow: hidden; }
  .client { font-size: 6.5pt; color: #0047AB; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .brand { display: flex; align-items: center; gap: 1.2mm; font-size: 5.5pt; color: #555; margin-top: 0.5mm; }
  .brand img { height: 3.2mm; }
  .bar { position: absolute; left: 0; top: 0; bottom: 0; width: 1.2mm; background: #0047AB; }
  .conf { color: #c0392b; font-weight: 700; font-size: 6pt; }
  @media print { .toolbar { display: none; } .sheet { margin: 0 auto; } }
  @media screen { body { background: #e9eef3; } .sheet, .spine { background: #fff; margin: 16px auto; box-shadow: 0 6px 30px rgba(10,22,40,.12); } .sheet .label, .spine .label { outline: 1px dashed #cfd8e3; } .spine { width: 62mm; } }
</style>
</head>
<body>
<div class="toolbar">
  <strong><?= count($files) ?> label<?= count($files) === 1 ? '' : 's' ?></strong>
  <span>Print at 100% scale (turn off “Fit to page”).</span>
  <button onclick="window.print()">Print</button>
</div>
<div class="<?= $layout ?>">
  <?php for ($i = 0; $i < $skip; $i++): ?><div class="label"></div><?php endfor; ?>
  <?php foreach ($files as $file): ?>
    <div class="label">
      <span class="bar"></span>
      <div class="qr" data-qr="<?= e(abs_url('s/' . $file['qr_token'])) ?>"></div>
      <div class="meta">
        <div class="no"><?= e($file['file_no']) ?><?php if ((int) $file['volume'] > 1): ?><span class="vol">VOL <?= (int) $file['volume'] ?></span><?php endif; ?></div>
        <?php if ($file['client_name']): ?><div class="client"><?= e($file['client_name']) ?></div><?php endif; ?>
        <div class="title"><?= e($file['title']) ?></div>
        <?php if ($file['is_confidential']): ?><div class="conf">PRIVILEGED AND CONFIDENTIAL</div><?php endif; ?>
        <div class="brand"><img src="<?= e(asset('img/rlc-r-monogram.png')) ?>" alt="">Scan to take custody</div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
  document.querySelectorAll('[data-qr]').forEach(function (el) {
    new QRCode(el, { text: el.dataset.qr, width: 256, height: 256, colorDark: '#0A1628', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M });
  });
</script>
</body>
</html>
