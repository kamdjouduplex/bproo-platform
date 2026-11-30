<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\Carbon;

class Period
{
    public function __construct(
        public Carbon $start,
        public Carbon $end,
        public string $key,
        public string $label,
        public string $anchor,
    ) {}

    public static function resolve(?string $key, ?string $anchor): self
    {
        $key = in_array($key, ['jour', 'semaine', 'mois'], true) ? $key : 'jour';
        $day = $anchor ? Carbon::parse($anchor) : now();

        [$start, $end, $label] = match ($key) {
            'semaine' => [$day->copy()->startOfWeek(Carbon::MONDAY), $day->copy()->endOfWeek(Carbon::MONDAY), 'Semaine'],
            'mois' => [$day->copy()->startOfMonth(), $day->copy()->endOfMonth(), 'Mois'],
            default => [$day->copy()->startOfDay(), $day->copy()->endOfDay(), 'Jour'],
        };

        return new self($start, $end, $key, $label, $day->toDateString());
    }

    public function previousAnchor(): string
    {
        $day = Carbon::parse($this->anchor);

        return match ($this->key) {
            'semaine' => $day->subWeek()->toDateString(),
            'mois' => $day->subMonth()->toDateString(),
            default => $day->subDay()->toDateString(),
        };
    }

    public function nextAnchor(): string
    {
        $day = Carbon::parse($this->anchor);

        return match ($this->key) {
            'semaine' => $day->addWeek()->toDateString(),
            'mois' => $day->addMonth()->toDateString(),
            default => $day->addDay()->toDateString(),
        };
    }
}
