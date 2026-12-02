
// KONFIGURASI SUPABASE
const SUPABASE_URL = "https://dqtltraklwypoiqvlyoo.supabase.co";
const SUPABASE_KEY = "sb_publishable_yXFPkIqkX4tEJ3BeOtGkqg_H7UQX7ov";

const supabaseClient = window.supabase.createClient(
    SUPABASE_URL,
    SUPABASE_KEY
);

// ELEMENT HTML
const blogForm = document.getElementById("blogForm");
const blogTable = document.getElementById("blogTable");
const formMessage = document.getElementById("formMessage");
const listMessage = document.getElementById("listMessage");
const saveButton = document.getElementById("saveButton");
const cancelButton = document.getElementById("cancelButton");
const logoutButton = document.getElementById("logoutButton");
const refreshButton = document.getElementById("refreshButton");

// MEMBUAT SLUG DARI JUDUL
function createSlug(title) {
    return title
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .replace(/[^a-z0-9]+/g, "-")
        .replace(/^-|-$/g, "");
}

// FORMAT TANGGAL
function formatDate(date) {
    return new Date(date).toLocaleDateString("id-ID", {
        day: "numeric",
        month: "long",
        year: "numeric"
    });
}

// CEK LOGIN ADMIN
async function checkAdmin() {
    const { data, error } = await supabaseClient.auth.getSession();

    if (error || !data.session) {
        window.location.href = "login.html";
        return false;
    }

    const user = data.session.user;

    const { data: admin, error: adminError } =
        await supabaseClient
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

// MEMUAT DAFTAR BLOG
async function loadBlogs() {
    listMessage.textContent = "Memuat artikel...";
    blogTable.innerHTML = "";

    const { data, error } = await supabaseClient
        .from("blogs")
        .select("id, title, slug, excerpt, content, image_url, is_published, created_at, updated_at")
        .order("created_at", { ascending: false });

    if (error) {
        listMessage.textContent =
            "Gagal mengambil artikel: " + error.message;
        return;
    }

    if (!data || data.length === 0) {
        listMessage.textContent =
            "Belum ada artikel. Silakan tambahkan artikel baru.";
        return;
    }

    listMessage.textContent = "";

    data.forEach(blog => {
        const row = document.createElement("tr");

        const titleCell = document.createElement("td");
        titleCell.textContent = blog.title;

        const statusCell = document.createElement("td");
        statusCell.textContent = blog.is_published
            ? "Terbit"
            : "Draft";

        const dateCell = document.createElement("td");
        dateCell.textContent = formatDate(blog.created_at);

        const actionCell = document.createElement("td");

        const editButton = document.createElement("button");
        editButton.textContent = "Edit";
        editButton.className = "action-edit";
        editButton.addEventListener("click", () => editBlog(blog));

        const deleteButton = document.createElement("button");
        deleteButton.textContent = "Hapus";
        deleteButton.className = "action-delete";
        deleteButton.addEventListener("click", () => {
            deleteBlog(blog.id, blog.title);
        });

        actionCell.append(editButton, deleteButton);

        row.append(
            titleCell,
            statusCell,
            dateCell,
            actionCell
        );

        blogTable.appendChild(row);
    });
}

// SIMPAN ARTIKEL BARU ATAU EDIT
blogForm.addEventListener("submit", async function(event) {
    event.preventDefault();

    const blogId = document.getElementById("blogId").value;
    const title = document.getElementById("title").value.trim();

    const blogData = {
        title: title,
        slug: createSlug(title),
        excerpt: document.getElementById("excerpt").value.trim(),
        content: document.getElementById("content").value.trim(),
        image_url: document.getElementById("imageUrl").value.trim() || null,
        is_published: document.getElementById("published").checked,
        updated_at: new Date().toISOString()
    };

    if (!blogData.slug) {
        formMessage.textContent = "Judul artikel tidak boleh kosong.";
        return;
    }

    saveButton.disabled = true;
    saveButton.textContent = "Menyimpan...";
    formMessage.textContent = "";

    try {
        let result;

        if (blogId) {
            result = await supabaseClient
                .from("blogs")
                .update(blogData)
                .eq("id", blogId);
        } else {
            result = await supabaseClient
                .from("blogs")
                .insert([blogData]);
        }

        if (result.error) throw result.error;

        formMessage.textContent = blogId
            ? "Artikel berhasil diperbarui!"
            : "Artikel berhasil ditambahkan!";

        resetForm();
        await loadBlogs();

    } catch (error) {
        formMessage.textContent =
            "Gagal menyimpan artikel: " + error.message;
    }

    saveButton.disabled = false;
    saveButton.textContent = "Simpan Artikel";
});

// EDIT ARTIKEL
function editBlog(blog) {
    document.getElementById("blogId").value = blog.id;
    document.getElementById("title").value = blog.title;
    document.getElementById("excerpt").value = blog.excerpt || "";
    document.getElementById("content").value = blog.content || "";
    document.getElementById("imageUrl").value = blog.image_url || "";
    document.getElementById("published").checked = blog.is_published;

    document.getElementById("formTitle").textContent = "Edit Artikel";
    saveButton.textContent = "Simpan Perubahan";
    cancelButton.hidden = false;

    window.scrollTo({
        top: 0,
        behavior: "smooth"
    });
}

// HAPUS ARTIKEL
async function deleteBlog(id, title) {
    const confirmation = confirm(
        `Yakin ingin menghapus artikel "${title}"?`
    );

    if (!confirmation) return;

    const { error } = await supabaseClient
        .from("blogs")
        .delete()
        .eq("id", id);

    if (error) {
        alert("Gagal menghapus artikel: " + error.message);
        return;
    }

    alert("Artikel berhasil dihapus!");
    await loadBlogs();
}

// RESET FORM
function resetForm() {
    blogForm.reset();

    document.getElementById("blogId").value = "";
    document.getElementById("formTitle").textContent =
        "Tambah Artikel Baru";

    saveButton.textContent = "Simpan Artikel";
    cancelButton.hidden = true;
}

// BATAL EDIT
cancelButton.addEventListener("click", function() {
    resetForm();
    formMessage.textContent = "";
});

// MUAT ULANG
refreshButton.addEventListener("click", loadBlogs);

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

    await loadBlogs();
})();
