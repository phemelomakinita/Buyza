document.addEventListener("DOMContentLoaded", function() {
    var menuToggle = document.getElementById("menuToggle");
    if (menuToggle) {
        menuToggle.onclick = function() {
            document.getElementById("sidebar").classList.toggle("active");
        };
    }
});

function togglePanel(panelId, panelIdsToClose) {
    var panel = document.getElementById(panelId);
    if (!panel) {
        return;
    }

    if (panelIdsToClose && panelIdsToClose.length) {
        panelIdsToClose.forEach(function(id) {
            var otherPanel = document.getElementById(id);
            if (otherPanel) {
                otherPanel.classList.remove("active");
            }
        });
    }

    panel.classList.toggle("active");
}

function showRegister() {
    document.getElementById("loginForm").style.display = "none";
    document.getElementById("registerForm").style.display = "block";
}

function showLogin() {
    document.getElementById("loginForm").style.display = "block";
    document.getElementById("registerForm").style.display = "none";
}

function nextStep() {
    document.getElementById("step1").style.display = "none";
    document.getElementById("step2").style.display = "block";
}

function toggleProfile() {
    togglePanel("profileSidebar", ["settingsSidebar"]);
}

function toggleSettings() {
    togglePanel("settingsSidebar", ["profileSidebar"]);
}


function deleteProduct(id) {

    fetch("delete_product.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "id=" + id
    })
    .then(res => res.text())
    .then(data => {
        location.reload();
    });
}


