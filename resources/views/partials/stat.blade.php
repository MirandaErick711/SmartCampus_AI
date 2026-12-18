{{--
    Tarjeta de indicador alargada: ícono en círculo · etiqueta y detalle · número al costado.
    Parámetros: etiqueta, valor, sub (opcional), color (CSS), icono (lucide), sufijo (opcional), contar (anima el número).
--}}
@php($contar = ($contar ?? true) && is_numeric($valor))
<div class="card stat" style="--k:{{ $color ?? 'var(--g)' }}">
    <span class="stat-ico" aria-hidden="true"><i data-lucide="{{ $icono ?? 'circle' }}"></i></span>
    <div class="stat-txt">
        <div class="stat-l">{{ $etiqueta }}</div>
        @if (! empty($sub))<div class="stat-s">{{ $sub }}</div>@endif
    </div>
    <div class="stat-v">@if ($contar)<span data-count="{{ $valor }}">{{ $valor }}</span>@else{{ $valor }}@endif<small>{{ $sufijo ?? '' }}</small></div>
</div>
