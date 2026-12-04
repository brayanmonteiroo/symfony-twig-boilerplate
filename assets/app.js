import "./stimulus_bootstrap.js";
import "./controllers/csrf_protection_controller.js";
import "./styles/app.css";

document.addEventListener("turbo:before-render", (event) => {
    if (!document.startViewTransition) {
        return;
    }

    const originalRender = event.detail.render;
    event.detail.render = (currentElement, newElement) => {
        document.startViewTransition(() => originalRender(currentElement, newElement));
    };
});
