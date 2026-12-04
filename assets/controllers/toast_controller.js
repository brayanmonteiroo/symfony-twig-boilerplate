import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static values = {
        delay: { type: Number, default: 3000 },
    };

    connect() {
        this.scheduleDismiss();
    }

    disconnect() {
        this.clearTimer();
    }

    pause() {
        this.clearTimer();
    }

    resume() {
        this.scheduleDismiss();
    }

    dismiss(event) {
        event?.preventDefault();
        this.clearTimer();
        this.element.classList.add("is-leaving");
        window.setTimeout(() => this.element.remove(), 220);
    }

    scheduleDismiss() {
        this.clearTimer();
        this.timeoutId = window.setTimeout(() => this.dismiss(), this.delayValue);
    }

    clearTimer() {
        if (this.timeoutId) {
            window.clearTimeout(this.timeoutId);
            this.timeoutId = null;
        }
    }
}
