import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static values = { delay: { type: Number, default: 4000 } };

    connect() { this.resume(); }
    disconnect() { this.pause(); }
    pause() { clearTimeout(this.timer); }
    resume() {
        this.pause();
        if (this.delayValue > 0) this.timer = setTimeout(() => this.dismiss(), this.delayValue);
    }
    dismiss() {
        this.pause();
        this.element.classList.add("is-leaving");
        setTimeout(() => this.element.remove(), 200);
    }
}
