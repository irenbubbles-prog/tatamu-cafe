
const SUPABASE_URL = "https://dqtltraklwypoiqvlyoo.supabase.co";
const SUPABASE_KEY = "sb_publishable_yXFPkIqkX4tEJ3BeOtGkqg_H7UQX7ov";

const supabaseClient = window.supabase.createClient(
    SUPABASE_URL,
    SUPABASE_KEY
);

const form = document.getElementById("testimonialForm");
const testimonialList = document.getElementById("testimonialList");
const testimonialId = document.getElementById("testimonialId");
const customerName = document.getElementById("customerName");
const message = document.getElementById("message");
const rating = document.getElementById("rating");
const isVisible = document.getElementById("isVisible");
const formMessage = document.getElementById("formMessage");
const listMessage = document.getElementById("listMessage");
const saveButton = document.getElementById("saveButton");
const cancelButton = document.getElementById("cancelButton");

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

async function loadTestimonials() {
    listMessage.textContent = "Memuat testimoni...";
    testimonialList.innerHTML = "";

    const { data, error } = await supabaseClient
        .from("testimonials")
        .select("*")
        .order("created_at", { ascending: false });

    if (error) {
        listMessage.textContent = "Gagal mengambil testimoni: " + error.message;
        return;
    }

    if (!data || data.length === 0) {
        listMessage.textContent = "Belum ada testimoni.";
        return;
    }

    listMessage.textContent = "";

    data.forEach(item => {
        const card = document.createElement("div");
        card.className = "testimonial-item";

        const name = document.createElement("h3");
        name.textContent = item.customer_name;

        const stars = document.createElement("div");
        stars.className = "rating";
        stars.textContent = "★".repeat(Number(item.rating)) +
            "☆".repeat(5 - Number(item.rating));

        const review = document.createElement("p");
        review.textContent = item.message;

        const status = document.createElement("p");
        status.textContent = item.is_visible
            ? "Status: Ditampilkan"
            : "Status: Disembunyikan";

        const actions = document.createElement("div");
        actions.className = "testimonial-actions";

        const editButton = document.createElement("button");
        editButton.className = "edit-button";
        editButton.textContent = "Edit";
        editButton.addEventListener("click", () => editTestimonial(item));

        const deleteButton = document.createElement("button");
        deleteButton.className = "delete-button";
        deleteButton.textContent = "Hapus";
        deleteButton.addEventListener("click", () => deleteTestimonial(item.id));

        actions.append(editButton, deleteButton);
        card.append(name, stars, review, status, actions);
        testimonialList.appendChild(card);
    });
}

form.addEventListener("submit", async function(event) {
    event.preventDefault();

    const id = testimonialId.value;

    const testimonialData = {
        customer_name: customerName.value.trim(),
        message: message.value.trim(),
        rating: Number(rating.value),
        is_visible: isVisible.checked
    };

    saveButton.disabled = true;
    saveButton.textContent = "Menyimpan...";

    let result;

    if (id) {
        result = await supabaseClient
            .from("testimonials")
            .update(testimonialData)
            .eq("id", id);
    } else {
        result = await supabaseClient
            .from("testimonials")
            .insert([testimonialData]);
    }

    saveButton.disabled = false;
    saveButton.textContent = "Simpan Testimoni";

    if (result.error) {
        formMessage.textContent =
            "Gagal menyimpan testimoni: " + result.error.message;
        return;
    }

    formMessage.textContent = "Testimoni berhasil disimpan!";
    resetForm();
    await loadTestimonials();
});

function editTestimonial(item) {
    testimonialId.value = item.id;
    customerName.value = item.customer_name;
    message.value = item.message;
    rating.value = String(item.rating);
    isVisible.checked = item.is_visible;

    document.getElementById("formTitle").textContent = "Edit Testimoni";
    saveButton.textContent = "Simpan Perubahan";
    cancelButton.hidden = false;

    window.scrollTo({ top: 0, behavior: "smooth" });
}

async function deleteTestimonial(id) {
    if (!confirm("Yakin ingin menghapus testimoni ini?")) return;

    const { error } = await supabaseClient
        .from("testimonials")
        .delete()
        .eq("id", id);

    if (error) {
        alert("Gagal menghapus testimoni: " + error.message);
        return;
    }

    alert("Testimoni berhasil dihapus!");
    await loadTestimonials();
}

function resetForm() {
    form.reset();
    testimonialId.value = "";
    isVisible.checked = true;
    document.getElementById("formTitle").textContent = "Tambah Testimoni";
    saveButton.textContent = "Simpan Testimoni";
    cancelButton.hidden = true;
}

cancelButton.addEventListener("click", resetForm);

document.getElementById("refreshButton")
    .addEventListener("click", loadTestimonials);

document.getElementById("logoutButton")
    .addEventListener("click", async () => {
        await supabaseClient.auth.signOut();
        window.location.href = "login.html";
    });

async function initialize() {
    const isAdmin = await checkAdmin();

    if (isAdmin) {
        await loadTestimonials();
    }
}

initialize();
