/* stimulusFetch: 'lazy' */
import { Controller } from "@hotwired/stimulus";
import { realtime } from "../realtime/client.js";

const LABELS = {
    idle: "Tempo real inativo",
    connecting: "Conectando ao tempo real",
    connected: "Tempo real conectado",
    reconnecting: "Reconectando ao tempo real",
    offline: "Tempo real desconectado",
};

export default class extends Controller {
    connect() {
        this.off = realtime.onStatus((status) => {
            this.element.dataset.status = status;
            this.element.title = LABELS[status];
            this.element.setAttribute("aria-label", LABELS[status]);
        });
    }

    disconnect() { this.off(); }

    // Eventos com data.notice aparecem como toast em qualquer página.
    notify({ detail }) {
        const message = detail.data?.notice;
        const template = document.getElementById("toast-template-info");
        if (!message || !template) return;
        const toast = template.content.firstElementChild.cloneNode(true);
        toast.querySelector(".toast__message").textContent = message;
        document.getElementById("toasts")?.append(toast);
    }
}
