import "./stimulus_bootstrap.js";
import "./controllers/csrf_protection_controller.js";
import "./styles/app.css";

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-dialog-open]");
    if (opener) {
        event.preventDefault();
        document.getElementById(opener.dataset.dialogOpen)?.showModal();
        return;
    }
    const closer = event.target.closest("[data-dialog-close]");
    if (closer) {
        closer.closest("dialog")?.close();
    }
});

document.addEventListener("turbo:before-cache", () => {
    document.querySelectorAll("dialog[open]").forEach((dialog) => dialog.close());
});
