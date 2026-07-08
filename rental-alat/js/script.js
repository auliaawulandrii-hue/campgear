// Menunggu hingga seluruh dokumen selesai dimuat
document.addEventListener("DOMContentLoaded", function() {
    console.log("CampGear JavaScript Ready!");

    // 1. Efek Navbar Berubah Warna Saat Di-scroll
    const navbar = document.querySelector(".landing-nav");
    if (navbar) {
        window.addEventListener("scroll", function() {
            if (window.scrollY > 50) {
                navbar.style.background = "#1B3B2B";
                navbar.style.boxShadow = "0 4px 20px rgba(0,0,0,0.1)";
            } else {
                navbar.style.background = "transparent";
                navbar.style.boxShadow = "none";
            }
        });
    }

    // 2. Animasi Smooth Scroll untuk Menu Navigasi
    const links = document.querySelectorAll(".landing-nav a[href^='#']");
    links.forEach(link => {
        link.addEventListener("click", function(e) {
            e.preventDefault();
            const targetId = this.getAttribute("href");
            const targetElement = document.querySelector(targetId);

            if (targetElement) {
                targetElement.scrollIntoView({
                    behavior: "smooth",
                    block: "start"
                });
            }
        });
    });
});

// 3. Fungsi Interaktif untuk Tombol Fitur Unggulan (Alert Box Keren)
function pelajariFitur(namaFitur) {
    alert("Anda memilih untuk mempelajari Fitur: " + namaFitur + ".\nSistem rental kami memastikan perlengkapan ini selalu dalam kondisi prima!");
}