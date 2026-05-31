// Run page setup after the HTML is ready.
document.addEventListener("DOMContentLoaded", function () {
    setupMenuToggle();
    setupBannerSlider();
});

// Open and close the left category sidebar.
function setupMenuToggle() {
    var menuToggle = document.getElementById("menuToggle");
    var sidebar = document.getElementById("sidebar");

    if (!menuToggle || !sidebar) {
        return;
    }

    menuToggle.onclick = function () {
        sidebar.classList.toggle("active");
    };
}

// Rotate through the banner slides on the home page.
function setupBannerSlider() {
    var slider = document.querySelector("[data-slider]");

    if (!slider) {
        return;
    }

    var slides = slider.querySelectorAll(".banner-slide");
    var dots = slider.querySelectorAll(".banner-dot");
    var currentSlideIndex = 0;
    var autoSlideTimer = null;

    function showSlide(slideIndex) {
        slides.forEach(function (slide, index) {
            slide.classList.toggle("is-active", index === slideIndex);
        });

        dots.forEach(function (dot, index) {
            dot.classList.toggle("is-active", index === slideIndex);
        });

        currentSlideIndex = slideIndex;
    }

    function startAutoSlide() {
        autoSlideTimer = setInterval(function () {
            var nextSlideIndex = (currentSlideIndex + 1) % slides.length;
            showSlide(nextSlideIndex);
        }, 4000);
    }

    function restartAutoSlide() {
        clearInterval(autoSlideTimer);
        startAutoSlide();
    }

    dots.forEach(function (dot, index) {
        dot.addEventListener("click", function () {
            showSlide(index);
            restartAutoSlide();
        });
    });

    showSlide(0);
    startAutoSlide();
}

// Open one panel and close the others listed with it.
function togglePanel(panelId, panelsToClose) {
    var targetPanel = document.getElementById(panelId);

    if (!targetPanel) {
        return;
    }

    if (panelsToClose && panelsToClose.length > 0) {
        panelsToClose.forEach(function (panelToCloseId) {
            var panelToClose = document.getElementById(panelToCloseId);

            if (panelToClose) {
                panelToClose.classList.remove("active");
            }
        });
    }

    targetPanel.classList.toggle("active");
}

// Switch the login modal to the register form.
function showRegister() {
    document.getElementById("loginForm").style.display = "none";
    document.getElementById("registerForm").style.display = "block";
}

// Switch the login modal back to the login form.
function showLogin() {
    document.getElementById("loginForm").style.display = "block";
    document.getElementById("registerForm").style.display = "none";
}

// Move the add-product flow from step 1 to step 2.
function nextStep() {
    document.getElementById("step1").style.display = "none";
    document.getElementById("step2").style.display = "block";
}

function toggleProfile() {
    togglePanel("profileSidebar", ["settingsSidebar", "notificationsSidebar"]);
}

function toggleNotifications() {
    togglePanel("notificationsSidebar", ["profileSidebar", "settingsSidebar"]);
}

function toggleSettings() {
    togglePanel("settingsSidebar", ["profileSidebar", "notificationsSidebar"]);
}

// Delete a product from the profile sidebar and refresh the page.
function deleteProduct(productId) {
    fetch("delete_product.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "id=" + productId
    })
        .then(function () {
            location.reload();
        });
}
