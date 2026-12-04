import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static values = {
        key: { type: String, default: "stb-theme" },
    };

    connect() {
        const saved = localStorage.getItem(this.keyValue);
        const theme =
            saved ||
            (window.matchMedia("(prefers-color-scheme: dark)").matches
                ? "dark"
                : "light");
        this.apply(theme);
    }

    toggle() {
        const next =
            document.documentElement.getAttribute("data-theme") === "dark"
                ? "light"
                : "dark";
        this.apply(next);
        localStorage.setItem(this.keyValue, next);
    }

    apply(theme) {
        document.documentElement.setAttribute("data-theme", theme);
        document.documentElement.classList.toggle("dark", theme === "dark");
    }
}
