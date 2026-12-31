/* stimulusFetch: 'lazy' */
import { Controller } from "@hotwired/stimulus";
import { toast } from "../ui/toast.js";

export default class extends Controller {
    static targets = ["source"];
    async copy() {
        try {
            await navigator.clipboard.writeText(this.sourceTarget.textContent);
        } catch {
            toast("Não foi possível copiar. Selecione o texto e copie manualmente.", "danger");
            return;
        }
        toast("Copiado para a área de transferência.", "success", { delay: 2000 });
        this.element.classList.add("is-copied");
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.element.classList.remove("is-copied"), 1500);
    }
    disconnect() { clearTimeout(this.timer); }
}
