(() => {
    const STORAGE_KEY = "pkayidj_registration";
    const STATUS_STORAGE_KEY = "pkayidj_registration_status";

    const setText = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.textContent = val || "-";
    };

    const escapeHtml = (value) =>
        String(value ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");

    const loadRegistrationData = () => {
        try {
            const raw = sessionStorage.getItem(STORAGE_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch (err) {
            console.error("Gagal membaca data pendaftaran:", err);
            return null;
        }
    };

    const renderRegistration = (data) => {
        if (!data) {
            setText("pageHeading", "Permohonan Pendaftaran (Tiada Data Tersimpan)");
            return;
        }

        const ref = data.refCode || "APP-0001 / PKAYIDJ-2026";
        setText("pageHeading", `Permohonan Pendaftaran: ${data.fname || "-"}`);
        setText("refCode", ref);
        setText("refSearch", `RUJUKAN: ${ref}`);

        const passportSlot = document.getElementById("passportSlot");
        if (passportSlot && data.passportDataUrl) {
            const img = document.createElement("img");
            img.src = data.passportDataUrl;
            img.alt = "Gambar pelajar";
            img.width = 120;
            img.height = 150;
            passportSlot.replaceChildren(img);
        }

        setText("r_fname", data.fname);
        setText("r_icno", data.icno);
        setText("r_birthday", data.birthday);
        setText("r_races", data.races);
        setText("r_locbirth", data.locbirth);
        setText("r_religion", data.religion);
        setText("r_address", data.address);
        setText("r_phones", `${data.housephone || "-"} / ${data.mobilephone || "-"}`);
        setText(
            "r_family",
            `Anak ke-${data.countchild || "-"} (L: ${data.boysiblings || 0}, P: ${data.girlsiblings || 0}) · Penjaga: ${data.guardian || "-"}`
        );
        setText("r_nosijil", data.nosijil || "-");

        setText("r_g1_nama", data.g1_nama);
        setText(
            "r_g1_meta",
            `K/P: ${data.g1_ic || "-"} · Tel: ${data.g1_phone || "-"} · Kerja: ${data.g1_job || "-"} · Pendapatan: RM ${data.g1_income || "0.00"}`
        );
        setText("r_g2_nama", data.g2_nama);
        setText(
            "r_g2_meta",
            `K/P: ${data.g2_ic || "-"} · Tel: ${data.g2_phone || "-"} · Kerja: ${data.g2_job || "-"} · Pendapatan: RM ${data.g2_income || "0.00"}`
        );
        setText("r_guardian_doc", data.guardianDocName || "Tiada fail");

        const depBody = document.getElementById("r_dependents");
        if (depBody) {
            const deps = Array.isArray(data.dependents) ? data.dependents : [];
            depBody.innerHTML = deps.length
                ? deps
                      .map(
                          (d, i) => `
                        <tr>
                          <td>${i + 1}</td>
                          <td>${escapeHtml(d.nama || "-")}</td>
                          <td>${escapeHtml(d.ic || "-")}</td>
                          <td>${escapeHtml(d.tahun || "-")}</td>
                          <td>${escapeHtml(d.sekolah || "-")}</td>
                        </tr>
                      `
                      )
                      .join("")
                : `<tr><td colspan="5">Tiada tanggungan disenaraikan.</td></tr>`;
        }

        const healthGrid = document.getElementById("r_health_grid");
        if (healthGrid) {
            const healthItems = [
                ["1. Kulit Berjangkit", data.ques1],
                ["2. Lelah / Asma", data.ques2],
                ["3. Sawan", data.ques3],
                ["4. Buah Pinggang", data.ques4],
                ["5. Lemah Jantung", data.quest5 || data.ques5],
                ["6. Penyakit Lain", data.ques6],
                ["7. Alahan Ubat", data.ques7],
                ["8. Alahan Makanan", data.ques8],
            ];
            healthGrid.innerHTML = healthItems
                .map(([label, val]) => `<tr><th>${escapeHtml(label)}</th><td>${escapeHtml(val || "-")}</td></tr>`)
                .join("");
        }
        setText("r_health_doc", `Rekod kesihatan KKM: ${data.healthDocName || "Tiada fail"}`);

        const dl = document.getElementById("downloadJsonLink");
        if (dl) {
            const blob = new Blob([JSON.stringify(data, null, 2)], { type: "application/json" });
            dl.href = URL.createObjectURL(blob);
            dl.download = "permohonan_pendaftaran.json";
        }
    };

    const applyDecisionUI = (status) => {
        const approveBadge = document.getElementById("approveBadge");
        const rejectBadge = document.getElementById("rejectBadge");
        const approveBtn = document.getElementById("approveBtn");
        const rejectBtn = document.getElementById("rejectBtn");

        const isApproved = status === "approved";
        const isRejected = status === "rejected";

        if (approveBadge) approveBadge.hidden = !isApproved;
        if (rejectBadge) rejectBadge.hidden = !isRejected;

        if (approveBtn) {
            approveBtn.disabled = isApproved;
            approveBtn.setAttribute("aria-pressed", String(isApproved));
        }
        if (rejectBtn) {
            rejectBtn.disabled = isRejected;
            rejectBtn.setAttribute("aria-pressed", String(isRejected));
        }
    };

    const persistDecision = async (status, refCode, remarks = "") => {
        const payload = {
            status,
            reference_no: refCode,
            remarks,
            updated_at: new Date().toISOString(),
        };

        // 1. Save locally so refresh keeps the staff decision
        sessionStorage.setItem(STATUS_STORAGE_KEY, JSON.stringify(payload));

        // 2. Optional: persist to your PHP backend (uncomment & adjust endpoint when ready)
        /*
        const res = await fetch("update_application_status.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(payload),
        });
        if (!res.ok) {
            throw new Error("Gagal menyimpan status ke pangkalan data.");
        }
        */
    };

    const initDecisionButtons = (data) => {
        const approveBtn = document.getElementById("approveBtn");
        const rejectBtn = document.getElementById("rejectBtn");
        const refCode =
            (data && data.refCode) ||
            document.getElementById("refCode")?.textContent?.trim() ||
            "APP-0001 / PKAYIDJ-2026";

        // Restore saved decision if present
        try {
            const saved = JSON.parse(sessionStorage.getItem(STATUS_STORAGE_KEY) || "null");
            if (saved && saved.reference_no === refCode && saved.status) {
                applyDecisionUI(saved.status);
            }
        } catch {
            // Ignore malformed storage
        }

        const handleDecision = async (status) => {
            const label = status === "approved" ? "meluluskan" : "menolak";
            const remarks =
                status === "rejected"
                    ? (window.prompt("Catatan penolakan (pilihan):") ?? "").trim()
                    : "";

            if (!window.confirm(`Adakah anda pasti untuk ${label} permohonan ${refCode}?`)) {
                return;
            }

            try {
                await persistDecision(status, refCode, remarks);
                applyDecisionUI(status);
                window.alert(
                    status === "approved"
                        ? `Permohonan ${refCode} telah diluluskan.`
                        : `Permohonan ${refCode} telah ditolak.`
                );
            } catch (err) {
                console.error(err);
                window.alert(err.message || "Ralat semasa mengemas kini status permohonan.");
            }
        };

        approveBtn?.addEventListener("click", () => handleDecision("approved"));
        rejectBtn?.addEventListener("click", () => handleDecision("rejected"));
    };

    document.addEventListener("DOMContentLoaded", () => {
        const data = loadRegistrationData();
        renderRegistration(data);
        initDecisionButtons(data);
    });
})();
