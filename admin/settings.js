
const SUPABASE_URL = "https://dqtltraklwypoiqvlyoo.supabase.co";
const SUPABASE_KEY = "sb_publishable_yXFPkIqkX4tEJ3BeOtGkqg_H7UQX7ov";

const supabaseClient = window.supabase.createClient(
    SUPABASE_URL,
    SUPABASE_KEY
);

const form = document.getElementById("settingsForm");
const formMessage = document.getElementById("formMessage");
const saveButton = document.getElementById("saveButton");

let currentSettings = null;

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

async function loadSettings() {
    formMessage.textContent = "Memuat pengaturan...";

    const { data, error } = await supabaseClient
        .from("cafe_settings")
        .select("*")
        .limit(1)
        .maybeSingle();

    if (error) {
        formMessage.textContent =
            "Gagal mengambil pengaturan: " + error.message;
        return;
    }

    currentSettings = data;

    if (!data) {
        formMessage.textContent =
            "Belum ada pengaturan. Silakan isi informasi cafe.";
        return;
    }

    document.getElementById("cafeName").value = data.cafe_name || "";
    document.getElementById("address").value = data.address || "";
    document.getElementById("phone").value = data.phone || "";
    document.getElementById("instagram").value = data.instagram || "";
    document.getElementById("openingHours").value = data.opening_hours || "";
    document.getElementById("mapsUrl").value = data.maps_url || "";

    formMessage.textContent = "Pengaturan berhasil dimuat.";
}

form.addEventListener("submit", async function(event) {
    event.preventDefault();

    const settingsData = {
        cafe_name: document.getElementById("cafeName").value.trim(),
        address: document.getElementById("address").value.trim(),
        phone: document.getElementById("phone").value.trim(),
        instagram: document.getElementById("instagram").value.trim(),
        opening_hours: document.getElementById("openingHours").value.trim(),
        maps_url: document.getElementById("mapsUrl").value.trim(),
        updated_at: new Date().toISOString()
    };

    if (!settingsData.cafe_name) {
        formMessage.textContent = "Nama cafe wajib diisi.";
        return;
    }

    saveButton.disabled = true;
    saveButton.textContent = "Menyimpan...";
    formMessage.textContent = "";

    let result;

    if (currentSettings) {
        result = await supabaseClient
            .from("cafe_settings")
            .update(settingsData)
            .eq("cafe_name", currentSettings.cafe_name);
    } else {
        result = await supabaseClient
            .from("cafe_settings")
            .insert([settingsData]);
    }

    saveButton.disabled = false;
    saveButton.textContent = "Simpan Pengaturan";

    if (result.error) {
        formMessage.textContent =
            "Gagal menyimpan pengaturan: " + result.error.message;
        return;
    }

    formMessage.textContent = "Pengaturan cafe berhasil disimpan!";
    await loadSettings();
});

document.getElementById("logoutButton").addEventListener("click", async () => {
    await supabaseClient.auth.signOut();
    window.location.href = "login.html";
});

async function initialize() {
    const isAdmin = await checkAdmin();

    if (isAdmin) {
        await loadSettings();
    }
}

initialize();
