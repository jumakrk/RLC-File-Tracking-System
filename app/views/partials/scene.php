<?php
// Decorative QR-style mark for the sign-in animation (not a real code).
$n = 21; $cells = '';
$finder = fn ($x, $y) => ($x < 7 && $y < 7) || ($x >= $n - 7 && $y < 7) || ($x < 7 && $y >= $n - 7);
for ($y = 0; $y < $n; $y++) {
    for ($x = 0; $x < $n; $x++) {
        if ($finder($x, $y)) {
            $lx = $x % 14 % 7; $ly = $y % 14 % 7;
            $on = $lx === 0 || $lx === 6 || $ly === 0 || $ly === 6 || ($lx >= 2 && $lx <= 4 && $ly >= 2 && $ly <= 4);
        } else {
            $on = ((($x * 7 + $y * 13 + $x * $y) % 5) < 2);
        }
        if ($on) $cells .= "<rect x='$x' y='$y' width='1' height='1'/>";
    }
}
?>
<div class="scene" aria-hidden="true">
  <div class="scene-file">
    <span class="sf-tab"></span>
    <div class="sf-body">
      <span class="sf-no">83/1/FW/2020</span>
      <span class="sf-line"></span>
      <span class="sf-line short"></span>
      <span class="sf-line" style="width:62%"></span>
      <span class="sf-qr"><svg viewBox="0 0 21 21" shape-rendering="crispEdges" fill="#0A1628"><?= $cells ?></svg></span>
    </div>
  </div>
  <div class="scene-phone">
    <div class="sp-screen">
      <span class="sp-notch"></span>
      <span class="sp-frame"><i></i><i></i><i></i><i></i></span>
      <span class="sp-laser"></span>
      <span class="sp-check"><?= icon('check') ?></span>
    </div>
  </div>
  <div class="scene-chip chip-custody">
    <span class="avatar">YOU</span>
    <span><strong>Now with you</strong><small>5th Floor · Room 7</small></span>
  </div>
  <div class="scene-chip chip-notify">
    <?= icon('bell') ?>
    <span><strong>Registry notified</strong><small>just now</small></span>
  </div>
</div>
