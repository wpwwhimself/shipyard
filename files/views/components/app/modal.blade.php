<div id="modal" class="modal hidden">
    <x-shipyard::app.loader />

    <x-shipyard::app.card title="..." title-lvl="2" id="modal-card" class="hidden">
        <x-shipyard::app.form method="POST">
            <div role="fields"></div>

            <div role="summary" class="hidden">
                <x-shipyard::app.loader />

                <div role="summary-content"></div>
            </div>

            <x-slot:actions>
                <x-shipyard::ui.button
                    icon="check"
                    label="Zatwierdź"
                    action="submit"
                    class="primary"
                />
                <x-shipyard::ui.button
                    icon="arrow-right"
                    label="Dalej"
                    action="none"
                    class="tertiary hidden"
                    role="go_to_summary"
                />
                <x-shipyard::ui.button
                    icon="arrow-left"
                    label="Wróć"
                    action="none"
                    onclick="closeSummary()"
                    class="tertiary hidden"
                    role="close_summary"
                />
            </x-slot:actions>
        </x-shipyard::app.form>

        <x-slot:actions>
            <x-shipyard::ui.button
                icon="close"
                pop="Zamknij"
                action="none"
                onclick="closeModal()"
                class="tertiary"
                role="close_modal"
            />
        </x-slot:actions>
    </x-shipyard::app.card>
</div>

<script>
const modal = document.querySelector("#modal");
const loader = modal.querySelector(".loader");
const card = modal.querySelector("#modal-card");
const form = card.querySelector("form");
const fields = form.querySelector("[role='fields']");
const summary = form.querySelector("[role='summary']");
const summary_loader = summary.querySelector(".loader");
const summary_content = summary.querySelector("[role='summary-content']");
const actions = form.querySelector(".actions");

const openModal = (name, defaults = {}, overrides = {}, afterAll = () => {}) => {
    loader.classList.remove("hidden");
    modal.classList.remove("hidden");

    fetchPublic(`{{ route("modals.data") }}/${name}?` + new URLSearchParams({
        overrides: JSON.stringify(overrides),
    }))
        .then(res => res.json())
        .then(data => {
            form.action = data.full_target_route;
            card.querySelector("[role$='title']").textContent = data.heading;
            fields.innerHTML = data.rendered_fields;

            // remove superfluous buttons (index of 3 and on)
            for (let i = actions.children.length - 1; i >= 3; i--) {
                actions.children[i].remove();
            }
            actions.innerHTML += data.extra_buttons?.join("") ?? "";

            Object.entries(defaults).forEach(([name, value]) => {
                if (form.querySelector(`[role='fields'] [name="${name}"]`)) {
                    switch (form.querySelector(`[role='fields'] [name="${name}"]`).type) {
                        case "checkbox":
                            form.querySelector(`[role='fields'] [name="${name}"]`).checked = value;
                            break;
                        case "select-multiple":
                            // skip for now and do it later because the definitions are not created yet
                            break;
                        default:
                            form.querySelector(`[role='fields'] [name="${name}"]`).value = value;
                    }
                    form.querySelector(`[role='fields'] [name="${name}"]`).dispatchEvent(new Event("input"));
                } else {
                    form.querySelector("[role='fields']").append(fromHTML(`<input type="hidden" name="${name}" value="${value}">`));
                }
            });

            const submit_btn = form.querySelector("button[type='submit']");
            const summary_btn = form.querySelector("[role='go_to_summary']");
            const summary_close_btn = form.querySelector("[role='close_summary']");

            fields.classList.remove("hidden");
            summary_content.innerHTML = "";
            summary_close_btn.classList.add("hidden");
            if (data.full_summary_route) {
                submit_btn.classList.add("hidden");
                summary_btn.classList.remove("hidden");

                summary_btn.onclick = () => {
                    if (!form.reportValidity()) return;

                    summary_btn.classList.add("hidden");
                    fields.classList.add("hidden");
                    summary.classList.remove("hidden");
                    summary_loader.classList.remove("hidden");

                    fetchWithUser(data.full_summary_route, {
                        method: "POST",
                        body: new FormData(form),
                    })
                        .then(res => res.text())
                        .then(summary => {
                            summary_content.innerHTML = summary;
                        })
                        .catch(err => console.error(err))
                        .finally(() => {
                            summary_loader.classList.add("hidden");
                            submit_btn.classList.remove("hidden");
                            summary_close_btn.classList.remove("hidden");
                        });
                }
            }

            card.classList.remove("hidden");
            reapplyPopper();
            reinitSelect();

            // now init select-multiple because definitions are created
            Object.entries(defaults).forEach(([name, value]) => {
                if (form.querySelector(`[role='fields'] [name="${name}"]`).type == "select-multiple") {
                    window.shipyard.selects[name].setChoiceByValue(value.map(v => v.toString()));
                }
            });

            afterAll();
        })
        .catch(err => {
            console.error(err);
            closeModal();
        })
        .finally(() => {
            loader.classList.add("hidden");
        });
}

const toggleBigLoader = () => {
    loader.classList.toggle("hidden");
    modal.classList.toggle("hidden");
}

const openModalManually = (header, html) => {
    const submit_btn = form.querySelector("button[type='submit']");

    modal.classList.remove("hidden");
    loader.classList.add("hidden");

    card.querySelector("[role$='title']").textContent = header;
    fields.innerHTML = html;
    submit_btn?.classList.add("hidden");

    card.classList.remove("hidden");
    reapplyPopper();
    reinitSelect();
}

const closeModal = () => {
    const submit_btn = form.querySelector("button[type='submit']");
    const summary_btn = form.querySelector("[role='go_to_summary']");
    const summary_close_btn = form.querySelector("[role='close_summary']");
    const close_modal_btn = card.querySelector("[role='close_modal']");

    fields.innerHTML = "";
    card.classList.add("hidden");
    modal.classList.add("hidden");

    submit_btn?.classList.remove("hidden");
    summary_btn?.classList.add("hidden");
    summary_close_btn?.classList.add("hidden");
    close_modal_btn?.classList.remove("hidden");
}

const closeSummary = () => {
    const submit_btn = form.querySelector("button[type='submit']");
    const summary_btn = form.querySelector("[role='go_to_summary']");
    const summary_close_btn = form.querySelector("[role='close_summary']");
    const close_modal_btn = card.querySelector("[role='close_modal']");

    summary_content.innerHTML = "";
    fields.classList.remove("hidden");
    summary.classList.add("hidden");

    submit_btn?.classList.add("hidden");
    summary_btn?.classList.remove("hidden");
    summary_close_btn?.classList.add("hidden");
    close_modal_btn?.classList.remove("hidden");
}
</script>
