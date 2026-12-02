const pageToast = document.getElementById("pageToast");
let toastTimer;

function showToast(message) {
    if (!pageToast) return;

    pageToast.textContent = message;
    pageToast.classList.add("show");

    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
        pageToast.classList.remove("show");
    }, 3000);
}

// Open and close the Categories dropdown.
const categoryButton = document.getElementById("categoryButton");
const categoryMenu = document.getElementById("categoryMenu");

if (categoryButton && categoryMenu) {
    categoryButton.addEventListener("click", function () {
        const isOpen = categoryMenu.classList.toggle("show");
        categoryButton.setAttribute("aria-expanded", isOpen ? "true" : "false");
    });

    document.querySelectorAll(".dropdown-menu button").forEach(function (button) {
        button.addEventListener("click", function () {
            showToast(button.dataset.category + " will be available on the Categories page.");
            categoryMenu.classList.remove("show");
            categoryButton.setAttribute("aria-expanded", "false");
        });
    });
}

// Search feedback: live venue search will be connected to MySQL later.
const searchForm = document.getElementById("searchForm");

if (searchForm) {
    searchForm.addEventListener("submit", function (event) {
        event.preventDefault();

        const input = document.getElementById("siteSearch");
        const query = input.value.trim();

        if (query === "") {
            showToast("Enter an activity or venue to search.");
        } else {
            showToast('Search for "' + query + '" will be connected to venue listings.');
        }
    });
}

// Responsive navigation.
const menuToggle = document.getElementById("menuToggle");
const navigation = document.getElementById("navigation");

if (menuToggle && navigation) {
    menuToggle.addEventListener("click", function () {
        const isOpen = navigation.classList.toggle("open");
        menuToggle.setAttribute("aria-expanded", isOpen ? "true" : "false");
    });
}
