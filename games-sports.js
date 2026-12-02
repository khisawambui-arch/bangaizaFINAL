// Open a small preview when an activity card is selected.
const activityModal = document.getElementById("activityModal");
const modalTitle = document.getElementById("modalTitle");
const modalProvider = document.getElementById("modalProvider");
const modalType = document.getElementById("modalType");

function closeActivityModal() {
    activityModal.classList.remove("open");
    activityModal.setAttribute("aria-hidden", "true");
}

document.querySelectorAll(".activity-card").forEach(function(card) {
    card.addEventListener("click", function() {
        modalTitle.textContent = card.dataset.activity;
        modalProvider.textContent = "Offered by " + card.dataset.provider;
        modalType.textContent = card.dataset.type + " activity";

        activityModal.classList.add("open");
        activityModal.setAttribute("aria-hidden", "false");
    });
});

document.getElementById("modalClose").addEventListener("click", closeActivityModal);
document.getElementById("modalDone").addEventListener("click", closeActivityModal);
document.getElementById("modalBackdrop").addEventListener("click", closeActivityModal);

document.addEventListener("keydown", function(event) {
    if (event.key === "Escape" && activityModal.classList.contains("open")) {
        closeActivityModal();
    }
});
