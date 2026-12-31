/* stimulusFetch: 'lazy' */
import { Controller } from "@hotwired/stimulus";

const normalize = (text) => text.normalize("NFD").replace(/\p{Diacritic}/gu, "").toLowerCase();

export default class extends Controller {
    static targets = ["input", "trigger", "value", "menu", "search", "option", "empty"];
    static values = { multiple: Boolean, placeholder: String };

    connect() {
        this.onOutside = (event) => { if (!this.element.contains(event.target)) this.close(); };
        document.addEventListener("click", this.onOutside);
        this.render();
    }

    disconnect() { document.removeEventListener("click", this.onOutside); }

    toggle() { this.menuTarget.hidden ? this.open() : this.close(); }

    open() {
        this.menuTarget.hidden = false;
        this.triggerTarget.setAttribute("aria-expanded", "true");
        this.searchTarget.value = "";
        this.filter();
        this.searchTarget.focus();
    }

    close(refocus = false) {
        if (this.menuTarget.hidden) return;
        this.menuTarget.hidden = true;
        this.triggerTarget.setAttribute("aria-expanded", "false");
        if (refocus === true) this.triggerTarget.focus();
    }

    get visible() { return this.optionTargets.filter((option) => !option.hidden); }

    filter() {
        const query = normalize(this.searchTarget.value.trim());
        this.optionTargets.forEach((option) => { option.hidden = !normalize(option.dataset.label).includes(query); });
        this.emptyTarget.hidden = this.visible.length > 0;
        this.highlight(0);
    }

    highlight(index) {
        const options = this.visible;
        this.index = options.length ? (index + options.length) % options.length : -1;
        this.optionTargets.forEach((option) => option.classList.remove("is-active"));
        const active = options[this.index];
        if (!active) return this.searchTarget.removeAttribute("aria-activedescendant");
        active.classList.add("is-active");
        active.scrollIntoView({ block: "nearest" });
        this.searchTarget.setAttribute("aria-activedescendant", active.id);
    }

    keydown(event) {
        const actions = {
            ArrowDown: () => this.highlight(this.index + 1),
            ArrowUp: () => this.highlight(this.index - 1),
            Enter: () => this.visible[this.index]?.click(),
            Escape: () => this.close(true),
        };
        if (event.key === "Tab") return this.close();
        if (!actions[event.key]) return;
        event.preventDefault();
        event.stopPropagation();
        actions[event.key]();
    }

    choose(event) {
        this.inputTarget.value = event.currentTarget.dataset.value;
        this.inputTarget.dispatchEvent(new Event("change", { bubbles: true }));
        this.render();
        this.close(true);
    }

    render() {
        const selected = this.optionTargets.filter((option) => {
            const on = this.multipleValue ? option.querySelector("input").checked : option.dataset.value === this.inputTarget.value;
            option.setAttribute("aria-selected", String(on));
            return on;
        });
        this.valueTarget.classList.toggle("is-placeholder", !selected.length);
        if (!selected.length) {
            this.valueTarget.textContent = this.placeholderValue;
        } else if (this.multipleValue) {
            this.valueTarget.replaceChildren(...selected.map((option) => {
                const tag = document.createElement("span");
                tag.className = "badge tone-neutral";
                tag.textContent = option.dataset.label;
                return tag;
            }));
        } else {
            this.valueTarget.textContent = selected[0].dataset.label;
        }
    }
}
