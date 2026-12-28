document.addEventListener("DOMContentLoaded", () => {
    const form = document.querySelector("form");
    const addDependentBtn = document.getElementById("addDependentBtn");
    const dependentsBody = document.getElementById("dependentsBody");

    const passportInput = document.getElementById("passport_photo");
    const passportPreview = document.getElementById("passport_preview");
    const defaultPreviewSrc = passportPreview ? passportPreview.getAttribute("src") || "" : "";

    const guardianDocInput = document.getElementById("guardian_doc");
    const healthDocInput = document.getElementById("health_doc");

    const bindFileLabel = (input, fallbackText) => {
        if (!input) return;
        const label = document.querySelector(`label[for="${input.id}"]`);
        if (!label) return;

        input.addEventListener("change", () => {
            const file = input.files && input.files[0];
            label.textContent = file ? `${fallbackText} (${file.name})` : fallbackText;
        });
    };

    bindFileLabel(guardianDocInput, "Pilih fail PDF / PNG");
    bindFileLabel(healthDocInput, "Pilih fail rekod kesihatan");

    if (passportInput && passportPreview) {
        passportInput.addEventListener("change", () => {
            const file = passportInput.files && passportInput.files[0];
            if (!file) return;

            if (file.size > 2 * 1024 * 1024) {
                alert("Saiz gambar melebihi had 2MB.");
                passportInput.value = "";
                passportPreview.src = defaultPreviewSrc;
                return;
            }

            const objectUrl = URL.createObjectURL(file);
            passportPreview.src = objectUrl;
            passportPreview.onload = () => URL.revokeObjectURL(objectUrl);
        });
    }

    const renumberDependents = () => {
        if (!dependentsBody) return;
        dependentsBody.querySelectorAll("tr").forEach((row, index) => {
            const bilCell = row.querySelector(".bil");
            if (bilCell) bilCell.textContent = String(index + 1);
        });
    };

    if (addDependentBtn && dependentsBody) {
        addDependentBtn.addEventListener("click", () => {
            const tr = document.createElement("tr");
            tr.innerHTML = `
                <td class="bil"></td>
                <td><input type="text" name="dep_nama[]" placeholder="Nama tanggungan"></td>
                <td><input type="text" name="dep_ic[]" placeholder="No. MyKid/KP"></td>
                <td><input type="text" name="dep_tahun[]" placeholder="Tahun / Tingkatan"></td>
                <td><input type="text" name="dep_sekolah[]" placeholder="Nama sekolah"></td>
                <td><button type="button" class="remove-dep">Padam</button></td>
            `;
            dependentsBody.appendChild(tr);
            renumberDependents();
        });

        dependentsBody.addEventListener("click", (event) => {
            const btn = event.target.closest(".remove-dep");
            if (!btn) return;

            const rows = dependentsBody.querySelectorAll("tr");
            if (rows.length <= 1) {
                rows[0].querySelectorAll("input").forEach((input) => {
                    input.value = "";
                });
                return;
            }

            btn.closest("tr").remove();
            renumberDependents();
        });
    }

    if (form) {
        form.addEventListener("reset", () => {
            requestAnimationFrame(() => {
                if (passportPreview) passportPreview.src = defaultPreviewSrc;

                const gLabel = document.querySelector('label[for="guardian_doc"]');
                const hLabel = document.querySelector('label[for="health_doc"]');
                if (gLabel) gLabel.textContent = "Pilih fail PDF / PNG";
                if (hLabel) hLabel.textContent = "Pilih fail rekod kesihatan";

                renumberDependents();
            });
        });

        form.addEventListener("submit", () => {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = "Menghantar...";
            }
        });
    }

    document.querySelectorAll('p.center a[href^="#"]').forEach((link) => {
        link.addEventListener("click", (e) => {
            const target = document.querySelector(link.getAttribute("href"));
            if (!target) return;
            e.preventDefault();
            target.scrollIntoView({ behavior: "smooth", block: "start" });
        });
    });

    renumberDependents();
});
