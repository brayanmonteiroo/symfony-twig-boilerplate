/* stimulusFetch: 'lazy' */
import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["tab", "panel"];

    select(event) { this.activate(event.currentTarget); }

    activate(tab) {
        this.tabTargets.forEach((item) => {
            const active = item === tab;
            item.setAttribute("aria-selected", String(active));
            item.tabIndex = active ? 0 : -1;
        });
        this.panelTargets.forEach((panel) => { panel.hidden = panel.id !== tab.getAttribute("aria-controls"); });
    }

    keydown(event) {
        const tabs = this.tabTargets.filter((tab) => !tab.disabled);
        const index = tabs.indexOf(document.activeElement);
        const next = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: tabs.length - 1 }[event.key];
        if (next === undefined) return;
        event.preventDefault();
        const tab = tabs[(next + tabs.length) % tabs.length];
        this.activate(tab);
        tab.focus();
    }
}
