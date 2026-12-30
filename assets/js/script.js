// DAILY - shared behaviour. Every page works without JavaScript; this adds convenience.
document.documentElement.classList.add("js");

document.addEventListener("DOMContentLoaded", () => {
    // Scroll to results after searching or filtering (kept from the original).
    const params = new URLSearchParams(location.search);
    if (!location.hash && ["search", "priority", "status", "category_id", "view"].some(k => params.has(k))) {
        document.getElementById("task-results")?.scrollIntoView({ block: "start" });
    }

    // Mobile menu
    const menu = document.querySelector("[data-menu]");
    const setMenu = open => {
        document.body.classList.toggle("menu-open", open);
        menu.setAttribute("aria-expanded", open);
    };
    menu?.addEventListener("click", () => setMenu(!document.body.classList.contains("menu-open")));
    document.addEventListener("keydown", e => { if (e.key === "Escape" && menu) setMenu(false); });
    document.querySelector(".main")?.addEventListener("click", () => menu && setMenu(false));

    // Show / hide password
    document.querySelectorAll("[data-reveal]").forEach(button => button.addEventListener("click", () => {
        const input = button.previousElementSibling;
        input.type = input.type === "password" ? "text" : "password";
        button.textContent = input.type === "password" ? "Show" : "Hide";
    }));

    // Toast messages: close by button; success messages close by themselves.
    const autoClose = toast => {
        toast.querySelector("[data-dismiss]")?.addEventListener("click", () => toast.remove());
        if (toast.classList.contains("toast-success")) setTimeout(() => toast.remove(), 5000);
    };
    document.querySelectorAll(".toast").forEach(autoClose);

    // Confirm before deleting
    const dialog = document.querySelector("dialog.confirm");
    let pending = null;
    document.querySelectorAll("form[data-confirm]").forEach(form => form.addEventListener("submit", event => {
        event.preventDefault();
        if (!dialog.showModal) {
            if (confirm(form.dataset.confirm)) form.submit();
            return;
        }
        pending = form;
        dialog.querySelector("p").textContent = form.dataset.confirm;
        dialog.showModal();
    }));
    dialog?.querySelector("[data-cancel]").addEventListener("click", () => dialog.close());
    dialog?.querySelector("[data-ok]").addEventListener("click", () => { dialog.close(); pending.submit(); });

    // Stop the due date being earlier than the start date
    document.querySelectorAll("form[data-dates]").forEach(form => {
        const start = form.elements.start_date, due = form.elements.due_date;
        const sync = () => { due.min = start.value; };
        start.addEventListener("change", sync);
        sync();
    });

    // Loading state: stops double submissions
    document.addEventListener("submit", event => {
        if (event.defaultPrevented) return;
        const button = event.target.querySelector(".btn-primary");
        if (button) setTimeout(() => { button.disabled = true; button.classList.add("loading"); });
    });
    window.addEventListener("pageshow", () => document.querySelectorAll(".loading").forEach(b => {
        b.disabled = false;
        b.classList.remove("loading");
    }));

    // Theme preview before saving
    document.querySelectorAll("input[name=theme]").forEach(radio => radio.addEventListener("change", () => {
        document.documentElement.dataset.theme = radio.value;
    }));

    // Announce the next reminder while this page stays open
    const seconds = Number(document.body.dataset.nextIn);
    if (seconds > 0 && seconds < 86400) {
        setTimeout(() => {
            const toast = document.createElement("div");
            toast.className = "toast toast-warning";
            toast.setAttribute("role", "status");
            toast.textContent = "Reminder due: " + document.body.dataset.nextTitle;
            const close = document.createElement("button");
            close.type = "button";
            close.textContent = "×";
            close.setAttribute("aria-label", "Dismiss");
            close.dataset.dismiss = "";
            toast.append(close);
            document.querySelector(".toasts").append(toast);
            autoClose(toast);
        }, seconds * 1000);
    }
});
