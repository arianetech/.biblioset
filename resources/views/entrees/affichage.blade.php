<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><title>Entrée de la bibliothèque</title>
<style>body{font-family:system-ui,sans-serif;text-align:center;margin:0;padding:1rem;background:#fff;color:#111}
.codes{display:flex;flex-wrap:wrap;justify-content:center;gap:3rem;margin:1rem 0}h2{font-size:2.2rem;margin:.5rem}small{color:#555}</style></head>
<body><h1>Bibliothèque de l'ENSPD</h1>
<p>Scannez le code correspondant, à chaque entrée et à chaque sortie.</p>
<p id="avert" hidden style="background:#fff3cd;padding:.6rem;border-radius:.5rem">Attention : cette page est ouverte avec « localhost » ou « 127.0.0.1 ». Les téléphones ne pourront pas scanner. Ouvrez-la avec l'adresse IP de cet ordinateur, par exemple http://192.168.1.20:8002.</p>
<div class="codes"><div><h2>ENTRÉE</h2><canvas id="entree" aria-label="QR code d'entrée" role="img"></canvas></div>
<div><h2>SORTIE</h2><canvas id="sortie" aria-label="QR code de sortie" role="img"></canvas></div></div>
<small>Les codes se renouvellent automatiquement. Vos entrées et sorties (nom, matricule, heures) sont enregistrées et conservées 12 mois.</small>
<script src="{{ asset('js/qrcode.min.js') }}"></script>
<script>
if (/^(localhost|127\.|\[::1\])/.test(location.hostname)) { document.getElementById('avert').hidden = false; }
function maj() {
  fetch('{{ route('affichage.codes', $token) }}', {cache: 'no-store'}).then(function (r) { return r.json(); }).then(function (d) {
    ['entree', 'sortie'].forEach(function (s) { QRCode.toCanvas(document.getElementById(s), d[s], {width: Math.min(360, innerWidth / 2.4), margin: 2}); });
  }).catch(function () {});
}
maj(); setInterval(maj, 10000);
</script></body></html>
