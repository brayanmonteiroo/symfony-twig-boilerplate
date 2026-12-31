/* stimulusFetch: 'lazy' */
import { Controller } from "@hotwired/stimulus";
import { realtime } from "../realtime/client.js";
import { toast } from "../ui/toast.js";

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
            if (status === "reconnecting" && !realtime.outageTimer && !realtime.outageShown) {
                realtime.outageTimer = setTimeout(() => {
                    realtime.outageTimer = null;
                    realtime.outageShown = true;
                    toast("Atualizações em tempo real interrompidas. Tentando reconectar...", "warning");
                }, 10000);
            } else if (status !== "reconnecting" && status !== "connecting") {
                clearTimeout(realtime.outageTimer);
                realtime.outageTimer = null;
                if (realtime.outageShown && status === "connected") toast("Atualizações em tempo real restabelecidas.", "success");
                realtime.outageShown = false;
            }
            this.element.dataset.status = status;
            this.element.title = LABELS[status];
            this.element.setAttribute("aria-label", LABELS[status]);
        });
    }

    disconnect() { this.off(); }

    // Eventos com data.notice aparecem como toast em qualquer página.
    notify({ detail }) {
        const { notice, noticeVariant } = detail.data ?? {};
        if (notice) toast(notice, noticeVariant ?? "info");
    }
}
