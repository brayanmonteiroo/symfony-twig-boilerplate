import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["dialog"];

    open(event) {
        event.preventDefault();
        event.stopPropagation();
        this.dialogTarget.showModal();
    }

    confirm() {
        const form = this.dialogTarget.closest("form");
        this.close();
        if (this.dispatch("confirmed", { cancelable: true }).defaultPrevented) return;
        form?.submit();
    }

    close() { this.dialogTarget.close(); }

    backdrop(event) {
        if (event.target === this.dialogTarget) this.close();
    }
}
