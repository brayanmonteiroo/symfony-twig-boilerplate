/* stimulusFetch: 'lazy' */
import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["input", "output"];
    static values = { empty: String };
    update() {
        const files = [...this.inputTarget.files];
        this.outputTarget.textContent = files.length ? files.map((file) => file.name).join(", ") : this.emptyValue;
    }
    enter() { this.element.classList.add("is-dragging"); }
    leave() { this.element.classList.remove("is-dragging"); }
}
