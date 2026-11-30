<?php
// File labels in the same layout as the Wakili CMS label, with our scan-to-take QR code.
// Layouts: 'a4' = two labels per A4 page; 'single' = one label per page (label printers).
$single = $layout === 'single';
?><!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<title>File labels · RLC Advocates LLP</title>
<style>
  @page { size: <?= $single ? '180mm 100mm' : 'A4 portrait' ?>; margin: <?= $single ? '0' : '12mm 15mm' ?>; }
  * { box-sizing: border-box; }
  body { margin: 0; font-family: Arial, Helvetica, sans-serif; color: #000; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .toolbar { position: sticky; top: 0; z-index: 2; display: flex; gap: 12px; align-items: center; padding: 12px 16px; background: #0A1628; color: #fff; font-size: 14px; }
  .toolbar button { background: #FF5D00; color: #fff; border: 0; border-radius: 8px; padding: 8px 16px; font: inherit; font-weight: 700; cursor: pointer; }
  .sheet { width: 180mm; margin: 0 auto; display: flex; flex-direction: column; gap: 12mm; }
  .label {
    width: 180mm; height: 100mm; padding: 5mm 6mm 4mm; position: relative; overflow: hidden;
    border: 0.6mm solid #0047AB; border-radius: 2.5mm; break-inside: avoid; page-break-inside: avoid;
    display: flex; flex-direction: column;
  }
  .label.blank { border-color: transparent; }
  <?php if (!$single): ?>.label:nth-child(2n of .label) { break-after: page; page-break-after: always; }<?php else: ?>.label { break-after: page; page-break-after: always; margin: 0 auto; }<?php endif; ?>
  .firm { font-size: 17pt; font-weight: 700; line-height: 1.1; }
  .addr { font-size: 8.6pt; line-height: 1.45; margin-top: 1.4mm; }
  .grid {
    flex: 1; display: grid; margin-top: 4mm;
    grid-template-columns: 33% 30% 37%; grid-template-rows: 1fr 1.25fr 1fr 1fr 1fr;
    font-size: 9pt; line-height: 1.3;
  }
  .k { font-weight: 700; text-transform: uppercase; letter-spacing: .02em; align-self: start; padding-top: .6mm; }
  .v { align-self: start; padding-top: .6mm; padding-right: 3mm; word-break: break-word; }
  .span2 { grid-column: 2 / 4; }
  .qr { grid-column: 3; grid-row: 1 / 3; justify-self: end; align-self: start; width: 26mm; height: 26mm; margin-top: -1mm; }
  .qr img, .qr canvas { width: 100% !important; height: 100% !important; display: block; }
  .client-v { grid-column: 2; grid-row: 1; }
  .matter-v { grid-column: 2; grid-row: 2; }
  .pair { display: flex; gap: 2mm; }
  .pair .k { white-space: nowrap; }
  .pair .v { padding-right: 0; }
  .nowrap { white-space: nowrap; }
  .vol { font-weight: 700; }
  .conf { position: absolute; right: 6mm; top: 5mm; font-size: 7pt; font-weight: 700; color: #C8372D; letter-spacing: .05em; }
  .hint { position: absolute; right: 6mm; bottom: 3mm; font-size: 6.5pt; color: #555; }
  @media print { .toolbar { display: none; } body { background: #fff; } }
  @media screen { body { background: #e9eef3; } .sheet { padding: 16px 0 40px; } .label { background: #fff; box-shadow: 0 6px 24px rgba(10,22,40,.12); } .label.blank { background: transparent; box-shadow: none; outline: 1px dashed #b8c4d2; } }
</style>
</head>
<body>
<div class="toolbar">
  <strong><?= count($files) ?> label<?= count($files) === 1 ? '' : 's' ?></strong>
  <span><?= $single ? 'One label per page (180 x 100 mm).' : 'Two labels per A4 page.' ?> Print at 100% scale with “Fit to page” turned off.</span>
  <button onclick="window.print()">Print</button>
</div>
<div class="sheet">
  <?php for ($i = 0; $i < $skip; $i++): ?><div class="label blank"></div><?php endfor; ?>
  <?php foreach ($files as $file): ?>
    <div class="label">
      <?php if ($file['is_confidential']): ?><div class="conf">PRIVILEGED AND CONFIDENTIAL</div><?php endif; ?>
      <div class="firm">RLC Advocates LLP</div>
      <div class="addr">
        Blue Shield Towers, 5th Floor, Upperhill-Hospital Road, Nairobi<br>
        P.O. Box 3748-00200, Nairobi &nbsp;·&nbsp; 0207 800800 / 0115 800800
      </div>
      <div class="grid">
        <div class="k">Client:</div>
        <div class="v client-v"><?= e($file['client_name']) ?></div>
        <div class="qr" data-qr="<?= e(abs_url('s/' . $file['qr_token'])) ?>"></div>

        <div class="k">Matter:</div>
        <div class="v matter-v"><?= e($file['title']) ?></div>

        <div class="k">File:</div>
        <div class="v"><?= e($file['file_no']) ?><?php if ((int) $file['volume'] > 1): ?> <span class="vol">(Vol <?= (int) $file['volume'] ?>)</span><?php endif; ?></div>
        <div class="pair"><span class="k">Date opened:</span><span class="v nowrap"><?= e(fmt_date($file['opened_on'])) ?></span></div>

        <div class="k">Law type:</div>
        <div class="v span2"><?= e($file['practice_area']) ?></div>

        <div class="k">Responsible lawyer:</div>
        <div class="v"><?= e($file['advocate_name']) ?></div>
        <div class="pair"><span class="k">Authorizing lawyer:</span><span class="v"><?= e($file['authorizing_name']) ?></span></div>
      </div>
      <div class="hint">Scan to take custody</div>
    </div>
  <?php endforeach; ?>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
  document.querySelectorAll('[data-qr]').forEach(function (el) {
    new QRCode(el, { text: el.dataset.qr, width: 256, height: 256, colorDark: '#000000', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M });
  });
</script>
</body>
</html>
