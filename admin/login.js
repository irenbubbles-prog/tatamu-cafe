
// KONFIGURASI SUPABASE
const SUPABASE_URL = "https://dqtltraklwypoiqvlyoo.supabase.co";
const SUPABASE_KEY = "sb_publishable_yXFPkIqkX4tEJ3BeOtGkqg_H7UQX7ov";

const supabaseClient = window.supabase.createClient(
    SUPABASE_URL,
    SUPABASE_KEY
);

const loginForm = document.getElementById("loginForm");
const message = document.getElementById("message");
const loginButton = document.getElementById("loginButton");

// PROSES LOGIN
loginForm.addEventListener("submit", async function (event) {
    event.preventDefault();

    const email = document.getElementById("email").value.trim();
    const password = document.getElementById("password").value;

    loginButton.disabled = true;
    loginButton.textContent = "Memproses...";
    message.textContent = "";

    try {
        const { data, error } =
            await supabaseClient.auth.signInWithPassword({
                email: email,
                password: password
            });

        if (error) {
            throw error;
        }

        // PERIKSA APAKAH AKUN TERDAFTAR SEBAGAI ADMIN
        const { data: admin, error: adminError } =
            await supabaseClient
                .from("admin_users")
                .select("user_id")
                .eq("user_id", data.user.id)
                .maybeSingle();

        if (adminError) {
            throw adminError;
        }

        if (!admin) {
            await supabaseClient.auth.signOut();
            throw new Error("Akun ini tidak memiliki akses admin.");
        }

        message.style.color = "green";
        message.textContent = "Login berhasil! Mengalihkan...";

        window.location.href = "dashboard.html";

    } catch (error) {
        message.style.color = "#c0392b";
        message.textContent = error.message;

        loginButton.disabled = false;
        loginButton.textContent = "Login";
    }
});
