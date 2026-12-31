<?php
/**
 * Compte à rebours de rapidité (départ prioritaire avant 16h00 — livré en 3 à 5 jours max à 20 €).
 * Intégré sur les fiches produits (sous le bouton Ajouter au panier) et sur /panier/.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="bb-countdown" class="bb-countdown" style="background:#fef3c7;border:1px solid #f59e0b;border-radius:8px;padding:10px 14px;font-size:14px;color:#92400e;margin:12px 0;">
	⚡ Commandez dans les <strong id="bb-timer" data-bb-timer>--h --m --s</strong> pour un départ prioritaire — <strong>Livré en 3 à 5 jours max (20 €)</strong>
</div>
<script>
(function () {
	if (window.__bbCountdownInit) return;
	window.__bbCountdownInit = true;
	function updateCountdown() {
		var now = new Date();
		var cutoff = new Date(now);
		cutoff.setHours(16, 0, 0, 0);
		if (now >= cutoff) {
			cutoff.setDate(cutoff.getDate() + 1);
		}
		var diff = cutoff - now;
		var h = Math.floor(diff / 3600000);
		var m = Math.floor((diff % 3600000) / 60000);
		var s = Math.floor((diff % 60000) / 1000);
		var txt = String(h).padStart(2, '0') + 'h ' + String(m).padStart(2, '0') + 'm ' + String(s).padStart(2, '0') + 's';
		var els = document.querySelectorAll('#bb-timer, [data-bb-timer]');
		for (var i = 0; i < els.length; i++) {
			els[i].textContent = txt;
		}
	}
	updateCountdown();
	setInterval(updateCountdown, 1000);
})();
</script>
