/* stimulusFetch: 'lazy' */
import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["digit", "input"];

    focus(event) { event.target.select(); }

    input(event) {
        const index = this.digitTargets.indexOf(event.target);
        const value = event.target.value.replace(/\D/g, "");
        event.target.value = value.slice(-1);
        if (value) this.digitTargets[index + 1]?.focus();
        this.sync();
    }

    keydown(event) {
        const index = this.digitTargets.indexOf(event.target);
        if (event.key === "Backspace" && !event.target.value) this.digitTargets[index - 1]?.focus();
        if (event.key === "ArrowLeft") this.digitTargets[index - 1]?.focus();
        if (event.key === "ArrowRight") this.digitTargets[index + 1]?.focus();
    }

    paste(event) {
        event.preventDefault();
        const digits = event.clipboardData.getData("text").replace(/\D/g, "").slice(0, this.digitTargets.length);
        this.digitTargets.forEach((input, i) => { input.value = digits[i] ?? ""; });
        this.digitTargets[Math.min(digits.length, this.digitTargets.length - 1)].focus();
        this.sync();
    }

    sync() { this.inputTarget.value = this.digitTargets.map((input) => input.value).join(""); }
}
