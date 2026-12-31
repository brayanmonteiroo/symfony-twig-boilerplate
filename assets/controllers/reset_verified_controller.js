/* stimulusFetch: 'lazy' */
import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["email", "verified"];

    connect() {
        this.initialEmail = this.emailTarget.value;
        this.initialVerified = this.verifiedTarget.checked;
    }

    update() {
        const changed = this.emailTarget.value.trim().toLowerCase() !== this.initialEmail;
        this.verifiedTarget.checked = changed ? false : this.initialVerified;
    }
}
