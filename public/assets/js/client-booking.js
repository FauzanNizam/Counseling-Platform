document.addEventListener("DOMContentLoaded", function () {
  const form = document.getElementById("bookingForm");

  if (!form) return;

  // ==========================================
  // 1. AMBIL ELEMEN FORM
  // ==========================================

  const tipeSesi = document.getElementById("tipe_sesi");
  const pickupSection = document.getElementById("pickupSection");
  const titikJemput = document.getElementById("titik_jemput");
  const titikTujuan = document.getElementById("titik_tujuan");

  const jadwalSelect = document.getElementById("id_jadwal");
  const tanggalInput = document.getElementById("tanggal");
  const durasiSelect = document.getElementById("durasi_menit");
  const waktuMulaiSelect = document.getElementById("waktu_mulai");

  const submitButton = document.getElementById("bookingSubmit");

  const bookingSummary = document.getElementById("bookingSummary");
  const summaryStart = document.getElementById("summaryStart");
  const summaryEnd = document.getElementById("summaryEnd");
  const summaryDuration = document.getElementById("summaryDuration");
  const summaryRate = document.getElementById("summaryRate");
  const summaryTotal = document.getElementById("summaryTotal");

  let availableRate = 0;
  let availabilityLoaded = false;
  let availabilityController = null;

  // ==========================================
  // 2. FORMAT RUPIAH
  // ==========================================

  function formatRupiah(value) {
    return new Intl.NumberFormat("id-ID", {
      style: "currency",
      currency: "IDR",
      maximumFractionDigits: 0,
    }).format(value);
  }

  // ==========================================
  // 3. TAMPILKAN / SEMBUNYIKAN PICK-UP
  // ==========================================

  function updatePickupSection() {
    if (!tipeSesi || !pickupSection) return;

    const isPickup = tipeSesi.value === "Pick-up";

    pickupSection.hidden = !isPickup;

    if (titikJemput) {
      titikJemput.required = isPickup;
      titikJemput.disabled = !isPickup;
    }

    if (titikTujuan) {
      titikTujuan.required = isPickup;
      titikTujuan.disabled = !isPickup;
    }
  }

  // ==========================================
  // 4. FILTER JADWAL BERDASARKAN TIPE LAYANAN
  // ==========================================

  function filterJadwal() {
    if (!jadwalSelect || !tipeSesi) return;

    const selectedType = tipeSesi.value;
    const previousValue = jadwalSelect.value;

    let selectedStillAvailable = false;

    Array.from(jadwalSelect.options).forEach(function (option, index) {
      if (index === 0) return;

      // Jika tipe belum dipilih, tampilkan semua jadwal.
      const matches = !selectedType || option.dataset.tipe === selectedType;

      option.hidden = !matches;
      option.disabled = !matches;

      if (option.value === previousValue && matches) {
        selectedStillAvailable = true;
      }
    });

    if (!selectedStillAvailable) {
      jadwalSelect.value = "";
    }

    resetAvailability();
  }

  // ==========================================
  // 5. VALIDASI HARI PRAKTIK
  // ==========================================

  function normalizeDay(day) {
    const days = {
      minggu: 0,
      ahad: 0,
      senin: 1,
      selasa: 2,
      rabu: 3,
      kamis: 4,
      jumat: 5,
      "jum'at": 5,
      sabtu: 6,
    };

    const normalized = String(day).trim().toLowerCase().replace(/\./g, "");

    return Object.prototype.hasOwnProperty.call(days, normalized)
      ? days[normalized]
      : null;
  }

  function validateDate() {
    if (!jadwalSelect || !tanggalInput) return true;

    tanggalInput.setCustomValidity("");

    const option = jadwalSelect.selectedOptions[0];

    if (!option || !option.value || !tanggalInput.value) {
      return true;
    }

    const dayName =
      option.dataset.hari || option.textContent.split("(")[0].trim();

    const expectedDay = normalizeDay(dayName);

    if (expectedDay === null) return true;

    const parts = tanggalInput.value.split("-").map(Number);

    if (parts.length !== 3) return true;

    const selectedDate = new Date(parts[0], parts[1] - 1, parts[2]);

    if (selectedDate.getDay() !== expectedDay) {
      tanggalInput.setCustomValidity(
        "Tanggal tidak sesuai dengan hari praktik psikolog (" + dayName + ").",
      );

      return false;
    }

    return true;
  }

  // ==========================================
  // 6. RESET PILIHAN JAM DAN RINGKASAN
  // ==========================================

  function resetAvailability(
    message = "Pilih jadwal, tanggal, dan durasi dahulu.",
  ) {
    if (availabilityController) {
      availabilityController.abort();
      availabilityController = null;
    }

    availabilityLoaded = false;
    availableRate = 0;

    if (waktuMulaiSelect) {
      waktuMulaiSelect.innerHTML = "";

      const option = document.createElement("option");
      option.value = "";
      option.textContent = message;

      waktuMulaiSelect.appendChild(option);
      waktuMulaiSelect.disabled = true;
    }

    if (bookingSummary) {
      bookingSummary.hidden = true;
    }

    if (submitButton) {
      submitButton.disabled = false;
    }
  }

  // ==========================================
  // 7. AMBIL KETERSEDIAAN JAM DARI SERVER
  // ==========================================

  async function loadAvailability() {
    resetAvailability("Sedang memeriksa ketersediaan...");

    if (!jadwalSelect || !tanggalInput || !durasiSelect || !waktuMulaiSelect) {
      return;
    }

    const idJadwal = jadwalSelect.value;
    const tanggal = tanggalInput.value;
    const durasi = durasiSelect.value;

    if (!idJadwal || !tanggal || !durasi) {
      resetAvailability();
      return;
    }

    if (!validateDate()) {
      resetAvailability("Tanggal tidak sesuai dengan jadwal.");
      return;
    }

    availabilityController = new AbortController();

    const controller = availabilityController;

    try {
      const endpoint = new URL(form.action);

      endpoint.pathname = endpoint.pathname.replace(
        /\/simpan\/?$/,
        "/ketersediaan",
      );

      endpoint.search = new URLSearchParams({
        id_jadwal: idJadwal,
        tanggal: tanggal,
        durasi_menit: durasi,
      }).toString();

      const response = await fetch(endpoint.toString(), {
        method: "GET",
        headers: {
          Accept: "application/json",
        },
        signal: controller.signal,
      });

      if (!response.ok) {
        throw new Error("Gagal mengambil ketersediaan jadwal.");
      }

      const result = await response.json();

      if (controller !== availabilityController) return;

      if (!result.success) {
        resetAvailability(result.message || "Jadwal tidak tersedia.");
        return;
      }

      availableRate = Number(result.tarif_per_jam || 0);

      waktuMulaiSelect.innerHTML = "";

      const times = result.available_times || [];

      if (times.length === 0) {
        const option = document.createElement("option");
        option.value = "";
        option.textContent = result.kuota_penuh
          ? "Kuota harian sudah penuh"
          : "Tidak ada jam tersedia";

        waktuMulaiSelect.appendChild(option);
        waktuMulaiSelect.disabled = true;
        availabilityLoaded = true;
        return;
      }

      const placeholder = document.createElement("option");
      placeholder.value = "";
      placeholder.textContent = "Pilih jam mulai";

      waktuMulaiSelect.appendChild(placeholder);

      times.forEach(function (time) {
        const option = document.createElement("option");
        option.value = time;
        option.textContent = time;

        waktuMulaiSelect.appendChild(option);
      });

      waktuMulaiSelect.disabled = false;
      availabilityLoaded = true;

      updateSummary();
    } catch (error) {
      if (error.name === "AbortError") return;

      console.error(error);

      resetAvailability("Gagal memuat jam. Coba ubah pilihan.");
    } finally {
      if (controller === availabilityController) {
        availabilityController = null;
      }
    }
  }

  // ==========================================
  // 8. HITUNG RINGKASAN BOOKING
  // ==========================================

  function updateSummary() {
    if (
      !bookingSummary ||
      !summaryStart ||
      !summaryEnd ||
      !summaryDuration ||
      !summaryRate ||
      !summaryTotal
    ) {
      return;
    }

    const waktuMulai = waktuMulaiSelect.value;
    const durasi = Number(durasiSelect.value);

    if (!waktuMulai || !durasi || !availableRate) {
      bookingSummary.hidden = true;
      return;
    }

    const parts = waktuMulai.split(":").map(Number);

    const startMinutes = parts[0] * 60 + parts[1];
    const endMinutes = startMinutes + durasi;

    const endHour = Math.floor(endMinutes / 60);
    const endMinute = endMinutes % 60;

    const waktuSelesai =
      String(endHour).padStart(2, "0") +
      ":" +
      String(endMinute).padStart(2, "0");

    const totalBiaya = availableRate * (durasi / 60);

    summaryStart.textContent = waktuMulai;
    summaryEnd.textContent = waktuSelesai;
    summaryDuration.textContent = durasi + " menit";
    summaryRate.textContent = formatRupiah(availableRate);
    summaryTotal.textContent = formatRupiah(totalBiaya);

    bookingSummary.hidden = false;
  }

  // ==========================================
  // 9. EVENT LISTENER
  // ==========================================

  if (tipeSesi) {
    tipeSesi.addEventListener("change", function () {
      updatePickupSection();
      filterJadwal();
    });
  }

  if (jadwalSelect) {
    jadwalSelect.addEventListener("change", function () {
      validateDate();
      loadAvailability();
    });
  }

  if (tanggalInput) {
    tanggalInput.addEventListener("change", function () {
      validateDate();
      loadAvailability();
    });
  }

  if (durasiSelect) {
    durasiSelect.addEventListener("change", loadAvailability);
  }

  if (waktuMulaiSelect) {
    waktuMulaiSelect.addEventListener("change", updateSummary);
  }

  // ==========================================
  // 10. VALIDASI SEBELUM SUBMIT
  // ==========================================

  form.addEventListener("submit", function (event) {
    updatePickupSection();

    if (
      !validateDate() ||
      !form.checkValidity() ||
      !availabilityLoaded ||
      !waktuMulaiSelect.value
    ) {
      event.preventDefault();
      form.reportValidity();

      if (!waktuMulaiSelect.value) {
        alert("Silakan pilih jam konsultasi yang tersedia.");
      }

      return;
    }

    if (submitButton) {
      submitButton.disabled = true;

      submitButton.innerHTML =
        '<i class="bi bi-hourglass-split" aria-hidden="true"></i>' +
        " Mengirim Pengajuan...";
    }
  });

  // ==========================================
  // 11. INISIALISASI
  // ==========================================

  updatePickupSection();
  filterJadwal();
  validateDate();
});
