
// KONFIGURASI SUPABASE
const SUPABASE_URL = "https://dqtltraklwypoiqvlyoo.supabase.co";
const SUPABASE_KEY = "sb_publishable_yXFPkIqkX4tEJ3BeOtGkqg_H7UQX7ov";

const supabaseClient = window.supabase.createClient(
    SUPABASE_URL,
    SUPABASE_KEY
);

// NAVBAR MOBILE
const menuToggle = document.getElementById("menuToggle");
const navMenu = document.getElementById("navMenu");

if (menuToggle && navMenu) {
    menuToggle.addEventListener("click", function () {
        navMenu.classList.toggle("active");
    });

    navMenu.querySelectorAll("a").forEach(function (link) {
        link.addEventListener("click", function () {
            navMenu.classList.remove("active");
        });
    });
}

// FORMAT HARGA RUPIAH
function formatRupiah(price) {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        maximumFractionDigits: 0
    }).format(price);
}

// AMBIL DAN TAMPILKAN MENU DARI SUPABASE
async function loadPublicMenus() {
    const menuGrid = document.getElementById("publicMenuGrid");
    const loadMessage = document.getElementById("menuLoadMessage");

    if (!menuGrid) return;

    if (loadMessage) {
        loadMessage.textContent = "Memuat menu...";
    }

    const { data, error } = await supabaseClient
        .from("menu_items")
        .select(`
            id,
            name,
            description,
            price,
            image_url,
            is_best_seller,
            is_available,
            categories(name)
        `)
        .eq("is_available", true)
        .order("created_at", { ascending: false });

    if (error) {
        console.error("Gagal mengambil menu:", error);

        if (loadMessage) {
            loadMessage.textContent = "Menu belum dapat dimuat. Silakan coba lagi nanti.";
        }

        return;
    }

    menuGrid.replaceChildren();

    if (!data || data.length === 0) {
        if (loadMessage) {
            loadMessage.textContent = "Belum ada menu yang tersedia.";
        }
        return;
    }

    data.forEach(function (menu) {
        const card = document.createElement("article");
        card.className = "menu-card";

        // GAMBAR MENU
        if (menu.image_url) {
            const image = document.createElement("img");
            image.src = menu.image_url;
            image.alt = menu.name;
            image.loading = "lazy";

            image.onerror = function () {
                image.style.display = "none";
            };

            card.appendChild(image);
        } else {
            const placeholder = document.createElement("div");
            placeholder.className = "menu-image-placeholder";
            placeholder.textContent = "Tatamu Cafe";
            card.appendChild(placeholder);
        }

        // INFORMASI MENU
        const info = document.createElement("div");
        info.className = "menu-info";

        const category = document.createElement("span");
        category.textContent = (
            menu.categories?.name || "MENU TATAMU"
        ).toUpperCase();

        const name = document.createElement("h3");
        name.textContent = menu.name;

        const description = document.createElement("p");
        description.textContent = menu.description || "Menu pilihan dari Tatamu Cafe.";

        const price = document.createElement("strong");
        price.className = "menu-price";
        price.textContent = formatRupiah(menu.price);

        info.appendChild(category);

        if (menu.is_best_seller) {
            const badge = document.createElement("span");
            badge.className = "best-seller-badge";
            badge.textContent = "BEST SELLER";
            info.appendChild(badge);
        }

        info.appendChild(name);
        info.appendChild(description);
        info.appendChild(price);

        card.appendChild(info);
        menuGrid.appendChild(card);
    });
}

// JALANKAN
loadPublicMenus();
// AMBIL DAN TAMPILKAN ARTIKEL BLOG DARI SUPABASE
async function loadPublicBlogs() {
    const blogGrid = document.getElementById("publicBlogGrid");

    if (!blogGrid) return;

    const { data, error } = await supabaseClient
        .from("blogs")
        .select("id, title, slug, excerpt, content, image_url, created_at")
        .eq("is_published", true)
        .order("created_at", { ascending: false });

    if (error) {
        console.error("Gagal mengambil artikel:", error);
        blogGrid.textContent = "Artikel belum dapat dimuat.";
        return;
    }

    blogGrid.replaceChildren();

    if (!data || data.length === 0) {
        blogGrid.textContent = "Belum ada artikel yang diterbitkan.";
        return;
    }

    data.forEach(function (blog) {
        const card = document.createElement("article");
        card.className = "blog-card";

        if (blog.image_url) {
            const image = document.createElement("img");
            image.src = blog.image_url;
            image.alt = blog.title;
            image.loading = "lazy";
            card.appendChild(image);
        }

        const info = document.createElement("div");
        info.className = "menu-info";

        const date = document.createElement("span");
        date.textContent = new Date(blog.created_at).toLocaleDateString("id-ID", {
            day: "numeric",
            month: "long",
            year: "numeric"
        });

        const title = document.createElement("h3");
        title.textContent = blog.title;

        const excerpt = document.createElement("p");
        excerpt.textContent = blog.excerpt || "Baca cerita menarik dari Tatamu Cafe.";

        const link = document.createElement("a");
        link.href = "blog-detail.html?slug=" + encodeURIComponent(blog.slug);
        link.className = "blog-read-more";
        link.textContent = "Baca Selengkapnya";

        info.append(date, title, excerpt, link);
        card.appendChild(info);
        blogGrid.appendChild(card);
    });
}

// JALANKAN BLOG
loadPublicBlogs();
// AMBIL DAN TAMPILKAN GALERI DARI SUPABASE
async function loadPublicGallery() {
    const galleryGrid = document.getElementById("publicGalleryGrid");
    if (!galleryGrid) return;

    const { data, error } = await supabaseClient
        .from("gallery")
        .select("id, title, image_url, description, created_at")
        .order("created_at", { ascending: false });

    if (error) {
        console.error("Gagal mengambil galeri:", error);
        galleryGrid.textContent = "Galeri belum dapat dimuat.";
        return;
    }

    galleryGrid.replaceChildren();

    if (!data || data.length === 0) {
        galleryGrid.textContent = "Belum ada foto galeri.";
        return;
    }

    data.forEach(function (item) {
        if (!item.image_url) return;

        const image = document.createElement("img");
        image.src = item.image_url;
        image.alt = item.title || "Galeri Tatamu Cafe";
        image.loading = "lazy";
        image.title = item.description || item.title || "Galeri Tatamu Cafe";

        image.onerror = function () {
            image.style.display = "none";
        };

        galleryGrid.appendChild(image);
    });
}

loadPublicGallery();

// ===================================
// MENAMPILKAN TESTIMONI DI WEBSITE
// ===================================

async function loadPublicTestimonials() {
    const testimonialGrid = document.getElementById("publicTestimonialGrid");

    if (!testimonialGrid) return;

    const { data, error } = await supabaseClient
        .from("testimonials")
        .select("customer_name, message, rating, created_at")
        .eq("is_visible", true)
        .order("created_at", { ascending: false });

    if (error) {
        console.error("Gagal memuat testimoni:", error);
        testimonialGrid.textContent = "Ulasan belum dapat dimuat.";
        return;
    }

    testimonialGrid.replaceChildren();

    if (!data || data.length === 0) {
        testimonialGrid.textContent = "Belum ada ulasan pelanggan.";
        return;
    }

    data.forEach(function(item) {
        const card = document.createElement("div");
        card.className = "testimonial-card";

        const stars = document.createElement("div");
        stars.className = "testimonial-stars";
        stars.textContent = "★".repeat(
            Math.max(0, Math.min(5, Number(item.rating) || 0))
        );

        const message = document.createElement("p");
        message.textContent = "“" + item.message + "”";

        const name = document.createElement("span");
        name.textContent = "— " + item.customer_name;

        card.append(stars, message, name);
        testimonialGrid.appendChild(card);
    });
}

loadPublicTestimonials();
