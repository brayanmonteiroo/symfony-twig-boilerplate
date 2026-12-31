/* stimulusFetch: 'lazy' */
import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["link"];

    connect() {
        this.observer = new IntersectionObserver((entries) => {
            const entry = entries.find((item) => item.isIntersecting);
            if (entry) this.mark(`#${entry.target.id}`);
        }, { rootMargin: "-80px 0px -70% 0px" });
        this.linkTargets.forEach((link) => {
            const section = document.querySelector(link.hash);
            if (section) this.observer.observe(section);
        });
        this.mark(location.hash || this.linkTargets[0]?.hash);
    }

    disconnect() { this.observer.disconnect(); }

    mark(hash) {
        this.linkTargets.forEach((link) => link.setAttribute("aria-current", String(link.hash === hash)));
    }
}
