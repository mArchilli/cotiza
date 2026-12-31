<?php

use App\Enums\EstadoVersion;
use App\Models\Item;
use App\Models\ItemPrecio;
use App\Models\Preciario;
use App\Models\PreciarioVersion;
use Illuminate\Database\UniqueConstraintViolationException;

test('marcar una versión como vigente archiva la anterior del mismo preciario', function () {
    $preciario = Preciario::factory()->create();
    $anterior = PreciarioVersion::factory()->for($preciario)->vigente()->create();
    $nueva = PreciarioVersion::factory()->for($preciario)->create();
    $ajena = PreciarioVersion::factory()->vigente()->create();

    $nueva->marcarVigente();

    expect($nueva->estado)->toBe(EstadoVersion::Vigente)
        ->and($nueva->confirmada_at)->not->toBeNull()
        ->and($anterior->refresh()->estado)->toBe(EstadoVersion::Archivada)
        ->and($ajena->refresh()->estado)->toBe(EstadoVersion::Vigente)
        ->and($preciario->versionVigente->is($nueva))->toBeTrue();
});

test('volver a marcar una versión conserva la primera confirmación', function () {
    $version = PreciarioVersion::factory()->create();
    $version->marcarVigente();
    $confirmada = $version->confirmada_at;

    $this->travel(1)->days();
    $version->marcarVigente();

    expect($version->estado)->toBe(EstadoVersion::Vigente)
        ->and($version->confirmada_at->equalTo($confirmada))->toBeTrue();
});

test('la base no admite dos versiones vigentes del mismo preciario', function () {
    $preciario = Preciario::factory()->create();
    PreciarioVersion::factory()->for($preciario)->vigente()->create();

    PreciarioVersion::factory()->for($preciario)->vigente()->create();
})->throws(UniqueConstraintViolationException::class);

test('el mes base siempre queda en el día 1', function () {
    $version = PreciarioVersion::factory()->create(['mes_base' => '2026-09-23']);

    expect($version->refresh()->mes_base->toDateString())->toBe('2026-09-01');
});

test('el precio vigente sale de la versión vigente de ese preciario', function () {
    $preciario = Preciario::factory()->create();
    $item = Item::factory()->create();
    $vieja = PreciarioVersion::factory()->for($preciario)->archivada()->create();
    $vigente = PreciarioVersion::factory()->for($preciario)->vigente()->create();
    $borrador = PreciarioVersion::factory()->for($preciario)->create();
    $ajena = PreciarioVersion::factory()->vigente()->create();

    foreach ([[$vieja, '10'], [$vigente, '20'], [$borrador, '30'], [$ajena, '40']] as [$version, $precio]) {
        ItemPrecio::factory()->for($version, 'version')->for($item)->create(['precio_unitario' => $precio]);
    }

    expect($preciario->precioVigente($item))->toBe('20.0000');
});

test('el precio vigente es null si el ítem no tiene precio en la versión vigente', function () {
    $preciario = Preciario::factory()->create();
    $item = Item::factory()->create();
    $vieja = PreciarioVersion::factory()->for($preciario)->archivada()->create();
    ItemPrecio::factory()->for($vieja, 'version')->for($item)->create();

    expect($preciario->precioVigente($item))->toBeNull();

    PreciarioVersion::factory()->for($preciario)->vigente()->create();

    expect($preciario->precioVigente($item))->toBeNull();
});
