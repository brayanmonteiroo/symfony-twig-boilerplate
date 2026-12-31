/* stimulusFetch: 'lazy' */
import { Controller } from "@hotwired/stimulus";
import { realtime } from "../realtime/client.js";
import { toast } from "../ui/toast.js";

export default class extends Controller {
    static targets = ["input", "members", "log", "typing"];

    async send(event) {
        event.preventDefault();
        try {
            await realtime.send("template.send", { text: this.inputTarget.value });
            this.inputTarget.value = "";
        } catch (error) {
            toast(error.message, "danger");
        }
    }

    typing() {
        if (Date.now() - (this.lastTyping ?? 0) < 3000) return;
        this.lastTyping = Date.now();
        realtime.send("template.typing").catch(() => {});
    }

    received({ detail }) {
        if (detail.type === "template.typing") {
            if (realtime.config.topic === `users/${detail.data.id}`) return;
            this.typingTarget.textContent = `${detail.data.author} está digitando...`;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => { this.typingTarget.textContent = ""; }, 3000);
            return;
        }
        this.logTarget.textContent = JSON.stringify(detail, null, 2);
    }

    presence({ detail: { members } }) {
        this.membersTarget.replaceChildren(...members.map((member) => {
            const badge = document.createElement("span");
            badge.className = "badge tone-success badge--dot";
            badge.textContent = member.name;
            return badge;
        }));
    }
}
