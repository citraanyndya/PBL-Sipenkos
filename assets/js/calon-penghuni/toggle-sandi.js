/* Tombol mata: tampilkan/sembunyikan kata sandi agar pengguna bisa memeriksa apa yang diketik.
   Di halaman registrasi, kolom konfirmasi juga menampilkan "cocok / belum sama" saat mengetik. */
(function () {
  "use strict";
  document.querySelectorAll("[data-toggle-sandi]").forEach(function (tombol) {
    var input = tombol.parentNode.querySelector("input");
    if (!input) return;
    tombol.addEventListener("click", function () {
      var tampil = input.type === "password";
      input.type = tampil ? "text" : "password";
      tombol.setAttribute("aria-pressed", tampil ? "true" : "false");
      tombol.setAttribute("aria-label", tampil ? "Sembunyikan kata sandi" : "Tampilkan kata sandi");
      tombol.textContent = tampil ? "🙈" : "👁";
    });
  });

  var sandi = document.getElementById("password"), ulang = document.getElementById("konfirmasi");
  if (sandi && ulang && sandi.autocomplete === "new-password") {
    var info = document.createElement("small");
    info.className = "status-cocok";
    info.setAttribute("aria-live", "polite");
    ulang.closest(".form-group").appendChild(info);
    var perbarui = function () {
      if (!ulang.value) { info.textContent = ""; info.className = "status-cocok"; return; }
      var cocok = ulang.value === sandi.value;
      info.textContent = cocok ? "✓ Kata sandi cocok" : "✕ Kata sandi belum sama";
      info.className = "status-cocok " + (cocok ? "cocok" : "beda");
    };
    sandi.addEventListener("input", perbarui);
    ulang.addEventListener("input", perbarui);
  }
})();
