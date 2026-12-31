/* stimulusFetch: 'lazy' */
import { Controller } from "@hotwired/stimulus";

// Dispara toasts no cliente: data-action="toaster#show" data-toaster-variant-param="success" data-toaster-message-param="..."
export default class extends Controller {
    show(event) {
        event.preventDefault();
        const { variant = "info", message = "" } = event.params;
        const template = document.getElementById(`toast-template-${variant}`);
        const container = document.getElementById("toasts");
        if (!template || !container) return;
        const toast = template.content.firstElementChild.cloneNode(true);
        toast.querySelector(".toast__message").textContent = message;
        container.append(toast);
    }
}
