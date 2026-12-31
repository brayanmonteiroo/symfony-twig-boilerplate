import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["menu", "button"];

    connect() {
        this.onOutside = (event) => { if (!this.element.contains(event.target)) this.close(); };
        document.addEventListener("click", this.onOutside);
    }

    disconnect() {
        document.removeEventListener("click", this.onOutside);
        this.close();
    }

    toggle(event) {
        event.preventDefault();
        this.menuTarget.hidden ? this.open() : this.close();
    }

    open() { this.setOpen(true); }
    close() { this.setOpen(false); }

    setOpen(open) {
        this.menuTarget.hidden = !open;
        this.element.classList.toggle("is-open", open);
        this.buttonTarget.setAttribute("aria-expanded", String(open));
    }

    keydown(event) {
        if (event.key === "Escape" && !this.menuTarget.hidden) {
            event.stopPropagation();
            this.close();
            this.buttonTarget.focus();
            return;
        }
        if (event.key !== "ArrowDown" && event.key !== "ArrowUp") return;
        const items = [...this.menuTarget.querySelectorAll('[role="menuitem"]:not(:disabled)')];
        if (!items.length) return;
        event.preventDefault();
        this.open();
        const step = event.key === "ArrowDown" ? 1 : -1;
        const index = items.indexOf(document.activeElement);
        items[(index + step + items.length + (index < 0 && step < 0 ? 1 : 0)) % items.length].focus();
    }
}
