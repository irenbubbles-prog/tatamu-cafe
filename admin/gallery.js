
// ======================================
// KONFIGURASI SUPABASE
// ======================================

const SUPABASE_URL = "https://dqtltraklwypoiqvlyoo.supabase.co";
const SUPABASE_KEY = "sb_publishable_yXFPkIqkX4tEJ3BeOtGkqg_H7UQX7ov";

const supabaseClient = window.supabase.createClient(
    SUPABASE_URL,
    SUPABASE_KEY
);

const BUCKET_NAME = "gallery";

// ======================================
// MENGAMBIL ELEMEN HTML
// ======================================

const galleryForm = document.getElementById("galleryForm");
const galleryList = document.getElementById("galleryList");
const galleryId = document.getElementById("galleryId");

const titleInput = document.getElementById("title");
const imageFileInput = document.getElementById("imageFile");
const descriptionInput = document.getElementById("description");

const imagePreview = document.getElementById("imagePreview");
const imagePreviewContainer = document.getElementById("imagePreviewContainer");

const formMessage = document.getElementById("formMessage");
const listMessage = document.getElementById("listMessage");

const saveButton = document.getElementById("saveButton");
const cancelButton = document.getElementById("cancelButton");

// Menyimpan URL foto lama saat proses edit
let currentImageUrl = "";
let previewUrl = null;

// ======================================
// CEK LOGIN ADMIN
// ======================================

async function checkAdmin() {
    const { data: { session }, error } =
        await supabaseClient.auth.getSession();

    if (error || !session) {
        window.location.href = "login.html";
        return false;
    }

    const { data, error: adminError } = await supabaseClient
        .from("admin_users")
        .select("user_id")
        .eq("user_id", session.user.id)
        .maybeSingle();

    if (adminError || !data) {
        await supabaseClient.auth.signOut();
        window.location.href = "login.html";
        return false;
    }

    return true;
}

// ======================================
// PREVIEW FOTO
// ======================================

imageFileInput.addEventListener("change", function () {
    const file = imageFileInput.files[0];

    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
        previewUrl = null;
    }

    if (!file) {
        if (currentImageUrl) {
            imagePreview.src = currentImageUrl;
            imagePreviewContainer.hidden = false;
        } else {
            imagePreviewContainer.hidden = true;
        }
        return;
    }

    if (!file.type.startsWith("image/")) {
        formMessage.textContent = "File harus berupa gambar.";
        imageFileInput.value = "";
        return;
    }

    if (file.size > 5 * 1024 * 1024) {
        formMessage.textContent = "Ukuran gambar maksimal 5 MB.";
        imageFileInput.value = "";
        return;
    }

    previewUrl = URL.createObjectURL(file);
    imagePreview.src = previewUrl;
    imagePreviewContainer.hidden = false;
    formMessage.textContent = "";
});

// ======================================
// UPLOAD FOTO KE SUPABASE STORAGE
// ======================================

async function uploadGalleryImage(file) {
    const extension = file.name.split(".").pop().toLowerCase();

    const fileName =
        Date.now() + "-" +
        crypto.randomUUID() + "." +
        extension;

    const filePath = fileName;

    const { error } = await supabaseClient.storage
        .from(BUCKET_NAME)
        .upload(filePath, file, {
            cacheControl: "3600",
            upsert: false
        });

    if (error) {
        throw error;
    }

    const { data } = supabaseClient.storage
        .from(BUCKET_NAME)
        .getPublicUrl(filePath);

    return data.publicUrl;
}

// ======================================
// MENGAMBIL PATH FOTO DARI URL
// ======================================

function getStoragePath(imageUrl) {
    if (!imageUrl) return null;

    const marker = "/storage/v1/object/public/gallery/";

    const position = imageUrl.indexOf(marker);

    if (position === -1) return null;

    return decodeURIComponent(
        imageUrl.substring(position + marker.length)
    );
}

// ======================================
// MENAMPILKAN DAFTAR GALERI
// ======================================

async function loadGallery() {
    listMessage.textContent = "Memuat galeri...";
    galleryList.replaceChildren();

    const { data, error } = await supabaseClient
        .from("gallery")
        .select("*")
        .order("created_at", { ascending: false });

    if (error) {
        listMessage.textContent =
            "Gagal mengambil galeri: " + error.message;
        return;
    }

    if (!data || data.length === 0) {
        listMessage.textContent = "Belum ada foto galeri.";
        return;
    }

    listMessage.textContent = "";

    data.forEach(function (item) {
        const card = document.createElement("div");
        card.className = "gallery-item";

        const img = document.createElement("img");
        img.src = item.image_url;
        img.alt = item.title || "Foto galeri";
        img.loading = "lazy";

        const info = document.createElement("div");
        info.className = "gallery-info";

        const heading = document.createElement("h3");
        heading.textContent = item.title || "Tanpa judul";

        const description = document.createElement("p");
        description.textContent =
            item.description || "Tidak ada deskripsi.";

        const actions = document.createElement("div");
        actions.className = "gallery-actions";

        const editButton = document.createElement("button");
        editButton.className = "edit-button";
        editButton.textContent = "Edit";
        editButton.addEventListener("click", function () {
            editGallery(item);
        });

        const deleteButton = document.createElement("button");
        deleteButton.className = "delete-button";
        deleteButton.textContent = "Hapus";
        deleteButton.addEventListener("click", function () {
            deleteGallery(item);
        });

        actions.append(editButton, deleteButton);
        info.append(heading, description, actions);
        card.append(img, info);

        galleryList.appendChild(card);
    });
}

// ======================================
// SIMPAN FOTO BARU ATAU EDIT FOTO
// ======================================

galleryForm.addEventListener("submit", async function (event) {
    event.preventDefault();

    const id = galleryId.value;
    const file = imageFileInput.files[0];

    const title = titleInput.value.trim();
    const description = descriptionInput.value.trim() || null;

    if (!title) {
        formMessage.textContent = "Judul foto wajib diisi.";
        return;
    }

    if (!id && !file) {
        formMessage.textContent = "Silakan pilih foto terlebih dahulu.";
        return;
    }

    if (file && (!file.type.startsWith("image/") ||
        file.size > 5 * 1024 * 1024)) {
        formMessage.textContent =
            "Pilih file gambar dengan ukuran maksimal 5 MB.";
        return;
    }

    saveButton.disabled = true;
    saveButton.textContent = "Menyimpan...";
    formMessage.textContent = "";

    try {
        let imageUrl = currentImageUrl;

        // Upload foto jika ada file baru
        if (file) {
            imageUrl = await uploadGalleryImage(file);
        }

        const galleryData = {
            title: title,
            image_url: imageUrl,
            description: description
        };

        let result;

        if (id) {
            result = await supabaseClient
                .from("gallery")
                .update(galleryData)
                .eq("id", id);
        } else {
            result = await supabaseClient
                .from("gallery")
                .insert([galleryData]);
        }

        if (result.error) {
            throw result.error;
        }

        formMessage.textContent = "Foto berhasil disimpan!";

        resetForm();
        await loadGallery();

    } catch (error) {
        console.error("Gagal menyimpan galeri:", error);
        formMessage.textContent =
            "Gagal menyimpan foto: " + error.message;

    } finally {
        saveButton.disabled = false;
        saveButton.textContent = galleryId.value
            ? "Simpan Perubahan"
            : "Simpan Foto";
    }
});

// ======================================
// EDIT FOTO
// ======================================

function editGallery(item) {
    galleryId.value = item.id;

    titleInput.value = item.title || "";
    descriptionInput.value = item.description || "";

    currentImageUrl = item.image_url || "";

    imageFileInput.value = "";

    if (currentImageUrl) {
        imagePreview.src = currentImageUrl;
        imagePreviewContainer.hidden = false;
    }

    document.getElementById("formTitle").textContent =
        "Edit Foto Galeri";

    saveButton.textContent = "Simpan Perubahan";
    cancelButton.hidden = false;

    formMessage.textContent = "";

    window.scrollTo({
        top: 0,
        behavior: "smooth"
    });
}

// ======================================
// HAPUS FOTO DARI DAFTAR
// ======================================

async function deleteGallery(item) {
    if (!confirm("Yakin ingin menghapus foto ini?")) {
        return;
    }

    const { error } = await supabaseClient
        .from("gallery")
        .delete()
        .eq("id", item.id);

    if (error) {
        alert("Gagal menghapus foto: " + error.message);
        return;
    }

    alert("Foto berhasil dihapus dari galeri.");

    await loadGallery();
}

// ======================================
// RESET FORM
// ======================================

function resetForm() {
    galleryForm.reset();

    galleryId.value = "";
    currentImageUrl = "";

    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
        previewUrl = null;
    }

    imagePreview.src = "";
    imagePreviewContainer.hidden = true;

    document.getElementById("formTitle").textContent =
        "Tambah Foto Galeri";

    saveButton.textContent = "Simpan Foto";
    cancelButton.hidden = true;

    formMessage.textContent = "";
}

// ======================================
// TOMBOL BATAL DAN MUAT ULANG
// ======================================

cancelButton.addEventListener("click", resetForm);

document.getElementById("refreshButton")
    .addEventListener("click", loadGallery);

// ======================================
// LOGOUT ADMIN
// ======================================

document.getElementById("logoutButton")
    .addEventListener("click", async function () {
        await supabaseClient.auth.signOut();
        window.location.href = "login.html";
    });

// ======================================
// MULAI APLIKASI
// ======================================

async function initialize() {
    const isAdmin = await checkAdmin();

    if (isAdmin) {
        await loadGallery();
    }
}

initialize();
