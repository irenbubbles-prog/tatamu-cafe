
const SUPABASE_URL = "https://dqtltraklwypoiqvlyoo.supabase.co";
const SUPABASE_KEY = "sb_publishable_yXFPkIqkX4tEJ3BeOtGkqg_H7UQX7ov";

const supabaseClient = window.supabase.createClient(
    SUPABASE_URL,
    SUPABASE_KEY
);

const adminEmail = document.getElementById("adminEmail");
const dashboardMessage = document.getElementById("dashboardMessage");
const logoutButton = document.getElementById("logoutButton");
const refreshButton = document.getElementById("refreshButton");

// CEK LOGIN DAN AKSES ADMIN
async function checkAdmin() {
    const { data, error } = await supabaseClient.auth.getSession();

    if (error || !data.session) {
        window.location.href = "login.html";
        return false;
    }

    const user = data.session.user;
    adminEmail.textContent = user.email;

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

// MENGAMBIL JUMLAH DATA
async function getCount(tableName) {
    const { count, error } = await supabaseClient
        .from(tableName)
        .select("*", { count: "exact", head: true });

    if (error) {
        throw error;
    }

    return count ?? 0;
}

// MENAMPILKAN RINGKASAN
async function loadDashboard() {
    dashboardMessage.textContent = "";

    try {
        const [menus, blogs, galleries, testimonials] =
            await Promise.all([
                getCount("menu_items"),
                getCount("blogs"),
                getCount("gallery"),
                getCount("testimonials")
            ]);

        document.getElementById("menuCount").textContent = menus;
        document.getElementById("blogCount").textContent = blogs;
        document.getElementById("galleryCount").textContent = galleries;
        document.getElementById("testimonialCount").textContent = testimonials;

    } catch (error) {
        dashboardMessage.textContent =
            "Gagal mengambil data: " + error.message;
    }
}

// TOMBOL REFRESH
refreshButton.addEventListener("click", loadDashboard);

// LOGOUT
logoutButton.addEventListener("click", async function () {
    logoutButton.disabled = true;
    logoutButton.textContent = "Keluar...";

    const { error } = await supabaseClient.auth.signOut();

    if (error) {
        dashboardMessage.textContent = error.message;
        logoutButton.disabled = false;
        logoutButton.textContent = "Keluar";
        return;
    }

    window.location.href = "login.html";
});

// JALANKAN DASHBOARD
(async function () {
    const isAdmin = await checkAdmin();

    if (isAdmin) {
        await loadDashboard();
    }
})();
