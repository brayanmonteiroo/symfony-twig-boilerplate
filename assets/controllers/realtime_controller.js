/* stimulusFetch: 'lazy' */
import { Controller } from "@hotwired/stimulus";
import { realtime } from "../realtime/client.js";

// <div data-controller="realtime" data-realtime-topic-value="orders/10" data-action="realtime:message->...">
export default class extends Controller {
    static values = { topic: String, presence: Boolean, config: Object };

    connect() {
        if (this.hasConfigValue && this.configValue.topic) realtime.configure(this.configValue);
        const topic = this.topicValue || realtime.config?.topic;
        if (!topic) return;
        this.offs = [realtime.subscribe(topic, (message) => this.dispatch("message", { detail: message, prefix: "realtime" }))];
        if (this.presenceValue) {
            this.offs.push(realtime.watchPresence(topic, (members) => this.dispatch("presence", { detail: { members }, prefix: "realtime" })));
        }
    }

    disconnect() {
        this.offs?.forEach((off) => off());
    }
}
