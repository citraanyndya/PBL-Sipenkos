/* Halaman login tunggal (tanpa pilihan tab role Penghuni / Pengelola).
   Menyediakan kompatibilitas sementara pada field hidden "tipe" agar akun pengelola (mis. "admin")
   tetap dapat masuk sebelum backend menyatukan tabel pengelola & penghuni ke tabel users. */
document.addEventListener("DOMContentLoaded", function () {
  "use strict";
  var form = document.getElementById("form-login-tunggal");
  var inputUser = document.getElementById("username");
  var inputTipe = document.getElementById("login-tipe-compat");
  if (!form || !inputUser || !inputTipe) return;

  function sinkronTipe() {
    var u = inputUser.value.trim().toLowerCase();
    var isPengelola = u === "admin" || u.indexOf("admin") === 0 || u === "pengelola" || window.location.hash === "#pengelola";
    inputTipe.value = isPengelola ? "pengelola" : "penghuni";
  }

  inputUser.addEventListener("input", sinkronTipe);
  form.addEventListener("submit", sinkronTipe);
  sinkronTipe();
});
