
// KONFIGURASI SUPABASE
const SUPABASE_URL = "https://dqtltraklwypoiqvlyoo.supabase.co";
const SUPABASE_KEY = "sb_publishable_yXFPkIqkX4tEJ3BeOtGkqg_H7UQX7ov";

const supabaseClient = window.supabase.createClient(
    SUPABASE_URL,
    SUPABASE_KEY
);

// ELEMENT HTML
const menuForm = document.getElementById("menuForm");
const menuTable = document.getElementById("menuTable");
const categorySelect = document.getElementById("category");
const formMessage = document.getElementById("formMessage");
const listMessage = document.getElementById("listMessage");
const saveButton = document.getElementById("saveButton");
const cancelButton = document.getElementById("cancelButton");
const logoutButton = document.getElementById("logoutButton");
const refreshButton = document.getElementById("refreshButton");

// FORMAT RUPIAH
function formatRupiah(price) {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        maximumFractionDigits: 0
    }).format(price);
}

// CEK LOGIN ADMIN
async function checkAdmin() {
    const { data, error } = await supabaseClient.auth.getSession();

    if (error || !data.session) {
        window.location.href = "login.html";
        return false;
    }

    const user = data.session.user;

    const { data: admin, error: adminError } = await supabaseClient
        .from("admin_users")
        .select("user_id")
        .eq("user_id", user.id)
        .maybeSingle();

    if (adminError || !admin) {
        await supabaseClient.auth.signOut();
        window.location.href = "login.html";
        return false;
    }

    return true;
}

// AMBIL KATEGORI
async function loadCategories() {
    const { data, error } = await supabaseClient
        .from("categories")
        .select("id, name")
        .order("name");

    if (error) throw error;

    categorySelect.innerHTML = '<option value="">Pilih kategori</option>';

    data.forEach(category => {
        const option = document.createElement("option");
        option.value = category.id;
        option.textContent = category.name;
        categorySelect.appendChild(option);
    });
}

// AMBIL DAFTAR MENU
async function loadMenus() {
    listMessage.textContent = "Memuat data menu...";
    menuTable.innerHTML = "";

    const { data, error } = await supabaseClient
        .from("menu_items")
        .select("id, name, price, description, image_url, is_best_seller, is_available, category_id, categories(name)")
        .order("created_at", { ascending: false });

    if (error) {
        listMessage.textContent = "Gagal mengambil menu: " + error.message;
        return;
    }

    if (!data || data.length === 0) {
        listMessage.textContent = "Belum ada menu. Silakan tambahkan menu baru.";
        return;
    }

    listMessage.textContent = "";

    data.forEach(menu => {
        const row = document.createElement("tr");

        const nameCell = document.createElement("td");
        nameCell.textContent = menu.name;

        const categoryCell = document.createElement("td");
        categoryCell.textContent = menu.categories?.name || "-";

        const priceCell = document.createElement("td");
        priceCell.textContent = formatRupiah(menu.price);

        const statusCell = document.createElement("td");
        statusCell.textContent = menu.is_available ? "Tersedia" : "Tidak tersedia";

        const bestSellerCell = document.createElement("td");
        bestSellerCell.textContent = menu.is_best_seller ? "Ya" : "Tidak";

        const actionCell = document.createElement("td");

        const editButton = document.createElement("button");
        editButton.textContent = "Edit";
        editButton.className = "action-edit";
        editButton.addEventListener("click", () => editMenu(menu));

        const deleteButton = document.createElement("button");
        deleteButton.textContent = "Hapus";
        deleteButton.className = "action-delete";
        deleteButton.addEventListener("click", () => deleteMenu(menu.id, menu.name));

        actionCell.append(editButton, deleteButton);
        row.append(
            nameCell,
            categoryCell,
            priceCell,
            statusCell,
            bestSellerCell,
            actionCell
        );

        menuTable.appendChild(row);
    });
}

// SIMPAN MENU BARU ATAU EDIT
menuForm.addEventListener("submit", async function(event) {
    event.preventDefault();

    const menuId = document.getElementById("menuId").value;

    const menuData = {
        name: document.getElementById("name").value.trim(),
        category_id: categorySelect.value,
        price: Number(document.getElementById("price").value),
        description: document.getElementById("description").value.trim(),
        image_url: document.getElementById("imageUrl").value.trim() || null,
        is_best_seller: document.getElementById("bestSeller").checked,
        is_available: document.getElementById("available").checked
    };

    if (!menuData.name || !menuData.category_id || menuData.price < 0) {
        formMessage.textContent = "Lengkapi nama, kategori, dan harga dengan benar.";
        return;
    }

    saveButton.disabled = true;
    saveButton.textContent = "Menyimpan...";
    formMessage.textContent = "";

    try {
        let result;

        if (menuId) {
            result = await supabaseClient
                .from("menu_items")
                .update(menuData)
                .eq("id", menuId);
        } else {
            result = await supabaseClient
                .from("menu_items")
                .insert([menuData]);
        }

        if (result.error) throw result.error;

        formMessage.textContent = menuId
            ? "Menu berhasil diperbarui!"
            : "Menu berhasil ditambahkan!";

        resetForm();
        await loadMenus();

    } catch (error) {
        formMessage.textContent = "Gagal menyimpan menu: " + error.message;
    }

    saveButton.disabled = false;
    saveButton.textContent = "Simpan Menu";
});

// EDIT MENU
function editMenu(menu) {
    document.getElementById("menuId").value = menu.id;
    document.getElementById("name").value = menu.name;
    categorySelect.value = menu.category_id;
    document.getElementById("price").value = menu.price;
    document.getElementById("description").value = menu.description || "";
    document.getElementById("imageUrl").value = menu.image_url || "";
    document.getElementById("bestSeller").checked = menu.is_best_seller;
    document.getElementById("available").checked = menu.is_available;

    document.getElementById("formTitle").textContent = "Edit Menu";
    saveButton.textContent = "Simpan Perubahan";
    cancelButton.hidden = false;

    window.scrollTo({ top: 0, behavior: "smooth" });
}

// HAPUS MENU
async function deleteMenu(id, name) {
    const confirmation = confirm(`Yakin ingin menghapus menu "${name}"?`);

    if (!confirmation) return;

    const { error } = await supabaseClient
        .from("menu_items")
        .delete()
        .eq("id", id);

    if (error) {
        alert("Gagal menghapus menu: " + error.message);
        return;
    }

    alert("Menu berhasil dihapus!");
    await loadMenus();
}

// RESET FORM
function resetForm() {
    menuForm.reset();
    document.getElementById("menuId").value = "";
    document.getElementById("formTitle").textContent = "Tambah Menu Baru";
    saveButton.textContent = "Simpan Menu";
    cancelButton.hidden = true;
    document.getElementById("available").checked = true;
}

// BATAL EDIT
cancelButton.addEventListener("click", function() {
    resetForm();
    formMessage.textContent = "";
});

// MUAT ULANG
refreshButton.addEventListener("click", loadMenus);

// LOGOUT
logoutButton.addEventListener("click", async function() {
    const { error } = await supabaseClient.auth.signOut();

    if (error) {
        alert("Gagal keluar: " + error.message);
        return;
    }

    window.location.href = "login.html";
});

// JALANKAN HALAMAN
(async function() {
    const isAdmin = await checkAdmin();

    if (!isAdmin) return;

    try {
        await loadCategories();
        await loadMenus();
    } catch (error) {
        listMessage.textContent = "Gagal memuat data: " + error.message;
    }
})();
