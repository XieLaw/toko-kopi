// State keranjang belanja
let daftarProduk = [];
let keranjang = [];
let currentUser = null;
let accountFormMode = "login";

// Format angka ke Rupiah (contoh: Rp 75.000)
function formatRupiah(angka) {
    return "Rp " + angka.toLocaleString("id-ID");
}

// Navigasi antar halaman (SPA sederhana)
function tampilkanHalaman(targetId) {
    document.querySelectorAll(".page-section").forEach(sec => {
        sec.classList.remove("active");
    });
    document.getElementById(targetId).classList.add("active");

    document.querySelectorAll(".nav-item").forEach(link => {
        link.classList.remove("active");
        if (link.id !== "nav-produk" && link.getAttribute("data-target") === targetId) {
            link.classList.add("active");
        }
    });

    window.scrollTo({ top: 0, behavior: "smooth" });
}

// Event listener untuk semua navigasi navbar
document.querySelectorAll(".nav-item[data-target]").forEach(item => {
    item.addEventListener("click", function (e) {
        e.preventDefault();
        if (this.id === "nav-produk") {
            scrollKeKatalog();
            return;
        }
        const target = this.getAttribute("data-target");
        tampilkanHalaman(target);
    });
});

function scrollKeKatalog() {
    tampilkanHalaman("beranda");
    document.getElementById("nav-produk").classList.add("active");
    document.getElementById("katalog-biji").scrollIntoView({ behavior: "smooth" });
}

function renderKatalogProduk(data) {
    const container = document.getElementById("grid-produk");

    if (data.length === 0) {
        container.innerHTML = "<p class=\"empty-state\">Produk dengan filter tersebut tidak ditemukan.</p>";
        return;
    }

    container.innerHTML = data.map(produk => `
        <div class="product-card">
            <img class="product-image" src="${escapeHtml(produk.gambar)}" alt="Biji kopi ${escapeHtml(produk.nama)}" loading="lazy">
            <div class="product-info">
                <div class="product-meta">${escapeHtml(produk.jenis)} · ${escapeHtml(produk.roasting)} Roast</div>
                <h3 class="product-title">${escapeHtml(produk.nama)}</h3>
                <p class="product-origin">${escapeHtml(produk.asal)} · ${Number(produk.berat_gram)} g</p>
                <p class="product-description">${escapeHtml(produk.deskripsi)}</p>
                <ul class="taste-tags">
                    ${(produk.catatan_rasa || "").split(",").map(tag => tag.trim()).filter(Boolean).map(tag => `<li>${escapeHtml(tag)}</li>`).join("")}
                </ul>
                <p class="product-price">${formatRupiah(Number(produk.harga))} / ${Number(produk.berat_gram)} g</p>
                <p class="product-stock">${Number(produk.stok) > 0 ? `Stok: ${Number(produk.stok)} kemasan` : "Stok habis"}</p>
                <button class="btn-primary" onclick="tambahKeKeranjang(${Number(produk.id)})" ${Number(produk.stok) < 1 ? "disabled" : ""}>Tambah ke keranjang</button>
            </div>
        </div>
    `).join("");
}

async function muatKatalogProduk() {
    const response = await fetch("daftar_produk.php");
    const hasil = await response.json();
    if (!response.ok || hasil.status !== "sukses") {
        throw new Error(hasil.pesan || "Katalog biji kopi tidak dapat dimuat.");
    }

    daftarProduk = hasil.produk;
    filterProduk();
}

// Filter berdasarkan Jenis & Roasting
function filterProduk() {
    const jenis = document.getElementById("filter-jenis").value;
    const roasting = document.getElementById("filter-roasting").value;

    const hasilFilter = daftarProduk.filter(produk => {
        const cocokJenis = (jenis === "Semua") || (produk.jenis === jenis);
        const cocokRoasting = (roasting === "Semua") || (produk.roasting === roasting);
        return cocokJenis && cocokRoasting;
    });

    renderKatalogProduk(hasilFilter);
}

// Tambah item ke keranjang
function tambahKeKeranjang(idProduk) {
    const produk = daftarProduk.find(p => p.id === idProduk);
    if (!produk) return;

    const itemAda = keranjang.find(item => item.id === idProduk);
    if (Number(produk.stok) < (itemAda ? itemAda.jumlah + 1 : 1)) {
        tampilkanToast("Stok produk tidak mencukupi.");
        return;
    }

    if (itemAda) {
        itemAda.jumlah += 1;
    } else {
        keranjang.push({ ...produk, jumlah: 1 });
    }

    updateTampilanKeranjang();
    tampilkanToast(`${produk.nama} ditambahkan ke keranjang!`);
}

// Ubah jumlah (+ atau -) di keranjang
function ubahJumlah(idProduk, delta) {
    const index = keranjang.findIndex(item => item.id === idProduk);
    if (index === -1) return;

    const produk = daftarProduk.find(item => item.id === idProduk);
    if (delta > 0 && produk && keranjang[index].jumlah >= Number(produk.stok)) {
        tampilkanToast("Stok produk tidak mencukupi.");
        return;
    }

    keranjang[index].jumlah += delta;
    if (keranjang[index].jumlah <= 0) {
        keranjang.splice(index, 1);
    }

    updateTampilanKeranjang();
}

// Render ulang daftar keranjang & total harga
function updateTampilanKeranjang() {
    const listContainer = document.getElementById("daftar-keranjang");
    const totalEl = document.getElementById("total-harga");
    const badgeEl = document.getElementById("badge-keranjang");

    const totalItem = keranjang.reduce((sum, item) => sum + item.jumlah, 0);
    badgeEl.textContent = totalItem;

    if (keranjang.length === 0) {
        listContainer.innerHTML = `<p style="padding: 15px 0; border-bottom: 1px solid #333; color: #666;">Keranjang masih kosong. Silakan pilih biji kopi terlebih dahulu.</p>`;
        totalEl.textContent = "Rp 0";
        return;
    }

    let totalHarga = 0;

    listContainer.innerHTML = keranjang.map(item => {
        const subtotal = item.harga * item.jumlah;
        totalHarga += subtotal;

        return `
            <div class="cart-item">
                <div class="cart-item-info">
                    <span>${escapeHtml(item.nama)}</span>
                    <div class="qty-controls">
                        <button class="btn-qty" onclick="ubahJumlah(${item.id}, -1)">-</button>
                        <span>x${item.jumlah}</span>
                        <button class="btn-qty" onclick="ubahJumlah(${item.id}, 1)">+</button>
                    </div>
                </div>
                <span>${formatRupiah(subtotal)}</span>
            </div>
        `;
    }).join("");

    totalEl.textContent = formatRupiah(totalHarga);
}

// Submit Form Pesanan ke proses_pesan.php (MySQL)
async function kirimPesanan(event) {
    event.preventDefault();

    if (!currentUser || currentUser.role !== "user") {
        tampilkanToast("Masuk sebagai pengguna untuk membuat pesanan.");
        tampilkanHalaman("akun");
        return;
    }

    if (keranjang.length === 0) {
        alert("Keranjang belanja masih kosong! Pilih biji kopi dulu di menu Produk Biji Kopi.");
        scrollKeKatalog();
        return;
    }

    const payload = {
        nama: document.getElementById("nama").value,
        alamat: document.getElementById("alamat").value,
        whatsapp: document.getElementById("whatsapp").value,
        metode: document.getElementById("metode").value,
        keranjang: keranjang
    };

    try {
        const response = await fetch("proses_pesan.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(payload)
        });

        const hasil = await response.json();

        if (hasil.status === "sukses") {
            alert(
                `Pesanan #${hasil.id_pesanan} Berhasil Disimpan!\n\n` +
                `Nama: ${payload.nama}\n` +
                `Total Bayar: ${formatRupiah(Number(hasil.total_harga))}\n` +
                `Data pesanan sudah masuk ke database MySQL.`
            );

            keranjang = [];
            updateTampilanKeranjang();
            document.getElementById("form-pesanan").reset();
            tampilkanHalaman("beranda");
            muatKatalogProduk().catch(error => {
                console.error("Katalog gagal dimuat ulang:", error);
            });
        } else {
            alert("Gagal: " + hasil.pesan);
        }
    } catch (error) {
        alert("Terjadi kesalahan koneksi ke server PHP. Pastikan Apache & MySQL di Laragon/XAMPP sudah aktif!");
        console.error(error);
    }
}

function tampilkanFormAkun(mode) {
    accountFormMode = mode;
    document.getElementById("form-login").hidden = mode !== "login";
    document.getElementById("form-register").hidden = mode !== "register";
    document.getElementById("account-message").textContent = "";
}

async function kirimAksiAkun(action, data) {
    const response = await fetch("auth.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ action, ...data })
    });
    const hasil = await response.json();
    if (!response.ok || hasil.status !== "sukses") {
        throw new Error(hasil.pesan || "Permintaan akun gagal.");
    }
    return hasil;
}

async function masukAkun(event) {
    event.preventDefault();
    try {
        const hasil = await kirimAksiAkun("login", {
            username: document.getElementById("login-username").value,
            password: document.getElementById("login-password").value
        });
        currentUser = hasil.user;
        document.getElementById("form-login").reset();
        renderStatusAkun();
        aturGerbangAkun();
        if (currentUser.role === "admin") {
            bukaPanelAdmin();
        } else {
            tampilkanHalaman("beranda");
        }
        tampilkanToast("Berhasil masuk.");
    } catch (error) {
        document.getElementById("account-message").textContent = error.message;
    }
}

async function daftarAkun(event) {
    event.preventDefault();
    try {
        const hasil = await kirimAksiAkun("register", {
            nama: document.getElementById("register-nama").value,
            username: document.getElementById("register-username").value,
            password: document.getElementById("register-password").value
        });
        currentUser = hasil.user;
        document.getElementById("form-register").reset();
        renderStatusAkun();
        aturGerbangAkun();
        tampilkanHalaman("beranda");
        tampilkanToast("Akun berhasil dibuat.");
    } catch (error) {
        document.getElementById("account-message").textContent = error.message;
    }
}

async function keluarAkun() {
    try {
        await kirimAksiAkun("logout", {});
        tutupPanelAdmin();
        currentUser = null;
        renderStatusAkun();
        aturGerbangAkun();
        tampilkanToast("Kamu sudah keluar.");
    } catch (error) {
        document.getElementById("account-message").textContent = error.message;
    }
}

function renderStatusAkun() {
    const masukKeluar = document.getElementById("nav-akun");
    const forms = document.getElementById("account-forms");
    const profile = document.getElementById("account-profile");
    const navAdmin = document.getElementById("nav-admin");
    const accountAdminOpen = document.getElementById("account-admin-open");
    const isAdmin = Boolean(currentUser && currentUser.role === "admin");

    masukKeluar.textContent = currentUser ? currentUser.nama : "Akun";
    forms.hidden = Boolean(currentUser);
    profile.hidden = !currentUser;
    navAdmin.hidden = !isAdmin;
    accountAdminOpen.hidden = !isAdmin;

    if (currentUser) {
        document.getElementById("account-welcome").textContent =
            `Masuk sebagai ${currentUser.nama} (${currentUser.role}).`;
    } else {
        tampilkanFormAkun(accountFormMode);
    }
}

function aturGerbangAkun() {
    document.getElementById("auth-gate").hidden = Boolean(currentUser);
    document.getElementById("app-shell").hidden = !currentUser;
}

function bukaPanelAdmin() {
    if (!currentUser || currentUser.role !== "admin") return;

    document.getElementById("admin-panel-modal").hidden = false;
    document.body.classList.add("admin-panel-open");
    muatPesananAdmin();
    muatStokAdmin();
    document.querySelector(".admin-close-button").focus();
}

function tutupPanelAdmin() {
    document.getElementById("admin-panel-modal").hidden = true;
    document.body.classList.remove("admin-panel-open");
}

async function muatPesananAdmin() {
    const list = document.getElementById("admin-orders-list");
    list.textContent = "Memuat pesanan...";

    try {
        const response = await fetch("admin_pesanan.php");
        const hasil = await response.json();
        if (!response.ok || hasil.status !== "sukses") {
            throw new Error(hasil.pesan || "Pesanan tidak dapat dimuat.");
        }

        if (hasil.pesanan.length === 0) {
            list.textContent = "Belum ada pesanan.";
            return;
        }

        list.innerHTML = hasil.pesanan.map(pesanan => `
            <article class="admin-order">
                <strong>Pesanan #${escapeHtml(pesanan.id)}</strong>
                <p>${escapeHtml(pesanan.nama_penerima)} · ${escapeHtml(pesanan.no_whatsapp)} · ${escapeHtml(pesanan.status_pesanan || "Menunggu Konfirmasi")}</p>
                <p>${escapeHtml(pesanan.alamat)}</p>
                <p>${escapeHtml(pesanan.metode_pembayaran)} · ${formatRupiah(Number(pesanan.total_harga))}</p>
                <p>${escapeHtml(pesanan.rincian_item)}</p>
                <p>${escapeHtml(pesanan.created_at)}</p>
            </article>
        `).join("");
    } catch (error) {
        list.textContent = error.message;
    }
}

async function muatStokAdmin() {
    const list = document.getElementById("admin-products-list");
    list.textContent = "Memuat produk...";

    try {
        const response = await fetch("daftar_produk.php");
        const hasil = await response.json();
        if (!response.ok || hasil.status !== "sukses") {
            throw new Error(hasil.pesan || "Stok produk tidak dapat dimuat.");
        }

        list.innerHTML = hasil.produk.map(produk => `
            <article class="admin-stock-card">
                <p class="admin-stock-title">${escapeHtml(produk.nama)}</p>
                <p class="admin-stock-origin">${escapeHtml(produk.asal)} · ${Number(produk.berat_gram)} g per kemasan</p>
                <div class="admin-stock-controls">
                    <input type="number" id="stok-produk-${Number(produk.id)}" min="0" max="1000000" step="1" value="${Number(produk.stok)}" aria-label="Jumlah stok ${escapeHtml(produk.nama)}">
                    <button type="button" class="btn-primary" onclick="simpanStok(${Number(produk.id)})">Simpan</button>
                </div>
            </article>
        `).join("");
    } catch (error) {
        list.textContent = error.message;
    }
}

async function simpanStok(idProduk) {
    const input = document.getElementById(`stok-produk-${idProduk}`);
    const stok = Number(input.value);
    const message = document.getElementById("admin-stock-message");

    if (!Number.isInteger(stok) || stok < 0 || stok > 1000000) {
        message.textContent = "Stok harus berupa bilangan bulat antara 0 dan 1.000.000.";
        return;
    }

    try {
        const response = await fetch("admin_produk.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ id_produk: idProduk, stok })
        });
        const hasil = await response.json();
        if (!response.ok || hasil.status !== "sukses") {
            throw new Error(hasil.pesan || "Stok tidak dapat diperbarui.");
        }

        message.textContent = `${hasil.pesan} Stok dihitung per kemasan 500 gram.`;
        await Promise.all([muatKatalogProduk(), muatStokAdmin()]);
    } catch (error) {
        message.textContent = error.message;
    }
}

function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, karakter => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[karakter]);
}

// Submit Form Kontak ke proses_kontak.php (MySQL)
async function kirimPesanKontak(event) {
    event.preventDefault();

    const payload = {
        nama: document.getElementById("kontak-nama").value,
        pesan: document.getElementById("kontak-pesan").value
    };

    try {
        const response = await fetch("proses_kontak.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(payload)
        });

        const hasil = await response.json();

        if (hasil.status === "sukses") {
            alert(`Terima kasih ${payload.nama}! Pesanmu sudah masuk ke database.`);
            document.getElementById("form-kontak").reset();
        } else {
            alert("Gagal: " + hasil.pesan);
        }
    } catch (error) {
        alert("Gagal terhubung ke server PHP.");
        console.error(error);
    }
}

// Notifikasi kecil di pojok kanan bawah
function tampilkanToast(pesan) {
    const toast = document.getElementById("toast");
    toast.textContent = pesan;
    toast.classList.add("show");
    setTimeout(() => {
        toast.classList.remove("show");
    }, 2500);
}

// Inisialisasi saat halaman pertama kali dibuka
document.addEventListener("DOMContentLoaded", () => {
    updateTampilanKeranjang();
    muatKatalogProduk().catch(error => {
        document.getElementById("grid-produk").textContent = error.message;
    });

    document.addEventListener("keydown", event => {
        if (event.key === "Escape" && !document.getElementById("admin-panel-modal").hidden) {
            tutupPanelAdmin();
        }
    });

    fetch("auth.php?action=session")
        .then(response => response.json())
        .then(hasil => {
            currentUser = hasil.user || null;
            renderStatusAkun();
            aturGerbangAkun();
            if (currentUser && currentUser.role === "admin") {
                bukaPanelAdmin();
            }
        })
        .catch(error => {
            document.getElementById("account-message").textContent =
                "Status akun tidak dapat dimuat. Pastikan server PHP aktif.";
            console.error(error);
        });
});