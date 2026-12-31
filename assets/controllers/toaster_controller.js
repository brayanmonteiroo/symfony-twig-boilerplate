import { Controller } from "@hotwired/stimulus";
import { toast } from "../ui/toast.js";

// Disponível em qualquer página: data-action="toaster#show" data-toaster-variant-param="success" data-toaster-message-param="..."
export default class extends Controller {
    show(event) {
        event.preventDefault();
        const { variant = "info", message = "" } = event.params;
        toast(message, variant);
    }
}
