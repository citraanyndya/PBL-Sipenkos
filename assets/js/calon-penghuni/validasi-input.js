/* Pembatas karakter di sisi browser (kemudahan pengguna). Aturan sebenarnya TETAP diperiksa ulang di server.
   - data-hanya-angka="nik" : hanya angka, maksimal 16 digit
   - data-hanya-angka="hp"  : hanya angka (dan "+" di awal), nomor seluler berawalan 08/62/+62; awalan "09"/"080" ditandai tidak valid */
(function () {
  "use strict";
  var NOMOR_HP = /^(?:\+62|62|0)8[1-9][0-9]{7,10}$/;

  function bersihkan(el) {
    var jenis = el.getAttribute("data-hanya-angka");
    var nilai = el.value;
    if (jenis === "nik") {
      nilai = nilai.replace(/\D+/g, "").slice(0, 16);
    } else if (jenis === "hp") {
      var plus = nilai.charAt(0) === "+" ? "+" : "";
      nilai = plus + nilai.replace(/\D+/g, "").slice(0, 13);
    }
    if (nilai !== el.value) el.value = nilai;
  }

  function periksa(el) {
    var jenis = el.getAttribute("data-hanya-angka");
    var pesan = "";
    if (jenis === "nik" && el.value !== "" && el.value.length !== 16) {
      pesan = "NIK harus tepat 16 digit (sekarang " + el.value.length + " digit).";
    } else if (jenis === "hp" && el.value !== "" && !NOMOR_HP.test(el.value)) {
      pesan = /^0?9/.test(el.value) ? "Nomor HP tidak valid: awalan 09 tidak dipakai. Gunakan awalan 08." : "Nomor HP tidak valid. Contoh: 081234567890 (10-13 digit).";
    }
    el.setCustomValidity(pesan);
    var kecil = el.parentNode.querySelector(".form-error-text");
    if (pesan) {
      if (!kecil) {
        kecil = document.createElement("span");
        kecil.className = "form-error-text";
        el.parentNode.appendChild(kecil);
      }
      kecil.textContent = pesan;
    } else if (kecil) {
      kecil.remove();
    }
  }

  document.querySelectorAll("[data-hanya-angka]").forEach(function (el) {
    el.addEventListener("input", function () { bersihkan(el); if (el.value.length >= 9 || el.getCustomValidity()) periksa(el); });
    el.addEventListener("blur", function () { bersihkan(el); periksa(el); });
    el.addEventListener("paste", function () { setTimeout(function () { bersihkan(el); periksa(el); }, 0); });
  });

  /* Konfirmasi kata sandi harus sama */
  var sandi = document.getElementById("password"), ulang = document.getElementById("konfirmasi");
  if (sandi && ulang) {
    var cek = function () { ulang.setCustomValidity(ulang.value && ulang.value !== sandi.value ? "Konfirmasi kata sandi tidak sama." : ""); };
    sandi.addEventListener("input", cek);
    ulang.addEventListener("input", cek);
  }
})();
