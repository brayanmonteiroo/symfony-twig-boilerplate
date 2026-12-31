/* stimulusFetch: 'lazy' */
import { Controller } from "@hotwired/stimulus";
import { toast } from "../ui/toast.js";

const OUTPUT = 512;
const CROP_RATIO = 0.92;
const MAX_ZOOM = 4;
const MAX_SOURCE_BYTES = 20 * 1024 * 1024;
const ALLOWED = new Set(["image/jpeg", "image/png", "image/webp"]);

export default class extends Controller {
    static targets = [
        "input", "preview", "previewButton", "placeholder", "lightbox",
        "cropDialog", "previewDialog", "stage", "image", "zoom", "adjust",
    ];

    connect() {
        this.image = null;
        this.sourceFile = null;
        this.sourceUrl = null;
        this.previewUrl = null;
        this.croppedFile = null;
        this.cropped = false;
        this.applying = false;
        this.view = 0;
        this.crop = 0;
        this.inset = 0;
        this.offsetX = 0;
        this.offsetY = 0;
        this.baseScale = 1;
        this.scale = 1;
        this.dragging = false;
        this.lastX = 0;
        this.lastY = 0;
        this.onCropClose = () => this.handleCropClose();
        this.cropDialogTarget.addEventListener("close", this.onCropClose);
        this.onPointerMove = (event) => this.pointerMove(event);
        this.onPointerUp = (event) => this.pointerUp(event);
        this.onDragStart = (event) => event.preventDefault();
        this.stageTarget.addEventListener("dragstart", this.onDragStart);
    }

    disconnect() {
        this.stopDrag();
        this.cropDialogTarget.removeEventListener("close", this.onCropClose);
        this.stageTarget.removeEventListener("dragstart", this.onDragStart);
        this.revoke(this.sourceUrl);
        this.revoke(this.previewUrl);
    }

    select(event) {
        if (this.applying || event.target !== this.inputTarget) return;
        const file = this.inputTarget.files[0];
        if (!file) return;
        this.openCrop(file);
    }

    async openCrop(file) {
        if ((file.type && !ALLOWED.has(file.type)) || file.size < 1 || file.size > MAX_SOURCE_BYTES) {
            toast("Envie uma imagem JPEG, PNG ou WebP de até 20 MB.", "danger");
            this.restoreOrReset();
            return;
        }

        this.cropped = false;
        this.revoke(this.sourceUrl);
        this.sourceFile = file;
        this.sourceUrl = URL.createObjectURL(file);

        try {
            this.image = await this.loadImage(this.sourceUrl);
        } catch {
            toast("Não foi possível ler essa imagem.", "danger");
            this.restoreOrReset();
            return;
        }

        this.imageTarget.src = this.sourceUrl;
        this.cropDialogTarget.showModal();
        requestAnimationFrame(() => {
            this.resetView();
            this.stageTarget.focus();
        });
    }

    resetView() {
        this.measure();
        this.baseScale = this.crop / Math.min(this.image.naturalWidth, this.image.naturalHeight);
        this.scale = this.baseScale;
        this.offsetX = (this.view - this.image.naturalWidth * this.scale) / 2;
        this.offsetY = (this.view - this.image.naturalHeight * this.scale) / 2;
        this.zoomTarget.value = "1";
        this.clamp();
        this.paint();
    }

    measure() {
        this.view = this.stageTarget.clientWidth || 320;
        this.crop = this.view * CROP_RATIO;
        this.inset = (this.view - this.crop) / 2;
    }

    zoom() {
        if (!this.image) return;
        const next = this.baseScale * Number(this.zoomTarget.value);
        const cx = this.view / 2;
        const cy = this.view / 2;
        const imgX = (cx - this.offsetX) / this.scale;
        const imgY = (cy - this.offsetY) / this.scale;
        this.scale = next;
        this.offsetX = cx - imgX * this.scale;
        this.offsetY = cy - imgY * this.scale;
        this.clamp();
        this.paint();
    }

    wheel(event) {
        event.preventDefault();
        const step = event.deltaY > 0 ? -0.08 : 0.08;
        const value = Math.min(MAX_ZOOM, Math.max(1, Number(this.zoomTarget.value) + step));
        this.zoomTarget.value = String(Math.round(value * 100) / 100);
        this.zoom();
    }

    pointerDown(event) {
        if (event.button !== undefined && event.button !== 0) return;
        event.preventDefault();
        this.dragging = true;
        this.lastX = event.clientX;
        this.lastY = event.clientY;
        this.stageTarget.setPointerCapture?.(event.pointerId);
        window.addEventListener("pointermove", this.onPointerMove);
        window.addEventListener("pointerup", this.onPointerUp);
        window.addEventListener("pointercancel", this.onPointerUp);
    }

    pointerMove(event) {
        if (!this.dragging) return;
        event.preventDefault();
        this.offsetX += event.clientX - this.lastX;
        this.offsetY += event.clientY - this.lastY;
        this.lastX = event.clientX;
        this.lastY = event.clientY;
        this.clamp();
        this.paint();
    }

    pointerUp(event) {
        if (event?.pointerId !== undefined && this.stageTarget.hasPointerCapture?.(event.pointerId)) {
            this.stageTarget.releasePointerCapture(event.pointerId);
        }
        this.stopDrag();
    }

    stopDrag() {
        this.dragging = false;
        window.removeEventListener("pointermove", this.onPointerMove);
        window.removeEventListener("pointerup", this.onPointerUp);
        window.removeEventListener("pointercancel", this.onPointerUp);
    }

    key(event) {
        const pan = event.shiftKey ? 16 : 8;
        const moves = {
            ArrowLeft: [pan, 0],
            ArrowRight: [-pan, 0],
            ArrowUp: [0, pan],
            ArrowDown: [0, -pan],
        };
        if (moves[event.key]) {
            event.preventDefault();
            this.offsetX += moves[event.key][0];
            this.offsetY += moves[event.key][1];
            this.clamp();
            this.paint();
            return;
        }
        if (event.key === "+" || event.key === "=") {
            event.preventDefault();
            this.zoomTarget.value = String(Math.min(MAX_ZOOM, Number(this.zoomTarget.value) + 0.1));
            this.zoom();
        }
        if (event.key === "-") {
            event.preventDefault();
            this.zoomTarget.value = String(Math.max(1, Number(this.zoomTarget.value) - 0.1));
            this.zoom();
        }
    }

    async apply() {
        if (!this.image || !this.sourceFile) return;
        const blob = await this.exportBlob();
        if (!blob || blob.size > 2 * 1024 * 1024) {
            toast("Não foi possível preparar a foto recortada.", "danger");
            return;
        }

        const ext = blob.type === "image/png" ? "png" : blob.type === "image/webp" ? "webp" : "jpg";
        const file = new File([blob], `avatar.${ext}`, { type: blob.type, lastModified: Date.now() });
        const transfer = new DataTransfer();
        transfer.items.add(file);
        this.applying = true;
        this.inputTarget.files = transfer.files;
        this.applying = false;
        this.cropped = true;
        this.croppedFile = file;
        this.showPreview(file);
        this.setFileName("Foto ajustada");
        if (this.hasAdjustTarget) this.adjustTarget.hidden = false;
        this.cropDialogTarget.close();
    }

    recrop() {
        if (!this.sourceFile) return;
        this.openCrop(this.sourceFile);
    }

    handleCropClose() {
        if (this.cropped || this.applying) return;
        this.restoreOrReset();
        this.image = null;
        this.sourceFile = this.croppedFile;
        this.revoke(this.sourceUrl);
        this.sourceUrl = null;
    }

    showPreview(file) {
        this.revoke(this.previewUrl);
        this.previewUrl = URL.createObjectURL(file);
        this.previewTarget.src = this.previewUrl;
        this.previewTarget.hidden = false;
        if (this.hasLightboxTarget) this.lightboxTarget.src = this.previewUrl;
        this.previewButtonTarget.hidden = false;
        if (this.hasPlaceholderTarget) this.placeholderTarget.hidden = true;
    }

    clamp() {
        const width = this.image.naturalWidth * this.scale;
        const height = this.image.naturalHeight * this.scale;
        const maxX = this.inset;
        const maxY = this.inset;
        const minX = this.inset + this.crop - width;
        const minY = this.inset + this.crop - height;
        this.offsetX = Math.min(maxX, Math.max(minX, this.offsetX));
        this.offsetY = Math.min(maxY, Math.max(minY, this.offsetY));
    }

    paint() {
        if (!this.image) return;
        this.imageTarget.style.width = `${this.image.naturalWidth * this.scale}px`;
        this.imageTarget.style.height = `${this.image.naturalHeight * this.scale}px`;
        this.imageTarget.style.transform = `translate(${this.offsetX}px, ${this.offsetY}px)`;
    }

    exportBlob() {
        this.measure();
        const canvas = document.createElement("canvas");
        canvas.width = OUTPUT;
        canvas.height = OUTPUT;
        const ctx = canvas.getContext("2d");
        const side = this.crop / this.scale;
        const sx = (this.inset - this.offsetX) / this.scale;
        const sy = (this.inset - this.offsetY) / this.scale;
        ctx.drawImage(this.image, sx, sy, side, side, 0, 0, OUTPUT, OUTPUT);
        const preferPng = this.sourceFile?.type === "image/png";
        const preferWebp = this.sourceFile?.type === "image/webp";
        const type = preferPng ? "image/png" : preferWebp ? "image/webp" : "image/jpeg";
        const quality = preferPng ? undefined : 0.92;
        return new Promise((resolve) => {
            canvas.toBlob((blob) => {
                if (blob) {
                    resolve(blob);
                    return;
                }
                canvas.toBlob((fallback) => resolve(fallback), "image/jpeg", 0.92);
            }, type, quality);
        });
    }

    loadImage(url) {
        return new Promise((resolve, reject) => {
            const image = new Image();
            image.onload = () => resolve(image);
            image.onerror = () => reject(new Error("invalid"));
            image.src = url;
        });
    }

    restoreOrReset() {
        if (this.croppedFile) {
            const transfer = new DataTransfer();
            transfer.items.add(this.croppedFile);
            this.applying = true;
            this.inputTarget.files = transfer.files;
            this.applying = false;
            this.cropped = true;
            this.setFileName("Foto ajustada");
            if (this.hasAdjustTarget) this.adjustTarget.hidden = false;
            return;
        }
        this.resetInput();
    }

    resetInput() {
        this.inputTarget.value = "";
        this.cropped = false;
        this.croppedFile = null;
        this.setFileName("Arraste um arquivo ou clique para escolher");
        if (this.hasAdjustTarget) this.adjustTarget.hidden = true;
    }

    setFileName(text) {
        const output = this.element.querySelector(".file__name");
        if (output) output.textContent = text;
    }

    revoke(url) {
        if (url) URL.revokeObjectURL(url);
    }
}
