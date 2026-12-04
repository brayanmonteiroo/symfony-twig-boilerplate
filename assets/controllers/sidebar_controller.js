import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["panel", "backdrop", "toggle"];
    static values = {
        collapsedKey: { type: String, default: "stb-sidebar-collapsed" },
    };

    connect() {
        this.media = window.matchMedia("(max-width: 900px)");
        this.onMediaChange = () => this.syncForViewport();
        this.media.addEventListener("change", this.onMediaChange);
        this.syncForViewport();
    }

    disconnect() {
        this.media?.removeEventListener("change", this.onMediaChange);
        document.body.classList.remove("sidebar-open");
    }

    toggle() {
        if (this.isMobile()) {
            if (this.element.classList.contains("is-sidebar-open")) {
                this.closeMobile();
            } else {
                this.openMobile();
            }
            return;
        }

        this.element.classList.toggle("is-sidebar-collapsed");
        localStorage.setItem(
            this.collapsedKeyValue,
            this.element.classList.contains("is-sidebar-collapsed") ? "1" : "0",
        );
        this.syncToggleLabel();
    }

    close() {
        if (this.isMobile()) {
            this.closeMobile();
        }
    }

    openMobile() {
        this.element.classList.add("is-sidebar-open");
        document.body.classList.add("sidebar-open");
        if (this.hasBackdropTarget) {
            this.backdropTarget.hidden = false;
        }
        this.syncToggleLabel();
    }

    closeMobile() {
        this.element.classList.remove("is-sidebar-open");
        document.body.classList.remove("sidebar-open");
        if (this.hasBackdropTarget) {
            this.backdropTarget.hidden = true;
        }
        this.syncToggleLabel();
    }

    syncForViewport() {
        if (this.isMobile()) {
            this.element.classList.remove("is-sidebar-collapsed");
            this.closeMobile();
            return;
        }

        this.closeMobile();
        if (localStorage.getItem(this.collapsedKeyValue) === "1") {
            this.element.classList.add("is-sidebar-collapsed");
        } else {
            this.element.classList.remove("is-sidebar-collapsed");
        }
        this.syncToggleLabel();
    }

    syncToggleLabel() {
        if (!this.hasToggleTarget) {
            return;
        }

        if (this.isMobile()) {
            const open = this.element.classList.contains("is-sidebar-open");
            this.toggleTarget.setAttribute("aria-label", open ? "Fechar menu" : "Abrir menu");
            this.toggleTarget.setAttribute("aria-expanded", open ? "true" : "false");
            return;
        }

        const collapsed = this.element.classList.contains("is-sidebar-collapsed");
        this.toggleTarget.setAttribute(
            "aria-label",
            collapsed ? "Expandir menu" : "Recolher menu",
        );
        this.toggleTarget.setAttribute("aria-expanded", collapsed ? "false" : "true");
    }

    isMobile() {
        return this.media.matches;
    }
}
