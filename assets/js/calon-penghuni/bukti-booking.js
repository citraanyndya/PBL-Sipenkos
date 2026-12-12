/* Tombol "Cetak / Simpan PDF" pada Bukti Booking (skrip inline diblokir CSP, jadi dipasang dari file ini). */
(function () {
  "use strict";
  var tombol = document.getElementById("btnCetak");
  if (tombol) tombol.addEventListener("click", function () { window.print(); });
})();
