import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["dialog", "confirmButton"];
    static values = {
        message: { type: String, default: "Tem certeza?" },
    };

    connect() {
        this.dialogEl = this.hasDialogTarget
            ? this.dialogTarget
            : this.element.querySelector(".confirm-dialog");
        this.confirmButtonEl = this.hasConfirmButtonTarget
            ? this.confirmButtonTarget
            : this.dialogEl?.querySelector('[data-confirm-target="confirmButton"]');

        this.onKeydown = (event) => {
            if (event.key === "Escape" && this.isOpen()) {
                event.preventDefault();
                this.close();
            }
        };
        document.addEventListener("keydown", this.onKeydown);
    }

    disconnect() {
        document.removeEventListener("keydown", this.onKeydown);
        document.body.classList.remove("confirm-open");
        this.pendingForm = null;
    }

    open(event) {
        event.preventDefault();
        event.stopPropagation();

        this.pendingForm = event.target.closest("form") ?? this.element;

        if (!this.dialogEl) {
            this.dialogEl = this.element.querySelector(".confirm-dialog");
        }

        if (!this.dialogEl) {
            return;
        }

        this.dialogEl.hidden = false;
        document.body.classList.add("confirm-open");
        (this.confirmButtonEl ?? this.dialogEl.querySelector(".btn-danger, .btn:last-child"))?.focus();
    }

    confirm() {
        const form = this.pendingForm;
        this.close();
        // submit() nativo: não redispara confirm#open no botão
        form?.submit();
    }

    close() {
        if (this.dialogEl) {
            this.dialogEl.hidden = true;
        }
        document.body.classList.remove("confirm-open");
        this.pendingForm = null;
    }

    isOpen() {
        return Boolean(this.dialogEl) && !this.dialogEl.hidden;
    }
}
