const MAX_VISIBLE = 4;

export function toast(message, variant = "info", { delay } = {}) {
    const container = document.getElementById("toasts");
    const template = document.getElementById(`toast-template-${variant}`) ?? document.getElementById("toast-template-info");
    if (!container || !template || !message) return;

    for (const current of container.children) {
        if (current.dataset.variant === variant && current.textContent.trim() === message) current.remove();
    }
    while (container.children.length >= MAX_VISIBLE) container.firstElementChild.remove();

    const element = template.content.firstElementChild.cloneNode(true);
    element.querySelector(".toast__message").textContent = message;
    if (delay !== undefined) element.dataset.toastDelayValue = delay;
    container.append(element);
}

window.addEventListener("toast", ({ detail }) => toast(detail.message, detail.variant, detail));

document.addEventListener("turbo:fetch-request-error", () => {
    toast("Sem conexão com o servidor. Verifique sua internet e tente de novo.", "danger");
});

document.addEventListener("turbo:before-cache", () => document.getElementById("toasts")?.replaceChildren());
