import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["dialog"];
    static values = {
        message: { type: String, default: "Tem certeza?" },
    };

    open(event) {
        event.preventDefault();
        this.pendingForm = event.target.closest("form");
        if (this.hasDialogTarget) {
            this.dialogTarget.hidden = false;
        } else if (window.confirm(this.messageValue)) {
            this.pendingForm?.submit();
        }
    }

    confirm() {
        this.pendingForm?.submit();
        this.close();
    }

    close() {
        if (this.hasDialogTarget) {
            this.dialogTarget.hidden = true;
        }
        this.pendingForm = null;
    }
}
