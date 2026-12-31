/* stimulusFetch: 'lazy' */
import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["all", "item", "count"];

    connect() { this.sync(); }

    toggle() {
        this.itemTargets.forEach((item) => { item.checked = this.allTarget.checked; });
        this.sync();
    }

    sync() {
        const checked = this.itemTargets.filter((item) => item.checked).length;
        const total = this.itemTargets.length;
        this.allTarget.checked = checked === total;
        this.allTarget.indeterminate = checked > 0 && checked < total;
        this.countTarget.textContent = `${checked}/${total}`;
    }
}
