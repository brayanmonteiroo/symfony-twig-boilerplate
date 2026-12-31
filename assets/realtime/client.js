import { renderStreamMessage } from "@hotwired/turbo";

const MAX_SEEN = 500;
const STREAM = "realtime.stream";
const RECONNECT = "realtime.reconnect";

class HttpError extends Error {
    constructor(status, message) {
        super(message);
        this.status = status;
    }
}

class RealtimeClient {
    config = null;
    status = "idle";
    listeners = new Map();
    presence = new Map();
    statusListeners = new Set();
    seen = new Set();
    granted = new Set();
    source = null;
    cursor = null;
    attempt = 0;
    generation = 0;

    configure(config) {
        if (this.config && this.config.topic !== config.topic) this.stop();
        this.config = config;
        this.stopped = false;
    }

    subscribe(topic, listener) {
        const off = this.add(this.listeners, topic, listener);
        if (!this.granted.has(topic)) this.schedule();
        return off;
    }

    watchPresence(topic, listener) {
        const off = this.add(this.presence, topic, listener);
        if (this.status === "connected" && this.granted.has(topic)) this.loadPresence(topic);
        return off;
    }

    onStatus(listener) {
        this.statusListeners.add(listener);
        listener(this.status);
        return () => this.statusListeners.delete(listener);
    }

    add(map, topic, listener) {
        if (!map.has(topic)) map.set(topic, new Set());
        map.get(topic).add(listener);
        return () => {
            map.get(topic)?.delete(listener);
            if (map.get(topic)?.size === 0) map.delete(topic);
            // Espera a próxima página do Turbo registrar seus tópicos antes de mexer na conexão.
            if (map === this.listeners) this.schedule(1000);
        };
    }

    schedule(delay = 50) {
        clearTimeout(this.syncTimer);
        this.syncTimer = setTimeout(() => this.sync(), delay);
    }

    sync() {
        if (this.stopped || !this.config) return;
        const wanted = [...this.listeners.keys()];
        if (!wanted.length) return this.close("idle");
        const same = wanted.length === this.wanted?.length && wanted.every((t) => this.wanted.includes(t));
        if (same && (this.source || this.connecting)) return;
        this.connect();
    }

    async connect() {
        const generation = ++this.generation;
        clearTimeout(this.retryTimer);
        clearTimeout(this.renewTimer);
        this.wanted = [...this.listeners.keys()];
        if (!this.wanted.length) return this.close("idle");
        this.connecting = true;
        if (!this.source) this.setStatus(this.attempt ? "reconnecting" : "connecting");

        try {
            const auth = await this.post(this.config.authorize, { topics: this.wanted });
            if (generation !== this.generation) return;
            this.open(auth);
        } catch (error) {
            if (generation !== this.generation) return;
            this.connecting = false;
            if (error.status === 401 || error.status === 403) return this.stop();
            this.retry();
        }
    }

    open({ hub, topics, presence, cursor, expiresIn }) {
        const url = new URL(hub, location.origin);
        Object.values(topics).forEach((match) => url.searchParams.append("match", match));
        Object.values(presence).forEach((match) => url.searchParams.append("match_urlpattern", match));
        this.cursor ??= cursor;
        if (this.cursor) url.searchParams.set("last_event_id", this.cursor);

        this.byUrl = new Map(Object.entries(topics).map(([topic, match]) => [match, topic]));
        this.granted = new Set(Object.keys(topics));
        this.source?.close();
        const source = (this.source = new EventSource(url, { withCredentials: true }));
        this.connecting = false;

        source.onopen = () => {
            this.attempt = 0;
            this.setStatus("connected");
            Object.keys(presence).forEach((topic) => this.loadPresence(topic));
        };
        source.onmessage = (event) => this.receive(event);
        source.addEventListener("mercure", (event) => {
            this.cursor = event.lastEventId || this.cursor;
            const topic = this.byUrl.get(JSON.parse(event.data).match);
            if (topic && this.presence.has(topic)) {
                clearTimeout(this.presenceTimer);
                this.presenceTimer = setTimeout(() => this.loadPresence(topic), 300);
            }
        });
        source.onerror = () => {
            source.close();
            this.source = null;
            this.retry();
        };
        this.renewTimer = setTimeout(() => this.connect(), Math.max(10, expiresIn - 60) * 1000);
    }

    receive(event) {
        this.cursor = event.lastEventId || this.cursor;
        let message;
        try {
            message = JSON.parse(event.data);
        } catch {
            return;
        }
        if (this.seen.has(message.id)) return;
        this.seen.add(message.id);
        if (this.seen.size > MAX_SEEN) this.seen.delete(this.seen.values().next().value);

        if (message.type === RECONNECT) {
            this.connect();
            return;
        }
        if (message.type === STREAM) renderStreamMessage(message.data.html);
        for (const topic of message.topics) {
            this.listeners.get(topic)?.forEach((listener) => listener(message));
        }
    }

    async loadPresence(topic) {
        try {
            const response = await fetch(`${this.config.presence}?topic=${encodeURIComponent(topic)}`, { headers: { Accept: "application/json" } });
            if (!response.ok) return;
            const { members } = await response.json();
            this.presence.get(topic)?.forEach((listener) => listener(members));
        } catch {
            // A presença é recarregada na próxima mudança ou reconexão.
        }
    }

    retry() {
        this.source?.close();
        this.source = null;
        clearTimeout(this.retryTimer);
        clearTimeout(this.renewTimer);
        this.setStatus("reconnecting");
        const delay = Math.min(30000, 1000 * 2 ** this.attempt++) * (0.5 + Math.random() / 2);
        this.retryTimer = setTimeout(() => this.connect(), delay);
    }

    send(action, payload = {}) {
        return this.post(this.config.actions + action, payload);
    }

    async post(url, body) {
        const response = await fetch(url, {
            method: "POST",
            redirect: "manual",
            headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-Token": this.config.csrf },
            body: JSON.stringify(body),
        });
        if (response.type === "opaqueredirect") throw new HttpError(401, "Sessão encerrada.");
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new HttpError(response.status, data.error ?? "Não foi possível concluir a ação.");
        return data;
    }

    close(status) {
        this.generation++;
        [this.syncTimer, this.retryTimer, this.renewTimer, this.presenceTimer].forEach(clearTimeout);
        this.source?.close();
        this.source = null;
        this.connecting = false;
        this.granted = new Set();
        this.wanted = [];
        this.attempt = 0;
        this.setStatus(status);
    }

    stop() {
        this.stopped = true;
        this.cursor = null;
        this.close("offline");
    }

    setStatus(status) {
        this.status = status;
        this.statusListeners.forEach((listener) => listener(status));
    }
}

export const realtime = new RealtimeClient();

window.addEventListener("online", () => {
    if (realtime.status === "reconnecting") realtime.connect();
});
document.addEventListener("submit", (event) => {
    if (event.target.matches?.("[data-realtime-logout]")) realtime.stop();
}, true);
document.addEventListener("turbo:load", () => {
    if (realtime.config && !document.querySelector("[data-realtime-root]")) {
        realtime.stop();
        realtime.config = null;
    }
});
