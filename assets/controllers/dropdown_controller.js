import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["menu", "button"];

    connect() {
        this.onDocumentClick = (event) => {
            if (!this.element.contains(event.target)) {
                this.close();
            }
        };
        this.onKeydown = (event) => {
            if (event.key === "Escape") {
                this.close();
            }
        };
        document.addEventListener("click", this.onDocumentClick);
        document.addEventListener("keydown", this.onKeydown);
    }

    disconnect() {
        document.removeEventListener("click", this.onDocumentClick);
        document.removeEventListener("keydown", this.onKeydown);
    }

    toggle(event) {
        event.preventDefault();
        if (this.menuTarget.hidden) {
            this.open();
        } else {
            this.close();
        }
    }

    open() {
        this.menuTarget.hidden = false;
        this.element.classList.add("is-open");
        if (this.hasButtonTarget) {
            this.buttonTarget.setAttribute("aria-expanded", "true");
        }
    }

    close() {
        this.menuTarget.hidden = true;
        this.element.classList.remove("is-open");
        if (this.hasButtonTarget) {
            this.buttonTarget.setAttribute("aria-expanded", "false");
        }
    }
}
