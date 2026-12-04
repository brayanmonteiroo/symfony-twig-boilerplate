import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["input", "button"];

    toggle() {
        const show = this.inputTarget.type === "password";
        this.inputTarget.type = show ? "text" : "password";
        this.element.classList.toggle("is-visible", show);

        if (this.hasButtonTarget) {
            this.buttonTarget.setAttribute("aria-pressed", show ? "true" : "false");
            this.buttonTarget.setAttribute(
                "aria-label",
                show ? "Ocultar senha" : "Mostrar senha",
            );
        }
    }
}
