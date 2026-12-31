/* stimulusFetch: 'lazy' */
import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["source"];
    async copy() {
        await navigator.clipboard.writeText(this.sourceTarget.textContent);
        this.element.classList.add("is-copied");
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.element.classList.remove("is-copied"), 1500);
    }
    disconnect() { clearTimeout(this.timer); }
}
