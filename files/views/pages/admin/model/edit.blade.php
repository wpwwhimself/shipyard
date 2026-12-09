@extends("shipyard::layouts.admin")
@section("title", ($data?->raw_title ?: "Nowy wpis"))
@section("subtitle", implode(" | ", array_filter(["Administracja", $meta["label"], $data?->getKey()])))

@section("sidebar")

<div class="card stick-top">
    @if ($data)
    <x-shipyard::ui.button
        icon="plus"
        pop="Dodaj kolejny wpis"
        class="primary"
        :action="route('admin.model.edit', ['model' => $scope])"
    />

    <x-shipyard::app.sidebar-separator />
    @endif

    @foreach ($sections as $section)
    <x-shipyard::ui.button
        :icon="$section['icon'] ?? null"
        :pop="$section['title']"
        class="tertiary"
        action="none"
        onclick="jumpTo('#{{ $section['id'] }}')"
    />
    @endforeach

    @if ($data && count($actions))
    <x-shipyard::app.sidebar-separator />

    @foreach ($actions as $action)
    <x-shipyard::ui.button
        :icon="$action['icon']"
        :pop="$action['label']"
        :action="$action['route'] === 'none'
            ? 'none'
            : route(
                $action['route'],
                collect($action['params'] ?? ['id' => 'id'])
                    ->mapWithKeys(fn ($prop, $key) => [$key => $data->{$prop}])
                    ->toArray()
            )"
        :onclick="$action['onclick'] ?? null"
        @class([
            "tertiary" => $action['route'] === 'none',
            "danger" => $action['dangerous'] ?? false,
        ])
        :show-for="$action['role'] ?? null"
    />
    @endforeach
    @endif
</div>

@endsection

@section("content")

<x-shipyard::app.form :action="route('admin.model.edit.process', ['model' => $scope])" method="POST">
    <input type="hidden" name="id" value="{{ $data?->getKey() ?? "" }}">

    <div @class(["grid", "but-mobile-down", "stagger-contents" => setting("animations_mode") >= 1]) style="--col-count: 2;">
        <x-shipyard::app.section
            title="Dane podstawowe"
            :subtitle="$data ?? null"
            :icon="model_icon($scope)"
            id="basic"
            style="grid-column: span 2;"
        >
            <x-slot:actions>
                <x-shipyard::app.model.timestamps :model="$data" />
            </x-slot:actions>

            <div @class(["flex", "down", "stagger-contents" => setting("animations_mode") >= 2])>
                @foreach ($fields as $name => $fdata)
                @if (isset($fdata["role"]) && !auth()->user()?->hasRole($fdata["role"])) @continue @endif
                <x-shipyard::ui.field-input :model="$data ?? new (model($scope))()" :field-name="$name" />
                @endforeach
            </div>
        </x-shipyard::app.section>

        @foreach ($connections as $relation => $rdata)
        @if (isset($rdata["role"]) && !auth()->user()?->hasRole($rdata["role"])) @continue @endif

        @php
        $models = collect($rdata["model"]);
        $pop_label = $rdata["field_label"]
            ?? $models->map(fn ($i) => $i::META["label"])->join("/");
        $icon = $rdata["field_icon"]
            ?? ($models->count() > 1
                ? "link"
                : $models->first()::META["icon"]
            );
        @endphp
        <x-shipyard::app.section
            :title="$pop_label"
            :icon="$icon"
            id="connections_{{ $relation }}"
        >
            <x-slot:actions>
                @if ($rdata["readonly"] ?? false)
                <span @popper(Relacja tylko do odczytu)>
                    <x-shipyard::app.icon name="lock" />
                </span>
                @endif

                @foreach (Arr::wrap($rdata['model']) as $m)
                <x-shipyard::ui.button
                    pop="Przeglądaj wszystkie"
                    icon="arrow-right"
                    :action="route('admin.model.list', ['model' => scope($m)])"
                />
                @endforeach
            </x-slot:actions>

            <input type="hidden" name="_connections[]" value="{{ $relation }}">
            <x-shipyard::ui.connection-input :model="$data ?? new (model($scope))()" :connection-name="$relation" />
            @if ($data && $data->{$relation})
            <div class="flex right">
                @foreach ((Str::startsWith($rdata["mode"], "many")
                    ? $data->{$relation}
                    : [$data->{$relation}]
                ) as $item)
                <x-shipyard::ui.button
                    :icon="$item->icon ??$item::META['icon']"
                    :pop="$item"
                    :action="route('admin.model.edit', ['model' => scope($item::class), 'id' => $item->getKey()])"
                />
                @endforeach
            </div>
            @endif
        </x-shipyard::app.section>
        @endforeach

        @foreach ($extraSections as $esid => $esdata)
        @php
        $sdata = $sections[$esid];
        @endphp

        <x-shipyard::app.section
            :title="$sdata['title']"
            :icon="$sdata['icon']"
            :id="$sdata['id']"
        >
            <x-dynamic-component
                :component="$sdata['component']"
                :attributes="new Illuminate\View\ComponentAttributeBag(array_merge([($sdata['data_key'] ?? 'data') => ($data ?? new (model($scope))())], ($sdata['props'] ?? [])))"
            />
        </x-shipyard::app.section>
        @endforeach
    </div>

    <x-slot:actions>
        <div class="card">
            <x-shipyard::ui.button
                icon="content-save"
                label="Zapisz zmiany"
                class="primary"
                action="submit"
                name="method"
                value="save"
            />
            @if ($data)
            <x-shipyard::ui.button
                icon="delete"
                label="Usuń"
                class="danger"
                action="submit"
                name="method"
                value="delete"
            />
                @if ($data->audits)
                <x-shipyard::ui.button
                    icon="history"
                    pop="Historia zmian"
                    :action="route('admin.model.history', ['model' => $scope, 'id' => $data->getKey()])"
                />
                @endif
            @endif
            <x-shipyard::ui.button
                icon="arrow-left"
                pop="Wróć"
                :action="Str::endsWith(request()->headers->get('referer'), '/profile')
                    ? route('profile')
                    : route('admin.model.list', ['model' => $scope])"
            />
        </div>
    </x-slot:actions>
</x-shipyard::app.form>

@endsection
