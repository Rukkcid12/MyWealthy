// resources/js/money.js
// =====================================================
// Utility format uang Indonesia untuk INPUT form
// - Live-format saat mengetik: "1.234.567,89"
// - Submit ke server: "1234567.89"
// Cara pakai: beri class="money" pada <input>
// =====================================================

/** Format string menjadi "1.234.567,89" (hanya digit & ,) */
function formatMoneyId(str) {
  str = (str || "").toString().replace(/[^\d,]/g, "");

  const [intRaw, decRaw = ""] = str.split(",");
  const intClean = intRaw.replace(/^0+(?=\d)/, "");
  const intPart = intClean.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
  const decPart = decRaw.slice(0, 2); // max 2 desimal

  return decPart ? `${intPart},${decPart}` : intPart;
}

/** Konversi "1.234.567,89" => "1234567.89" (untuk server) */
function normalizeMoneyForServer(str) {
  if (str == null) return "";
  return str.toString().replace(/\./g, "").replace(",", ".").trim();
}

/** Hitung jumlah DIGIT sebelum posisi caret */
function digitCountBefore(str, caretIndex) {
  return str.slice(0, caretIndex).replace(/[^\d]/g, "").length;
}

/** Dapatkan index caret pada string formatted berdasarkan jumlah digit */
function caretIndexFromDigitCount(formatted, targetDigitCount) {
  let count = 0;
  for (let i = 0; i < formatted.length; i++) {
    if (/\d/.test(formatted[i])) count++;
    if (count >= targetDigitCount) return i + 1; // caret setelah digit ke-N
  }
  return formatted.length; // fallback di ujung
}

/** Pasang live-formatter ke semua input.money (root optional) */
export function initMoneyInputs(root = document) {
  const inputs = root.querySelectorAll("input.money");

  inputs.forEach((el) => {
    // pastikan input mobile memunculkan keypad angka
    if (!el.hasAttribute("inputmode")) el.setAttribute("inputmode", "decimal");
    // pastikan type text (bukan number)
    if (el.type !== "text") el.type = "text";

    // format nilai awal (mis. old() dari Laravel)
    if (el.value) el.value = formatMoneyId(el.value);

    el.addEventListener("input", () => {
      const caretBefore = el.selectionStart ?? el.value.length;
      const digitsBefore = digitCountBefore(el.value, caretBefore);

      const formatted = formatMoneyId(el.value);
      el.value = formatted;

      const newCaret = caretIndexFromDigitCount(formatted, digitsBefore);
      try {
        el.setSelectionRange(newCaret, newCaret);
      } catch (_) {
        /* some mobile browsers ignore selection range on some events */
      }
    });

    // opsional: select all saat fokus
    el.addEventListener("focus", () => el.select());
  });

  // Saat submit form, normalisasi ke angka murni
  const forms = new Set(Array.from(inputs).map((el) => el.form).filter(Boolean));
  forms.forEach((form) => {
    form.addEventListener("submit", () => {
      form.querySelectorAll("input.money").forEach((el) => {
        el.value = normalizeMoneyForServer(el.value);
      });
    });
  });
}

// Auto-init
document.addEventListener("DOMContentLoaded", () => initMoneyInputs());
